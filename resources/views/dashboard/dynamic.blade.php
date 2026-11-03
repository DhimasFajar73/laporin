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
@endphp

<div class="mb-5 sm:mb-6">
    <h2 class="text-xl sm:text-2xl font-bold text-slate-900">
        Selamat datang, {{ $user->nama_user }}
    </h2>
    <p class="text-sm text-slate-500 mt-1">
        Dashboard menampilkan ringkasan sesuai hak akses akun Anda.
    </p>
</div>

{{-- AKSI CEPAT: setiap tautan dilindungi permission fitur masing-masing. --}}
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

{{-- STATISTIK PENGGUNA --}}
@if($user->hasPermission('dashboard.user_stats') && $userStats)
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-4 sm:mb-5">
        @foreach([
            ['label' => 'Total User', 'value' => $userStats['total_user'], 'icon' => 'users', 'bg' => 'bg-blue-100', 'iconColor' => 'text-blue-600'],
            ['label' => 'User Aktif', 'value' => $userStats['user_aktif'], 'icon' => 'user-check', 'bg' => 'bg-emerald-100', 'iconColor' => 'text-emerald-600'],
            ['label' => 'User Nonaktif', 'value' => $userStats['user_nonaktif'], 'icon' => 'user-x', 'bg' => 'bg-red-100', 'iconColor' => 'text-red-600'],
        ] as $card)
            <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 hover:shadow-md transition">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl {{ $card['bg'] }} flex items-center justify-center mb-3">
                    <i data-lucide="{{ $card['icon'] }}" class="w-4 h-4 sm:w-5 sm:h-5 {{ $card['iconColor'] }}"></i>
                </div>
                <p class="text-[11px] sm:text-xs font-medium text-slate-500 mb-1">{{ $card['label'] }}</p>
                <p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $card['value'] }}</p>
            </div>
        @endforeach
    </div>
@endif

{{-- STATISTIK MASTER DATA --}}
@if($user->hasAnyPermission(['dashboard.role_stats', 'dashboard.gedung_stats', 'dashboard.line_stats', 'dashboard.machine_stats', 'dashboard.shift_stats']))
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-4 sm:mb-5">
        @if($user->hasPermission('dashboard.role_stats'))
            <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200"><div class="w-9 h-9 rounded-xl bg-purple-100 flex items-center justify-center mb-3"><i data-lucide="shield" class="w-5 h-5 text-purple-600"></i></div><p class="text-xs font-medium text-slate-500 mb-1">Total Role</p><p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $totalRole }}</p></div>
        @endif
        @if($user->hasPermission('dashboard.gedung_stats'))
            <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200"><div class="w-9 h-9 rounded-xl bg-sky-100 flex items-center justify-center mb-3"><i data-lucide="building-2" class="w-5 h-5 text-sky-600"></i></div><p class="text-xs font-medium text-slate-500 mb-1">Gedung</p><p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $totalGedung }}</p></div>
        @endif
        @if($user->hasPermission('dashboard.line_stats'))
            <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200"><div class="w-9 h-9 rounded-xl bg-indigo-100 flex items-center justify-center mb-3"><i data-lucide="git-branch" class="w-5 h-5 text-indigo-600"></i></div><p class="text-xs font-medium text-slate-500 mb-1">Line Produksi</p><p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $totalLine }}</p></div>
        @endif
        @if($user->hasPermission('dashboard.machine_stats') && $machineStats)
            <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200"><div class="w-9 h-9 rounded-xl bg-slate-100 flex items-center justify-center mb-3"><i data-lucide="cpu" class="w-5 h-5 text-slate-600"></i></div><p class="text-xs font-medium text-slate-500 mb-1">Total Mesin</p><p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $machineStats['total_mesin'] }}</p></div>
            <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200"><div class="w-9 h-9 rounded-xl bg-emerald-100 flex items-center justify-center mb-3"><i data-lucide="check-circle-2" class="w-5 h-5 text-emerald-600"></i></div><p class="text-xs font-medium text-slate-500 mb-1">Kondisi Baik</p><p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $machineStats['mesin_baik'] }}</p></div>
            <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200"><div class="w-9 h-9 rounded-xl bg-red-100 flex items-center justify-center mb-3"><i data-lucide="alert-triangle" class="w-5 h-5 text-red-600"></i></div><p class="text-xs font-medium text-slate-500 mb-1">Mesin Rusak</p><p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $machineStats['mesin_rusak'] }}</p></div>
            <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200"><div class="w-9 h-9 rounded-xl bg-amber-100 flex items-center justify-center mb-3"><i data-lucide="wrench" class="w-5 h-5 text-amber-600"></i></div><p class="text-xs font-medium text-slate-500 mb-1">Maintenance</p><p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $machineStats['mesin_maintenance'] }}</p></div>
        @endif
        @if($user->hasPermission('dashboard.shift_stats'))
            <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200"><div class="w-9 h-9 rounded-xl bg-amber-100 flex items-center justify-center mb-3"><i data-lucide="clock" class="w-5 h-5 text-amber-600"></i></div><p class="text-xs font-medium text-slate-500 mb-1">Shift</p><p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $totalShift }}</p></div>
        @endif
    </div>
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

{{-- DISTRIBUSI USER PER ROLE --}}
@if($user->hasPermission('dashboard.users_per_role'))
    <section class="rounded-2xl bg-white border border-slate-200 overflow-hidden mb-4 sm:mb-5">
        <div class="px-4 sm:px-5 py-4 border-b border-slate-100"><h3 class="font-bold text-slate-900">User per Role</h3><p class="text-xs text-slate-500">Distribusi pengguna untuk setiap role</p></div>
        <div class="p-4 sm:p-5 space-y-3">
            @php $userTotal = $userPerRole->sum('users_count') ?: 1; @endphp
            @forelse($userPerRole as $role)
                @php $percent = round(($role->users_count / $userTotal) * 100); @endphp
                <div>
                    <div class="flex items-center justify-between mb-1.5"><span class="text-sm font-medium text-slate-700">{{ $role->nama_role }}</span><span class="text-xs text-slate-500"><strong class="text-slate-900">{{ $role->users_count }}</strong> user</span></div>
                    <div class="h-2 rounded-full bg-slate-100 overflow-hidden"><div class="h-full rounded-full bg-gradient-to-r from-slate-900 to-slate-700" style="width: {{ $percent }}%"></div></div>
                </div>
            @empty
                <p class="text-sm text-slate-400 text-center py-4">Belum ada role.</p>
            @endforelse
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

{{-- CHART ANALITIK LAPORAN --}}
@if($canReportTrend || $canReportStatus)
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-4 sm:gap-5 mb-4 sm:mb-5">
        @if($canReportTrend)
            <section class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
                <div class="px-4 sm:px-5 py-4 border-b border-slate-100"><h3 class="font-bold text-slate-900">Tren Laporan</h3><p class="text-xs text-slate-500">7 hari terakhir, sesuai cakupan data akun</p></div>
                <div class="p-4 sm:p-5"><div class="relative" style="height:280px"><canvas id="dashboardTrendChart"></canvas></div></div>
            </section>
        @endif
        @if($canReportStatus)
            <section class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
                <div class="px-4 sm:px-5 py-4 border-b border-slate-100"><h3 class="font-bold text-slate-900">Laporan per Status</h3><p class="text-xs text-slate-500">Distribusi status sesuai cakupan data akun</p></div>
                <div class="p-4 sm:p-5"><div class="relative" style="height:320px"><canvas id="dashboardStatusChart"></canvas></div></div>
            </section>
        @endif
    </div>
@endif

{{-- TOP MESIN / TOP LINE --}}
@if($canTopMachines || $canTopLines)
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-4 sm:gap-5 mb-4 sm:mb-5">
        @if($canTopMachines)
            <section class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
                <div class="px-4 sm:px-5 py-4 border-b border-slate-100"><h3 class="font-bold text-slate-900">Top 5 Mesin dengan Laporan Terbanyak</h3></div>
                <div class="p-4 sm:p-5">
                    @forelse($topMachines as $item)
                        @php $maxMachine = $topMachines->max('total') ?: 1; $percentMachine = round(($item->total / $maxMachine) * 100); @endphp
                        <div class="py-2.5 {{ !$loop->last ? 'border-b border-slate-100' : '' }}"><div class="flex items-center justify-between gap-3 mb-1.5"><span class="text-sm font-semibold text-slate-800">{{ $loop->iteration }}. {{ $item->mesin?->nama_mesin ?? 'Mesin tidak tersedia' }}</span><span class="text-xs text-slate-500 whitespace-nowrap">{{ $item->total }} laporan</span></div><div class="h-1.5 rounded-full bg-slate-100 overflow-hidden"><div class="h-full rounded-full bg-red-500" style="width: {{ $percentMachine }}%"></div></div></div>
                    @empty <p class="text-sm text-slate-400 text-center py-6">Belum ada data.</p> @endforelse
                </div>
            </section>
        @endif
        @if($canTopLines)
            <section class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
                <div class="px-4 sm:px-5 py-4 border-b border-slate-100"><h3 class="font-bold text-slate-900">Top 5 Line Produksi</h3></div>
                <div class="p-4 sm:p-5">
                    @forelse($topLines as $item)
                        @php $maxLine = $topLines->max('total') ?: 1; $percentLine = round(($item->total / $maxLine) * 100); @endphp
                        <div class="py-2.5 {{ !$loop->last ? 'border-b border-slate-100' : '' }}"><div class="flex items-center justify-between gap-3 mb-1.5"><span class="text-sm font-semibold text-slate-800">{{ $loop->iteration }}. {{ $item->line?->nama_line_produksi ?? 'Line tidak tersedia' }} <span class="block text-xs font-normal text-slate-500">{{ $item->line?->gedung?->nama_gedung ?? '-' }}</span></span><span class="text-xs text-slate-500 whitespace-nowrap">{{ $item->total }} laporan</span></div><div class="h-1.5 rounded-full bg-slate-100 overflow-hidden"><div class="h-full rounded-full bg-indigo-500" style="width: {{ $percentLine }}%"></div></div></div>
                    @empty <p class="text-sm text-slate-400 text-center py-6">Belum ada data.</p> @endforelse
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

@if($canReportTrend || $canReportStatus)
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const trendCanvas = document.getElementById('dashboardTrendChart');
            if (trendCanvas && window.Chart) {
                new Chart(trendCanvas, {
                    type: 'line',
                    data: {
                        labels: @json($trendLabels),
                        datasets: [{
                            label: 'Jumlah Laporan',
                            data: @json($trendData),
                            borderColor: '#3b82f6',
                            backgroundColor: 'rgba(59, 130, 246, 0.1)',
                            borderWidth: 3,
                            fill: true,
                            tension: 0.35,
                        }]
                    },
                    options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
                });
            }

            const statusCanvas = document.getElementById('dashboardStatusChart');
            if (statusCanvas && window.Chart) {
                new Chart(statusCanvas, {
                    type: 'bar',
                    data: {
                        labels: @json($statusLabels),
                        datasets: [{ label: 'Jumlah Laporan', data: @json($statusData), backgroundColor: '#6366f1', borderRadius: 5 }]
                    },
                    options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } }
                });
            }
        });
    </script>
@endif
@endsection
