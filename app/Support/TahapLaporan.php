<?php

namespace App\Support;

use App\Models\LaporanKerusakan;

/**
 * Lima tahap laporan pada halaman detail. Laporan harus sudah memuat
 * verifikasi.leader, riwayatPerbaikan, dan teknisiAktif.
 */
class TahapLaporan
{
    /**
     * @return array{posisi: int, ditolak: bool, tahap: list<array{string, string}>}
     */
    public static function untuk(LaporanKerusakan $laporan): array
    {
        $status = $laporan->status_laporan;
        $ditolak = $status === 'ditolak_leader';
        $posisi = match ($status) {
            'selesai' => 5,
            'selesai_perbaikan', 'menunggu_verifikasi_selesai' => 3,
            'menunggu_verifikasi_leader', 'ditolak_leader' => 1,
            default => 2,
        };

        $verifikator = fn (string $jenis) => $laporan->verifikasi
            ->where('jenis_verifikasi', $jenis)
            ->where('hasil_verifikasi', 'disetujui')
            ->sortByDesc('id_verifikasi')
            ->first()?->leader?->nama_user ?? 'Leader';
        $teknisi = $laporan->teknisiAktif?->nama_user ?? 'Teknisi';
        $durasi = $laporan->durasiPenyelesaian();

        return [
            'posisi' => $posisi,
            'ditolak' => $ditolak,
            'tahap' => [
                ['Dilaporkan', Formatter::tanggal($laporan->tanggal_lapor)],
                ['Verifikasi awal', match (true) {
                    $ditolak => 'Ditolak, menunggu perbaikan Operator',
                    $posisi === 1 => 'Menunggu keputusan Leader',
                    default => 'Disetujui ' . $verifikator('verifikasi_awal'),
                }],
                ['Perbaikan', match (true) {
                    $posisi < 2 => '',
                    $status === 'disetujui_leader' => 'Menunggu diambil Teknisi',
                    $posisi === 2 => $laporan->statusLabel() . ', ' . $teknisi,
                    default => 'Dikerjakan ' . $teknisi,
                }],
                ['Verifikasi akhir', match (true) {
                    $posisi < 3 => '',
                    $posisi === 3 => 'Menunggu keputusan Leader',
                    default => 'Disetujui ' . $verifikator('verifikasi_akhir'),
                }],
                ['Selesai', $durasi !== null ? 'Durasi ' . Formatter::durasi($durasi) : ''],
            ],
        ];
    }
}
