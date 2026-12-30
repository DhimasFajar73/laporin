<?php

namespace App\Services\WhatsApp;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WhatsAppService
{
    /**
     * Normalisasi nomor telepon Indonesia menjadi format 62xxxxxxxx.
     * Mengembalikan null jika nomor tidak memiliki cukup digit.
     */
    public static function normalizePhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        } elseif (str_starts_with($digits, '620')) {
            $digits = '62' . substr($digits, 3);
        }

        $length = strlen($digits);

        if ($length < 8 || $length > 15) {
            return null;
        }

        return $digits;
    }

    public function isConfigured(): bool
    {
        $config = $this->config();

        if (!($config['enabled'] ?? false)) {
            return false;
        }

        $endpoint = trim((string) ($config['endpoint'] ?? ''));
        $token = trim((string) ($config['token'] ?? ''));

        if ($token === '' || $endpoint === '') {
            return false;
        }

        return filter_var($endpoint, FILTER_VALIDATE_URL) !== false;
    }

    public function provider(): string
    {
        return trim((string) ($this->config()['provider'] ?? 'fonnte')) ?: 'fonnte';
    }

    /**
     * Kirim pesan melalui gateway yang dikonfigurasi.
     *
     * @return array{status: string, provider_message_id: ?string, error: ?string}
     */
    public function send(string $target, string $message): array
    {
        $config = $this->config();
        $provider = $this->provider();

        if (!$this->isConfigured()) {
            return [
                'status' => 'skipped',
                'provider_message_id' => null,
                'error' => 'WhatsApp belum dikonfigurasi (WHATSAPP_ENABLED/API_URL/API_TOKEN).',
            ];
        }

        $normalizedTarget = self::normalizePhone($target);

        if ($normalizedTarget === null) {
            return [
                'status' => 'skipped',
                'provider_message_id' => null,
                'error' => 'Nomor telepon tujuan tidak valid.',
            ];
        }

        $endpoint = trim((string) $config['endpoint']);
        $timeout = max(1, (int) ($config['timeout'] ?? 10));

        $payload = [
            'target' => $normalizedTarget,
            'message' => $message,
        ];

        if (!empty($config['sender'])) {
            $payload['sender'] = $config['sender'];
        }

        try {
            $response = Http::withToken(trim((string) $config['token']))
                ->acceptJson()
                ->asJson()
                ->timeout($timeout)
                ->post($endpoint, $payload);
        } catch (ConnectionException $e) {
            Log::warning('WhatsApp gateway connection failed.', [
                'provider' => $provider,
                'message' => $e->getMessage(),
            ]);

            return [
                'status' => 'failed',
                'provider_message_id' => null,
                'error' => 'Gagal terhubung ke gateway WhatsApp: ' . $e->getMessage(),
            ];
        } catch (Throwable $e) {
            Log::warning('WhatsApp gateway request error.', [
                'provider' => $provider,
                'message' => $e->getMessage(),
            ]);

            return [
                'status' => 'failed',
                'provider_message_id' => null,
                'error' => 'Kesalahan pengiriman WhatsApp: ' . $e->getMessage(),
            ];
        }

        if (!$response->successful()) {
            return [
                'status' => 'failed',
                'provider_message_id' => null,
                'error' => 'Gateway WhatsApp merespons HTTP ' . $response->status() . '.',
            ];
        }

        $body = $response->json();
        $providerMessageId = null;

        if (is_array($body)) {
            $providerMessageId = $body['id']
                ?? $body['message_id']
                ?? $body['sid']
                ?? (data_get($body, 'data.id') ?: null);

            if ($provider === 'fonnte' && array_key_exists('status', $body) && $body['status'] === false) {
                $reason = $body['reason'] ?? data_get($body, 'detail')
                    ?? 'Gateway menolak permintaan.';

                return [
                    'status' => 'failed',
                    'provider_message_id' => is_scalar($providerMessageId) ? (string) $providerMessageId : null,
                    'error' => 'Gateway WhatsApp menolak pesan: ' . (is_scalar($reason) ? (string) $reason : 'unknown'),
                ];
            }
        }

        // Gateway generik dianggap terkirim hanya jika HTTP sukses dan
        // (untuk Fonnte) field status tidak bernilai false.
        return [
            'status' => 'sent',
            'provider_message_id' => is_scalar($providerMessageId) ? (string) $providerMessageId : null,
            'error' => null,
        ];
    }

    protected function config(): array
    {
        return (array) config('services.whatsapp', []);
    }
}
