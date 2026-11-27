@extends('layouts.app')

@section('title', 'Dashboard Leader Area')
@section('heading', 'Dashboard')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- ============================================ --}}
    {{-- HERO                                          --}}
    {{-- ============================================ --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-blue-50/60 p-5 shadow-sm sm:p-8 lg:p-10">
        <div data-parallax="-40" class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 rounded-full bg-blue-200/50 blur-3xl sm:h-72 sm:w-72"></div>
        <div data-parallax="30" class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-emerald-200/40 blur-3xl sm:h-72 sm:w-72"></div>

        <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <div data-reveal class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 px-3 py-1.5 text-xs font-medium text-slate-600 backdrop-blur-md">
                    <i data-lucide="shield-check" class="h-3.5 w-3.5"></i>
                    Leader Area
                </div>

                <h2 data-split class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    Halo, {{ auth()->user()->nama_user }}
                </h2>
                <p data-reveal class="mt-3 text-sm text-slate-500 sm:text-base">
                    Pantau dan verifikasi laporan kerusakan di area tanggung jawab Anda.
                </p>

                {{-- 🆕 Info line penempatan --}}
                @if(isset($assignedLines) && $assignedLines->isNotEmpty())
                    <div data-reveal class="mt-4 flex flex-wrap items-center gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Penempatan:</span>
                        @foreach($assignedLines as $line)
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[11px] font-semibold text-blue-700">
                                <i data-lucide="map-pin" class="h-3 w-3"></i>
                                {{ $line->lineProduksi?->nama_line_produksi ?? 'Line #' . $line->id_line_produksi }}
                            </span>
                        @endforeach
                    </div>
                @endif
            </div>

            @if(auth()->user()->hasAnyPermission(['laporan.verify','laporan.final_verify']))
                <a data-reveal href="{{ route('leader.laporan.index') }}"
                   class="inline-flex shrink-0 items-center justify-center gap-2 self-start rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-slate-900/15 transition hover:-translate-y-0.5 hover:bg-slate-800 lg:self-auto">
                    <i data-lucide="shield-check" class="h-4 w-4"></i>
                    <span>Antrean Verifikasi</span>
                </a>
            @endif
        </div>
    </section>

    {{-- ============================================ --}}
    {{-- 🆕 ALERT BANNER PRIORITY                       --}}
    {{-- ============================================ --}}
    @if(isset($priorityAlerts) && $priorityAlerts->isNotEmpty())
        <section data-reveal class="overflow-hidden rounded-3xl border-2 border-red-300 bg-gradient-to-r from-red-50 to-orange-50 shadow-sm">
            <div class="flex items-center gap-3 border-b border-red-200 bg-red-100/60 px-4 py-3 sm:px-6">
                <span class="relative flex h-9 w-9 items-center justify-center rounded-full bg-red-600">
                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-red-400 opacity-75"></span>
                    <i data-lucide="alert-triangle" class="relative h-4 w-4 text-white"></i>
                </span>
                <div class="flex-1">
                    <h3 class="text-sm font-bold text-red-900">
                        {{ $priorityAlerts->count() }} Tiket Prioritas Menunggu Anda
                    </h3>
                    <p class="text-xs text-red-700 mt-0.5">Kritis / Tinggi — perlu segera diverifikasi.</p>
                </div>
                <a href="{{ route('leader.laporan.index', ['sort' => 'urgency']) }}"
                   class="hidden sm:inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-red-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-red-700">
                    <span>Lihat Semua</span>
                    <i data-lucide="arrow-right" class="h-3 w-3"></i>
                </a>
            </div>
            <div class="divide-y divide-red-100">
                @foreach($priorityAlerts as $alert)
                    @php
                        $isKritis = str_contains(strtolower($alert->tingkat_urgensi ?? ''), 'kritis');
                    @endphp
                    <a href="{{ route('leader.laporan.show', ['laporan' => $alert, 'from' => 'index']) }}"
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

    {{-- ============================================ --}}
    {{-- STATISTIK LAPORAN                             --}}
    {{-- ============================================ --}}
    @if(auth()->user()->hasPermission('dashboard.report_stats'))
        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4 lg:gap-6">
            @foreach([
                ['label' => 'Verifikasi Awal',   'value' => $stats['menunggu_verifikasi'] ?? 0,        'icon' => 'clock',          'bg' => 'bg-amber-100',   'iconColor' => 'text-amber-600'],
                ['label' => 'Verifikasi Akhir',  'value' => $stats['menunggu_verifikasi_akhir'] ?? 0,  'icon' => 'check-circle-2', 'bg' => 'bg-blue-100',    'iconColor' => 'text-blue-600'],
                ['label' => 'Sedang Proses',     'value' => $stats['sedang_proses'] ?? 0,               'icon' => 'wrench',         'bg' => 'bg-purple-100',  'iconColor' => 'text-purple-600'],
                ['label' => 'Selesai',           'value' => $stats['selesai'] ?? 0,                     'icon' => 'check-check',    'bg' => 'bg-emerald-100', 'iconColor' => 'text-emerald-600'],
            ] as $stat)
                <div data-reveal class="group relative rounded-3xl border border-slate-200/70 bg-white p-4 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg sm:p-6">
                    {{-- 🆕 Indikator berkedip untuk yang masih menunggu --}}
                    @if(in_array($stat['label'], ['Verifikasi Awal', 'Verifikasi Akhir']) && $stat['value'] > 0)
                        <span class="absolute right-3 top-3 flex h-2 w-2">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-amber-400 opacity-75"></span>
                            <span class="relative inline-flex h-2 w-2 rounded-full bg-amber-500"></span>
                        </span>
                    @endif
                    <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-2xl {{ $stat['bg'] }} transition group-hover:scale-110">
                        <i data-lucide="{{ $stat['icon'] }}" class="h-6 w-6 {{ $stat['iconColor'] }}"></i>
                    </div>
                    <p class="mb-1 text-xs font-medium text-slate-500 sm:text-sm">{{ $stat['label'] }}</p>
                    <p data-count="{{ $stat['value'] }}" class="text-2xl font-bold text-slate-900 sm:text-3xl">{{ $stat['value'] }}</p>
                </div>
            @endforeach
        </div>
    @endif

    {{-- ============================================ --}}
    {{-- 🆕 PERFORMANCE STRIP                          --}}
    {{-- ============================================ --}}
    <section data-reveal class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
        {{-- Verifikasi minggu ini --}}
        <div class="rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white to-indigo-50/40 p-4 shadow-sm sm:p-5">
            <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-indigo-700">
                <i data-lucide="activity" class="h-3.5 w-3.5"></i>
                Verifikasi Minggu Ini
            </div>
            <p class="mt-2 text-3xl font-extrabold text-slate-900">{{ $totalWeek ?? 0 }}</p>
            <p class="text-[11px] text-slate-500 mt-1">Laporan berhasil Anda proses</p>
        </div>

        {{-- Rata-rata waktu verifikasi --}}
        <div class="rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white to-emerald-50/40 p-4 shadow-sm sm:p-5">
            <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-emerald-700">
                <i data-lucide="timer" class="h-3.5 w-3.5"></i>
                Rata-rata Verifikasi
            </div>
            <p class="mt-2 text-3xl font-extrabold text-slate-900">
                @if(!empty($avgVerifyMinutes))
                    @if($avgVerifyMinutes >= 60)
                        {{ round($avgVerifyMinutes / 60, 1) }} <span class="text-base font-semibold text-slate-500">jam</span>
                    @else
                        {{ round($avgVerifyMinutes) }} <span class="text-base font-semibold text-slate-500">menit</span>
                    @endif
                @else
                    —
                @endif
            </p>
            <p class="text-[11px] text-slate-500 mt-1">Dari lapor → verifikasi awal</p>
        </div>

        {{-- Jumlah line yang dipegang --}}
        <div class="rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white to-blue-50/40 p-4 shadow-sm sm:p-5">
            <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-blue-700">
                <i data-lucide="map-pin" class="h-3.5 w-3.5"></i>
                Line Penempatan
            </div>
            <p class="mt-2 text-3xl font-extrabold text-slate-900">{{ $assignedLines->count() ?? 0 }}</p>
            <p class="text-[11px] text-slate-500 mt-1">Line yang menjadi tanggung jawab Anda</p>
        </div>
    </section>

    <div class="grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-3 lg:gap-6">

        {{-- ============================================ --}}
        {{-- PIE CHART STATUS VERIFIKASI                   --}}
        {{-- ============================================ --}}
        @if(auth()->user()->hasPermission('dashboard.report_stats'))
            <section data-reveal class="lg:col-span-1 rounded-3xl border border-slate-200/70 bg-white p-4 shadow-sm sm:p-6">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Status Verifikasi</h3>
                        <p class="mt-1 text-xs text-slate-500">Ringkasan laporan yang perlu ditangani.</p>
                    </div>
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl border border-slate-200 bg-slate-50">
                        <i data-lucide="pie-chart" class="h-5 w-5 text-indigo-600"></i>
                    </span>
                </div>
                <div class="relative mx-auto" style="height: 250px; width: 100%; max-width: 300px;">
                    <canvas id="leaderStatusChart"></canvas>
                    <div class="pointer-events-none absolute inset-x-0 top-[38%] text-center">
                        <p class="text-2xl font-extrabold text-slate-900">
                            {{ ($stats['menunggu_verifikasi'] ?? 0) + ($stats['menunggu_verifikasi_akhir'] ?? 0) }}
                        </p>
                        <p class="text-[10px] font-medium uppercase tracking-wide text-slate-500">Perlu Aksi</p>
                    </div>
                </div>
            </section>
        @endif

        {{-- ============================================ --}}
        {{-- 🆕 GRAFIK AKTIVITAS 7 HARI                     --}}
        {{-- ============================================ --}}
        @if(auth()->user()->hasPermission('dashboard.report_stats'))
            <section data-reveal class="lg:col-span-2 rounded-3xl border border-slate-200/70 bg-white p-4 shadow-sm sm:p-6">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Aktivitas 7 Hari Terakhir</h3>
                        <p class="mt-1 text-xs text-slate-500">Jumlah verifikasi yang Anda lakukan per hari.</p>
                    </div>
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl border border-slate-200 bg-slate-50">
                        <i data-lucide="trending-up" class="h-5 w-5 text-emerald-600"></i>
                    </span>
                </div>
                <div class="relative w-full" style="height: 250px;">
                    <canvas id="leaderActivityChart"></canvas>
                </div>
            </section>
        @endif
    </div>

    {{-- ============================================ --}}
    {{-- AKSI CEPAT + 🆕 TOP MESIN BERMASALAH          --}}
    {{-- ============================================ --}}
    <div class="grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-3 lg:gap-6">
        <section data-reveal class="lg:col-span-2 rounded-3xl border border-slate-200/70 bg-white p-4 shadow-sm sm:p-6 flex flex-col">
            <div class="mb-4 flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-slate-900">
                    <i data-lucide="zap" class="h-5 w-5 text-brand-300"></i>
                </span>
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Aksi Cepat</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Akses menu yang sering Anda gunakan.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 flex-1">
                @if(auth()->user()->hasAnyPermission(['laporan.verify','laporan.final_verify']))
                    <a href="{{ route('leader.laporan.index') }}" class="group flex items-center gap-3 rounded-2xl border border-slate-200 bg-slate-900 p-4 transition duration-300 hover:-translate-y-1 hover:bg-slate-800 hover:shadow-lg">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/10">
                            <i data-lucide="inbox" class="h-6 w-6 text-white"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-bold text-white">Antrean Verifikasi</p>
                            <p class="text-[11px] text-slate-300 mt-0.5">Laporan yang butuh persetujuan</p>
                        </div>
                        <i data-lucide="arrow-right" class="h-4 w-4 text-white/50 group-hover:text-white transition"></i>
                    </a>
                @endif

                <a href="{{ route('leader.laporan.history') }}" class="group flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 transition duration-300 hover:-translate-y-1 hover:border-slate-300 hover:shadow-lg">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-100">
                        <i data-lucide="history" class="h-6 w-6 text-blue-600"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-bold text-slate-900">Riwayat Verifikasi</p>
                        <p class="text-[11px] text-slate-500 mt-0.5">Laporan yang sudah Anda proses</p>
                    </div>
                    <i data-lucide="arrow-right" class="h-4 w-4 text-slate-300 group-hover:text-slate-900 transition"></i>
                </a>

                <a href="{{ route('profile.password') }}" class="group flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 transition duration-300 hover:-translate-y-1 hover:border-slate-300 hover:shadow-lg sm:col-span-2">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-purple-100">
                        <i data-lucide="key-round" class="h-6 w-6 text-purple-600"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-bold text-slate-900">Ganti Password</p>
                        <p class="text-[11px] text-slate-500 mt-0.5">Perbarui keamanan akun Anda</p>
                    </div>
                    <i data-lucide="arrow-right" class="h-4 w-4 text-slate-300 group-hover:text-slate-900 transition"></i>
                </a>
            </div>
        </section>

        {{-- 🆕 Top mesin bermasalah --}}
        @if(auth()->user()->hasPermission('dashboard.report_stats'))
            <section data-reveal class="lg:col-span-1 rounded-3xl border border-slate-200/70 bg-white p-4 shadow-sm sm:p-6">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Top Mesin Bermasalah</h3>
                        <p class="mt-1 text-xs text-slate-500">5 mesin dengan laporan aktif terbanyak.</p>
                    </div>
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl border border-slate-200 bg-slate-50">
                        <i data-lucide="cpu" class="h-5 w-5 text-rose-600"></i>
                    </span>
                </div>

                @if(isset($topMachines) && $topMachines->isNotEmpty())
                    @php $maxTotal = $topMachines->max('total') ?: 1; @endphp
                    <ul class="space-y-3">
                        @foreach($topMachines as $row)
                            <li>
                                <div class="flex items-center justify-between text-xs mb-1">
                                    <span class="font-semibold text-slate-800 truncate">{{ $row->mesin?->nama_mesin ?? '-' }}</span>
                                    <span class="font-bold text-slate-900 ml-2">{{ $row->total }}×</span>
                                </div>
                                <div class="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full rounded-full bg-gradient-to-r from-rose-500 to-orange-400"
                                         style="width: {{ ($row->total / $maxTotal) * 100 }}%"></div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="flex flex-col items-center gap-2 py-8 text-slate-400">
                        <i data-lucide="check-circle" class="h-8 w-8"></i>
                        <p class="text-sm">Semua mesin aman.</p>
                    </div>
                @endif
            </section>
        @endif
    </div>

    {{-- ============================================ --}}
    {{-- TABEL LAPORAN TERBARU                         --}}
    {{-- ============================================ --}}
    @if(auth()->user()->hasPermission('dashboard.recent_reports'))
        <section data-reveal class="rounded-3xl border border-slate-200/70 bg-white shadow-sm overflow-hidden">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-5 sm:px-6">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900">
                        <i data-lucide="list" class="h-5 w-5 text-brand-300"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Laporan Terbaru di Area Anda</h3>
                        <p class="text-sm text-slate-500">Laporan terakhir yang perlu diverifikasi.</p>
                    </div>
                </div>
                @if(auth()->user()->hasAnyPermission(['laporan.verify','laporan.final_verify']))
                    <a href="{{ route('leader.laporan.index') }}" class="hidden sm:inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                        <span>Lihat Semua</span>
                        <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                    </a>
                @endif
            </div>

            <div class="-mx-4 overflow-x-auto sm:mx-0">
                <table class="w-full min-w-[800px] text-sm sm:min-w-0">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Tiket</th>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Pelapor</th>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Mesin</th>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Line</th>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Status</th>
                            @if(auth()->user()->hasAnyPermission(['laporan.verify','laporan.final_verify']))
                                <th class="px-4 py-3 text-right text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recent as $item)
                            <tr class="border-t border-slate-100 transition hover:bg-slate-50/60">
                                <td class="px-4 py-4 align-middle">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900 text-brand-300">
                                            <i data-lucide="ticket" class="h-5 w-5"></i>
                                        </div>
                                        <span class="font-mono font-semibold text-slate-900 whitespace-nowrap">{{ $item->nomor_tiket }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-4 align-middle text-sm text-slate-700 whitespace-nowrap">{{ $item->user?->nama_user ?? '-' }}</td>
                                <td class="px-4 py-4 align-middle text-sm text-slate-700 whitespace-nowrap">{{ $item->mesin?->nama_mesin ?? '-' }}</td>
                                <td class="px-4 py-4 align-middle text-sm text-slate-700 whitespace-nowrap">{{ $item->line?->nama_line_produksi ?? '-' }}</td>
                                <td class="px-4 py-4 align-middle">
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-700 whitespace-nowrap">{{ $item->statusLabel() }}</span>
                                </td>
                                @if(auth()->user()->hasAnyPermission(['laporan.verify','laporan.final_verify']))
                                    <td class="px-4 py-4 text-right align-middle">
                                        <a href="{{ route('leader.laporan.show', ['laporan' => $item, 'from' => 'index']) }}" class="inline-flex items-center gap-1 rounded-xl bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-slate-800">
                                            <i data-lucide="eye" class="h-3 w-3"></i>
                                            <span>Detail</span>
                                        </a>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ auth()->user()->hasAnyPermission(['laporan.verify','laporan.final_verify']) ? 6 : 5 }}" class="py-14 text-center">
                                    <div class="flex flex-col items-center gap-2 text-slate-400">
                                        <span class="flex h-16 w-16 items-center justify-center rounded-3xl bg-slate-50">
                                            <i data-lucide="inbox" class="h-8 w-8"></i>
                                        </span>
                                        <p class="text-sm">Belum ada laporan di area Anda.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif

</div>
@endsection

@push('scripts')
    @include('partials.motion')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof Chart === 'undefined') return;

            Chart.defaults.font.family = "'Inter', sans-serif";
            Chart.defaults.color = '#64748b';

            // --- Doughnut: Status Verifikasi ---
            const statusCtx = document.getElementById('leaderStatusChart');
            if (statusCtx) {
                new Chart(statusCtx, {
                    type: 'doughnut',
                    data: {
                        labels: ['Menunggu Awal', 'Menunggu Akhir', 'Selesai'],
                        datasets: [{
                            data: [
                                {{ $stats['menunggu_verifikasi'] ?? 0 }},
                                {{ $stats['menunggu_verifikasi_akhir'] ?? 0 }},
                                {{ $stats['selesai'] ?? 0 }}
                            ],
                            backgroundColor: ['#f59e0b', '#3b82f6', '#10b981'],
                            borderWidth: 4, borderColor: '#ffffff', borderRadius: 8, hoverOffset: 6
                        }]
                    },
                    options: {
                        responsive: true, maintainAspectRatio: false, cutout: '75%',
                        plugins: {
                            legend: { position: 'bottom', labels: { usePointStyle: true, padding: 20 } }
                        }
                    }
                });
            }

            // --- 🆕 Line: Aktivitas 7 hari ---
            const activityCtx = document.getElementById('leaderActivityChart');
            if (activityCtx) {
                const labels = {!! json_encode($weeklyActivity->pluck('label') ?? []) !!};
                const data   = {!! json_encode($weeklyActivity->pluck('count') ?? []) !!};

                new Chart(activityCtx, {
                    type: 'line',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Verifikasi',
                            data: data,
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16, 185, 129, 0.12)',
                            fill: true,
                            tension: 0.35,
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
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: '#0f172a',
                                padding: 10,
                                cornerRadius: 8,
                                displayColors: false,
                                callbacks: {
                                    label: (ctx) => `${ctx.parsed.y} verifikasi`
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: { precision: 0, stepSize: 1 },
                                grid: { color: '#f1f5f9', drawBorder: false }
                            },
                            x: { grid: { display: false } }
                        }
                    }
                });
            }
        });
    </script>
@endpush