<?php

namespace App\Services\Notifications;

use App\Models\LaporanKerusakan;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class TelegramBotService
{
    public function isConfigured(): bool
    {
        $config = $this->config();

        return (bool) ($config['enabled'] ?? false)
            && trim((string) ($config['bot_token'] ?? '')) !== ''
            && trim((string) ($config['bot_username'] ?? '')) !== '';
    }

    public function botUsername(): ?string
    {
        $username = ltrim(trim((string) $this->config()['bot_username'] ?? ''), '@');

        return $username !== '' ? $username : null;
    }

    public function startDeepLink(string $token): ?string
    {
        $username = $this->botUsername();

        if (!$this->isConfigured() || $username === null || $token === '') {
            return null;
        }

        return 'https://t.me/' . rawurlencode($username) . '?start=' . rawurlencode($token);
    }

    /**
     * @return array{status: string, message_id: ?string, retry_after: ?int, error: ?string, retryable: bool}
     */
    public function sendMessage(
        string $chatId,
        string $text,
        ?string $buttonUrl = null,
        string $buttonText = 'Lihat Laporan'
    ): array {
        $config = $this->config();
        $token = trim((string) ($config['bot_token'] ?? ''));

        if (!($config['enabled'] ?? false) || $token === '') {
            return $this->result('skipped', 'Telegram belum dikonfigurasi.', false);
        }

        $chatId = trim($chatId);

        if ($chatId === '' || !preg_match('/^-?\d{1,20}$/', $chatId)) {
            return $this->result('failed', 'Chat ID Telegram tidak valid.', false);
        }

        $payload = [
            'chat_id' => $chatId,
            'text' => $text,
            'disable_web_page_preview' => true,
        ];

        if ($buttonUrl !== null && filter_var($buttonUrl, FILTER_VALIDATE_URL) !== false) {
            $payload['reply_markup'] = [
                'inline_keyboard' => [[
                    ['text' => $buttonText, 'url' => $buttonUrl],
                ]],
            ];
        }

        $timeout = max(1, min((int) ($config['timeout'] ?? 10), 30));
        $url = 'https://api.telegram.org/bot' . $token . '/sendMessage';

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->timeout($timeout)
                ->post($url, $payload);
        } catch (ConnectionException $e) {
            return $this->result(
                'failed',
                'Gagal terhubung ke Telegram: ' . $this->sanitize($e->getMessage(), $token),
                true
            );
        } catch (Throwable $e) {
            return $this->result(
                'failed',
                'Kesalahan pengiriman Telegram: ' . $this->sanitize($e->getMessage(), $token),
                true
            );
        }

        $statusCode = $response->status();
        $body = $response->json();
        $body = is_array($body) ? $body : [];
        $errorCode = (int) ($body['error_code'] ?? 0);
        $description = is_string($body['description'] ?? null)
            ? Str::limit($body['description'], 200)
            : null;

        if ($statusCode === 429 || $errorCode === 429) {
            $retryAfter = (int) data_get($body, 'parameters.retry_after', 5);
            $retryAfter = max(1, min($retryAfter, 3600));

            $result = $this->result(
                'rate_limited',
                $description ?: 'Telegram membatasi laju pengiriman pesan.',
                true
            );
            $result['retry_after'] = $retryAfter;

            return $result;
        }

        if ($statusCode === 403 || $errorCode === 403) {
            return $this->result(
                'blocked',
                $description ?: 'Bot Telegram diblokir oleh pengguna.',
                false
            );
        }

        if ($response->successful() && (($body['ok'] ?? false) === true)) {
            $messageId = data_get($body, 'result.message_id');

            return [
                'status' => 'sent',
                'message_id' => is_scalar($messageId) ? (string) $messageId : null,
                'retry_after' => null,
                'error' => null,
                'retryable' => false,
            ];
        }

        $retryable = $statusCode === 0
            || $statusCode >= 500
            || $errorCode >= 500;

        $error = $description
            ?: ('Telegram API merespons HTTP ' . $statusCode . '.');

        return $this->result('failed', $error, $retryable);
    }

    /**
     * Bentuk pesan ringkas tanpa data pribadi atau deskripsi kerusakan lengkap.
     *
     * @return array{text: string, url: string}
     */
    public function formatReportMessage(
        LaporanKerusakan $laporan,
        string $message,
        ?string $eventKey = null
    ): array {
        $url = route('notifications.laporan', $laporan->id_laporan_kerusakan);
        $activity = $this->activityLabel($eventKey);
        $ticket = $laporan->nomor_tiket ?: ('Laporan #' . $laporan->id_laporan_kerusakan);
        $status = method_exists($laporan, 'statusLabel')
            ? $laporan->statusLabel()
            : (string) $laporan->status_laporan;

        $text = implode("\n", array_filter([
            'LaporIN',
            'Aktivitas: ' . $activity,
            'Tiket: ' . $ticket,
            'Status: ' . $status,
            trim($message),
            'Lihat detail: ' . $url,
        ], fn ($line) => $line !== ''));

        return ['text' => $text, 'url' => $url];
    }

    /**
     * @return array{ok: bool, status: int, data: array<string, mixed>, error: ?string}
     */
    public function getWebhookInfo(): array
    {
        return $this->requestBotApi('getWebhookInfo', []);
    }

    /**
     * @return array{ok: bool, status: int, data: array<string, mixed>, error: ?string}
     */
    public function setWebhook(string $url, ?string $secretToken = null): array
    {
        $payload = [
            'url' => $url,
            'allowed_updates' => ['message'],
        ];

        if ($secretToken !== null && $secretToken !== '') {
            $payload['secret_token'] = $secretToken;
        }

        return $this->requestBotApi('setWebhook', $payload);
    }

    /**
     * @return array{ok: bool, status: int, data: array<string, mixed>, error: ?string}
     */
    public function deleteWebhook(bool $dropPendingUpdates = false): array
    {
        return $this->requestBotApi('deleteWebhook', [
            'drop_pending_updates' => $dropPendingUpdates,
        ]);
    }

    /**
     * Ambil pesan masuk tanpa webhook. Telegram menahan koneksi sampai ada
     * pesan atau $waitSeconds habis.
     *
     * @return array{ok: bool, status: int, data: array<int, mixed>, error: ?string}
     */
    public function getUpdates(?int $offset = null, int $waitSeconds = 0): array
    {
        $payload = [
            'timeout' => $waitSeconds,
            'allowed_updates' => ['message'],
        ];

        if ($offset !== null) {
            $payload['offset'] = $offset;
        }

        return $this->requestBotApi('getUpdates', $payload, $waitSeconds);
    }

    /**
     * @return array{ok: bool, status: int, data: array<string, mixed>, error: ?string}
     */
    protected function requestBotApi(string $method, array $payload, int $extraTimeout = 0): array
    {
        $config = $this->config();
        $token = trim((string) ($config['bot_token'] ?? ''));

        if (!($config['enabled'] ?? false) || $token === '') {
            return [
                'ok' => false,
                'status' => 0,
                'data' => [],
                'error' => 'Telegram belum dikonfigurasi.',
            ];
        }

        $timeout = max(1, min((int) ($config['timeout'] ?? 10), 30));

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->timeout($timeout + $extraTimeout)
                ->post('https://api.telegram.org/bot' . $token . '/' . $method, $payload);
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'status' => 0,
                'data' => [],
                'error' => $this->sanitize($e->getMessage(), $token),
            ];
        }

        $body = $response->json();
        $body = is_array($body) ? $body : [];

        if ($response->successful() && (($body['ok'] ?? false) === true)) {
            $result = $body['result'] ?? [];

            return [
                'ok' => true,
                'status' => $response->status(),
                'data' => is_array($result) ? $result : [],
                'error' => null,
            ];
        }

        return [
            'ok' => false,
            'status' => $response->status(),
            'data' => is_array($body['result'] ?? null) ? $body['result'] : [],
            'error' => is_string($body['description'] ?? null)
                ? Str::limit($body['description'], 200)
                : ('Telegram API merespons HTTP ' . $response->status() . '.'),
        ];
    }

    protected function activityLabel(?string $eventKey): string
    {
        $prefix = strtolower(trim(explode(':', (string) $eventKey)[0] ?? ''));

        return match ($prefix) {
            'created' => 'Laporan baru',
            'verifikasi_awal' => 'Verifikasi awal',
            'antrean_teknisi' => 'Antrean pekerjaan teknisi',
            'repair_selesai' => 'Hasil perbaikan menunggu verifikasi akhir',
            'verifikasi_akhir' => 'Verifikasi akhir',
            'handover' => 'Pengalihan teknisi',
            'taken' => 'Pengambilan tiket teknisi',
            'sparepart' => 'Menunggu sparepart',
            'urgensi' => 'Perubahan tingkat urgensi',
            default => 'Pembaruan laporan',
        };
    }

    protected function sanitize(string $message, string $token): string
    {
        $message = $token !== ''
            ? str_replace($token, '[redacted]', $message)
            : $message;

        $message = preg_replace(
            '#https?://api\.telegram\.org/bot[^/\s]+#i',
            'https://api.telegram.org/bot[redacted]',
            $message
        ) ?? $message;

        return Str::limit(trim($message), 160);
    }

    protected function result(string $status, ?string $error, bool $retryable): array
    {
        return [
            'status' => $status,
            'message_id' => null,
            'retry_after' => null,
            'error' => $error,
            'retryable' => $retryable,
        ];
    }

    protected function config(): array
    {
        return (array) config('telegram', []);
    }
}
