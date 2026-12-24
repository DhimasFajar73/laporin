<?php

namespace App\Support;

use App\Models\LaporanKerusakan;
use Illuminate\Support\Collection;

/**
 * Susunan tab dan filter untuk halaman daftar laporan
 * (resources/views/components/laporan/daftar.blade.php).
 */
class DaftarLaporan
{
    /** Kelompok status pada tab Riwayat Laporan. */
    public const TAHAP = [
        'menunggu' => ['menunggu_verifikasi_leader', 'disetujui_leader'],
        'proses' => [...LaporanKerusakan::STATUS_DIKERJAKAN, 'selesai_perbaikan', 'menunggu_verifikasi_selesai'],
        'ditolak' => ['ditolak_leader'],
        'selesai' => ['selesai'],
    ];

    /** Kelompok status pada Riwayat Laporan milik Teknisi. */
    public const TAHAP_TEKNISI = [
        'dikerjakan' => LaporanKerusakan::STATUS_DIKERJAKAN,
        'verifikasi' => ['selesai_perbaikan', 'menunggu_verifikasi_selesai'],
        'selesai' => ['selesai'],
    ];

    /**
     * Tab dengan jumlah laporan. $kelompok berisi nilai => [label, daftar status];
     * tab "Semua" ditambahkan di depan.
     */
    public static function tab(string $param, ?string $aktif, array $kelompok, Collection $jumlah): array
    {
        $opsi = [['nilai' => '', 'label' => 'Semua', 'jumlah' => $jumlah->sum()]];

        foreach ($kelompok as $nilai => [$label, $statuses]) {
            $opsi[] = ['nilai' => $nilai, 'label' => $label, 'jumlah' => $jumlah->only($statuses)->sum()];
        }

        return ['param' => $param, 'label' => 'Tahap laporan', 'aktif' => (string) $aktif, 'bawaan' => '', 'opsi' => $opsi];
    }

    /**
     * Satu filter. `opsi` berisi nilai => label, `bawaan` nilai saat filter
     * dianggap tidak dipakai, `warna` nilai => hex untuk titik pada chip.
     */
    public static function filter(
        string $label,
        string $semua,
        iterable $opsi,
        mixed $nilai,
        string $bawaan = '',
        array $warna = []
    ): array {
        return [
            'label' => $label,
            'semua' => $semua,
            'opsi' => collect($opsi)->all(),
            'nilai' => (string) $nilai,
            'bawaan' => $bawaan,
            'warna' => $warna,
        ];
    }

    public static function gedung(iterable $gedungs, mixed $nilai): array
    {
        return self::filter('Gedung', 'Semua gedung', collect($gedungs)->pluck('nama_gedung', 'id_gedung'), $nilai);
    }

    public static function line(iterable $lines, mixed $nilai): array
    {
        return self::filter('Line produksi', 'Semua line', collect($lines)->pluck('nama_line_produksi', 'id_line_produksi'), $nilai);
    }

    public static function status(mixed $nilai, ?array $statuses = null): array
    {
        $opsi = config('laporin.report_statuses', []);

        if ($statuses !== null) {
            $opsi = array_intersect_key($opsi, array_flip($statuses));
        }

        $warna = [];

        foreach (array_keys($opsi) as $status) {
            $warna[$status] = Formatter::statusLaporanBadge($status)['hex'];
        }

        return self::filter('Status', 'Semua status', $opsi, $nilai, '', $warna);
    }

    public static function urgensi(mixed $nilai): array
    {
        $opsi = array_reverse(config('laporin.urgencies', []), true);
        $warna = [];

        foreach (array_keys($opsi) as $urgensi) {
            $warna[$urgensi] = Formatter::urgensiBadge($urgensi)['hex'];
        }

        return self::filter('Urgensi', 'Semua urgensi', $opsi, $nilai, '', $warna);
    }
}
