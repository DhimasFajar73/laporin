<?php

namespace App\Jobs;

use App\Models\LaporanKerusakan;
use App\Models\NotificationDeliveryLog;
use App\Models\TelegramConnection;
use App\Services\Notifications\TelegramBotService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class SendTelegramNotificationJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 5;

    public array $backoff = [10, 30, 60, 120, 300];

    public int $timeout = 20;

    public function __construct(
        public int $deliveryLogId
    ) {
        $this->onQueue((string) config('telegram.queue', 'default'));
    }

    public function handle(TelegramBotService $telegram): void
    {
        $log = DB::transaction(function () {
            $log = NotificationDeliveryLog::query()
                ->whereKey($this->deliveryLogId)
                ->lockForUpdate()
                ->first();

            if (!$log || $log->channel !== 'telegram') {
                return null;
            }

            if (in_array($log->status, ['sent', 'failed', 'skipped'], true)) {
                return null;
            }

            if ($log->status === 'processing') {
                $staleBefore = now()->subSeconds(max(120, $this->timeout * 2));

                if ($log->updated_at && $log->updated_at->gt($staleBefore)) {
                    return null;
                }
            }

            $log->attempts = (int) $log->attempts + 1;
            $log->status = 'processing';
            $log->last_error = null;
            $log->save();

            return $log;
        });

        if (!$log) {
            return;
        }

        $connection = TelegramConnection::query()
            ->where('id_user', $log->id_user)
            ->where('chat_id', $log->destination)
            ->first();

        if (!$connection || !$telegram->isConfigured()) {
            $log->update([
                'status' => 'skipped',
                'last_error' => !$connection
                    ? 'Akun Telegram sudah diputus sebelum pesan dikirim.'
                    : 'Telegram belum dikonfigurasi.',
            ]);

            return;
        }

        $laporan = $log->id_laporan_kerusakan
            ? LaporanKerusakan::query()->find($log->id_laporan_kerusakan)
            : null;

        $akun = str_starts_with((string) $log->event_key, 'akun:');

        if (!$laporan && !$akun) {
            $log->update([
                'status' => 'failed',
                'last_error' => 'Laporan tidak ditemukan untuk notifikasi Telegram.',
            ]);

            return;
        }

        $formatted = $akun
            ? ['text' => "LaporIN\n" . $log->message, 'url' => route('notifications.index'), 'tombol' => 'Buka Notifikasi']
            : $telegram->formatReportMessage(
                $laporan,
                (string) $log->message,
                $log->event_key
            );

        try {
            $result = $telegram->sendMessage(
                (string) $connection->chat_id,
                $formatted['text'],
                $formatted['url'],
                $formatted['tombol'] ?? 'Lihat Laporan'
            );
        } catch (Throwable $e) {
            $error = 'Kesalahan pengiriman Telegram: '
                . mb_substr($e->getMessage(), 0, 180);

            if ((int) $log->attempts >= $this->tries) {
                $log->update([
                    'status' => 'failed',
                    'last_error' => $error,
                ]);

                return;
            }

            $log->update([
                'status' => 'pending',
                'last_error' => $error,
            ]);

            throw new RuntimeException($error, 0, $e);
        }

        $status = $result['status'] ?? 'failed';

        if ($status === 'sent') {
            $log->update([
                'status' => 'sent',
                'last_error' => null,
                'sent_at' => now(),
            ]);

            return;
        }

        if ($status === 'skipped') {
            $log->update([
                'status' => 'skipped',
                'last_error' => $result['error'] ?? 'Telegram belum dikonfigurasi.',
            ]);

            return;
        }

        if ($status === 'rate_limited') {
            $retryAfter = max(1, min((int) ($result['retry_after'] ?? 5), 3600));
            $error = ($result['error'] ?? 'Telegram membatasi laju pengiriman.')
                . ' Retry setelah ' . $retryAfter . ' detik.';

            if ((int) $log->attempts < $this->tries) {
                $log->update([
                    'status' => 'pending',
                    'last_error' => $error,
                ]);

                $this->release($retryAfter);

                return;
            }

            $log->update([
                'status' => 'failed',
                'last_error' => $error,
            ]);

            return;
        }

        $error = $result['error'] ?? 'Gagal mengirim pesan Telegram.';
        $retryable = (bool) ($result['retryable'] ?? false);

        if (!$retryable || (int) $log->attempts >= $this->tries) {
            $log->update([
                'status' => 'failed',
                'last_error' => $error,
            ]);

            return;
        }

        $log->update([
            'status' => 'pending',
            'last_error' => $error,
        ]);

        throw new RuntimeException($error);
    }

    public function failed(Throwable $e): void
    {
        $log = NotificationDeliveryLog::query()->find($this->deliveryLogId);

        if (!$log || in_array($log->status, ['sent', 'skipped'], true)) {
            return;
        }

        $log->update([
            'status' => 'failed',
            'last_error' => mb_substr($e->getMessage(), 0, 500),
        ]);
    }
}
