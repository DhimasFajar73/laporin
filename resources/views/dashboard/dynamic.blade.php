@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')
@section('bare_content', '1')

@section('content')
@php
    $user = auth()->user();
    $leaderExtras = $leaderExtras ?? null;

    $canCreateUser = $user->hasPermission('user.create');
    $canCreateRole = $user->hasPermission('role.create');
    $canCreateGedung = $user->hasPermission('gedung.create');
    $canCreateLine = $user->hasPermission('line.create');
    $canCreateShift = $user->hasPermission('shift.create');
    $canCreateMachine = $user->hasPermission('mesin.create');
    $canReadMachine = $user->hasPermission('mesin.read');
    $canCreateReport = $user->hasPermission('laporan.create');
    $canReadReportHistory = $user->hasPermission('laporan.history');
    $canVerifyReport = $user->hasPermission('laporan.verify');
    $canFinalVerifyReport = $user->hasPermission('laporan.final_verify');
    $canOpenTechnicianQueue = $user->hasPermission('laporan.queue');
    $canOpenCeoReports = $user->hasPermission('dashboard.analytics');
    $canCheckInOperator = $user->hasPermission('operator.checkin');
    $canInputMachineData = $user->hasPermission('operator.machine_data');

    $hasQuickActions = $canCreateUser || $canCreateRole || $canCreateGedung
        || $canCreateLine || $canCreateShift || $canCreateMachine
        || $canCreateReport || $canReadReportHistory || $canVerifyReport
        || $canFinalVerifyReport || $canOpenTechnicianQueue || $canReadMachine
        || $canOpenCeoReports || $canCheckInOperator || $canInputMachineData;

    $reportDetailRoute = null;
    if ($canVerifyReport || $canFinalVerifyReport) {
        $reportDetailRoute = 'leader.laporan.show';
    } elseif ($user->hasAnyPermission(['laporan.queue', 'laporan.repair'])) {
        $reportDetailRoute = 'teknisi.laporan.show';
    } elseif ($canReadReportHistory || $canOpenCeoReports) {
        $reportDetailRoute = 'laporan.show';
    }

    $finalTrendLabels = $trendLabels ?? [];
    $finalTrendData = $trendData ?? [];
    $finalStatusLabels = $statusLabels ?? [];
    $finalStatusData = $statusData ?? [];

    $showReportCharts = $canReportTrend || $canReportStatus;

    $rolePalette = ['#10b981', '#3b82f6', '#f59e0b', '#8b5cf6', '#ec4899', '#64748b', '#0ea5e9'];

    $quickActions = [
        [$canCreateUser,          'master.users.create',    'Tambah User',        'user-plus',             'bg-blue-100',    'text-blue-600'],
        [$canCreateRole,          'master.roles.create',    'Tambah Role',        'shield-plus',           'bg-purple-100',  'text-purple-600'],
        [$canCreateGedung,        'master.gedung.create',   'Tambah Gedung',      'building-2',            'bg-sky-100',     'text-sky-600'],
        [$canCreateLine,          'master.line.create',     'Tambah Line',        'git-branch',            'bg-indigo-100',  'text-indigo-600'],
        [$canCreateShift,         'master.shifts.create',   'Tambah Shift',       'clock',                 'bg-amber-100',   'text-amber-600'],
        [$canCreateMachine,       'mesin.create',           'Tambah Mesin',       'cpu',                   'bg-rose-100',    'text-rose-600'],
        [$canCreateReport,        'laporan.create',         'Buat Laporan Baru',  'file-plus-2',           'bg-emerald-100', 'text-emerald-600'],
        [$canCheckInOperator,     'operator.checkin.index', 'Check In Shift',     'fingerprint',           'bg-teal-100',    'text-teal-600'],
        [$canInputMachineData,    'operator.machine-data.index', 'Data Mesin per Jam', 'clipboard-list',    'bg-cyan-100',    'text-cyan-600'],
        [$canReadReportHistory,   'laporan.index',          'Riwayat Laporan',    'history',               'bg-blue-100',    'text-blue-600'],
        [$canVerifyReport,        'leader.laporan.index',   'Verifikasi Laporan', 'shield-check',          'bg-amber-100',   'text-amber-600'],
        [$canOpenTechnicianQueue, 'teknisi.laporan.index',  'Antrean Teknisi',    'list-checks',           'bg-violet-100',  'text-violet-600'],
        [$canReadMachine,         'mesin.index',            'Daftar Mesin',       'cpu',                   'bg-rose-100',    'text-rose-600'],
        [$canOpenCeoReports,      'ceo.laporan.index',      'Analitik Laporan',   'chart-no-axes-combined','bg-indigo-100',  'text-indigo-600'],
    ];

    $card = 'rounded-3xl border border-slate-200/70 bg-white shadow-sm';
    $chip = 'flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl border border-slate-200 bg-slate-50';
@endphp

<style>
    [data-split]:not(.is-split) { visibility: hidden; }
    .split-word { display: inline-block; overflow: hidden; vertical-align: top; padding-bottom: .12em; margin-bottom: -.12em; }
    .split-inner { display: inline-block; will-change: transform; }
    .glass-chip { backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); }
</style>

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- ============ HERO + FILTER TANGGAL ============ --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-blue-50/60 p-5 sm:p-8 lg:p-10 shadow-sm">
        <div data-parallax="-40" class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 sm:h-72 sm:w-72 rounded-full bg-emerald-200/50 blur-3xl"></div>
        <div data-parallax="30" class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 sm:h-72 sm:w-72 rounded-full bg-blue-200/50 blur-3xl"></div>
        <div data-parallax="-20" class="pointer-events-none absolute top-10 left-10 h-32 w-32 rounded-full bg-purple-200/40 blur-2xl"></div>

        <div class="relative z-10 flex flex-col gap-6 xl:flex-row xl:items-end xl:justify-between">
            <div class="max-w-2xl">
                <div data-reveal class="glass-chip inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 py-1.5 pl-3 pr-1.5 text-xs font-medium text-slate-600">
                    <span class="uppercase tracking-wider">Anda login sebagai</span>
                    <span class="rounded-full bg-slate-900 px-3 py-1 text-xs font-bold text-white">{{ $user->role?->nama_role ?? 'User' }}</span>
                </div>

                <h2 data-split class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    Selamat datang, {{ $user->nama_user }}
                </h2>
                <p data-reveal class="mt-3 text-sm text-slate-500 sm:text-base">
                    Dashboard menampilkan ringkasan sesuai hak akses akun Anda.
                </p>

                {{-- Info line penempatan untuk Leader --}}
                @if($leaderExtras && $leaderExtras->assignedLines->isNotEmpty())
                    <div data-reveal class="mt-4 flex flex-wrap items-center gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Penempatan:</span>
                        @foreach($leaderExtras->assignedLines as $line)
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[11px] font-semibold text-blue-700">
                                <i data-lucide="map-pin" class="h-3 w-3"></i>
                                {{ $line->line?->nama_line_produksi ?? 'Line #' . $line->id_line_produksi }}
                            </span>
                        @endforeach
                    </div>
                @endif
            </div>

            @if($showReportCharts)
                <div data-reveal class="glass-chip w-full rounded-3xl border border-white/80 bg-white/70 p-4 shadow-sm xl:w-auto xl:min-w-[440px]">
                    <form action="{{ route('dashboard') }}" method="GET" class="grid grid-cols-2 gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                        <label class="block">
                            <span class="mb-1 block text-xs font-semibold text-slate-600">Dari</span>
                            <input type="date" name="start_date" value="{{ $startDate ?? now()->subDays(30)->format('Y-m-d') }}"
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm focus:border-slate-900 focus:ring-slate-900">
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-xs font-semibold text-slate-600">Sampai</span>
                            <input type="date" name="end_date" value="{{ $endDate ?? now()->format('Y-m-d') }}"
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm focus:border-slate-900 focus:ring-slate-900">
                        </label>
                        <button type="submit" class="col-span-2 rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 sm:col-span-1">
                            Terapkan
                        </button>
                    </form>

                    <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-200/70 pt-3">
                        <span class="py-1 text-xs font-medium text-slate-500">Pilih cepat:</span>
                        <a href="{{ route('dashboard', ['start_date' => now()->format('Y-m-d'), 'end_date' => now()->format('Y-m-d')]) }}" class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700 transition hover:bg-slate-900 hover:text-white">Hari Ini</a>
                        <a href="{{ route('dashboard', ['start_date' => now()->subDays(6)->format('Y-m-d'), 'end_date' => now()->format('Y-m-d')]) }}" class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700 transition hover:bg-slate-900 hover:text-white">7 Hari Terakhir</a>
                        <a href="{{ route('dashboard', ['start_date' => now()->startOfMonth()->format('Y-m-d'), 'end_date' => now()->endOfMonth()->format('Y-m-d')]) }}" class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700 transition hover:bg-slate-900 hover:text-white">Bulan Ini</a>
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- ============================================ --}}
    {{-- ALERT PRIORITAS (khusus Leader)                --}}
    {{-- ============================================ --}}
    @if($leaderExtras && $leaderExtras->priorityAlerts->isNotEmpty())
        <section data-reveal class="overflow-hidden rounded-3xl border-2 border-red-300 bg-gradient-to-r from-red-50 to-orange-50 shadow-sm">
            <div class="flex items-center gap-3 border-b border-red-200 bg-red-100/60 px-4 py-3 sm:px-6">
                <span class="relative flex h-9 w-9 items-center justify-center rounded-full bg-red-600">
                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-red-400 opacity-75"></span>
                    <i data-lucide="alert-triangle" class="relative h-4 w-4 text-white"></i>
                </span>
                <div class="flex-1">
                    <h3 class="text-sm font-bold text-red-900">
                        {{ $leaderExtras->priorityAlerts->count() }} Tiket Prioritas Menunggu Anda
                    </h3>
                    <p class="text-xs text-red-700 mt-0.5">Kritis / Tinggi — perlu segera diverifikasi.</p>
                </div>
                @if(Route::has('leader.laporan.index'))
                    <a href="{{ route('leader.laporan.index', ['sort' => 'urgency']) }}"
                       class="hidden sm:inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-red-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-red-700">
                        <span>Lihat Semua</span>
                        <i data-lucide="arrow-right" class="h-3 w-3"></i>
                    </a>
                @endif
            </div>
            <div class="divide-y divide-red-100">
                @foreach($leaderExtras->priorityAlerts as $alert)
                    @php
                        $isKritis = str_contains(strtolower($alert->tingkat_urgensi ?? ''), 'kritis');
                    @endphp
                    <a href="{{ Route::has('leader.laporan.show') ? route('leader.laporan.show', ['laporan' => $alert, 'from' => 'index']) : '#' }}"
                       class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-4 px-4 py-3 transition hover:bg-red-50/70 sm:px-6">
                        <span class="inline-flex w-fit items-center gap-1 rounded-md {{ $isKritis ? 'bg-red-600' : 'bg-orange-500' }} px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">
                            <i data-lucide="{{ $isKritis ? 'flame' : 'arrow-up' }}" class="h-2.5 w-2.5"></i>
                            {{ $isKritis ? 'Kritis' : 'Tinggi' }}
                        </span>
                        <span class="font-mono text-sm font-bold text-slate-900">{{ $alert->nomor_tiket }}</span>
                        <span class="text-xs text-slate-600 flex-1">
                            {{ $alert->mesin?->nama_mesin ?? '-' }} · {{ $alert->line?->nama_line_produksi ?? '-' }} · oleh {{ $alert->user?->nama_user ?? '-' }}
                        </span>
                        <span class="text-[10px] text-slate-400">{{ $alert->updated_at?->diffForHumans() }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ============ KONDISI MESIN (Lokal untuk Leader) ============ --}}
    @if($user->hasPermission('dashboard.machine_stats') && $machineStats)
        @php
            $totalM = $machineStats['total_mesin'] ?: 1;
            $pBaik = round(($machineStats['mesin_baik'] / $totalM) * 100);
            $pRusak = round(($machineStats['mesin_rusak'] / $totalM) * 100);
            $pMaint = round(($machineStats['mesin_maintenance'] / $totalM) * 100);
        @endphp
        <div class="grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-3 lg:gap-6">
            <div data-reveal class="relative overflow-hidden rounded-3xl bg-slate-900 p-5 text-white shadow-lg shadow-slate-900/10 sm:p-6">
                <div class="absolute -right-4 -bottom-4 opacity-10"><i data-lucide="cpu" class="h-32 w-32"></i></div>
                <p class="mb-1 text-xs font-medium text-slate-300">Total Mesin (Area Anda)</p>
                <p data-count="{{ $machineStats['total_mesin'] }}" class="text-4xl font-extrabold sm:text-5xl">{{ $machineStats['total_mesin'] }}</p>
                <p class="mt-3 text-xs text-slate-400">Tersebar di Line penempatan Anda</p>
            </div>

            <div data-reveal class="{{ $card }} p-5 sm:p-6">
                <div class="mb-2 flex items-start justify-between">
                    <div>
                        <p class="mb-1 text-xs font-medium text-slate-500">Kondisi Baik</p>
                        <p class="text-2xl font-bold text-slate-900 sm:text-3xl"><span data-count="{{ $machineStats['mesin_baik'] }}">{{ $machineStats['mesin_baik'] }}</span> <span class="text-sm font-normal text-slate-400">/ {{ $machineStats['total_mesin'] }}</span></p>
                    </div>
                    <span class="rounded-xl bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-700">{{ $pBaik }}%</span>
                </div>
                <div class="mt-4 h-2.5 overflow-hidden rounded-full bg-slate-100">
                    <div data-bar class="h-full rounded-full bg-emerald-500" style="width: {{ $pBaik }}%"></div>
                </div>
            </div>

            <div data-reveal class="{{ $card }} p-5 sm:p-6">
                <div class="mb-2 flex items-start justify-between">
                    <div>
                        <p class="mb-1 text-xs font-medium text-slate-500">Butuh Perhatian</p>
                        <p class="text-2xl font-bold text-slate-900 sm:text-3xl"><span data-count="{{ $machineStats['mesin_rusak'] + $machineStats['mesin_maintenance'] }}">{{ $machineStats['mesin_rusak'] + $machineStats['mesin_maintenance'] }}</span> <span class="text-sm font-normal text-slate-400">/ {{ $machineStats['total_mesin'] }}</span></p>
                    </div>
                    <span class="rounded-xl bg-red-100 px-2.5 py-1 text-xs font-bold text-red-700">{{ $pRusak + $pMaint }}%</span>
                </div>
                <div class="mt-4 flex h-2.5 gap-0.5 overflow-hidden rounded-full bg-slate-100">
                    <div data-bar class="h-full bg-red-500" style="width: {{ $pRusak }}%" title="Rusak"></div>
                    <div data-bar class="h-full bg-amber-500" style="width: {{ $pMaint }}%" title="Maintenance"></div>
                </div>
                <div class="mt-2 flex gap-3 text-[10px] text-slate-500">
                    <div class="flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-red-500"></span> Rusak ({{ $machineStats['mesin_rusak'] }})</div>
                    <div class="flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-amber-500"></span> Maint ({{ $machineStats['mesin_maintenance'] }})</div>
                </div>
            </div>
        </div>
    @endif

    {{-- ============ LINE & SHIFT (Hanya Non-Leader) ============ --}}
    @if(!$isLeader && ($user->hasPermission('dashboard.line_stats') || $user->hasPermission('dashboard.shift_stats')))
        <div class="grid grid-cols-1 gap-4 sm:gap-5 md:grid-cols-2 lg:gap-6">
            @if($user->hasPermission('dashboard.line_stats'))
                <div data-reveal class="group {{ $card }} flex items-center justify-between p-5 transition duration-300 hover:-translate-y-1 hover:shadow-lg sm:p-6">
                    <div>
                        <p class="mb-1 text-xs font-medium text-slate-500">Total Line Produksi</p>
                        <p data-count="{{ $totalLine }}" class="text-3xl font-bold text-slate-900">{{ $totalLine }}</p>
                    </div>
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-100 transition group-hover:scale-110"><i data-lucide="git-branch" class="h-6 w-6 text-indigo-600"></i></div>
                </div>
            @endif

            @if($user->hasPermission('dashboard.shift_stats'))
                <div data-reveal class="group {{ $card }} flex items-center justify-between p-5 transition duration-300 hover:-translate-y-1 hover:shadow-lg sm:p-6">
                    <div>
                        <p class="mb-1 text-xs font-medium text-slate-500">Total Shift Kerja</p>
                        <p data-count="{{ $totalShift }}" class="text-3xl font-bold text-slate-900">{{ $totalShift }}</p>
                    </div>
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-100 transition group-hover:scale-110"><i data-lucide="clock" class="h-6 w-6 text-amber-600"></i></div>
                </div>
            @endif
        </div>
    @endif

    {{-- ============ STATISTIK LAPORAN ============ --}}
    @if($canReportStats && $reportStats)
        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4 lg:gap-6">
            @foreach([
                ['label' => 'Total Laporan', 'value' => $reportStats['total_laporan'], 'icon' => 'file-text', 'bg' => 'bg-blue-100', 'iconColor' => 'text-blue-600'],
                ['label' => 'Bulan Ini', 'value' => $reportStats['laporan_bulan_ini'], 'icon' => 'calendar', 'bg' => 'bg-indigo-100', 'iconColor' => 'text-indigo-600'],
                ['label' => 'Sedang Proses', 'value' => $reportStats['sedang_proses'], 'icon' => 'activity', 'bg' => 'bg-purple-100', 'iconColor' => 'text-purple-600'],
                ['label' => 'Selesai', 'value' => $reportStats['selesai'], 'icon' => 'check-circle-2', 'bg' => 'bg-emerald-100', 'iconColor' => 'text-emerald-600'],
            ] as $stat)
                <div data-reveal class="group {{ $card }} p-4 transition duration-300 hover:-translate-y-1 hover:shadow-lg sm:p-5">
                    <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-2xl {{ $stat['bg'] }} transition group-hover:scale-110"><i data-lucide="{{ $stat['icon'] }}" class="h-5 w-5 {{ $stat['iconColor'] }}"></i></div>
                    <p class="mb-1 text-xs font-medium text-slate-500">{{ $stat['label'] }}</p>
                    <p data-count="{{ $stat['value'] }}" class="text-2xl font-bold text-slate-900 sm:text-3xl">{{ $stat['value'] }}</p>
                </div>
            @endforeach
        </div>
    @endif

    {{-- ============================================ --}}
    {{-- PERFORMANCE STRIP (khusus Leader)              --}}
    {{-- ============================================ --}}
    @if($leaderExtras)
        <section data-reveal class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
            <div class="rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white to-indigo-50/40 p-4 shadow-sm sm:p-5">
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-indigo-700">
                    <i data-lucide="activity" class="h-3.5 w-3.5"></i>
                    Verifikasi Minggu Ini
                </div>
                <p class="mt-2 text-3xl font-extrabold text-slate-900">{{ $leaderExtras->totalWeek }}</p>
                <p class="text-[11px] text-slate-500 mt-1">Laporan berhasil Anda proses</p>
            </div>

            <div class="rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white to-emerald-50/40 p-4 shadow-sm sm:p-5">
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-emerald-700">
                    <i data-lucide="timer" class="h-3.5 w-3.5"></i>
                    Rata-rata Verifikasi
                </div>
                <p class="mt-2 text-3xl font-extrabold text-slate-900">
                    @if($leaderExtras->avgVerifyMinutes)
                        @if($leaderExtras->avgVerifyMinutes >= 60)
                            {{ round($leaderExtras->avgVerifyMinutes / 60, 1) }} <span class="text-base font-semibold text-slate-500">jam</span>
                        @else
                            {{ round($leaderExtras->avgVerifyMinutes) }} <span class="text-base font-semibold text-slate-500">menit</span>
                        @endif
                    @else
                        —
                    @endif
                </p>
                <p class="text-[11px] text-slate-500 mt-1">Dari lapor → verifikasi awal</p>
            </div>

            <div class="rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white to-blue-50/40 p-4 shadow-sm sm:p-5">
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-blue-700">
                    <i data-lucide="map-pin" class="h-3.5 w-3.5"></i>
                    Line Penempatan
                </div>
                <p class="mt-2 text-3xl font-extrabold text-slate-900">{{ $leaderExtras->assignedLines->count() }}</p>
                <p class="text-[11px] text-slate-500 mt-1 truncate">
                    @if($leaderExtras->assignedLines->isNotEmpty())
                        {{ $leaderExtras->assignedLines->pluck('line.nama_line_produksi')->filter()->implode(', ') }}
                    @else
                        Belum ada penempatan aktif
                    @endif
                </p>
            </div>
        </section>
    @endif

    {{-- ============ PROPORSI (DOUGHNUT) ============ --}}
    @if((!$isLeader && $user->hasPermission('dashboard.user_stats')) || ($user->hasPermission('dashboard.machine_stats') && $machineStats))
        <div class="grid grid-cols-1 gap-4 sm:gap-5 md:grid-cols-2 lg:gap-6">
            {{-- Sembunyikan User Stats untuk Leader --}}
            @if(!$isLeader && $user->hasPermission('dashboard.user_stats'))
                <section data-reveal class="{{ $card }} p-4 sm:p-6">
                    <div class="mb-4 flex items-start justify-between gap-3">
                        <div>
                            <h3 data-split class="text-lg font-bold text-slate-900 sm:text-xl">Proporsi Status Pengguna</h3>
                            <p class="mt-1 text-xs text-slate-500">Total: {{ $userStats['total_user'] ?? 0 }} User</p>
                        </div>
                        <span class="{{ $chip }}"><i data-lucide="users" class="h-5 w-5 text-emerald-600"></i></span>
                    </div>
                    <div class="relative mx-auto" style="height: 260px; width: 100%; max-width: 320px;">
                        <canvas id="userPieChart"></canvas>
                        <div class="pointer-events-none absolute inset-x-0 top-[38%] text-center">
                            <p class="text-2xl font-extrabold text-slate-900">{{ $userStats['total_user'] ?? 0 }}</p>
                            <p class="text-[10px] font-medium uppercase tracking-wide text-slate-500">Total User</p>
                        </div>
                    </div>
                </section>
            @endif

            @if($user->hasPermission('dashboard.machine_stats') && $machineStats)
                <section data-reveal class="{{ $card }} p-4 sm:p-6 {{ $isLeader ? 'md:col-span-2 lg:col-span-1' : '' }}">
                    <div class="mb-4 flex items-start justify-between gap-3">
                        <div>
                            <h3 data-split class="text-lg font-bold text-slate-900 sm:text-xl">Proporsi Kondisi Mesin</h3>
                            <p class="mt-1 text-xs text-slate-500">Total: {{ $machineStats['total_mesin'] }} Mesin</p>
                        </div>
                        <span class="{{ $chip }}"><i data-lucide="cpu" class="h-5 w-5 text-rose-600"></i></span>
                    </div>
                    <div class="relative mx-auto" style="height: 260px; width: 100%; max-width: 320px;">
                        <canvas id="machinePieChart"></canvas>
                        <div class="pointer-events-none absolute inset-x-0 top-[38%] text-center">
                            <p class="text-2xl font-extrabold text-slate-900">{{ $machineStats['total_mesin'] }}</p>
                            <p class="text-[10px] font-medium uppercase tracking-wide text-slate-500">Total Mesin</p>
                        </div>
                    </div>
                </section>
            @endif
        </div>
    @endif

    {{-- ============ TREN & STATUS LAPORAN ============ --}}
    @if($showReportCharts)
        <div class="grid grid-cols-1 gap-4 sm:gap-5 xl:grid-cols-2 lg:gap-6">
            <section data-reveal class="{{ $card }} p-4 sm:p-6">
                <div class="mb-4 flex items-start justify-between gap-3 sm:mb-6">
                    <div>
                        <h3 data-split class="text-lg font-bold text-slate-900 sm:text-xl">Tren Laporan</h3>
                        <p class="mt-1 text-xs text-slate-500 sm:text-sm">Berdasarkan rentang tanggal yang dipilih</p>
                    </div>
                    <span class="{{ $chip }}"><i data-lucide="trending-up" class="h-5 w-5 text-blue-600"></i></span>
                </div>
                <div style="position: relative; height: 300px; width: 100%;">
                    <canvas id="dashboardTrendChart"></canvas>
                </div>
            </section>

            <section data-reveal class="{{ $card }} p-4 sm:p-6">
                <div class="mb-4 flex items-start justify-between gap-3 sm:mb-6">
                    <div>
                        <h3 data-split class="text-lg font-bold text-slate-900 sm:text-xl">Laporan per Status</h3>
                        <p class="mt-1 text-xs text-slate-500 sm:text-sm">Distribusi status laporan</p>
                    </div>
                    <span class="{{ $chip }}"><i data-lucide="bar-chart-3" class="h-5 w-5 text-indigo-600"></i></span>
                </div>
                <div style="position: relative; height: 300px; width: 100%;">
                    <canvas id="dashboardStatusChart"></canvas>
                </div>
            </section>
        </div>
    @endif

    {{-- ============================================ --}}
    {{-- AKTIVITAS VERIFIKASI 7 HARI (khusus Leader)    --}}
    {{-- ============================================ --}}
    @if($leaderExtras)
        <section data-reveal class="{{ $card }} p-4 sm:p-6">
            <div class="mb-4 flex items-start justify-between gap-3 sm:mb-6">
                <div>
                    <h3 data-split class="text-lg font-bold text-slate-900 sm:text-xl">Aktivitas Verifikasi 7 Hari Terakhir</h3>
                    <p class="mt-1 text-xs text-slate-500 sm:text-sm">Jumlah verifikasi yang Anda lakukan per hari.</p>
                </div>
                <span class="{{ $chip }}"><i data-lucide="trending-up" class="h-5 w-5 text-emerald-600"></i></span>
            </div>
            <div style="position: relative; height: 260px; width: 100%;">
                <canvas id="leaderActivityChart"></canvas>
            </div>
        </section>
    @endif

    {{-- ============ AKSI CEPAT ============ --}}
    @if($hasQuickActions)
        <section data-reveal class="{{ $card }} p-4 sm:p-6">
            <div class="mb-4 flex items-center gap-3 sm:mb-6">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-slate-900"><i data-lucide="zap" class="h-5 w-5 text-white"></i></span>
                <div>
                    <h3 data-split class="text-lg font-bold text-slate-900 sm:text-xl">Aksi Cepat</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Tautan hanya ditampilkan jika izin tindakan tersedia.</p>
                </div>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach($quickActions as [$allowed, $routeName, $label, $icon, $bg, $color])
                    @if($allowed)
                        <a href="{{ route($routeName) }}" class="group flex items-center gap-3 rounded-2xl border border-slate-200 p-3 transition duration-300 hover:-translate-y-0.5 hover:border-slate-900 hover:bg-slate-900">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $bg }}"><i data-lucide="{{ $icon }}" class="h-5 w-5 {{ $color }}"></i></span>
                            <span class="flex-1 text-sm font-semibold text-slate-800 transition group-hover:text-white">{{ $label }}</span>
                            <i data-lucide="arrow-up-right" class="h-4 w-4 text-slate-300 transition group-hover:text-white"></i>
                        </a>
                    @endif
                @endforeach
            </div>
        </section>
    @endif

    {{-- ============ USER PER ROLE + USER BARU (Hanya Non-Leader) ============ --}}
    @if(!$isLeader && ($user->hasPermission('dashboard.users_per_role') || $user->hasPermission('dashboard.recent_users')))
        <div class="grid grid-cols-1 gap-4 sm:gap-5 lg:gap-6 {{ ($user->hasPermission('dashboard.users_per_role') && $user->hasPermission('dashboard.recent_users')) ? 'xl:grid-cols-3' : '' }}">

            @if($user->hasPermission('dashboard.users_per_role'))
                @php $userTotal = $userPerRole->sum('users_count') ?: 1; @endphp
                <section data-reveal class="{{ $card }} p-4 sm:p-6 {{ $user->hasPermission('dashboard.recent_users') ? 'xl:col-span-2' : '' }}">
                    <div class="mb-4 flex items-start justify-between gap-3 sm:mb-6">
                        <div>
                            <h3 data-split class="text-lg font-bold text-slate-900 sm:text-xl">User per Role</h3>
                            <p class="mt-1 text-xs text-slate-500 sm:text-sm">Distribusi pengguna untuk setiap role</p>
                        </div>
                        <span class="{{ $chip }}"><i data-lucide="pie-chart" class="h-5 w-5 text-purple-600"></i></span>
                    </div>

                    <div class="grid grid-cols-1 items-center gap-6 md:grid-cols-2">
                        <div class="space-y-4">
                            @forelse($userPerRole as $role)
                                @php $percent = round(($role->users_count / $userTotal) * 100); @endphp
                                <div>
                                    <div class="mb-1.5 flex items-center justify-between gap-2">
                                        <span class="flex min-w-0 items-center gap-2 text-sm font-medium text-slate-700">
                                            <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background: {{ $rolePalette[$loop->index % count($rolePalette)] }}"></span>
                                            <span class="truncate">{{ $role->nama_role }}</span>
                                        </span>
                                        <span class="shrink-0 text-xs text-slate-500"><strong class="text-slate-900">{{ $role->users_count }}</strong> user · {{ $percent }}%</span>
                                    </div>
                                    <div class="h-2.5 overflow-hidden rounded-full bg-slate-100">
                                        <div data-bar class="h-full rounded-full" style="width: {{ $percent }}%; background: {{ $rolePalette[$loop->index % count($rolePalette)] }}"></div>
                                    </div>
                                </div>
                            @empty
                                <p class="py-4 text-center text-sm text-slate-400">Belum ada role.</p>
                            @endforelse
                        </div>

                        <div class="relative mx-auto w-full max-w-[300px]" style="height: 260px;">
                            <canvas id="roleChart"></canvas>
                            <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
                                <span class="text-3xl font-extrabold text-slate-900">{{ $userPerRole->sum('users_count') }}</span>
                                <span class="mt-0.5 text-[10px] font-medium uppercase tracking-wide text-slate-500">Total</span>
                            </div>
                        </div>
                    </div>
                </section>
            @endif

            @if($user->hasPermission('dashboard.recent_users'))
                <section data-reveal class="{{ $card }} p-4 sm:p-6">
                    <div class="mb-3 flex items-start justify-between gap-3">
                        <div>
                            <h3 data-split class="text-lg font-bold text-slate-900 sm:text-xl">User Baru</h3>
                            <p class="mt-1 text-xs text-slate-500">5 pengguna terbaru dalam 7 hari terakhir</p>
                        </div>
                        <span class="{{ $chip }}"><i data-lucide="user-plus" class="h-5 w-5 text-emerald-600"></i></span>
                    </div>

                    @forelse($recentUsers as $recentUser)
                        <div class="flex items-center gap-3 py-3 {{ !$loop->last ? 'border-b border-slate-100' : '' }}">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900 text-sm font-semibold text-white">{{ strtoupper(substr($recentUser->nama_user, 0, 1)) }}</div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ $recentUser->nama_user }}</p>
                                <p class="truncate text-xs text-slate-500">{{ $recentUser->nik }} · {{ $recentUser->role?->nama_role ?? '-' }}</p>
                            </div>
                            <div class="shrink-0 whitespace-nowrap rounded-full bg-slate-100 px-2 py-1 text-[10px] text-slate-500">{{ $recentUser->created_at?->diffForHumans() }}</div>
                        </div>
                    @empty
                        <p class="py-6 text-center text-sm text-slate-400">Belum ada user baru dalam 7 hari terakhir.</p>
                    @endforelse
                </section>
            @endif
        </div>
    @endif

    {{-- ============ TOP 5 MESIN / LINE ============ --}}
    @if($canTopMachines || $canTopLines)
        <div class="grid grid-cols-1 gap-4 sm:gap-5 xl:grid-cols-2 lg:gap-6">
            @if($canTopMachines)
                <section data-reveal class="{{ $card }} p-4 sm:p-6">
                    <div class="mb-4 flex items-start justify-between gap-3 sm:mb-6">
                        <h3 data-split class="text-lg font-bold text-slate-900 sm:text-xl">Top 5 Mesin dengan Laporan Terbanyak</h3>
                        <span class="{{ $chip }}"><i data-lucide="cpu" class="h-5 w-5 text-rose-600"></i></span>
                    </div>
                    <div style="position: relative; height: 260px; width: 100%;">
                        <canvas id="topMachinesChart"></canvas>
                    </div>
                </section>
            @endif
            @if($canTopLines)
                <section data-reveal class="{{ $card }} p-4 sm:p-6">
                    <div class="mb-4 flex items-start justify-between gap-3 sm:mb-6">
                        <h3 data-split class="text-lg font-bold text-slate-900 sm:text-xl">Top 5 Line Produksi</h3>
                        <span class="{{ $chip }}"><i data-lucide="git-branch" class="h-5 w-5 text-indigo-600"></i></span>
                    </div>
                    <div style="position: relative; height: 260px; width: 100%;">
                        <canvas id="topLinesChart"></canvas>
                    </div>
                </section>
            @endif
        </div>
    @endif

    {{-- ============ MESIN PERLU PERHATIAN ============ --}}
    @if($user->hasPermission('dashboard.machines_attention'))
        <section data-reveal class="{{ $card }} overflow-hidden">
            <div class="flex items-center justify-between gap-3 p-4 sm:p-6">
                <div>
                    <h3 data-split class="text-lg font-bold text-slate-900 sm:text-xl">Mesin Perlu Perhatian</h3>
                    <p class="mt-1 text-xs text-slate-500">Mesin dengan kondisi rusak ringan atau berat di area Anda</p>
                </div>
                @if($canReadMachine)
                    <a href="{{ route('mesin.index') }}" class="shrink-0 rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-900 hover:text-white">Lihat Semua →</a>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="table-standard w-full min-w-[640px] text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 sm:px-6">Kode Mesin</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500">Nama Mesin</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500">Line</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500">Gedung</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 sm:px-6">Kondisi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($machinesAttention as $machine)
                            <tr class="border-t border-slate-100 transition hover:bg-slate-50/60">
                                <td class="px-4 py-3 font-mono font-semibold sm:px-6">{{ $machine->kode_mesin }}</td>
                                <td class="px-4 py-3">{{ $machine->nama_mesin }}</td>
                                <td class="px-4 py-3">{{ $machine->line?->nama_line_produksi ?? '-' }}</td>
                                <td class="px-4 py-3">{{ $machine->line?->gedung?->nama_gedung ?? '-' }}</td>
                                <td class="px-4 py-3 sm:px-6"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $machine->kondisi_mesin === 'rusak_berat' ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-700' }}">{{ config('laporin.machine_conditions.' . $machine->kondisi_mesin, $machine->kondisi_mesin) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-10 text-center text-sm text-slate-400">Tidak ada mesin rusak yang perlu perhatian di area Anda.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    {{-- ============ LAPORAN TERBARU ============ --}}
    @if($canRecentReports)
        <section data-reveal class="{{ $card }} overflow-hidden">
            <div class="flex items-center justify-between gap-3 p-4 sm:p-6">
                <div>
                    <h3 data-split class="text-lg font-bold text-slate-900 sm:text-xl">Laporan Terbaru</h3>
                    <p class="mt-1 text-xs text-slate-500">Hanya laporan yang termasuk cakupan akses akun ini.</p>
                </div>
                @if($canReadReportHistory && Route::has('laporan.index'))
                    <a href="{{ route('laporan.index') }}" class="shrink-0 rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-900 hover:text-white">Lihat Semua →</a>
                @elseif($canVerifyReport && Route::has('leader.laporan.index'))
                    <a href="{{ route('leader.laporan.index') }}" class="shrink-0 rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-900 hover:text-white">Lihat Semua →</a>
                @elseif($canOpenTechnicianQueue && Route::has('teknisi.laporan.index'))
                    <a href="{{ route('teknisi.laporan.index') }}" class="shrink-0 rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-900 hover:text-white">Lihat Semua →</a>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="table-standard w-full min-w-[720px] text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 sm:px-6">Tiket</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500">Mesin</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500">Line</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500">Urgensi</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500">Status</th>
                            @if($reportDetailRoute)<th class="px-4 py-3 text-right text-xs font-semibold text-slate-500 sm:px-6">Aksi</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentReports as $report)
                            <tr class="border-t border-slate-100 transition hover:bg-slate-50/60">
                                <td class="px-4 py-3 sm:px-6">
                                    <div class="font-mono text-xs font-semibold">{{ $report->nomor_tiket }}</div>
                                    <div class="mt-0.5 text-[10px] text-slate-400">{{ $report->tanggal_lapor?->format('d M Y H:i') }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs">{{ $report->mesin?->nama_mesin ?? '-' }}</td>
                                <td class="px-4 py-3 text-xs">{{ $report->line?->nama_line_produksi ?? '-' }}</td>
                                <td class="px-4 py-3"><span class="inline-flex rounded-full bg-slate-100 px-2 py-1 text-[10px] font-semibold text-slate-700">{{ $report->urgencyLabel() }}</span></td>
                                <td class="px-4 py-3"><span class="inline-flex rounded-full bg-slate-100 px-2 py-1 text-[10px] font-semibold text-slate-700">{{ $report->statusLabel() }}</span></td>
                                @if($reportDetailRoute)
                                    <td class="px-4 py-3 text-right sm:px-6"><a href="{{ route($reportDetailRoute, $report) }}" class="inline-flex items-center gap-1 rounded-xl bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-slate-800">Detail</a></td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $reportDetailRoute ? 6 : 5 }}" class="py-10 text-center text-sm text-slate-400">Belum ada laporan dalam cakupan akses Anda.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif

</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/lenis@1.1.20/dist/lenis.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const splitEls = document.querySelectorAll('[data-split]');
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (typeof gsap === 'undefined' || typeof ScrollTrigger === 'undefined' || reduceMotion) {
            splitEls.forEach(function (el) { el.classList.add('is-split'); });
        } else {
            gsap.registerPlugin(ScrollTrigger);

            if (typeof Lenis !== 'undefined') {
                const lenis = new Lenis({ duration: 1.15, smoothWheel: true });
                lenis.on('scroll', ScrollTrigger.update);
                gsap.ticker.add(function (time) { lenis.raf(time * 1000); });
                gsap.ticker.lagSmoothing(0);
                window.lenis = lenis;
            }

            splitEls.forEach(function (el) {
                const text = el.textContent.trim().replace(/\s+/g, ' ');
                el.setAttribute('aria-label', text);
                el.textContent = '';

                text.split(' ').forEach(function (word, i, arr) {
                    const outer = document.createElement('span');
                    outer.className = 'split-word';
                    outer.setAttribute('aria-hidden', 'true');
                    const inner = document.createElement('span');
                    inner.className = 'split-inner';
                    inner.textContent = word;
                    outer.appendChild(inner);
                    el.appendChild(outer);
                    if (i < arr.length - 1) el.appendChild(document.createTextNode(' '));
                });

                el.classList.add('is-split');
                const words = el.querySelectorAll('.split-inner');
                gsap.set(words, { yPercent: 115, rotate: 4 });

                gsap.to(words, {
                    yPercent: 0, rotate: 0, duration: 0.9, ease: 'power4.out', stagger: 0.07,
                    scrollTrigger: { trigger: el, start: 'top 88%', toggleActions: 'play none none none' }
                });
            });

            gsap.set('[data-reveal]', { y: 40, opacity: 0 });
            ScrollTrigger.batch('[data-reveal]', {
                start: 'top 92%',
                onEnter: function (batch) {
                    gsap.to(batch, { y: 0, opacity: 1, duration: 0.8, ease: 'power3.out', stagger: 0.1, overwrite: true });
                }
            });

            document.querySelectorAll('[data-bar]').forEach(function (bar) {
                gsap.from(bar, {
                    width: 0, duration: 1.2, ease: 'power3.out',
                    scrollTrigger: { trigger: bar, start: 'top 95%' }
                });
            });

            document.querySelectorAll('[data-count]').forEach(function (el) {
                const target = parseInt(el.dataset.count, 10) || 0;
                const obj = { v: 0 };
                gsap.to(obj, {
                    v: target, duration: 1.4, ease: 'power2.out',
                    onUpdate: function () { el.textContent = Math.round(obj.v); },
                    scrollTrigger: { trigger: el, start: 'top 95%', once: true }
                });
            });

            document.querySelectorAll('[data-parallax]').forEach(function (el) {
                gsap.to(el, {
                    y: parseFloat(el.dataset.parallax), ease: 'none',
                    scrollTrigger: { trigger: el.parentElement, start: 'top top', end: 'bottom top', scrub: true }
                });
            });

            window.addEventListener('load', function () { ScrollTrigger.refresh(); });
        }

        if (typeof Chart === 'undefined') {
            console.error('Chart.js belum dimuat!');
            return;
        }

        Chart.defaults.font.family = "'Inter', sans-serif";
        Chart.defaults.color = '#64748b';

        const darkTooltip = {
            backgroundColor: '#0f172a',
            titleColor: '#ffffff',
            bodyColor: '#e2e8f0',
            padding: 12,
            cornerRadius: 12,
            boxPadding: 6,
            usePointStyle: true
        };
        const anim = { duration: 1200, easing: 'easeOutQuart' };
        const gridColor = '#f1f5f9';

        // 1. Status pengguna
        const userPieCtx = document.getElementById('userPieChart');
        if (userPieCtx) {
            new Chart(userPieCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Aktif', 'Nonaktif'],
                    datasets: [{
                        data: [{{ $userStats['user_aktif'] ?? 0 }}, {{ $userStats['user_nonaktif'] ?? 0 }}],
                        backgroundColor: ['#10b981', '#ef4444'],
                        borderWidth: 4, borderColor: '#ffffff', borderRadius: 10, hoverOffset: 6
                    }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false, cutout: '72%', animation: anim,
                    plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 18 } }, tooltip: darkTooltip }
                }
            });
        }

        // 2. Kondisi mesin
        const machinePieCtx = document.getElementById('machinePieChart');
        if (machinePieCtx) {
            new Chart(machinePieCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Baik', 'Rusak', 'Maintenance'],
                    datasets: [{
                        data: [{{ $machineStats['mesin_baik'] ?? 0 }}, {{ $machineStats['mesin_rusak'] ?? 0 }}, {{ $machineStats['mesin_maintenance'] ?? 0 }}],
                        backgroundColor: ['#10b981', '#ef4444', '#f59e0b'],
                        borderWidth: 4, borderColor: '#ffffff', borderRadius: 10, hoverOffset: 6
                    }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false, cutout: '72%', animation: anim,
                    plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 18 } }, tooltip: darkTooltip }
                }
            });
        }

        // 3. Tren laporan
        const trendCtx = document.getElementById('dashboardTrendChart');
        if (trendCtx) {
            const trendLabels = @json($finalTrendLabels);
            const trendData = @json($finalTrendData);
            const hasTrendData = trendData.length > 0;

            new Chart(trendCtx, {
                type: 'line',
                data: {
                    labels: hasTrendData ? trendLabels : ['Belum ada data'],
                    datasets: [{
                        label: 'Laporan Masuk',
                        data: hasTrendData ? trendData : [0],
                        borderColor: '#3b82f6',
                        backgroundColor: 'rgba(59, 130, 246, 0.12)',
                        borderWidth: 3,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: '#3b82f6',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        fill: true,
                        tension: 0.35
                    }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false, animation: anim,
                    interaction: { mode: 'index', intersect: false },
                    plugins: { legend: { display: false }, tooltip: darkTooltip },
                    scales: {
                        y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: gridColor }, border: { display: false } },
                        x: { grid: { display: false }, border: { display: false } }
                    }
                }
            });
        }

        // 4. Laporan per status
        const statusCtx = document.getElementById('dashboardStatusChart');
        if (statusCtx) {
            const statusLabels = @json($finalStatusLabels);
            const statusData = @json($finalStatusData);
            const hasStatusData = statusData.length > 0;

            new Chart(statusCtx, {
                type: 'bar',
                data: {
                    labels: hasStatusData ? statusLabels : ['Belum ada data'],
                    datasets: [{
                        label: 'Jumlah Laporan',
                        data: hasStatusData ? statusData : [0],
                        backgroundColor: 'rgba(99, 102, 241, 0.85)',
                        borderRadius: 10, borderSkipped: false, maxBarThickness: 26
                    }]
                },
                options: {
                    indexAxis: 'y', responsive: true, maintainAspectRatio: false, animation: anim,
                    plugins: { legend: { display: false }, tooltip: darkTooltip },
                    scales: {
                        x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: gridColor }, border: { display: false } },
                        y: { grid: { display: false }, border: { display: false } }
                    }
                }
            });
        }

        // 5. User per role
        const roleCtx = document.getElementById('roleChart');
        if (roleCtx) {
            const roleLabels = {!! json_encode($userPerRole->pluck('nama_role')) !!};
            const roleData = {!! json_encode($userPerRole->pluck('users_count')) !!};
            const rolePalette = @json($rolePalette);

            new Chart(roleCtx, {
                type: 'doughnut',
                data: {
                    labels: roleLabels,
                    datasets: [{
                        data: roleData,
                        backgroundColor: roleLabels.map(function (_, i) { return rolePalette[i % rolePalette.length]; }),
                        borderWidth: 4, borderColor: '#ffffff', borderRadius: 8, hoverOffset: 6
                    }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false, cutout: '70%', animation: anim,
                    plugins: {
                        legend: { display: false },
                        tooltip: Object.assign({}, darkTooltip, {
                            callbacks: {
                                label: function (context) { return ' ' + (context.label || '') + ': ' + context.parsed + ' user'; }
                            }
                        })
                    }
                }
            });
        }

        // 6. Top 5 mesin
        const topMachinesCtx = document.getElementById('topMachinesChart');
        if (topMachinesCtx) {
            const machineLabels = {!! json_encode($topMachines->map(fn($item) => $item->mesin?->nama_mesin ?? 'Mesin tidak tersedia')) !!};
            const machineData = {!! json_encode($topMachines->pluck('total')) !!};
            const hasMachineData = machineData.length > 0;

            new Chart(topMachinesCtx, {
                type: 'bar',
                data: {
                    labels: hasMachineData ? machineLabels : ['Belum ada data'],
                    datasets: [{
                        label: 'Jumlah Laporan', data: hasMachineData ? machineData : [0],
                        backgroundColor: 'rgba(239, 68, 68, 0.85)',
                        borderRadius: 10, borderSkipped: false, maxBarThickness: 24
                    }]
                },
                options: {
                    indexAxis: 'y', responsive: true, maintainAspectRatio: false, animation: anim,
                    plugins: {
                        legend: { display: false },
                        tooltip: Object.assign({}, darkTooltip, { callbacks: { label: function (c) { return ' ' + c.parsed.x + ' laporan'; } } })
                    },
                    scales: {
                        x: { beginAtZero: true, ticks: { precision: 0, stepSize: 1 }, grid: { color: gridColor }, border: { display: false } },
                        y: { grid: { display: false }, border: { display: false } }
                    }
                }
            });
        }

        // 7. Top 5 line produksi
        const topLinesCtx = document.getElementById('topLinesChart');
        if (topLinesCtx) {
            const lineLabels = {!! json_encode($topLines->map(fn($item) => $item->line?->nama_line_produksi ?? 'Line tidak tersedia')) !!};
            const lineData = {!! json_encode($topLines->pluck('total')) !!};
            const hasLineData = lineData.length > 0;

            new Chart(topLinesCtx, {
                type: 'bar',
                data: {
                    labels: hasLineData ? lineLabels : ['Belum ada data'],
                    datasets: [{
                        label: 'Jumlah Laporan', data: hasLineData ? lineData : [0],
                        backgroundColor: 'rgba(99, 102, 241, 0.85)',
                        borderRadius: 10, borderSkipped: false, maxBarThickness: 24
                    }]
                },
                options: {
                    indexAxis: 'y', responsive: true, maintainAspectRatio: false, animation: anim,
                    plugins: {
                        legend: { display: false },
                        tooltip: Object.assign({}, darkTooltip, { callbacks: { label: function (c) { return ' ' + c.parsed.x + ' laporan'; } } })
                    },
                    scales: {
                        x: { beginAtZero: true, ticks: { precision: 0, stepSize: 1 }, grid: { color: gridColor }, border: { display: false } },
                        y: { grid: { display: false }, border: { display: false } }
                    }
                }
            });
        }

        // 8. Aktivitas verifikasi Leader
        @if($leaderExtras)
        const leaderActivityCtx = document.getElementById('leaderActivityChart');
        if (leaderActivityCtx) {
            const activityLabels = {!! json_encode($leaderExtras->weeklyActivity->pluck('label')) !!};
            const activityData   = {!! json_encode($leaderExtras->weeklyActivity->pluck('count')) !!};

            new Chart(leaderActivityCtx, {
                type: 'line',
                data: {
                    labels: activityLabels,
                    datasets: [{
                        label: 'Verifikasi',
                        data: activityData,
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.12)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 3,
                        pointBackgroundColor: '#10b981',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                        pointRadius: 5,
                        pointHoverRadius: 7,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: anim,
                    plugins: {
                        legend: { display: false },
                        tooltip: Object.assign({}, darkTooltip, {
                            callbacks: { label: function (c) { return ' ' + c.parsed.y + ' verifikasi'; } }
                        })
                    },
                    scales: {
                        y: { beginAtZero: true, ticks: { precision: 0, stepSize: 1 }, grid: { color: gridColor }, border: { display: false } },
                        x: { grid: { display: false }, border: { display: false } }
                    }
                }
            });
        }
        @endif
    });
</script>
@endpush