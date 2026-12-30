<?php

namespace App\Http\Controllers;

use App\Models\Gedung;
use App\Models\LaporanKerusakan;
use App\Models\LineProduksi;
use App\Models\Mesin;
use App\Models\Role;
use App\Models\Shift;
use App\Models\User;
use App\Models\VerifikasiLaporan;
use App\Services\DashboardInsightService;
use App\Services\MasaKerjaService;
use App\Support\Formatter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardInsightService $insights) {}

    public function index(Request $request)
    {
        $user = auth()->user();

        // ==========================================
        // DETEKSI LEADER DARI AWAL
        // ==========================================
        $roleName = mb_strtolower(trim((string) ($user->role?->nama_role ?? '')));
        $isLeader = $user->hasProfile('leader_area')
            || $roleName === 'leader area'
            || $user->hasPermission('laporan.verify');

        // ==========================================
        // 1. TANGKAP FILTER TANGGAL
        // ==========================================
        $startDate = $request->input('start_date', now()->subDays(30)->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));

        try {
            $startDate = Carbon::parse($startDate)->format('Y-m-d');
            $endDate = Carbon::parse($endDate)->format('Y-m-d');
        } catch (\Exception $e) {
            $startDate = now()->subDays(30)->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
        }

        if ($startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        // ==========================================
        // 2. DATA MASTER (Statis)
        // ==========================================
        $userStats = null;
        $totalRole = null;
        $totalGedung = null;
        $totalLine = null;
        $totalShift = null;
        $userPerRole = collect();
        $recentUsers = collect();

        // JIKA BUKAN LEADER, TAMPILKAN DATA MASTER GLOBAL
        if (!$isLeader) {
            if ($user->hasPermission('dashboard.user_stats')) {
                app(MasaKerjaService::class)->nonaktifkanYangKeluar();

                $userStats = [
                    'total_user' => User::count(),
                    'user_aktif' => User::where('status_aktif', true)->count(),
                    'user_nonaktif' => User::where('status_aktif', false)->count(),
                ];
            }

            $totalRole = $user->hasPermission('dashboard.role_stats') ? Role::count() : null;
            $totalGedung = $user->hasPermission('dashboard.gedung_stats') ? Gedung::count() : null;
            $totalLine = $user->hasPermission('dashboard.line_stats') ? LineProduksi::count() : null;
            $totalShift = $user->hasPermission('dashboard.shift_stats') ? Shift::count() : null;

            if ($user->hasPermission('dashboard.users_per_role')) {
                $userPerRole = Role::withCount('users')->orderByDesc('users_count')->get();
            }

            if ($user->hasPermission('dashboard.recent_users')) {
                $recentUsers = User::where('created_at', '>=', now()->subDays(7))
                    ->with('role')->latest('created_at')->limit(5)->get();
            }
        }

        // ==========================================
        // 3. DATA MESIN (Difilter jika Leader)
        // ==========================================
        $machineStats = null;
        $machinesAttention = collect();

        if ($user->hasPermission('dashboard.machine_stats')) {
            // Siapkan base query
            $mesinQuery = Mesin::query();
            $attentionQuery = Mesin::with('line.gedung')->whereIn('kondisi_mesin', ['rusak_ringan', 'rusak_berat']);

            // Jika Leader, filter hanya mesin di line penempatan aktifnya
            if ($isLeader) {
                $lineIds = $this->activePlacementLineIds($user, 'leaderLines');
                $mesinQuery->whereIn('id_line_produksi', $lineIds);
                $attentionQuery->whereIn('id_line_produksi', $lineIds);
            }

            $perKondisi = $mesinQuery->toBase()
                ->select('kondisi_mesin', DB::raw('COUNT(*) as total'))
                ->groupBy('kondisi_mesin')
                ->pluck('total', 'kondisi_mesin');

            $rusakRingan = (int) ($perKondisi['rusak_ringan'] ?? 0);
            $rusakBerat = (int) ($perKondisi['rusak_berat'] ?? 0);

            $machineStats = [
                'total_mesin' => (int) $perKondisi->sum(),
                'mesin_baik' => (int) ($perKondisi['baik'] ?? 0),
                'mesin_rusak' => $rusakRingan + $rusakBerat,
                'mesin_rusak_ringan' => $rusakRingan,
                'mesin_rusak_berat' => $rusakBerat,
                'mesin_maintenance' => (int) ($perKondisi['maintenance'] ?? 0),
            ];

            if ($user->hasPermission('dashboard.machines_attention')) {
                $machinesAttention = $attentionQuery
                    ->orderByRaw("CASE kondisi_mesin WHEN 'rusak_berat' THEN 1 WHEN 'rusak_ringan' THEN 2 ELSE 3 END ASC")
                    ->limit(8)->get();
            }
        }

        // ==========================================
        // 4. PERSIAPAN SCOPE LAPORAN
        // ==========================================
        $reportPermissions = [
            'dashboard.report_stats', 'dashboard.recent_reports', 'dashboard.report_trend',
            'dashboard.report_status', 'dashboard.top_machines', 'dashboard.top_lines',
        ];
        
        $wantsReportComponent = $user->hasAnyPermission($reportPermissions) || $isLeader;
        
        $reportBase = $wantsReportComponent ? $this->reportScopeFor($user) : null;
        $hasReportScope = $reportBase instanceof Builder;

        $canReportStats = $hasReportScope && ($user->hasPermission('dashboard.report_stats') || $isLeader);
        $canRecentReports = $hasReportScope && ($user->hasPermission('dashboard.recent_reports') || $isLeader);
        $canReportTrend = $hasReportScope && $user->hasPermission('dashboard.report_trend');
        $canReportStatus = $hasReportScope && $user->hasPermission('dashboard.report_status');
        $canTopMachines = $hasReportScope && $user->hasPermission('dashboard.top_machines');
        $canTopLines = $hasReportScope && $user->hasPermission('dashboard.top_lines');

        $dateFilter = [$startDate . ' 00:00:00', $endDate . ' 23:59:59'];

        // ==========================================
        // 5. DATA LAPORAN BERDASARKAN FILTER TANGGAL
        // ==========================================
        $reportStats = null;
        if ($canReportStats) {
            $reportStats = [
                'total_laporan' => (clone $reportBase)->whereBetween('tanggal_lapor', $dateFilter)->count(),
                'laporan_bulan_ini' => (clone $reportBase)
                    ->whereMonth('tanggal_lapor', now()->month)
                    ->whereYear('tanggal_lapor', now()->year)
                    ->count(),
                'sedang_proses' => (clone $reportBase)->whereIn('status_laporan', [
                    'menunggu_verifikasi_leader', 'disetujui_leader', 'diambil_teknisi',
                    'dalam_pengecekan', 'menunggu_sparepart', 'sedang_diperbaiki',
                    'perbaikan_ulang', 'menunggu_verifikasi_selesai',
                ])->whereBetween('tanggal_lapor', $dateFilter)->count(),
                'selesai' => (clone $reportBase)->where('status_laporan', 'selesai')
                    ->whereBetween('tanggal_lapor', $dateFilter)->count(),
            ];
        }

        $reportSummary = $canReportStats ? $this->insights->reportSummary($reportBase) : null;

        $recentReports = collect();
        if ($canRecentReports) {
            $recentReports = (clone $reportBase)
                ->with(['user', 'mesin', 'line'])
                ->whereBetween('tanggal_lapor', $dateFilter)
                ->latest('tanggal_lapor')->limit(8)->get();
        }

        // ==========================================
        // 6. DATA TREN DINAMIS
        // ==========================================
        $trendLabels = [];
        $trendData = [];
        if ($canReportTrend) {
            $start = Carbon::parse($startDate);
            $end = Carbon::parse($endDate);

            if ($start->diffInDays($end) > 31) {
                $start = $end->copy()->subDays(31);
            }

            $trendRaw = (clone $reportBase)
                ->select(DB::raw('DATE(tanggal_lapor) as tanggal'), DB::raw('COUNT(*) as total'))
                ->whereBetween('tanggal_lapor', $dateFilter)
                ->groupBy('tanggal')
                ->pluck('total', 'tanggal');

            $currentDate = $start->copy();
            while ($currentDate <= $end) {
                $dateKey = $currentDate->format('Y-m-d');
                $trendLabels[] = $currentDate->locale('id')->isoFormat('D MMM');
                $trendData[] = (int) ($trendRaw[$dateKey] ?? 0);
                $currentDate->addDay();
            }
        }

        $statusLabels = [];
        $statusData = [];
        $statusColors = [];
        if ($canReportStatus) {
            $statusCounts = (clone $reportBase)
                ->select('status_laporan', DB::raw('COUNT(*) as total'))
                ->whereBetween('tanggal_lapor', $dateFilter)
                ->groupBy('status_laporan')
                ->pluck('total', 'status_laporan');

            foreach ($statusCounts as $status => $total) {
                $statusLabels[] = config("laporin.report_statuses.{$status}", $status);
                $statusData[] = (int) $total;
                $statusColors[] = Formatter::statusLaporanBadge($status)['hex'];
            }
        }

        $topMachines = collect();
        if ($canTopMachines) {
            $topMachines = (clone $reportBase)
                ->select('id_mesin', DB::raw('COUNT(*) as total'))
                ->with('mesin')
                ->whereBetween('tanggal_lapor', $dateFilter)
                ->groupBy('id_mesin')
                ->orderByDesc('total')->limit(5)->get();
        }

        $topLines = collect();
        if ($canTopLines) {
            $topLines = (clone $reportBase)
                ->select('id_line_produksi', DB::raw('COUNT(*) as total'))
                ->with('line.gedung')
                ->whereBetween('tanggal_lapor', $dateFilter)
                ->groupBy('id_line_produksi')
                ->orderByDesc('total')->limit(5)->get();
        }

        // ==========================================
        // 7. LEADER EXTRAS
        // ==========================================
        $leaderExtras = null;
        if ($isLeader && $hasReportScope) {
            $leaderExtras = $this->getLeaderExtras($user);
        }

        // ==========================================
        // 8. KARTU UTAMA OPERATOR & TEKNISI
        // ==========================================
        $operatorShift = $user->hasPermission('operator.checkin')
            ? $this->insights->operatorShift($user)
            : null;
        $technicianQueue = $user->hasPermission('laporan.queue')
            ? $this->insights->technicianQueue($user)
            : null;
        $scopeLabel = $this->scopeLabel($user);

        return view('dashboard.dynamic', compact(
            'userStats', 'totalRole', 'totalGedung', 'totalLine', 'machineStats', 'totalShift',
            'userPerRole', 'recentUsers', 'machinesAttention', 'reportStats', 'recentReports',
            'trendLabels', 'trendData', 'statusLabels', 'statusData', 'topMachines', 'topLines',
            'canReportStats', 'canRecentReports', 'canReportTrend', 'canReportStatus', 'canTopMachines', 'canTopLines',
            'startDate', 'endDate', 'leaderExtras', 'isLeader',
            'reportSummary', 'statusColors', 'operatorShift', 'technicianQueue', 'scopeLabel'
        ));
    }

    private function getLeaderExtras(User $user): object
    {
        $weeklyActivity = collect();
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $weeklyActivity->push([
                'label' => now()->subDays($i)->locale('id')->isoFormat('ddd D'),
                'date'  => $date,
                'count' => VerifikasiLaporan::where('id_leader', $user->id_user)
                    ->whereDate('created_at', $date)
                    ->count(),
            ]);
        }

        $avgVerifyMinutes = VerifikasiLaporan::query()
            ->where('verifikasi_laporan.id_leader', $user->id_user)
            ->where('jenis_verifikasi', 'verifikasi_awal')
            ->where('verifikasi_laporan.created_at', '>=', now()->startOfWeek())
            ->join(
                'laporan_kerusakan',
                'verifikasi_laporan.id_laporan_kerusakan',
                '=',
                'laporan_kerusakan.id_laporan_kerusakan'
            )
            ->select(DB::raw(
                DB::connection()->getDriverName() === 'sqlite'
                    ? 'AVG((julianday(verifikasi_laporan.created_at) - julianday(laporan_kerusakan.tanggal_lapor)) * 1440) as avg_minutes'
                    : 'AVG(TIMESTAMPDIFF(MINUTE, laporan_kerusakan.tanggal_lapor, verifikasi_laporan.created_at)) as avg_minutes'
            ))
            ->value('avg_minutes');

        return (object) [
            'assignedLines'    => $this->activePlacementLines($user, 'leaderLines'),
            'verification'     => $this->insights->verificationQueue($user),
            'weeklyActivity'   => $weeklyActivity,
            'totalWeek'        => $weeklyActivity->sum('count'),
            'avgVerifyMinutes' => $avgVerifyMinutes,
        ];
    }

    private function activePlacementLines(User $user, string $relation): Collection
    {
        $today = now()->toDateString();

        return $user->{$relation}()
            ->with('line')
            ->where(function ($query) use ($today) {
                $query->whereNull('tanggal_bergabung')
                    ->orWhereDate('tanggal_bergabung', '<=', $today);
            })
            ->where(function ($query) use ($today) {
                $query->whereNull('tanggal_berakhir')
                    ->orWhereDate('tanggal_berakhir', '>=', $today);
            })
            ->get();
    }

    private function activePlacementLineIds(User $user, string $relation): array
    {
        return $this->activePlacementLines($user, $relation)
            ->pluck('id_line_produksi')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /** Keterangan di bawah sapaan: data line mana yang sedang dilihat. */
    private function scopeLabel(User $user): string
    {
        $relation = match (true) {
            $user->hasPermission('dashboard.analytics') => null,
            $user->hasProfile('leader_area'), $user->hasPermission('laporan.verify') => 'leaderLines',
            $user->hasProfile('teknisi'), $user->hasPermission('laporan.queue') => 'teknisiLines',
            $user->hasProfile('operator'), $user->hasPermission('operator.checkin') => 'operatorLines',
            default => null,
        };

        if ($relation === null) {
            return $user->hasPermission('user.read')
                ? 'Kelola data master LaporIN'
                : 'Seluruh line produksi';
        }

        $names = $this->activePlacementLines($user, $relation)
            ->pluck('line.nama_line_produksi')->filter()->unique()->values();

        // Banyak nama line sudah diawali kata "Line"; jangan ditulis dua kali.
        $awalan = preg_match('/^line\b/i', (string) $names->first()) ? '' : 'Line ';

        return match (true) {
            $names->isEmpty() => 'Belum ada penempatan line aktif',
            $names->count() <= 2 => $awalan . $names->implode(' dan '),
            default => $awalan . $names->take(2)->implode(', ') . ' dan ' . ($names->count() - 2) . ' line lain',
        };
    }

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

        if ($user->hasProfile('leader_area') || $roleName === 'leader area' || $user->hasPermission('laporan.verify')) {
            $lineIds = $this->activePlacementLineIds($user, 'leaderLines');
            return LaporanKerusakan::query()->whereIn('id_line_produksi', $lineIds);
        }

        if ($user->hasProfile('teknisi') || $roleName === 'teknisi') {
            $lineIds = $this->activePlacementLineIds($user, 'teknisiLines');
            return LaporanKerusakan::query()->whereIn('id_line_produksi', $lineIds);
        }

        if ($user->hasProfile('operator') || in_array($roleName, ['operator production', 'operator'], true)) {
            return LaporanKerusakan::query()->where('id_user', $user->id_user);
        }

        return null;
    }
}