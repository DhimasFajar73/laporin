@extends('layouts.app')

@section('title', 'Dashboard CEO')
@section('heading', 'Dashboard')
@section('bare_content', '1')

@section('content')
<style>
    [data-split]:not(.is-split) { visibility: hidden; }
    .split-word { display: inline-block; overflow: hidden; vertical-align: top; padding-bottom: .12em; margin-bottom: -.12em; }
    .split-inner { display: inline-block; will-change: transform; }
    .glass-chip { backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); }
</style>

@php
    $user = auth()->user();
    $hasReportStats = $user->hasPermission('dashboard.report_stats');
    $hasTrend = $user->hasPermission('dashboard.report_trend');
    $hasStatus = $user->hasPermission('dashboard.report_status');
    $hasTopMachines = $user->hasPermission('dashboard.top_machines');
    $hasTopLines = $user->hasPermission('dashboard.top_lines');

    // Ambil data dari controller dengan fallback default
    $startDate = $startDate ?? now()->subDays(30)->format('Y-m-d');
    $endDate = $endDate ?? now()->format('Y-m-d');
@endphp

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- ============ HERO / OVERVIEW ============ --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-blue-50/60 p-5 sm:p-8 lg:p-10 shadow-sm">
        <div data-parallax="-40" class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 sm:h-72 sm:w-72 rounded-full bg-emerald-200/50 blur-3xl"></div>
        <div data-parallax="30" class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 sm:h-72 sm:w-72 rounded-full bg-blue-200/50 blur-3xl"></div>
        <div data-parallax="-20" class="pointer-events-none absolute top-10 left-10 h-32 w-32 rounded-full bg-purple-200/40 blur-2xl"></div>

        <div class="relative z-10 flex flex-col gap-6 xl:flex-row xl:items-end xl:justify-between">
            <div class="max-w-2xl">
                <div class="glass-chip inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 px-3 py-1.5 text-xs font-medium text-slate-600" data-reveal>
                    <i data-lucide="shield-check" class="h-3.5 w-3.5"></i>
                    Executive Dashboard
                </div>

                <h2 data-split class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    Selamat datang, {{ $user->nama_user }}
                </h2>
                <p class="mt-3 text-sm text-slate-500 sm:text-base" data-reveal>
                    Ringkasan performa pemeliharaan mesin dan analitik laporan seluruh pabrik.
                </p>
            </div>

            {{-- Filter Tanggal (Hanya jika punya akses trend/status) --}}
            @if($hasTrend || $hasStatus)
                <div data-reveal class="glass-chip w-full rounded-2xl border border-white/80 bg-white/70 p-3 shadow-sm xl:w-auto xl:min-w-[400px]">
                    <form action="{{ route('ceo.laporan.index') }}" method="GET" class="flex flex-col gap-2 sm:flex-row sm:items-end">
                        <label class="block flex-1">
                            <span class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Dari</span>
                            <input type="date" name="start_date" value="{{ $startDate }}"
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                        </label>
                        <label class="block flex-1">
                            <span class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Sampai</span>
                            <input type="date" name="end_date" value="{{ $endDate }}"
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                        </label>
                        <button type="submit" class="shrink-0 rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white transition hover:bg-slate-800">
                            Terapkan
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </section>

    {{-- ============ STATISTIK UTAMA ============ --}}
    @if($hasReportStats)
        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
            @foreach([
                ['label' => 'Total Laporan', 'value' => $stats['total_laporan'] ?? 0, 'icon' => 'file-text', 'bg' => 'bg-blue-100', 'color' => 'text-blue-600'],
                ['label' => 'Bulan Ini', 'value' => $stats['laporan_bulan_ini'] ?? 0, 'icon' => 'calendar', 'bg' => 'bg-indigo-100', 'color' => 'text-indigo-600'],
                ['label' => 'Sedang Proses', 'value' => $stats['sedang_proses'] ?? 0, 'icon' => 'activity', 'bg' => 'bg-purple-100', 'color' => 'text-purple-600'],
                ['label' => 'Selesai', 'value' => $stats['selesai'] ?? 0, 'icon' => 'check-circle-2', 'bg' => 'bg-emerald-100', 'color' => 'text-emerald-600'],
            ] as $stat)
                <div data-reveal class="group rounded-3xl border border-slate-200/70 bg-white p-4 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg sm:p-5">
                    <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-2xl {{ $stat['bg'] }} transition group-hover:scale-110">
                        <i data-lucide="{{ $stat['icon'] }}" class="h-5 w-5 {{ $stat['color'] }}"></i>
                    </div>
                    <p class="mb-1 text-xs font-medium text-slate-500">{{ $stat['label'] }}</p>
                    <p data-count="{{ $stat['value'] }}" class="text-2xl font-bold tabular-nums text-slate-900 sm:text-3xl">{{ $stat['value'] }}</p>
                </div>
            @endforeach
        </div>
    @endif

    {{-- ============ GRID CHART (KIRI) & TOP LISTS (KANAN) ============ --}}
    <div class="grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-3 lg:gap-6">

        {{-- KOLOM KIRI (2/3) --}}
        <div class="space-y-4 sm:space-y-5 lg:col-span-2 lg:space-y-6">
            
            {{-- Chart Trend --}}
            @if($hasTrend)
                <section data-reveal class="rounded-3xl border border-slate-200/70 bg-white p-4 shadow-sm sm:p-6">
                    <div class="mb-4 flex items-start justify-between gap-3 sm:mb-6">
                        <div>
                            <h3 data-split class="text-lg font-bold text-slate-900 sm:text-xl">Tren Laporan</h3>
                            <p class="mt-1 text-xs text-slate-500 sm:text-sm">Berdasarkan rentang tanggal yang dipilih.</p>
                        </div>
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl border border-slate-200 bg-slate-50"><i data-lucide="trending-up" class="h-5 w-5 text-blue-600"></i></span>
                    </div>
                    <div style="position: relative; height: 300px; width: 100%;">
                        <canvas id="trendChart"></canvas>
                    </div>
                </section>
            @endif

            {{-- Chart Status --}}
            @if($hasStatus)
                <section data-reveal class="rounded-3xl border border-slate-200/70 bg-white p-4 shadow-sm sm:p-6">
                    <div class="mb-4 flex items-start justify-between gap-3 sm:mb-6">
                        <div>
                            <h3 data-split class="text-lg font-bold text-slate-900 sm:text-xl">Laporan per Status</h3>
                            <p class="mt-1 text-xs text-slate-500 sm:text-sm">Distribusi status laporan saat ini.</p>
                        </div>
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl border border-slate-200 bg-slate-50"><i data-lucide="bar-chart-3" class="h-5 w-5 text-indigo-600"></i></span>
                    </div>
                    <div style="position: relative; height: 300px; width: 100%;">
                        <canvas id="statusChart"></canvas>
                    </div>
                </section>
            @endif
        </div>

        {{-- KOLOM KANAN (1/3) --}}
        <div class="space-y-4 sm:space-y-5 lg:space-y-6">

            {{-- Top 5 Mesin (Tabel / Card View) --}}
            @if($hasTopMachines)
                <section data-reveal class="rounded-3xl border border-slate-200/70 bg-white shadow-sm overflow-hidden">
                    <div class="flex items-center gap-3 border-b border-slate-100 p-4 sm:p-5">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-red-50 ring-1 ring-red-100">
                            <i data-lucide="cpu" class="h-5 w-5 text-red-600"></i>
                        </span>
                        <div class="min-w-0">
                            <h3 class="font-bold text-slate-900">Top 5 Mesin</h3>
                            <p class="text-[11px] text-slate-500">Paling sering rusak</p>
                        </div>
                    </div>

                    <div class="divide-y divide-slate-100">
                        @forelse($topMesin as $index => $item)
                            <div class="flex items-center gap-3 p-4 transition hover:bg-slate-50/60">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-[10px] font-bold text-slate-600">
                                    {{ $index + 1 }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-slate-800">{{ $item->mesin?->nama_mesin ?? 'Mesin tidak tersedia' }}</p>
                                    <p class="truncate text-[10px] text-slate-400">{{ $item->mesin?->kode_mesin ?? '-' }}</p>
                                </div>
                                <span class="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-700">
                                    {{ $item->total }} Laporan
                                </span>
                            </div>
                        @empty
                            <div class="p-6 text-center text-xs text-slate-400">Belum ada data laporan.</div>
                        @endforelse
                    </div>
                </section>
            @endif

            {{-- Top 5 Line (Tabel / Card View) --}}
            @if($hasTopLines)
                <section data-reveal class="rounded-3xl border border-slate-200/70 bg-white shadow-sm overflow-hidden">
                    <div class="flex items-center gap-3 border-b border-slate-100 p-4 sm:p-5">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-indigo-50 ring-1 ring-indigo-100">
                            <i data-lucide="git-branch" class="h-5 w-5 text-indigo-600"></i>
                        </span>
                        <div class="min-w-0">
                            <h3 class="font-bold text-slate-900">Top 5 Line</h3>
                            <p class="text-[11px] text-slate-500">Laporan terbanyak</p>
                        </div>
                    </div>

                    <div class="divide-y divide-slate-100">
                        @forelse($topLine as $index => $item)
                            <div class="flex items-center gap-3 p-4 transition hover:bg-slate-50/60">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-[10px] font-bold text-slate-600">
                                    {{ $index + 1 }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-slate-800">{{ $item->line?->nama_line_produksi ?? 'Line tidak tersedia' }}</p>
                                    <p class="truncate text-[10px] text-slate-400">{{ $item->line?->kode_line ?? '-' }}</p>
                                </div>
                                <span class="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-700">
                                    {{ $item->total }} Laporan
                                </span>
                            </div>
                        @empty
                            <div class="p-6 text-center text-xs text-slate-400">Belum ada data laporan.</div>
                        @endforelse
                    </div>
                </section>
            @endif
        </div>

    </div>
</div>
@endsection

@push('scripts')
{{-- Chart.js --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
{{-- GSAP + ScrollTrigger + Lenis --}}
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/lenis@1.1.20/dist/lenis.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function () {

        /* =====================================================
         *  ANIMASI: Lenis + GSAP + ScrollTrigger
         * ===================================================== */
        const splitEls = document.querySelectorAll('[data-split]');
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (typeof gsap === 'undefined' || typeof ScrollTrigger === 'undefined' || reduceMotion) {
            splitEls.forEach(el => el.classList.add('is-split'));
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
                start: 'top 90%',
                onEnter: function (batch) {
                    gsap.to(batch, { y: 0, opacity: 1, duration: 0.8, ease: 'power3.out', stagger: 0.1, overwrite: true });
                }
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

        /* =====================================================
         *  CHART.JS
         * ===================================================== */
        if (typeof Chart === 'undefined') return;

        Chart.defaults.font.family = "'Inter', sans-serif";
        Chart.defaults.color = '#64748b';

        const darkTooltip = {
            backgroundColor: '#0f172a', titleColor: '#ffffff', bodyColor: '#e2e8f0',
            padding: 12, cornerRadius: 12, boxPadding: 6, usePointStyle: true
        };
        const anim = { duration: 1200, easing: 'easeOutQuart' };
        const gridColor = '#f1f5f9';

        // 1. Chart Trend
        const trendCtx = document.getElementById('trendChart');
        if (trendCtx) {
            new Chart(trendCtx, {
                type: 'line',
                data: {
                    labels: @json($trendLabels ?? []),
                    datasets: [{
                        label: 'Laporan Masuk',
                        data: @json($trendData ?? []),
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

        // 2. Chart Status
        const statusCtx = document.getElementById('statusChart');
        if (statusCtx) {
            new Chart(statusCtx, {
                type: 'bar',
                data: {
                    labels: @json($statusLabels ?? []),
                    datasets: [{
                        label: 'Jumlah Laporan',
                        data: @json($statusData ?? []),
                        backgroundColor: 'rgba(99, 102, 241, 0.85)',
                        borderRadius: 8, borderSkipped: false, maxBarThickness: 28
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
    });
</script>
@endpush