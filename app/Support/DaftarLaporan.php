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

    /** Filter yang sedang mempersempit daftar. */
    public static function terpakai(array $filter): array
    {
        return array_filter($filter, fn ($f) => $f['nilai'] !== $f['bawaan'] && isset($f['opsi'][$f['nilai']]));
    }

    public static function tersaring(array $filter, ?array $tab = null): bool
    {
        return self::terpakai($filter) !== []
            || request()->filled('search')
            || ($tab !== null && $tab['aktif'] !== $tab['bawaan']);
    }

    /** Tab kondisi mesin dengan jumlah mesin. $jumlah berisi kondisi => jumlah. */
    public static function kondisi(mixed $aktif, Collection $jumlah): array
    {
        $kelompok = collect(config('laporin.machine_conditions', []))
            ->map(fn ($label, $kondisi) => [$label, [$kondisi]])
            ->all();
        $tab = self::tab('kondisi', (string) $aktif, $kelompok, $jumlah);
        $tab['label'] = 'Kondisi mesin';

        foreach ($tab['opsi'] as &$opsi) {
            if ($opsi['nilai'] !== '') {
                $opsi['warna'] = Formatter::kondisiMesinBadge($opsi['nilai'])['hex'];
            }
        }

        return $tab;
    }

    /** Tab periode dalam hari; $pilihan berisi hari => label. Cukup pendek untuk tetap tampil di ponsel. */
    public static function periode(int $aktif, array $pilihan, int $bawaan): array
    {
        return [
            'param' => 'periode',
            'label' => 'Periode',
            'aktif' => (string) $aktif,
            'bawaan' => (string) $bawaan,
            'tetap' => true,
            'opsi' => array_map(fn ($hari, $label) => ['nilai' => $hari, 'label' => $label], array_keys($pilihan), $pilihan),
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
