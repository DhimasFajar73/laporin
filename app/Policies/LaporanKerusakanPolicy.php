<?php

namespace App\Policies;

use App\Models\LaporanKerusakan;
use App\Models\User;

class LaporanKerusakanPolicy
{
    /**
     * Tahap saat tiket sudah menjadi tanggung jawab satu teknisi.
     */
    private const TAHAP_TANGGUNG_JAWAB = [
        'diambil_teknisi',
        'dalam_pengecekan',
        'menunggu_sparepart',
        'sedang_diperbaiki',
        'menunggu_verifikasi_selesai',
        'perbaikan_ulang',
        'selesai',
    ];

    /**
     * Siapa yang boleh membuka detail laporan. Dipakai halaman detail,
     * lampiran, dan tautan notifikasi agar aturannya tidak berbeda-beda.
     */
    public function view(User $user, LaporanKerusakan $laporan): bool
    {
        // Pelapor selalu dapat melihat laporannya sendiri.
        if ((int) $laporan->id_user === (int) $user->id_user) {
            return true;
        }

        // CEO/Supervisor dengan akses analitik global.
        if ($user->hasPermission('dashboard.analytics')) {
            return true;
        }

        // Leader dengan hak verifikasi awal dapat meninjau laporan pada
        // antrean verifikasi awal dari line mana pun, serta laporan yang
        // pernah diverifikasinya berdasarkan riwayat id_leader. Di luar itu,
        // penempatan aktif pada line laporan tetap menjadi syarat.
        if ($user->hasPermission('laporan.verify')) {
            return $laporan->status_laporan === 'menunggu_verifikasi_leader'
                || $laporan->verifikasi()
                    ->where('id_leader', $user->id_user)
                    ->exists()
                || $this->hasActiveLeaderPlacement($user, (int) $laporan->id_line_produksi);
        }

        // Pemegang hak verifikasi akhir yang tercatat sebagai pemilik
        // verifikasi akhir tetap dapat membuka detail laporan.
        if (
            $user->hasPermission('laporan.final_verify')
            && $laporan->isFinalVerificationOwner((int) $user->id_user)
        ) {
            return true;
        }

        // Teknisi: tiket antrean global `disetujui_leader`, atau tiket yang
        // sedang menjadi tanggung jawabnya pada tahap yang relevan.
        if ($user->hasPermission('laporan.queue') || $user->hasPermission('laporan.repair')) {
            return $laporan->status_laporan === 'disetujui_leader'
                || (
                    in_array($laporan->status_laporan, self::TAHAP_TANGGUNG_JAWAB, true)
                    && $laporan->isResponsibleTechnician((int) $user->id_user)
                );
        }

        return false;
    }

    private function hasActiveLeaderPlacement(User $user, int $lineId): bool
    {
        $tanggalHariIni = now()->toDateString();

        return $user->leaderLines()
            ->where('id_line_produksi', $lineId)
            ->where(function ($query) use ($tanggalHariIni) {
                $query->whereNull('tanggal_bergabung')
                    ->orWhereDate('tanggal_bergabung', '<=', $tanggalHariIni);
            })
            ->where(function ($query) use ($tanggalHariIni) {
                $query->whereNull('tanggal_berakhir')
                    ->orWhereDate('tanggal_berakhir', '>=', $tanggalHariIni);
            })
            ->exists();
    }
}
