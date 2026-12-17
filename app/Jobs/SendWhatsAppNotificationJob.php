<?php

namespace App\Jobs;

use App\Models\WhatsAppNotification;
use App\Services\WhatsApp\WhatsAppService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class SendWhatsAppNotificationJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public array $backoff = [10, 30, 60];

    public int $timeout = 30;

    public function __construct(
        public int $whatsappNotificationId
    ) {
        $this->onQueue((string) config('services.whatsapp.queue', 'default'));
    }

    public function handle(WhatsAppService $service): void
    {
        $processed = DB::transaction(function () use ($service) {
            $log = WhatsAppNotification::query()
                ->whereKey($this->whatsappNotificationId)
                ->lockForUpdate()
                ->first();

            if (!$log) {
                return null;
            }

            // Sudah dikirim / sudah ditangani: jangan kirim ganda.
            if (in_array($log->status, ['sent', 'skipped'], true)) {
                return null;
            }

            // Status processing hanya boleh diambil alih jika worker
            // sebelumnya berhenti (crash/timeout) dan jejaknya sudah basi.
            if ($log->status === 'processing') {
                $staleBefore = now()->subSeconds(
                    max(300, ((int) $this->timeout) * 2)
                );

                if ($log->updated_at && $log->updated_at->gt($staleBefore)) {
                    return null;
                }
            }

            $log->attempts = (int) $log->attempts + 1;
            $log->status = 'processing';
            $log->error = null;
            $log->save();

            return $log;
        });

        if (!$processed) {
            return;
        }

        // Panggilan HTTP dilakukan di luar transaksi database agar lock
        // tidak menahan koneksi saat gateway lambat.
        try {
            $result = $service->send($processed->target, $processed->message);
        } catch (Throwable $e) {
            // Kegagalan WhatsApp tidak boleh menggagalkan alur laporan.
            $result = [
                'status' => 'failed',
                'provider_message_id' => null,
                'error' => $e->getMessage(),
            ];
        }

        $processed->refresh();

        if (!$processed || $processed->status === 'cancelled') {
            return;
        }

        $status = $result['status'] ?? 'failed';

        if ($status === 'sent') {
            $processed->update([
                'status' => 'sent',
                'provider' => $service->provider(),
                'provider_message_id' => $result['provider_message_id'] ?? null,
                'error' => null,
                'sent_at' => now(),
            ]);

            return;
        }

        if ($status === 'skipped') {
            $processed->update([
                'status' => 'skipped',
                'provider' => $service->provider(),
                'error' => $result['error'] ?? 'WhatsApp tidak dikonfigurasi.',
            ]);

            return;
        }

        $processed->update([
            'status' => 'failed',
            'provider' => $service->provider(),
            'provider_message_id' => $result['provider_message_id'] ?? null,
            'error' => $result['error'] ?? 'Gagal mengirim pesan WhatsApp.',
        ]);

        // Lempar ulang agar antrean melakukan retry sesuai backoff.
        // Pemanggil (LaporanNotifier) menangkap error ini pada mode sync
        // sehingga kegagalan WhatsApp tidak menggagalkan alur laporan.
        throw new RuntimeException(
            $result['error'] ?? 'Gagal mengirim pesan WhatsApp.'
        );
    }
}
