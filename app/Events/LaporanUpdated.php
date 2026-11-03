<?php

namespace App\Events;

use App\Models\LaporanKerusakan;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LaporanUpdated implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public function __construct(public LaporanKerusakan $laporan, public string $aksi = 'updated')
    {
        $this->laporan->loadMissing(['user:id_user,nama_user', 'mesin:id_mesin,kode_mesin,nama_mesin', 'line:id_line_produksi,kode_line,nama_line_produksi']);
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('laporin')];
    }

    public function broadcastAs(): string
    {
        return 'laporan.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'aksi' => $this->aksi,
            'laporan' => [
                'id' => $this->laporan->id_laporan_kerusakan,
                'nomor_tiket' => $this->laporan->nomor_tiket,
                'status' => $this->laporan->status_laporan,
                'status_label' => $this->laporan->statusLabel(),
                'urgensi' => $this->laporan->tingkat_urgensi,
                'user' => $this->laporan->user?->nama_user,
                'mesin' => $this->laporan->mesin?->nama_mesin,
                'line' => $this->laporan->line?->nama_line_produksi,
            ],
        ];
    }
}
