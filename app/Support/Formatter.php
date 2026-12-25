<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class Formatter
{
    /** Tanggal dan jam, misalnya "24 Des 2026, 09:10". */
    public static function tanggal(?Carbon $waktu, bool $tahun = true): string
    {
        return $waktu?->copy()->locale('id')->isoFormat($tahun ? 'D MMM YYYY, HH:mm' : 'D MMM, HH:mm') ?? '-';
    }

    /** Tanggal tanpa jam, misalnya "24 Des 2026". */
    public static function hari(?CarbonInterface $waktu): string
    {
        return $waktu?->copy()->locale('id')->isoFormat('D MMM YYYY') ?? '-';
    }

    /** Nama shift dengan awalan "Shift", tanpa mengulang bila sudah ada. */
    public static function shift(?string $nama): string
    {
        $nama = trim((string) $nama);

        return preg_match('/^shift\b/i', $nama) ? $nama : 'Shift ' . ($nama ?: '-');
    }

    /** Sisa waktu dibulatkan ke atas, misalnya "3 jam 12 menit". */
    public static function sisaWaktu(CarbonInterface $sampai): string
    {
        $menit = max(0, (int) ceil(now()->diffInSeconds($sampai) / 60));

        return $menit >= 60
            ? intdiv($menit, 60) . ' jam ' . ($menit % 60) . ' menit'
            : "{$menit} menit";
    }

    /** Angka dengan titik ribuan, misalnya "1.300". */
    public static function angka(int|float $nilai): string
    {
        return number_format($nilai, 0, ',', '.');
    }

    /** Persentase paling banyak dua angka desimal, misalnya "2,5%". */
    public static function persen(float $nilai): string
    {
        return str_replace('.', ',', (string) round($nilai, 2)) . '%';
    }

    /**
     * Kotak kode mesin: awalan kode ("CNC-04" menjadi "CNC") dan warna yang
     * selalu sama untuk mesin pada line yang sama.
     */
    public static function kodeMesin(?string $kode, ?int $idLine): array
    {
        $warna = ['blue', 'indigo', 'amber', 'sky', 'green', 'violet'];

        return [
            'label' => mb_strtoupper(mb_substr(explode('-', $kode ?: '?')[0], 0, 4)),
            'nada' => $warna[(int) $idLine % count($warna)],
        ];
    }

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
                'hex' => '#22c55e',
            ],
            'rusak_ringan' => [
                'label' => 'Rusak Ringan',
                'class' => 'bg-amber-50 text-amber-700',
                'dot' => 'bg-amber-500',
                'hex' => '#f59e0b',
            ],
            'rusak_berat' => [
                'label' => 'Rusak Berat',
                'class' => 'bg-red-50 text-red-700',
                'dot' => 'bg-red-500',
                'hex' => '#ef4444',
            ],
            'maintenance' => [
                'label' => 'Maintenance',
                'class' => 'bg-indigo-50 text-indigo-700',
                'dot' => 'bg-indigo-500',
                'hex' => '#6366f1',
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
                'hex' => '#ef4444',
            ],
            'tinggi' => [
                'label' => 'Tinggi',
                'class' => 'bg-orange-50 text-orange-700 border-orange-200',
                'dot' => 'bg-orange-500',
                'hex' => '#f97316',
            ],
            'sedang' => [
                'label' => 'Sedang',
                'class' => 'bg-amber-50 text-amber-700 border-amber-200',
                'dot' => 'bg-amber-500',
                'hex' => '#f59e0b',
            ],
            'rendah' => [
                'label' => 'Rendah',
                'class' => 'bg-green-50 text-green-700 border-green-200',
                'dot' => 'bg-green-500',
                'hex' => '#22c55e',
            ],
            default => [
                'label' => $urgensi ?? '-',
                'class' => 'bg-slate-100 text-slate-700 border-slate-200',
                'dot' => 'bg-slate-400',
                'hex' => '#94a3b8',
            ],
        };
    }

    /**
     * Warna badge untuk status laporan. Setiap status punya satu warna sendiri;
     * `hex` dipakai grafik supaya sama dengan titik pada badge, `latar` dipakai kartu laporan.
     */
    public static function statusLaporanBadge(?string $status): array
    {
        [$class, $dot, $hex] = match ($status) {
            'menunggu_verifikasi_leader' => ['bg-[#fef3c7] text-[#92400e]', 'bg-[#f59e0b]', '#f59e0b'],
            'disetujui_leader' => ['bg-[#dbeafe] text-[#1e40af]', 'bg-[#3b82f6]', '#3b82f6'],
            'ditolak_leader' => ['bg-[#fee2e2] text-[#991b1b]', 'bg-[#ef4444]', '#ef4444'],
            'diambil_teknisi' => ['bg-[#ecfccb] text-[#3f6212]', 'bg-[#84cc16]', '#84cc16'],
            'dalam_pengecekan' => ['bg-[#e0e7ff] text-[#3730a3]', 'bg-[#6366f1]', '#6366f1'],
            'menunggu_sparepart' => ['bg-[#fce7f3] text-[#9d174d]', 'bg-[#ec4899]', '#ec4899'],
            'sedang_diperbaiki' => ['bg-[#ede9fe] text-[#5b21b6]', 'bg-[#8b5cf6]', '#8b5cf6'],
            'selesai_perbaikan' => ['bg-[#ccfbf1] text-[#115e59]', 'bg-[#14b8a6]', '#14b8a6'],
            'menunggu_verifikasi_selesai' => ['bg-[#e0f2fe] text-[#075985]', 'bg-[#0ea5e9]', '#0ea5e9'],
            'perbaikan_ulang' => ['bg-[#ffedd5] text-[#9a3412]', 'bg-[#f97316]', '#f97316'],
            'selesai' => ['bg-[#d1fae5] text-[#065f46]', 'bg-[#10b981]', '#10b981'],
            default => ['bg-slate-100 text-slate-700', 'bg-slate-400', '#94a3b8'],
        };

        return [
            'label' => config("laporin.report_statuses.{$status}", $status ?? '-'),
            'class' => $class,
            'dot' => $dot,
            'hex' => $hex,
            'latar' => preg_match('/bg-\[(#\w+)\]/', $class, $cocok) ? $cocok[1] : '#f1f5f9',
        ];
    }

    /**
     * Warna badge untuk role pengguna.
     */
    public static function roleBadge(?string $role): array
    {
        [$class, $dot, $hex] = match (mb_strtolower(trim($role ?? ''))) {
            'operator' => ['bg-[#d1fae5] text-[#065f46]', 'bg-[#10b981]', '#10b981'],
            'teknisi' => ['bg-[#dbeafe] text-[#1e40af]', 'bg-[#3b82f6]', '#3b82f6'],
            'leader area' => ['bg-[#fef3c7] text-[#92400e]', 'bg-[#f59e0b]', '#f59e0b'],
            'maintenance support' => ['bg-[#ede9fe] text-[#5b21b6]', 'bg-[#8b5cf6]', '#8b5cf6'],
            'data entry' => ['bg-[#fce7f3] text-[#9d174d]', 'bg-[#ec4899]', '#ec4899'],
            'ceo' => ['bg-[#e2e8f0] text-[#334155]', 'bg-[#64748b]', '#64748b'],
            default => ['bg-[#e0f2fe] text-[#075985]', 'bg-[#0ea5e9]', '#0ea5e9'],
        };

        return ['label' => $role ?? '-', 'class' => $class, 'dot' => $dot, 'hex' => $hex];
    }

    /** Warna badge untuk status akun pengguna. */
    public static function statusUserBadge(bool $aktif): array
    {
        return $aktif
            ? ['label' => 'Aktif', 'class' => 'bg-[#d1fae5] text-[#065f46]', 'dot' => 'bg-[#10b981]', 'hex' => '#10b981']
            : ['label' => 'Nonaktif', 'class' => 'bg-[#e2e8f0] text-[#334155]', 'dot' => 'bg-[#64748b]', 'hex' => '#64748b'];
    }
}
