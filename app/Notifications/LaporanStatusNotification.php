<?php

namespace App\Notifications;

use App\Models\LaporanKerusakan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class LaporanStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        public LaporanKerusakan $laporan,
        public string $pesan,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'laporan_id' => $this->laporan->id_laporan_kerusakan,
            'nomor_tiket' => $this->laporan->nomor_tiket,
            'status' => $this->laporan->status_laporan,
            'pesan' => $this->pesan,
            'url' => route('laporan.show', $this->laporan->id_laporan_kerusakan),
        ];
    }
}