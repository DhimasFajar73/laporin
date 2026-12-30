<?php

namespace App\Services\Laporan;

use App\Models\LaporanKerusakan;
use App\Models\Mesin;
use App\Support\AuditLogger;

/**
 * Menyamakan kondisi mesin dengan laporan kerusakannya. Semua method dipanggil
 * di dalam transaksi yang mengubah laporan. Kondisi tetap bisa diubah manual
 * oleh Maintenance Support.
 */
class KondisiMesinService
{
    public function saatDisetujui(LaporanKerusakan $laporan): void
    {
        $mesin = $this->kunciMesin($laporan);

        // Mesin yang sudah rusak berat tidak diturunkan oleh laporan ringan.
        if ($mesin && $mesin->kondisi_mesin !== 'rusak_berat') {
            $this->ubah($mesin, $this->kondisiDariUrgensi($laporan->tingkat_urgensi), $laporan);
        }
    }

    public function saatSelesai(LaporanKerusakan $laporan): void
    {
        $mesin = $this->kunciMesin($laporan);

        if (!$mesin) {
            return;
        }

        $masihRusak = LaporanKerusakan::query()
            ->masihBerjalan()
            ->where('status_laporan', '!=', 'menunggu_verifikasi_leader')
            ->where('id_mesin', $mesin->id_mesin)
            ->whereKeyNot($laporan->getKey())
            ->exists();

        if (!$masihRusak) {
            $this->ubah($mesin, 'baik', $laporan);
        }
    }

    /** Kondisi yang sudah diubah manual selama laporan berjalan dibiarkan. */
    public function saatUrgensiBerubah(LaporanKerusakan $laporan, string $urgensiLama): void
    {
        if (in_array(
            $laporan->status_laporan,
            ['menunggu_verifikasi_leader', 'ditolak_leader', 'selesai'],
            true
        )) {
            return;
        }

        $mesin = $this->kunciMesin($laporan);

        if ($mesin && $mesin->kondisi_mesin === $this->kondisiDariUrgensi($urgensiLama)) {
            $this->ubah($mesin, $this->kondisiDariUrgensi($laporan->tingkat_urgensi), $laporan);
        }
    }

    private function kondisiDariUrgensi(?string $urgensi): string
    {
        return in_array($urgensi, ['tinggi', 'kritis'], true) ? 'rusak_berat' : 'rusak_ringan';
    }

    private function kunciMesin(LaporanKerusakan $laporan): ?Mesin
    {
        return Mesin::withTrashed()
            ->whereKey($laporan->id_mesin)
            ->lockForUpdate()
            ->first();
    }

    private function ubah(Mesin $mesin, string $kondisi, LaporanKerusakan $laporan): void
    {
        if ($mesin->kondisi_mesin === $kondisi) {
            return;
        }

        $before = $mesin->toArray();

        $mesin->update(['kondisi_mesin' => $kondisi]);

        AuditLogger::write(
            'Mengubah kondisi mesin mengikuti laporan ' . $laporan->nomor_tiket,
            'mesin',
            $mesin->id_mesin,
            $before,
            $mesin->fresh()->toArray(),
            metadata: ['nomor_tiket' => $laporan->nomor_tiket]
        );
    }
}
