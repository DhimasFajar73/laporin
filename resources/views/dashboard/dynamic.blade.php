@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')

@section('content')
@php
    $user = auth()->user();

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

    $hasQuickActions = $canCreateUser || $canCreateRole || $canCreateGedung
        || $canCreateLine || $canCreateShift || $canCreateMachine
        || $canCreateReport || $canReadReportHistory || $canVerifyReport
        || $canFinalVerifyReport || $canOpenTechnicianQueue || $canReadMachine
        || $canOpenCeoReports;

    $reportDetailRoute = null;
    if ($canVerifyReport || $canFinalVerifyReport) {
        $reportDetailRoute = 'leader.laporan.show';
    } elseif ($user->hasAnyPermission(['laporan.queue', 'laporan.repair'])) {
        $reportDetailRoute = 'teknisi.laporan.show';
    } elseif ($canReadReportHistory || $canOpenCeoReports) {
        $reportDetailRoute = 'laporan.show';
    }

    // --- PENGAMAN DATA UNTUK CHART ---
    $finalTrendLabels = $trendLabels ?? [];
    $finalTrendData = $trendData ?? [];
    $finalStatusLabels = $statusLabels ?? [];
    $finalStatusData = $statusData ?? [];
    
    // Cek apakah user punya akses untuk melihat chart laporan
    $showReportCharts = $canReportTrend || $canReportStatus;
@endphp

{{-- HEADER DENGAN FILTER TANGGAL (Hanya untuk yang punya akses laporan) --}}
<div class="mb-5 sm:mb-6 flex flex-col xl:flex-row xl:items-end justify-between gap-4">
    <div>
        <h2 class="text-xl sm:text-2xl font-bold text-slate-900">
            Selamat datang, {{ $user->nama_user }}
        </h2>
        <p class="text-sm text-slate-500 mt-1">
            Dashboard menampilkan ringkasan sesuai hak akses akun Anda.
        </p>
    </div>

    {{-- FORM FILTER TANGGAL --}}
    @if($showReportCharts)
    <div class="bg-white border border-slate-200 p-3 rounded-xl shadow-sm flex flex-col gap-3">
        <form action="{{ route('dashboard') }}" method="GET" class="flex flex-wrap items-center gap-3">
            <div class="flex items-center gap-2">
                <label class="text-xs font-semibold text-slate-600">Dari:</label>
                <input type="date" name="start_date" value="{{ $startDate ?? now()->subDays(30)->format('Y-m-d') }}" class="text-sm border-slate-300 rounded-lg focus:ring-slate-900 focus:border-slate-900 p-1.5">
            </div>
            <div class="flex items-center gap-2">
                <label class="text-xs font-semibold text-slate-600">Sampai:</label>
                <input type="date" name="end_date" value="{{ $endDate ?? now()->format('Y-m-d') }}" class="text-sm border-slate-300 rounded-lg focus:ring-slate-900 focus:border-slate-900 p-1.5">
            </div>
            <button type="submit" class="px-4 py-1.5 bg-slate-900 text-white text-sm font-semibold rounded-lg hover:bg-slate-800 transition">
                Terapkan
            </button>
        </form>
        
        {{-- Tombol Shortcut Tanggal --}}
        <div class="flex flex-wrap gap-2 pt-2 border-t border-slate-100">
            <span class="text-xs text-slate-500 font-medium py-1">Pilih Cepat:</span>
            <a href="{{ route('dashboard', ['start_date' => now()->format('Y-m-d'), 'end_date' => now()->format('Y-m-d')]) }}" class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded transition">Hari Ini</a>
            <a href="{{ route('dashboard', ['start_date' => now()->subDays(6)->format('Y-m-d'), 'end_date' => now()->format('Y-m-d')]) }}" class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded transition">7 Hari Terakhir</a>
            <a href="{{ route('dashboard', ['start_date' => now()->startOfMonth()->format('Y-m-d'), 'end_date' => now()->endOfMonth()->format('Y-m-d')]) }}" class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded transition">Bulan Ini</a>
        </div>
    </div>
    @endif
</div>

{{-- ROLE BADGE --}}
<div class="mb-5 flex items-center gap-2">
    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Anda login sebagai:</span>
    <span class="px-3 py-1 rounded-full bg-slate-900 text-white text-xs font-bold">
        {{ $user->role?->nama_role ?? 'User' }}
    </span>
</div>

{{-- PERSENTASE KONDISI MESIN --}}
@if($user->hasPermission('dashboard.machine_stats') && $machineStats)
    @php
        $totalM = $machineStats['total_mesin'] ?: 1;
        $pBaik = round(($machineStats['mesin_baik'] / $totalM) * 100);
        $pRusak = round(($machineStats['mesin_rusak'] / $totalM) * 100);
        $pMaint = round(($machineStats['mesin_maintenance'] / $totalM) * 100);
    @endphp
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-5 mb-4 sm:mb-5">
        {{-- Card Total Mesin --}}
        <div class="p-4 sm:p-5 rounded-2xl bg-slate-900 text-white shadow-md relative overflow-hidden">
            <div class="absolute -right-4 -bottom-4 opacity-10">
                <i data-lucide="cpu" class="w-32 h-32"></i>
            </div>
            <p class="text-xs font-medium text-slate-300 mb-1">Total Keseluruhan Mesin</p>
            <p class="text-3xl sm:text-4xl font-bold">{{ $machineStats['total_mesin'] }}</p>
            <p class="text-xs text-slate-400 mt-2">Tersebar di {{ $totalGedung ?? 0 }} Gedung</p>
        </div>

        {{-- Card Kondisi Baik --}}
        <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200">
            <div class="flex justify-between items-start mb-2">
                <div>
                    <p class="text-xs font-medium text-slate-500 mb-1">Kondisi Baik</p>
                    <p class="text-2xl font-bold text-slate-900">{{ $machineStats['mesin_baik'] }} <span class="text-sm font-normal text-slate-400">/ {{ $machineStats['total_mesin'] }}</span></p>
                </div>
                <span class="px-2 py-1 bg-emerald-100 text-emerald-700 text-xs font-bold rounded-lg">{{ $pBaik }}%</span>
            </div>
            <div class="h-2 rounded-full bg-slate-100 overflow-hidden mt-3">
                <div class="h-full rounded-full bg-emerald-500" style="width: {{ $pBaik }}%"></div>
            </div>
        </div>

        {{-- Card Mesin Bermasalah --}}
        <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200">
            <div class="flex justify-between items-start mb-2">
                <div>
                    <p class="text-xs font-medium text-slate-500 mb-1">Butuh Perhatian</p>
                    <p class="text-2xl font-bold text-slate-900">{{ $machineStats['mesin_rusak'] + $machineStats['mesin_maintenance'] }} <span class="text-sm font-normal text-slate-400">/ {{ $machineStats['total_mesin'] }}</span></p>
                </div>
                <span class="px-2 py-1 bg-red-100 text-red-700 text-xs font-bold rounded-lg">{{ $pRusak + $pMaint }}%</span>
            </div>
            <div class="flex h-2 rounded-full bg-slate-100 overflow-hidden mt-3 gap-0.5">
                <div class="h-full bg-red-500" style="width: {{ $pRusak }}%" title="Rusak"></div>
                <div class="h-full bg-amber-500" style="width: {{ $pMaint }}%" title="Maintenance"></div>
            </div>
            <div class="flex gap-3 mt-2 text-[10px] text-slate-500">
                <div class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-red-500"></span> Rusak ({{ $machineStats['mesin_rusak'] }})</div>
                <div class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-amber-500"></span> Maint ({{ $machineStats['mesin_maintenance'] }})</div>
            </div>
        </div>
    </div>
@endif

{{-- RELASI LINE & SHIFT --}}
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5 mb-4 sm:mb-5">
    @if($user->hasPermission('dashboard.line_stats'))
    <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 flex items-center justify-between">
        <div>
            <p class="text-xs font-medium text-slate-500 mb-1">Total Line Produksi</p>
            <p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $totalLine }}</p>
        </div>
        <div class="w-12 h-12 rounded-xl bg-indigo-100 flex items-center justify-center">
            <i data-lucide="git-branch" class="w-6 h-6 text-indigo-600"></i>
        </div>
    </div>
    @endif

    @if($user->hasPermission('dashboard.shift_stats'))
    <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 flex items-center justify-between">
        <div>
            <p class="text-xs font-medium text-slate-500 mb-1">Total Shift Kerja</p>
            <p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $totalShift }}</p>
        </div>
        <div class="w-12 h-12 rounded-xl bg-amber-100 flex items-center justify-center">
            <i data-lucide="clock" class="w-6 h-6 text-amber-600"></i>
        </div>
    </div>
    @endif
</div>

{{-- PIE CHART (PROPORSI) --}}
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5 mb-5">
    @if($user->hasPermission('dashboard.user_stats'))
    <section class="rounded-2xl bg-white border border-slate-200 overflow-hidden shadow-sm">
        <div class="px-4 sm:px-5 py-4 border-b border-slate-100">
            <h3 class="font-bold text-slate-900">Proporsi Status Pengguna</h3>
            <p class="text-xs text-slate-500">Total: {{ $userStats['total_user'] }} User</p>
        </div>
        <div class="p-4 sm:p-5 flex justify-center">
            <div style="position: relative; height: 220px; width: 100%; max-width: 250px;">
                <canvas id="userPieChart"></canvas>
            </div>
        </div>
    </section>
    @endif

    @if($user->hasPermission('dashboard.machine_stats') && $machineStats)
    <section class="rounded-2xl bg-white border border-slate-200 overflow-hidden shadow-sm">
        <div class="px-4 sm:px-5 py-4 border-b border-slate-100">
            <h3 class="font-bold text-slate-900">Proporsi Kondisi Mesin</h3>
            <p class="text-xs text-slate-500">Total: {{ $machineStats['total_mesin'] }} Mesin</p>
        </div>
        <div class="p-4 sm:p-5 flex justify-center">
            <div style="position: relative; height: 220px; width: 100%; max-width: 250px;">
                <canvas id="machinePieChart"></canvas>
            </div>
        </div>
    </section>
    @endif
</div>

{{-- CHART ANALITIK LAPORAN (TREN & STATUS) - HANYA MUNCUL JIKA PUNYA AKSES --}}
@if($showReportCharts)
<div class="grid grid-cols-1 xl:grid-cols-2 gap-4 sm:gap-5 mb-4 sm:mb-5">
    <section class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
        <div class="px-4 sm:px-5 py-4 border-b border-slate-100">
            <h3 class="font-bold text-slate-900">Tren Laporan</h3>
            <p class="text-xs text-slate-500">Berdasarkan rentang tanggal yang dipilih</p>
        </div>
        <div class="p-4 sm:p-5">
            <div style="position: relative; height: 300px; width: 100%;">
                <canvas id="dashboardTrendChart"></canvas>
            </div>
        </div>
    </section>

    <section class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
        <div class="px-4 sm:px-5 py-4 border-b border-slate-100">
            <h3 class="font-bold text-slate-900">Laporan per Status</h3>
            <p class="text-xs text-slate-500">Distribusi status laporan</p>
        </div>
        <div class="p-4 sm:p-5">
            <div style="position: relative; height: 300px; width: 100%;">
                <canvas id="dashboardStatusChart"></canvas>
            </div>
        </div>
    </section>
</div>
@endif

{{-- AKSI CEPAT --}}
@if($hasQuickActions)
    <section class="rounded-2xl bg-white border border-slate-200 overflow-hidden mb-4 sm:mb-5">
        <div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex items-center gap-2">
            <div class="w-8 h-8 rounded-lg bg-slate-900 flex items-center justify-center shrink-0">
                <i data-lucide="zap" class="w-4 h-4 text-white"></i>
            </div>
            <div>
                <h3 class="font-bold text-slate-900">Aksi Cepat</h3>
                <p class="text-xs text-slate-500">Tautan hanya ditampilkan jika izin tindakan tersedia.</p>
            </div>
        </div>
        <div class="p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
            @if($canCreateUser)
                <a href="{{ route('master.users.create') }}" class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 transition">
                    <span class="w-10 h-10 rounded-xl bg-blue-100 flex items-center justify-center"><i data-lucide="user-plus" class="w-5 h-5 text-blue-600"></i></span>
                    <span class="text-sm font-semibold text-slate-800">Tambah User</span>
                </a>
            @endif
            @if($canCreateRole)
                <a href="{{ route('master.roles.create') }}" class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 transition">
                    <span class="w-10 h-10 rounded-xl bg-purple-100 flex items-center justify-center"><i data-lucide="shield-plus" class="w-5 h-5 text-purple-600"></i></span>
                    <span class="text-sm font-semibold text-slate-800">Tambah Role</span>
                </a>
            @endif
            @if($canCreateGedung)
                <a href="{{ route('master.gedung.create') }}" class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 transition">
                    <span class="w-10 h-10 rounded-xl bg-sky-100 flex items-center justify-center"><i data-lucide="building-2" class="w-5 h-5 text-sky-600"></i></span>
                    <span class="text-sm font-semibold text-slate-800">Tambah Gedung</span>
                </a>
            @endif
            @if($canCreateLine)
                <a href="{{ route('master.line.create') }}" class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 transition">
                    <span class="w-10 h-10 rounded-xl bg-indigo-100 flex items-center justify-center"><i data-lucide="git-branch" class="w-5 h-5 text-indigo-600"></i></span>
                    <span class="text-sm font-semibold text-slate-800">Tambah Line</span>
                </a>
            @endif
            @if($canCreateShift)
                <a href="{{ route('master.shifts.create') }}" class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 transition">
                    <span class="w-10 h-10 rounded-xl bg-amber-100 flex items-center justify-center"><i data-lucide="clock" class="w-5 h-5 text-amber-600"></i></span>
                    <span class="text-sm font-semibold text-slate-800">Tambah Shift</span>
                </a>
            @endif
            @if($canCreateMachine)
                <a href="{{ route('mesin.create') }}" class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 transition">
                    <span class="w-10 h-10 rounded-xl bg-rose-100 flex items-center justify-center"><i data-lucide="cpu" class="w-5 h-5 text-rose-600"></i></span>
                    <span class="text-sm font-semibold text-slate-800">Tambah Mesin</span>
                </a>
            @endif
            @if($canCreateReport)
                <a href="{{ route('laporan.create') }}" class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 transition">
                    <span class="w-10 h-10 rounded-xl bg-emerald-100 flex items-center justify-center"><i data-lucide="file-plus-2" class="w-5 h-5 text-emerald-600"></i></span>
                    <span class="text-sm font-semibold text-slate-800">Buat Laporan Baru</span>
                </a>
            @endif
            @if($canReadReportHistory)
                <a href="{{ route('laporan.index') }}" class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 transition">
                    <span class="w-10 h-10 rounded-xl bg-blue-100 flex items-center justify-center"><i data-lucide="history" class="w-5 h-5 text-blue-600"></i></span>
                    <span class="text-sm font-semibold text-slate-800">Riwayat Laporan</span>
                </a>
            @endif
            @if($canVerifyReport)
                <a href="{{ route('leader.laporan.index') }}" class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 transition">
                    <span class="w-10 h-10 rounded-xl bg-amber-100 flex items-center justify-center"><i data-lucide="shield-check" class="w-5 h-5 text-amber-600"></i></span>
                    <span class="text-sm font-semibold text-slate-800">Verifikasi Laporan</span>
                </a>
            @endif
            @if($canOpenTechnicianQueue)
                <a href="{{ route('teknisi.laporan.index') }}" class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 transition">
                    <span class="w-10 h-10 rounded-xl bg-violet-100 flex items-center justify-center"><i data-lucide="list-checks" class="w-5 h-5 text-violet-600"></i></span>
                    <span class="text-sm font-semibold text-slate-800">Antrean Teknisi</span>
                </a>
            @endif
            @if($canReadMachine)
                <a href="{{ route('mesin.index') }}" class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 transition">
                    <span class="w-10 h-10 rounded-xl bg-rose-100 flex items-center justify-center"><i data-lucide="cpu" class="w-5 h-5 text-rose-600"></i></span>
                    <span class="text-sm font-semibold text-slate-800">Daftar Mesin</span>
                </a>
            @endif
            @if($canOpenCeoReports)
                <a href="{{ route('ceo.laporan.index') }}" class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 transition">
                    <span class="w-10 h-10 rounded-xl bg-indigo-100 flex items-center justify-center"><i data-lucide="chart-no-axes-combined" class="w-5 h-5 text-indigo-600"></i></span>
                    <span class="text-sm font-semibold text-slate-800">Analitik Laporan</span>
                </a>
            @endif
        </div>
    </section>
@endif

{{-- STATISTIK LAPORAN SESUAI CAKUPAN DATA AKUN --}}
@if($canReportStats && $reportStats)
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-4 sm:mb-5">
        @foreach([
            ['label' => 'Total Laporan', 'value' => $reportStats['total_laporan'], 'icon' => 'file-text', 'bg' => 'bg-blue-100', 'iconColor' => 'text-blue-600'],
            ['label' => 'Bulan Ini', 'value' => $reportStats['laporan_bulan_ini'], 'icon' => 'calendar', 'bg' => 'bg-indigo-100', 'iconColor' => 'text-indigo-600'],
            ['label' => 'Sedang Proses', 'value' => $reportStats['sedang_proses'], 'icon' => 'activity', 'bg' => 'bg-purple-100', 'iconColor' => 'text-purple-600'],
            ['label' => 'Selesai', 'value' => $reportStats['selesai'], 'icon' => 'check-circle-2', 'bg' => 'bg-emerald-100', 'iconColor' => 'text-emerald-600'],
        ] as $card)
            <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 hover:shadow-md transition">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl {{ $card['bg'] }} flex items-center justify-center mb-3"><i data-lucide="{{ $card['icon'] }}" class="w-5 h-5 {{ $card['iconColor'] }}"></i></div>
                <p class="text-xs font-medium text-slate-500 mb-1">{{ $card['label'] }}</p>
                <p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $card['value'] }}</p>
            </div>
        @endforeach
    </div>
@endif

{{-- DISTRIBUSI USER PER ROLE (REVISI: HTML Overlay untuk Total) --}}
@if($user->hasPermission('dashboard.users_per_role'))
    <section class="rounded-2xl bg-white border border-slate-200 overflow-hidden mb-4 sm:mb-5">
        <div class="px-4 sm:px-5 py-4 border-b border-slate-100">
            <h3 class="font-bold text-slate-900">User per Role</h3>
            <p class="text-xs text-slate-500">Distribusi pengguna untuk setiap role</p>
        </div>
        <div class="p-4 sm:p-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-center">
                
                <!-- Kolom Kiri: List Progress Bar -->
                <div class="space-y-3">
                    @php $userTotal = $userPerRole->sum('users_count') ?: 1; @endphp
                    @forelse($userPerRole as $role)
                        @php $percent = round(($role->users_count / $userTotal) * 100); @endphp
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-sm font-medium text-slate-700">{{ $role->nama_role }}</span>
                                <span class="text-xs text-slate-500"><strong class="text-slate-900">{{ $role->users_count }}</strong> user</span>
                            </div>
                            <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full bg-gradient-to-r from-slate-900 to-slate-700" style="width: {{ $percent }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400 text-center py-4">Belum ada role.</p>
                    @endforelse
                </div>

                <!-- Kolom Kanan: Chart dengan Overlay Total -->
                <div class="relative w-full flex justify-center items-center" style="height: 280px;">
                    <!-- Overlay Teks Total di Tengah Chart -->
                    <div class="absolute inset-0 flex flex-col justify-center items-center pointer-events-none" style="transform: translateX(-15%);">
                        <span class="text-3xl font-bold text-slate-900">{{ $userPerRole->sum('users_count') }}</span>
                        <span class="text-xs text-slate-500 font-medium mt-1">Total</span>
                    </div>
                    <!-- Canvas Chart -->
                    <canvas id="roleChart"></canvas>
                </div>

            </div>
        </div>
    </section>
@endif

{{-- PENGGUNA TERBARU --}}
@if($user->hasPermission('dashboard.recent_users'))
    <section class="rounded-2xl bg-white border border-slate-200 overflow-hidden mb-4 sm:mb-5">
        <div class="px-4 sm:px-5 py-4 border-b border-slate-100"><h3 class="font-bold text-slate-900">User Baru</h3><p class="text-xs text-slate-500">5 pengguna terbaru dalam 7 hari terakhir</p></div>
        <div class="p-4 sm:p-5">
            @forelse($recentUsers as $recentUser)
                <div class="flex items-center gap-3 py-3 {{ !$loop->last ? 'border-b border-slate-100' : '' }}">
                    <div class="w-10 h-10 rounded-lg bg-slate-900 flex items-center justify-center text-white font-semibold text-sm shrink-0">{{ strtoupper(substr($recentUser->nama_user, 0, 1)) }}</div>
                    <div class="flex-1 min-w-0"><p class="text-sm font-semibold text-slate-900 truncate">{{ $recentUser->nama_user }}</p><p class="text-xs text-slate-500 truncate">{{ $recentUser->nik }} · {{ $recentUser->role?->nama_role ?? '-' }}</p></div>
                    <div class="text-[10px] text-slate-400 shrink-0">{{ $recentUser->created_at?->diffForHumans() }}</div>
                </div>
            @empty
                <p class="text-sm text-slate-400 text-center py-6">Belum ada user baru dalam 7 hari terakhir.</p>
            @endforelse
        </div>
    </section>
@endif

{{-- TOP MESIN / TOP LINE (REVISI: MENJADI CHART) --}}
@if($canTopMachines || $canTopLines)
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-4 sm:gap-5 mb-4 sm:mb-5">
        @if($canTopMachines)
            <section class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
                <div class="px-4 sm:px-5 py-4 border-b border-slate-100">
                    <h3 class="font-bold text-slate-900">Top 5 Mesin dengan Laporan Terbanyak</h3>
                </div>
                <div class="p-4 sm:p-5">
                    <div style="position: relative; height: 250px; width: 100%;">
                        <canvas id="topMachinesChart"></canvas>
                    </div>
                </div>
            </section>
        @endif
        @if($canTopLines)
            <section class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
                <div class="px-4 sm:px-5 py-4 border-b border-slate-100">
                    <h3 class="font-bold text-slate-900">Top 5 Line Produksi</h3>
                </div>
                <div class="p-4 sm:p-5">
                    <div style="position: relative; height: 250px; width: 100%;">
                        <canvas id="topLinesChart"></canvas>
                    </div>
                </div>
            </section>
        @endif
    </div>
@endif

{{-- MESIN YANG PERLU PERHATIAN --}}
@if($user->hasPermission('dashboard.machines_attention'))
    <section class="rounded-2xl bg-white border border-slate-200 overflow-hidden mb-4 sm:mb-5">
        <div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3"><div><h3 class="font-bold text-slate-900">Mesin Perlu Perhatian</h3><p class="text-xs text-slate-500">Mesin dengan kondisi rusak ringan atau berat</p></div>@if($canReadMachine)<a href="{{ route('mesin.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">Lihat Semua →</a>@endif</div>
        <div class="overflow-x-auto"><table class="w-full text-sm"><thead class="bg-slate-50"><tr><th class="text-left py-3 px-4 text-xs text-slate-500">Kode Mesin</th><th class="text-left py-3 px-4 text-xs text-slate-500">Nama Mesin</th><th class="text-left py-3 px-4 text-xs text-slate-500">Line</th><th class="text-left py-3 px-4 text-xs text-slate-500">Gedung</th><th class="text-left py-3 px-4 text-xs text-slate-500">Kondisi</th></tr></thead><tbody>
            @forelse($machinesAttention as $machine)
                <tr class="border-b border-slate-100"><td class="py-3 px-4 font-mono font-semibold">{{ $machine->kode_mesin }}</td><td class="py-3 px-4">{{ $machine->nama_mesin }}</td><td class="py-3 px-4">{{ $machine->line?->nama_line_produksi ?? '-' }}</td><td class="py-3 px-4">{{ $machine->line?->gedung?->nama_gedung ?? '-' }}</td><td class="py-3 px-4"><span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold {{ $machine->kondisi_mesin === 'rusak_berat' ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-700' }}">{{ config('laporin.machine_conditions.' . $machine->kondisi_mesin, $machine->kondisi_mesin) }}</span></td></tr>
            @empty <tr><td colspan="5" class="py-10 text-center text-sm text-slate-400">Tidak ada mesin rusak yang perlu perhatian.</td></tr> @endforelse
        </tbody></table></div>
    </section>
@endif

{{-- LAPORAN TERBARU SESUAI CAKUPAN DATA --}}
@if($canRecentReports)
    <section class="rounded-2xl bg-white border border-slate-200 overflow-hidden mb-4 sm:mb-5">
        <div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3"><div><h3 class="font-bold text-slate-900">Laporan Terbaru</h3><p class="text-xs text-slate-500">Hanya laporan yang termasuk cakupan akses akun ini.</p></div>@if($canReadReportHistory && Route::has('laporan.index'))<a href="{{ route('laporan.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">Lihat Semua →</a>@elseif($canVerifyReport && Route::has('leader.laporan.index'))<a href="{{ route('leader.laporan.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">Lihat Semua →</a>@elseif($canOpenTechnicianQueue && Route::has('teknisi.laporan.index'))<a href="{{ route('teknisi.laporan.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">Lihat Semua →</a>@endif</div>
        <div class="overflow-x-auto"><table class="w-full text-sm"><thead class="bg-slate-50"><tr><th class="text-left py-3 px-3 sm:px-5 text-xs text-slate-500">Tiket</th><th class="text-left py-3 px-3 sm:px-5 text-xs text-slate-500">Mesin</th><th class="text-left py-3 px-3 sm:px-5 text-xs text-slate-500">Line</th><th class="text-left py-3 px-3 sm:px-5 text-xs text-slate-500">Urgensi</th><th class="text-left py-3 px-3 sm:px-5 text-xs text-slate-500">Status</th>@if($reportDetailRoute)<th class="text-right py-3 px-3 sm:px-5 text-xs text-slate-500">Aksi</th>@endif</tr></thead><tbody>
            @forelse($recentReports as $report)
                <tr class="border-b border-slate-100 hover:bg-slate-50/60"><td class="py-3 px-3 sm:px-5"><div class="font-mono font-semibold text-xs">{{ $report->nomor_tiket }}</div><div class="text-[10px] text-slate-400 mt-0.5">{{ $report->tanggal_lapor?->format('d M Y H:i') }}</div></td><td class="py-3 px-3 sm:px-5 text-xs">{{ $report->mesin?->nama_mesin ?? '-' }}</td><td class="py-3 px-3 sm:px-5 text-xs">{{ $report->line?->nama_line_produksi ?? '-' }}</td><td class="py-3 px-3 sm:px-5"><span class="inline-flex px-2 py-1 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-700">{{ $report->urgencyLabel() }}</span></td><td class="py-3 px-3 sm:px-5"><span class="inline-flex px-2 py-1 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-700">{{ $report->statusLabel() }}</span></td>@if($reportDetailRoute)<td class="py-3 px-3 sm:px-5 text-right"><a href="{{ route($reportDetailRoute, $report) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-900 text-white hover:bg-slate-800">Detail</a></td>@endif</tr>
            @empty <tr><td colspan="{{ $reportDetailRoute ? 6 : 5 }}" class="py-10 text-center text-sm text-slate-400">Belum ada laporan dalam cakupan akses Anda.</td></tr> @endforelse
        </tbody></table></div>
    </section>
@endif

{{-- SCRIPT UNTUK SEMUA CHART --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof Chart === 'undefined') return;

        // 1. Chart Master Data (Bar) -- Opsional
        const masterCtx = document.getElementById('masterChart');
        if (masterCtx) {
            new Chart(masterCtx, {
                type: 'bar',
                data: {
                    labels: ['User', 'Gedung', 'Line', 'Mesin'],
                    datasets: [{
                        label: 'Jumlah',
                        data: [
                            {{ $userStats['total_user'] ?? 0 }},
                            {{ $totalGedung ?? 0 }},
                            {{ $totalLine ?? 0 }},
                            {{ $machineStats['total_mesin'] ?? 0 }}
                        ],
                        backgroundColor: ['#3b82f6', '#0ea5e9', '#6366f1', '#64748b'],
                        borderRadius: 6,
                        barThickness: 40
                    }]
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
            });
        }

        // 2. Chart Pengguna (Pie)
        const userPieCtx = document.getElementById('userPieChart');
        if (userPieCtx) {
            new Chart(userPieCtx, {
                type: 'pie',
                data: {
                    labels: ['Aktif', 'Nonaktif'],
                    datasets: [{
                        data: [{{ $userStats['user_aktif'] ?? 0 }}, {{ $userStats['user_nonaktif'] ?? 0 }}],
                        backgroundColor: ['#10b981', '#ef4444'],
                        borderWidth: 2, borderColor: '#ffffff'
                    }]
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
            });
        }

        // 3. Chart Mesin (Pie)
        const machinePieCtx = document.getElementById('machinePieChart');
        if (machinePieCtx) {
            new Chart(machinePieCtx, {
                type: 'pie',
                data: {
                    labels: ['Baik', 'Rusak', 'Maintenance'],
                    datasets: [{
                        data: [{{ $machineStats['mesin_baik'] ?? 0 }}, {{ $machineStats['mesin_rusak'] ?? 0 }}, {{ $machineStats['mesin_maintenance'] ?? 0 }}],
                        backgroundColor: ['#10b981', '#ef4444', '#f59e0b'],
                        borderWidth: 2, borderColor: '#ffffff'
                    }]
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
            });
        }

        // 4. Chart Tren Laporan (Line) - Hanya dijalankan jika canvas ada
        const trendCtx = document.getElementById('dashboardTrendChart');
        if (trendCtx) {
            const hasTrendData = @json($finalTrendData).length > 0;
            new Chart(trendCtx, {
                type: 'line',
                data: {
                    labels: hasTrendData ? @json($finalTrendLabels) : ['Belum ada data'],
                    datasets: [{
                        label: 'Laporan Masuk',
                        data: hasTrendData ? @json($finalTrendData) : [0],
                        borderColor: '#3b82f6',
                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                        borderWidth: 3,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: '#3b82f6',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        fill: true,
                        tension: 0.3
                    }]
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false } } } }
            });
        }

        // 5. Chart Status Laporan (Bar Horizontal)
        const statusCtx = document.getElementById('dashboardStatusChart');
        if (statusCtx) {
            new Chart(statusCtx, {
                type: 'bar',
                data: {
                    labels: @json($finalStatusLabels),
                    datasets: [{ label: 'Jumlah Laporan', data: @json($finalStatusData), backgroundColor: '#6366f1', borderRadius: 5 }]
                },
                options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } }
            });
        }

        // 6. Chart User per Role (Doughnut - Teks Total ditangani oleh HTML Overlay)
        const roleCtx = document.getElementById('roleChart');
        if (roleCtx) {
            // Mengambil data dari Laravel Collection ($userPerRole)
            const roleLabels = {!! json_encode($userPerRole->pluck('nama_role')) !!};
            const roleData = {!! json_encode($userPerRole->pluck('users_count')) !!};

            new Chart(roleCtx, {
                type: 'doughnut',
                data: {
                    labels: roleLabels,
                    datasets: [{
                        data: roleData,
                        backgroundColor: [
                            '#10b981', // Emerald
                            '#3b82f6', // Blue
                            '#f59e0b', // Amber
                            '#8b5cf6', // Violet
                            '#ec4899', // Pink
                            '#64748b', // Slate
                            '#0ea5e9'  // Sky
                        ],
                        borderWidth: 2,
                        borderColor: '#ffffff',
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '70%', // Ketebalan donat
                    plugins: {
                        legend: { 
                            position: 'right', 
                            labels: { 
                                usePointStyle: true, 
                                padding: 15, 
                                boxWidth: 10,
                                font: { size: 12, family: "'Inter', sans-serif" }
                            } 
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    let label = context.label || '';
                                    if (label) { label += ': '; }
                                    label += context.parsed + ' user';
                                    return label;
                                }
                            }
                        }
                    }
                }
            });
        }

        // 7. Chart Top 5 Mesin (Horizontal Bar)
        const topMachinesCtx = document.getElementById('topMachinesChart');
        if (topMachinesCtx) {
            // Ambil data dari Laravel Collection
            const machineLabels = {!! json_encode($topMachines->map(fn($item) => $item->mesin?->nama_mesin ?? 'Mesin tidak tersedia')) !!};
            const machineData = {!! json_encode($topMachines->pluck('total')) !!};

            new Chart(topMachinesCtx, {
                type: 'bar',
                data: {
                    labels: machineLabels,
                    datasets: [{
                        label: 'Jumlah Laporan',
                        data: machineData,
                        backgroundColor: 'rgba(239, 68, 68, 0.8)', // Warna Merah (Red-500)
                        borderRadius: 6,
                        barThickness: 20 // Ketebalan batang
                    }]
                },
                options: {
                    indexAxis: 'y', // Membuat chart menjadi horizontal
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return context.parsed.x + ' laporan';
                                }
                            }
                        }
                    },
                    scales: {
                        x: { 
                            beginAtZero: true, 
                            ticks: { precision: 0, stepSize: 1 } // Pastikan angka bulat
                        },
                        y: { 
                            grid: { display: false } // Hilangkan garis grid vertikal agar rapi
                        }
                    }
                }
            });
        }

        // 8. Chart Top 5 Line Produksi (Horizontal Bar)
        const topLinesCtx = document.getElementById('topLinesChart');
        if (topLinesCtx) {
            const lineLabels = {!! json_encode($topLines->map(fn($item) => $item->line?->nama_line_produksi ?? 'Line tidak tersedia')) !!};
            const lineData = {!! json_encode($topLines->pluck('total')) !!};

            new Chart(topLinesCtx, {
                type: 'bar',
                data: {
                    labels: lineLabels,
                    datasets: [{
                        label: 'Jumlah Laporan',
                        data: lineData,
                        backgroundColor: 'rgba(99, 102, 241, 0.8)', // Warna Indigo (Indigo-500)
                        borderRadius: 6,
                        barThickness: 20
                    }]
                },
                options: {
                    indexAxis: 'y', 
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return context.parsed.x + ' laporan';
                                }
                            }
                        }
                    },
                    scales: {
                        x: { 
                            beginAtZero: true, 
                            ticks: { precision: 0, stepSize: 1 }
                        },
                        y: { 
                            grid: { display: false }
                        }
                    }
                }
            });
        }
    });
</script>
@endsection