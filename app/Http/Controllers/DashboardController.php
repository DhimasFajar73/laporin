<?php

namespace App\Http\Controllers;

use App\Models\Gedung;
use App\Models\LaporanKerusakan;
use App\Models\LineProduksi;
use App\Models\Mesin;
use App\Models\Role;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Render satu dashboard dinamis. Komponen dipilih menggunakan permission,
     * bukan dengan mencocokkan nama role ke satu file Blade tertentu.
     */
    public function index()
    {
        $user = auth()->user();

        $userStats = null;
        if ($user->hasPermission('dashboard.user_stats')) {
            $userStats = [
                'total_user' => User::count(),
                'user_aktif' => User::where('status_aktif', true)->count(),
                'user_nonaktif' => User::where('status_aktif', false)->count(),
            ];
        }

        $totalRole = $user->hasPermission('dashboard.role_stats')
            ? Role::count()
            : null;

        $totalGedung = $user->hasPermission('dashboard.gedung_stats')
            ? Gedung::count()
            : null;

        $totalLine = $user->hasPermission('dashboard.line_stats')
            ? LineProduksi::count()
            : null;

        $machineStats = null;
        if ($user->hasPermission('dashboard.machine_stats')) {
            $machineStats = [
                'total_mesin' => Mesin::count(),
                'mesin_baik' => Mesin::where('kondisi_mesin', 'baik')->count(),
                'mesin_rusak' => Mesin::whereIn('kondisi_mesin', ['rusak_ringan', 'rusak_berat'])->count(),
                'mesin_maintenance' => Mesin::where('kondisi_mesin', 'maintenance')->count(),
            ];
        }

        $totalShift = $user->hasPermission('dashboard.shift_stats')
            ? Shift::count()
            : null;

        $userPerRole = collect();
        if ($user->hasPermission('dashboard.users_per_role')) {
            $userPerRole = Role::withCount('users')
                ->orderByDesc('users_count')
                ->get();
        }

        $recentUsers = collect();
        if ($user->hasPermission('dashboard.recent_users')) {
            $recentUsers = User::where('created_at', '>=', now()->subDays(7))
                ->with('role')
                ->latest('created_at')
                ->limit(5)
                ->get();
        }

        $machinesAttention = collect();
        if ($user->hasPermission('dashboard.machines_attention')) {
            $machinesAttention = Mesin::with('line.gedung')
                ->whereIn('kondisi_mesin', ['rusak_ringan', 'rusak_berat'])
                ->orderByRaw("FIELD(kondisi_mesin, 'rusak_berat', 'rusak_ringan')")
                ->limit(8)
                ->get();
        }

        // Komponen laporan hanya dihitung jika izin tampil ada dan cakupan data
        // dapat ditentukan secara aman untuk akun tersebut.
        $reportPermissions = [
            'dashboard.report_stats',
            'dashboard.recent_reports',
            'dashboard.report_trend',
            'dashboard.report_status',
            'dashboard.top_machines',
            'dashboard.top_lines',
        ];
        $wantsReportComponent = $user->hasAnyPermission($reportPermissions);
        $reportBase = $wantsReportComponent ? $this->reportScopeFor($user) : null;
        $hasReportScope = $reportBase instanceof Builder;

        $canReportStats = $hasReportScope && $user->hasPermission('dashboard.report_stats');
        $canRecentReports = $hasReportScope && $user->hasPermission('dashboard.recent_reports');
        $canReportTrend = $hasReportScope && $user->hasPermission('dashboard.report_trend');
        $canReportStatus = $hasReportScope && $user->hasPermission('dashboard.report_status');
        $canTopMachines = $hasReportScope && $user->hasPermission('dashboard.top_machines');
        $canTopLines = $hasReportScope && $user->hasPermission('dashboard.top_lines');

        $reportStats = null;
        if ($canReportStats) {
            $reportStats = [
                'total_laporan' => (clone $reportBase)->count(),
                'laporan_bulan_ini' => (clone $reportBase)
                    ->whereMonth('tanggal_lapor', now()->month)
                    ->whereYear('tanggal_lapor', now()->year)
                    ->count(),
                'sedang_proses' => (clone $reportBase)->whereIn('status_laporan', [
                    'menunggu_verifikasi_leader',
                    'disetujui_leader',
                    'diambil_teknisi',
                    'dalam_pengecekan',
                    'menunggu_sparepart',
                    'sedang_diperbaiki',
                    'perbaikan_ulang',
                    'menunggu_verifikasi_selesai',
                ])->count(),
                'selesai' => (clone $reportBase)->where('status_laporan', 'selesai')->count(),
            ];
        }

        $recentReports = collect();
        if ($canRecentReports) {
            $recentReports = (clone $reportBase)
                ->with(['user', 'mesin', 'line'])
                ->latest('tanggal_lapor')
                ->limit(8)
                ->get();
        }

        $trendLabels = [];
        $trendData = [];
        if ($canReportTrend) {
            $trendRaw = (clone $reportBase)
                ->select(DB::raw('DATE(tanggal_lapor) as tanggal'), DB::raw('COUNT(*) as total'))
                ->where('tanggal_lapor', '>=', now()->subDays(6)->startOfDay())
                ->groupBy('tanggal')
                ->pluck('total', 'tanggal');

            for ($i = 6; $i >= 0; $i--) {
                $day = now()->subDays($i);
                $dateKey = $day->format('Y-m-d');
                $trendLabels[] = $day->format('d M');
                $trendData[] = (int) ($trendRaw[$dateKey] ?? 0);
            }
        }

        $statusLabels = [];
        $statusData = [];
        if ($canReportStatus) {
            $statusCounts = (clone $reportBase)
                ->select('status_laporan', DB::raw('COUNT(*) as total'))
                ->groupBy('status_laporan')
                ->pluck('total', 'status_laporan');

            foreach ($statusCounts as $status => $total) {
                $statusLabels[] = config("laporin.report_statuses.{$status}", $status);
                $statusData[] = (int) $total;
            }
        }

        $topMachines = collect();
        if ($canTopMachines) {
            $topMachines = (clone $reportBase)
                ->select('id_mesin', DB::raw('COUNT(*) as total'))
                ->with('mesin')
                ->groupBy('id_mesin')
                ->orderByDesc('total')
                ->limit(5)
                ->get();
        }

        $topLines = collect();
        if ($canTopLines) {
            $topLines = (clone $reportBase)
                ->select('id_line_produksi', DB::raw('COUNT(*) as total'))
                ->with('line.gedung')
                ->groupBy('id_line_produksi')
                ->orderByDesc('total')
                ->limit(5)
                ->get();
        }

        return view('dashboard.dynamic', compact(
            'userStats',
            'totalRole',
            'totalGedung',
            'totalLine',
            'machineStats',
            'totalShift',
            'userPerRole',
            'recentUsers',
            'machinesAttention',
            'reportStats',
            'recentReports',
            'trendLabels',
            'trendData',
            'statusLabels',
            'statusData',
            'topMachines',
            'topLines',
            'canReportStats',
            'canRecentReports',
            'canReportTrend',
            'canReportStatus',
            'canTopMachines',
            'canTopLines'
        ));
    }

    /**
     * Tentukan cakupan laporan berdasarkan grant yang jelas.
     * Global hanya bagi pemilik dashboard.analytics/CEO. Leader dan Teknisi
     * dibatasi ke line tugasnya. Operator dibatasi ke laporan sendiri.
     * Jika scope tidak diketahui, kembalikan null (fail closed).
     */
    private function reportScopeFor(User $user): ?Builder
    {
        $roleName = mb_strtolower(trim((string) ($user->role?->nama_role ?? '')));

        if (
            $user->hasPermission('dashboard.analytics') ||
            $user->hasProfile('ceo') ||
            in_array($roleName, ['ceo/supervisor', 'ceo', 'supervisor'], true)
        ) {
            return LaporanKerusakan::query();
        }

        if ($user->hasProfile('leader_area') || $roleName === 'leader area') {
            $lineIds = $user->leaderLines()
                ->pluck('id_line_produksi')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            return LaporanKerusakan::query()->whereIn('id_line_produksi', $lineIds);
        }

        if ($user->hasProfile('teknisi') || $roleName === 'teknisi') {
            $lineIds = $user->teknisiLines()
                ->pluck('id_line_produksi')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            return LaporanKerusakan::query()->whereIn('id_line_produksi', $lineIds);
        }

        if (
            $user->hasProfile('operator') ||
            in_array($roleName, ['operator production', 'operator'], true)
        ) {
            return LaporanKerusakan::query()->where('id_user', $user->id_user);
        }

        return null;
    }
}
