<?php

namespace App\Services;

use App\Models\LaporanKerusakan;
use App\Models\Mesin;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class DashboardCacheService
{
    /**
     * TTL dalam detik. Default 60 detik — cukup untuk "near real-time"
     * tanpa membebani database.
     */
    protected int $ttl = 60;

    /**
     * Statistik laporan (CEO / Dashboard).
     */
    public function reportStats(): array
    {
        return Cache::remember('dashboard.report_stats', $this->ttl, function () {
            return [
                'total'   => LaporanKerusakan::count(),
                'selesai' => LaporanKerusakan::where('status_laporan', 'selesai')->count(),
                'proses'  => LaporanKerusakan::whereNotIn('status_laporan', ['selesai', 'ditolak_leader'])->count(),
                'ditolak' => LaporanKerusakan::where('status_laporan', 'ditolak_leader')->count(),
            ];
        });
    }

    /**
     * Tren laporan harian dalam N hari terakhir.
     */
    public function reportTrend(int $days = 7): array
    {
        return Cache::remember("dashboard.report_trend.{$days}", $this->ttl, function () use ($days) {
            $data = LaporanKerusakan::selectRaw('DATE(tanggal_lapor) as tanggal, COUNT(*) as total')
                ->where('tanggal_lapor', '>=', now()->subDays($days))
                ->groupBy('tanggal')
                ->orderBy('tanggal')
                ->get();

            return [
                'labels' => $data->pluck('tanggal')
                    ->map(fn ($t) => \Carbon\Carbon::parse($t)->format('d M'))
                    ->toArray(),
                'data' => $data->pluck('total')->toArray(),
            ];
        });
    }

    /**
     * Distribusi laporan per status.
     */
    public function reportStatus(): array
    {
        return Cache::remember('dashboard.report_status', $this->ttl, function () {
            $statuses = config('laporin.report_statuses', []);
            $data = LaporanKerusakan::selectRaw('status_laporan, COUNT(*) as total')
                ->groupBy('status_laporan')
                ->pluck('total', 'status_laporan')
                ->toArray();

            $labels = [];
            $values = [];
            foreach ($statuses as $key => $label) {
                $labels[] = $label;
                $values[] = $data[$key] ?? 0;
            }

            return ['labels' => $labels, 'data' => $values];
        });
    }

    /**
     * Top 5 mesin dengan laporan terbanyak.
     */
    public function topMachines(int $limit = 5): array
    {
        return Cache::remember("dashboard.top_machines.{$limit}", $this->ttl, function () use ($limit) {
            return LaporanKerusakan::selectRaw('id_mesin, COUNT(*) as total')
                ->whereNotNull('id_mesin')
                ->groupBy('id_mesin')
                ->orderByDesc('total')
                ->limit($limit)
                ->with('mesin:id_mesin,nama_mesin,kode_mesin')
                ->get()
                ->map(fn ($item) => [
                    'nama' => $item->mesin?->nama_mesin ?? '-',
                    'kode' => $item->mesin?->kode_mesin ?? '-',
                    'total' => $item->total,
                ])
                ->toArray();
        });
    }

    /**
     * Top 5 line dengan laporan terbanyak.
     */
    public function topLines(int $limit = 5): array
    {
        return Cache::remember("dashboard.top_lines.{$limit}", $this->ttl, function () use ($limit) {
            return LaporanKerusakan::selectRaw('id_line_produksi, COUNT(*) as total')
                ->whereNotNull('id_line_produksi')
                ->groupBy('id_line_produksi')
                ->orderByDesc('total')
                ->limit($limit)
                ->with('line:id_line_produksi,nama_line_produksi,kode_line')
                ->get()
                ->map(fn ($item) => [
                    'nama' => $item->line?->nama_line_produksi ?? '-',
                    'kode' => $item->line?->kode_line ?? '-',
                    'total' => $item->total,
                ])
                ->toArray();
        });
    }

    /**
     * Statistik mesin (kondisi).
     */
    public function machineStats(): array
    {
        return Cache::remember('dashboard.machine_stats', $this->ttl, function () {
            return [
                'total'       => Mesin::count(),
                'baik'        => Mesin::where('kondisi_mesin', 'baik')->count(),
                'rusak'       => Mesin::whereIn('kondisi_mesin', ['rusak_ringan', 'rusak_berat'])->count(),
                'maintenance' => Mesin::where('kondisi_mesin', 'maintenance')->count(),
            ];
        });
    }

    /**
     * Statistik user.
     */
    public function userStats(): array
    {
        return Cache::remember('dashboard.user_stats', $this->ttl, function () {
            return [
                'total'    => User::count(),
                'aktif'    => User::where('status_aktif', true)->count(),
                'nonaktif' => User::where('status_aktif', false)->count(),
            ];
        });
    }

    /**
     * Hapus semua cache dashboard.
     * Dipanggil otomatis oleh Observer ketika laporan berubah.
     */
    public function invalidate(): void
    {
        $keys = [
            'dashboard.report_stats',
            'dashboard.report_trend.7',
            'dashboard.report_trend.30',
            'dashboard.report_status',
            'dashboard.top_machines.5',
            'dashboard.top_lines.5',
            'dashboard.machine_stats',
            'dashboard.user_stats',
        ];

        foreach ($keys as $key) {
            Cache::forget($key);
        }
    }
}