<?php

namespace App\Services\Laporan;

use App\Events\LaporanUpdated;
use App\Models\LaporanKerusakan;
use App\Models\User;
use App\Models\VerifikasiLaporan;
use App\Notifications\LaporanStatusNotification;
use App\Support\AuditLogger;
use Illuminate\Support\Facades\DB;

class VerificationService
{
    /**
     * Verifikasi awal oleh Leader.
     */
    public function verifyInitial(LaporanKerusakan $laporan, array $data, User $leader): LaporanKerusakan
    {
        $before = $laporan->toArray();

        $newStatus = $data['hasil_verifikasi'] === 'disetujui'
            ? 'disetujui_leader'
            : 'ditolak_leader';

        DB::transaction(function () use ($laporan, $data, $newStatus, $leader) {
            $laporanTerkunci = LaporanKerusakan::whereKey($laporan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $laporanTerkunci->status_laporan === 'menunggu_verifikasi_leader',
                422,
                'Status laporan telah berubah. Muat ulang halaman.'
            );

            $perubahan = ['status_laporan' => $newStatus];

            if ($data['hasil_verifikasi'] === 'disetujui') {
                $perubahan['tingkat_urgensi'] = $data['tingkat_urgensi'];
            }

            $laporanTerkunci->update($perubahan);

            VerifikasiLaporan::create([
                'id_laporan_kerusakan' => $laporanTerkunci->id_laporan_kerusakan,
                'id_leader' => $leader->id_user,
                'jenis_verifikasi' => 'verifikasi_awal',
                'hasil_verifikasi' => $data['hasil_verifikasi'],
                'catatan_verifikasi' => $data['catatan_verifikasi'] ?? null,
            ]);
        });

        $laporan = $laporan->fresh(['user']);

        $disetujui = $newStatus === 'disetujui_leader';

        AuditLogger::record(
            action: $disetujui ? 'APPROVE' : 'REJECT',
            module: 'VERIFIKASI',
            description: $disetujui
                ? 'Leader menyetujui laporan ' . $laporan->nomor_tiket . '.'
                : 'Leader menolak laporan ' . $laporan->nomor_tiket . '.',
            subjectType: 'laporan_kerusakan',
            subjectId: $laporan->id_laporan_kerusakan,
            old: $before,
            new: $laporan->toArray(),
            metadata: [
                'jenis_verifikasi' => 'verifikasi_awal',
                'hasil_verifikasi' => $data['hasil_verifikasi'],
                'catatan_verifikasi' => $data['catatan_verifikasi'] ?? null,
            ],
            status: 'success',
            actorType: 'user',
            actorId: $leader->id_user,
        );

        $laporan->user?->notify(
            new LaporanStatusNotification(
                $laporan,
                'Laporan ' . $laporan->nomor_tiket . ' ' . $laporan->statusLabel() . '.'
            )
        );

        if ($newStatus === 'disetujui_leader') {
            $this->notifyAllTeknisi($laporan);
        }

        event(new LaporanUpdated($laporan, 'leader_verification'));

        return $laporan;
    }

    /**
     * Verifikasi akhir hasil perbaikan.
     */
    public function verifyFinal(LaporanKerusakan $laporan, array $data, User $leader): LaporanKerusakan
    {
        $before = $laporan->toArray();

        $newStatus = $data['hasil_verifikasi'] === 'disetujui'
            ? 'selesai'
            : 'perbaikan_ulang';

        DB::transaction(function () use ($laporan, $data, $newStatus, $leader) {
            $laporanTerkunci = LaporanKerusakan::whereKey($laporan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $laporanTerkunci->status_laporan === 'menunggu_verifikasi_selesai',
                422,
                'Status laporan telah berubah. Muat ulang halaman.'
            );

            $laporanTerkunci->update(['status_laporan' => $newStatus]);

            VerifikasiLaporan::create([
                'id_laporan_kerusakan' => $laporanTerkunci->id_laporan_kerusakan,
                'id_leader' => $leader->id_user,
                'jenis_verifikasi' => 'verifikasi_akhir',
                'hasil_verifikasi' => $data['hasil_verifikasi'],
                'catatan_verifikasi' => $data['catatan_verifikasi'] ?? null,
            ]);
        });

        $laporan = $laporan->fresh(['user']);

        $disetujui = $newStatus === 'selesai';

        AuditLogger::record(
            action: $disetujui ? 'APPROVE' : 'REJECT',
            module: 'VERIFIKASI',
            description: $disetujui
                ? 'Leader menyetujui hasil perbaikan laporan ' . $laporan->nomor_tiket . '.'
                : 'Leader meminta perbaikan ulang laporan ' . $laporan->nomor_tiket . '.',
            subjectType: 'laporan_kerusakan',
            subjectId: $laporan->id_laporan_kerusakan,
            old: $before,
            new: $laporan->toArray(),
            metadata: [
                'jenis_verifikasi' => 'verifikasi_akhir',
                'hasil_verifikasi' => $data['hasil_verifikasi'],
                'catatan_verifikasi' => $data['catatan_verifikasi'] ?? null,
            ],
            status: 'success',
            actorType: 'user',
            actorId: $leader->id_user,
        );

        $laporan->user?->notify(
            new LaporanStatusNotification(
                $laporan,
                'Laporan ' . $laporan->nomor_tiket . ' ' . $laporan->statusLabel() . '.'
            )
        );

        event(new LaporanUpdated($laporan, 'leader_final_verification'));

        return $laporan;
    }

    protected function notifyAllTeknisi(LaporanKerusakan $laporan): void
    {
        User::whereHas('role', function ($query) {
            $query->where('nama_role', 'Teknisi');
        })
            ->where('status_aktif', true)
            ->get()
            ->each(function ($teknisi) use ($laporan) {
                $teknisi->notify(
                    new LaporanStatusNotification(
                        $laporan,
                        'Ada laporan baru untuk antrean Teknisi: ' . $laporan->nomor_tiket
                    )
                );
            });
    }
}