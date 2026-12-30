<?php

namespace App\Services\Laporan;

use App\Events\LaporanUpdated;
use App\Models\LaporanKerusakan;
use App\Models\User;
use App\Models\VerifikasiLaporan;
use App\Services\Notifications\LaporanNotifier;
use App\Support\AuditLogger;
use Illuminate\Support\Facades\DB;

class VerificationService
{
    public function __construct(
        protected LaporanNotifier $notifier,
        protected KondisiMesinService $kondisiMesin
    ) {}

    /**
     * Verifikasi awal oleh Leader.
     */
    public function verifyInitial(LaporanKerusakan $laporan, array $data, User $leader): LaporanKerusakan
    {
        abort_unless(
            $leader->isActive()
                && $leader->hasPermission('laporan.verify'),
            403,
            'Anda tidak memiliki hak untuk melakukan verifikasi awal.'
        );

        $before = $laporan->toArray();

        $newStatus = $data['hasil_verifikasi'] === 'disetujui'
            ? 'disetujui_leader'
            : 'ditolak_leader';

        $verifikasi = DB::transaction(function () use ($laporan, $data, $newStatus, $leader) {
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

            if ($newStatus === 'disetujui_leader') {
                $this->kondisiMesin->saatDisetujui($laporanTerkunci);
            }

            return VerifikasiLaporan::create([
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

        if ($laporan->user) {
            $this->notifier->notify(
                $laporan->user,
                $laporan,
                'Laporan ' . $laporan->nomor_tiket . ' ' . $laporan->statusLabel() . '.',
                'verifikasi_awal:' . $verifikasi->id_verifikasi
            );
        }

        if ($newStatus === 'disetujui_leader') {
            $this->notifyAllTeknisi($laporan, $verifikasi);
        }

        event(new LaporanUpdated($laporan, 'leader_verification'));

        return $laporan;
    }

    /**
     * Verifikasi akhir hasil perbaikan.
     */
    public function verifyFinal(LaporanKerusakan $laporan, array $data, User $leader): LaporanKerusakan
    {
        abort_unless(
            $leader->isActive()
                && $leader->hasPermission('laporan.verify')
                && $leader->hasPermission('laporan.final_verify'),
            403,
            'Anda tidak memiliki hak untuk melakukan verifikasi akhir.'
        );

        $before = $laporan->toArray();

        $newStatus = $data['hasil_verifikasi'] === 'disetujui'
            ? 'selesai'
            : 'perbaikan_ulang';

        $verifikasi = DB::transaction(function () use ($laporan, $data, $newStatus, $leader) {
            $laporanTerkunci = LaporanKerusakan::whereKey($laporan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $laporanTerkunci->status_laporan === 'menunggu_verifikasi_selesai',
                422,
                'Status laporan telah berubah. Muat ulang halaman.'
            );

            abort_unless(
                $laporanTerkunci->bisaDiverifikasiAkhirOleh($leader),
                403,
                'Verifikasi akhir dilakukan Leader yang menyetujui verifikasi awal. Leader lain di line yang sama dapat menggantikan bila Leader tersebut sudah keluar atau pindah.'
            );

            $laporanTerkunci->update(['status_laporan' => $newStatus]);

            if ($newStatus === 'selesai') {
                $this->kondisiMesin->saatSelesai($laporanTerkunci);
            }

            return VerifikasiLaporan::create([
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

        if ($laporan->user) {
            $this->notifier->notify(
                $laporan->user,
                $laporan,
                'Laporan ' . $laporan->nomor_tiket . ' ' . $laporan->statusLabel() . '.',
                'verifikasi_akhir:' . $verifikasi->id_verifikasi
            );
        }

        // Data lama dapat memiliki id_teknisi_aktif NULL.
        $teknisi = User::find($laporan->responsibleTechnicianId());

        if ($teknisi) {
            $this->notifier->notify(
                $teknisi,
                $laporan,
                $disetujui
                    ? 'Hasil perbaikan laporan ' . $laporan->nomor_tiket . ' telah disetujui Leader. Laporan dinyatakan selesai.'
                    : 'Laporan ' . $laporan->nomor_tiket . ' dikembalikan untuk perbaikan ulang.',
                'verifikasi_akhir:' . $verifikasi->id_verifikasi
            );
        }

        if ($laporan->teknisiBerhenti()) {
            $this->notifier->mintaTeknisiBaru($laporan);
        }

        event(new LaporanUpdated($laporan, 'leader_final_verification'));

        return $laporan;
    }

    protected function notifyAllTeknisi(
        LaporanKerusakan $laporan,
        VerifikasiLaporan $verifikasi
    ): void {
        User::whereHas('role', function ($query) {
            $query->where('nama_role', 'Teknisi');
        })
            ->where('status_aktif', true)
            ->get()
            ->each(function ($teknisi) use ($laporan, $verifikasi) {
                $this->notifier->notify(
                    $teknisi,
                    $laporan,
                    'Ada laporan baru untuk antrean Teknisi: ' . $laporan->nomor_tiket,
                    'antrean_teknisi:' . $verifikasi->id_verifikasi
                );
            });
    }
}