<?php

namespace App\Support;

use Illuminate\Notifications\DatabaseNotification;

/**
 * Judul, ikon, dan label status satu notifikasi, dipakai lonceng dan halaman Notifikasi.
 */
class KabarNotifikasi
{
    /** status laporan => [judul, ikon, nada ubin] */
    private const STATUS = [
        'menunggu_verifikasi_leader' => ['Laporan perlu diverifikasi', 'clipboard-text', 'amber'],
        'disetujui_leader' => ['Laporan disetujui', 'check-circle', 'blue'],
        'ditolak_leader' => ['Laporan ditolak', 'x-circle', 'red'],
        'diambil_teknisi' => ['Laporan diambil teknisi', 'wrench', 'lime'],
        'dalam_pengecekan' => ['Mesin sedang dicek', 'magnifying-glass', 'indigo'],
        'menunggu_sparepart' => ['Perbaikan menunggu sparepart', 'package', 'pink'],
        'sedang_diperbaiki' => ['Mesin sedang diperbaiki', 'wrench', 'violet'],
        'selesai_perbaikan' => ['Perbaikan selesai', 'wrench', 'green'],
        'menunggu_verifikasi_selesai' => ['Perbaikan selesai, perlu dicek', 'seal-check', 'sky'],
        'perbaikan_ulang' => ['Perbaikan diulang', 'arrow-counter-clockwise', 'orange'],
        'selesai' => ['Laporan selesai', 'check-circle', 'green'],
    ];

    /**
     * @return array{judul: string, ikon: string, nada: string, pesan: string, badge: ?array}
     */
    public static function tampilan(DatabaseNotification $notifikasi): array
    {
        $data = $notifikasi->data;
        $status = $data['status'] ?? null;
        $pesan = $data['pesan'] ?? 'Ada kabar baru.';

        [$judul, $ikon, $nada] = match (true) {
            !empty($data['reset_user_id']) => ['Permintaan reset password', 'key', 'violet'],
            !empty($data['akun_ceo']) => ['Akun CEO diubah', 'shield-check', 'orange'],
            // Statusnya tetap tahap laporan, tetapi kabarnya tentang hal lain.
            str_contains($pesan, 'dialihkan'), str_contains($pesan, 'telah berubah') => ['Teknisi diganti', 'user-switch', 'violet'],
            str_contains($pesan, 'tidak bisa melanjutkan') => ['Laporan perlu teknisi baru', 'user-switch', 'orange'],
            str_starts_with($pesan, 'Tingkat urgensi') => ['Urgensi laporan diubah', 'warning', 'orange'],
            default => self::STATUS[$status] ?? ['Kabar laporan', 'bell', 'netral'],
        };

        return [
            'judul' => $judul,
            'ikon' => $ikon,
            'nada' => $nada,
            'pesan' => $pesan,
            'badge' => $status ? Formatter::statusLaporanBadge($status) : null,
        ];
    }
}
