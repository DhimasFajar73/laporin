<?php

namespace App\Events;

use App\Models\LaporanKerusakan;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * ShouldRescue: Reverb yang mati hanya dicatat ke log, tidak menggagalkan
 * aksi laporan yang datanya sudah tersimpan.
 */
class LaporanUpdated implements ShouldBroadcastNow, ShouldRescue
{
    use Dispatchable, SerializesModels;

    public function __construct(public LaporanKerusakan $laporan, public string $aksi = 'updated')
    {
        $this->laporan->loadMissing(['user:id_user,nama_user', 'mesin:id_mesin,kode_mesin,nama_mesin', 'line:id_line_produksi,kode_line,nama_line_produksi']);
    }

    /**
     * Hanya pengguna yang berhak menerima info laporan ini:
     * pelapor, teknisi aktif, Leader/Teknisi dengan penempatan aktif pada line
     * laporan, dan pemegang akses analitik global (CEO/Supervisor).
     */
    public function broadcastOn(): array
    {
        $laporan = $this->laporan;
        $today = now()->toDateString();

        $recipientIds = collect()
            ->push($laporan->id_user)
            ->push($laporan->id_teknisi_aktif)
            ->filter()
            ->map(fn ($id) => (int) $id);

        $placedUsers = User::with('role')
            ->where('status_aktif', true)
            ->where(function ($query) use ($laporan, $today) {
                $query->whereHas('leaderLines', function ($q) use ($laporan, $today) {
                    $q->where('id_line_produksi', $laporan->id_line_produksi)
                        ->where(function ($qq) use ($today) {
                            $qq->whereNull('tanggal_bergabung')
                                ->orWhereDate('tanggal_bergabung', '<=', $today);
                        })
                        ->where(function ($qq) use ($today) {
                            $qq->whereNull('tanggal_berakhir')
                                ->orWhereDate('tanggal_berakhir', '>=', $today);
                        });
                })->orWhereHas('teknisiLines', function ($q) use ($laporan, $today) {
                    $q->where('id_line_produksi', $laporan->id_line_produksi)
                        ->where(function ($qq) use ($today) {
                            $qq->whereNull('tanggal_bergabung')
                                ->orWhereDate('tanggal_bergabung', '<=', $today);
                        })
                        ->where(function ($qq) use ($today) {
                            $qq->whereNull('tanggal_berakhir')
                                ->orWhereDate('tanggal_berakhir', '>=', $today);
                        });
                });
            })
            ->get()
            ->filter(fn (User $user) => $user->hasPermission('laporan.verify')
                || $user->hasPermission('laporan.repair'))
            ->pluck('id_user');

        $analyticsUsers = User::with('role')
            ->where('status_aktif', true)
            ->get()
            ->filter(fn (User $user) => $user->hasPermission('dashboard.analytics'))
            ->pluck('id_user');

        return $recipientIds
            ->merge($placedUsers)
            ->merge($analyticsUsers)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->map(fn (int $id) => new PrivateChannel('laporin.user.' . $id))
            ->all();
    }

    public function broadcastAs(): string
    {
        return 'laporan.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'aksi' => $this->aksi,
            'id_pelaku' => auth()->id(),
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
