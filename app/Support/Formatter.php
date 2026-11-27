<?php

namespace App\Support;

use Illuminate\Support\Carbon;

class Formatter
{
    /**
     * Format durasi dari menit ke "Xj Ym".
     */
    public static function durasi(?int $menit): string
    {
        if ($menit === null || $menit < 0) {
            return '-';
        }

        $jam = intdiv($menit, 60);
        $sisaMenit = $menit % 60;

        if ($jam === 0) {
            return "{$sisaMenit}m";
        }

        return "{$jam}j {$sisaMenit}m";
    }

    /**
     * Format durasi MTTR dari dua Carbon.
     */
    public static function mttr(?Carbon $mulai, ?Carbon $selesai): string
    {
        if (!$mulai || !$selesai) {
            return '-';
        }

        return self::durasi($mulai->diffInMinutes($selesai));
    }

    /**
     * Warna badge untuk kondisi mesin.
     */
    public static function kondisiMesinBadge(?string $kondisi): array
    {
        return match (strtolower($kondisi ?? '')) {
            'baik' => [
                'label' => 'Baik',
                'class' => 'bg-green-50 text-green-700',
                'dot' => 'bg-green-500',
            ],
            'rusak_ringan' => [
                'label' => 'Rusak Ringan',
                'class' => 'bg-amber-50 text-amber-700',
                'dot' => 'bg-amber-500',
            ],
            'rusak_berat' => [
                'label' => 'Rusak Berat',
                'class' => 'bg-red-50 text-red-700',
                'dot' => 'bg-red-500',
            ],
            'maintenance' => [
                'label' => 'Maintenance',
                'class' => 'bg-indigo-50 text-indigo-700',
                'dot' => 'bg-indigo-500',
            ],
            default => [
                'label' => $kondisi ?? '-',
                'class' => 'bg-slate-100 text-slate-700',
                'dot' => 'bg-slate-400',
            ],
        };
    }

    /**
     * Warna badge untuk urgensi.
     */
    public static function urgensiBadge(?string $urgensi): array
    {
        return match (strtolower($urgensi ?? '')) {
            'kritis' => [
                'label' => 'Kritis',
                'class' => 'bg-red-50 text-red-700 border-red-200',
                'dot' => 'bg-red-500',
            ],
            'tinggi' => [
                'label' => 'Tinggi',
                'class' => 'bg-orange-50 text-orange-700 border-orange-200',
                'dot' => 'bg-orange-500',
            ],
            'sedang' => [
                'label' => 'Sedang',
                'class' => 'bg-amber-50 text-amber-700 border-amber-200',
                'dot' => 'bg-amber-500',
            ],
            'rendah' => [
                'label' => 'Rendah',
                'class' => 'bg-green-50 text-green-700 border-green-200',
                'dot' => 'bg-green-500',
            ],
            default => [
                'label' => $urgensi ?? '-',
                'class' => 'bg-slate-100 text-slate-700 border-slate-200',
                'dot' => 'bg-slate-400',
            ],
        };
    }

    /**
     * Warna badge untuk status laporan.
     */
    public static function statusLaporanBadge(?string $status): array
    {
        return match ($status) {
            'selesai' => [
                'class' => 'bg-green-50 text-green-700',
                'dot' => 'bg-green-500',
            ],
            'ditolak_leader' => [
                'class' => 'bg-red-50 text-red-700',
                'dot' => 'bg-red-500',
            ],
            'menunggu_verifikasi_leader',
            'menunggu_verifikasi_selesai' => [
                'class' => 'bg-amber-50 text-amber-700',
                'dot' => 'bg-amber-500',
            ],
            default => [
                'class' => 'bg-slate-100 text-slate-700',
                'dot' => 'bg-slate-400',
            ],
        };
    }
}