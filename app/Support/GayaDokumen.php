<?php

namespace App\Support;

/** Warna label di dokumen unduhan (Excel dan PDF), sama dengan warnanya di aplikasi. Bentuknya label => [latar, teks]. */
class GayaDokumen
{
    public const NAVY = '0F172A';

    public const LIMAU = 'BEF264';

    private const HIJAU = ['DCFCE7', '166534'];

    private const KUNING = ['FEF3C7', '92400E'];

    private const MERAH = ['FEE2E2', '991B1B'];

    private const ABU = ['E2E8F0', '475569'];

    public static function status(): array
    {
        $hasil = [];

        foreach (config('laporin.report_statuses') as $kunci => $label) {
            preg_match_all('/\[#(\w{6})\]/', Formatter::statusLaporanBadge($kunci)['class'], $warna);
            $hasil[$label] = array_map('strtoupper', $warna[1]);
        }

        return $hasil;
    }

    public static function urgensi(): array
    {
        return self::berlabel('laporin.urgencies', ['kritis' => self::MERAH, 'tinggi' => ['FFEDD5', '9A3412'], 'sedang' => self::KUNING, 'rendah' => self::HIJAU]);
    }

    public static function kondisiMesin(): array
    {
        return self::berlabel('laporin.machine_conditions', ['baik' => self::HIJAU, 'rusak_ringan' => self::KUNING, 'rusak_berat' => self::MERAH, 'maintenance' => ['E0E7FF', '3730A3']]);
    }

    public static function statusUser(): array
    {
        return ['Aktif' => self::HIJAU, 'Nonaktif' => self::ABU];
    }

    /** Batasnya sama dengan LeaderProduksiController::tingkat(). */
    public static function rejectRate(): array
    {
        return ['>=0.0505' => self::MERAH, '>=0.0195' => self::KUNING, '>=0' => self::HIJAU];
    }

    private static function berlabel(string $config, array $warna): array
    {
        $hasil = [];

        foreach (config($config) as $kunci => $label) {
            $hasil[$label] = $warna[$kunci] ?? self::ABU;
        }

        return $hasil;
    }
}
