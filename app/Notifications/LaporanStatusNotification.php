<?php

namespace App\Notifications;

use App\Models\LaporanKerusakan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class LaporanStatusNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Jumlah percobaan maksimal jika gagal.
     */
    public int $tries = 3;

    /**
     * Jeda antar percobaan (detik).
     */
    public array $backoff = [10, 30, 60];

    /**
     * Batas waktu per eksekusi.
     */
    public int $timeout = 30;

    public function __construct(
        public LaporanKerusakan $laporan,
        public string $pesan
    ) {}

    /**
     * Channel notifikasi.
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Data yang disimpan pada tabel notifications.
     */
    public function toArray(object $notifiable): array
    {
        return [
            'laporan_id' => $this->laporan->id_laporan_kerusakan,

            'nomor_tiket' => $this->laporan->nomor_tiket,

            'status' => $this->laporan->status_laporan,

            'pesan' => $this->pesan,

            'url' => route(
                'laporan.show',
                $this->laporan->id_laporan_kerusakan
            ),
        ];
    }
}
