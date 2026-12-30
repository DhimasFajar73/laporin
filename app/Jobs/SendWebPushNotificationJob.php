<?php

namespace App\Jobs;

use App\Models\LaporanKerusakan;
use App\Models\NotificationDeliveryLog;
use App\Models\WebPushSubscription;
use App\Services\Notifications\WebPushService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class SendWebPushNotificationJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 4;

    public array $backoff = [10, 30, 90, 180];

    public int $timeout = 20;

    public function __construct(
        public int $deliveryLogId
    ) {
        $this->onQueue((string) config('webpush.queue', 'default'));
    }

    public function handle(WebPushService $webPush): void
    {
        $log = DB::transaction(function () {
            $log = NotificationDeliveryLog::query()
                ->whereKey($this->deliveryLogId)
                ->lockForUpdate()
                ->first();

            if (!$log || $log->channel !== 'webpush') {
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

        $subscription = WebPushSubscription::query()
            ->whereKey((int) $log->destination)
            ->where('id_user', $log->id_user)
            ->first();

        if (!$subscription || !$webPush->isConfigured()) {
            $log->update([
                'status' => 'skipped',
                'last_error' => !$subscription
                    ? 'Subscription perangkat sudah dihapus.'
                    : 'Web Push belum dikonfigurasi.',
            ]);

            return;
        }

        $laporan = $log->id_laporan_kerusakan
            ? LaporanKerusakan::query()->find($log->id_laporan_kerusakan)
            : null;

        if (!$laporan) {
            $log->update([
                'status' => 'failed',
                'last_error' => 'Laporan tidak ditemukan untuk notifikasi Web Push.',
            ]);

            return;
        }

        $url = route('notifications.laporan', $laporan->id_laporan_kerusakan);
        $payload = $webPush->buildPayload(
            (string) $log->message,
            $url,
            (string) $log->event_key,
            (string) ($laporan->nomor_tiket ?? '')
        );

        try {
            $result = $webPush->send($subscription, $payload);
        } catch (Throwable $e) {
            $error = 'Kesalahan pengiriman Web Push: '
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
                'last_error' => $result['error'] ?? 'Web Push belum dikonfigurasi.',
            ]);

            return;
        }

        if ($status === 'expired') {
            // Hapus hanya subscription yang benar-benar dikonfirmasi
            // kedaluwarsa oleh push service.
            WebPushSubscription::query()
                ->whereKey($subscription->id)
                ->where('id_user', $log->id_user)
                ->delete();

            $log->update([
                'status' => 'failed',
                'last_error' => ($result['error'] ?? 'Subscription sudah tidak valid.')
                    . ' (HTTP ' . ($result['status_code'] ?? 404) . ')',
            ]);

            return;
        }

        $error = $result['error'] ?? 'Gagal mengirim notifikasi Web Push.';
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
