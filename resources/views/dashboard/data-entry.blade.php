@extends('layouts.app')

@section('title', 'Dashboard Data Entry')
@section('heading', 'Dashboard')
@section('bare_content', '1')

@section('content')
<style>
    /* Split text per kata (dipakai GSAP) */
    [data-split]:not(.is-split) { visibility: hidden; }
    .split-word { display: inline-block; overflow: hidden; vertical-align: top; padding-bottom: .12em; margin-bottom: -.12em; }
    .split-inner { display: inline-block; will-change: transform; }
    .glass-chip { backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); }
</style>

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- ============ HERO / OVERVIEW ============ --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-blue-50/60 p-5 sm:p-8 lg:p-10 shadow-sm">
        {{-- Blob dekoratif (parallax) --}}
        <div data-parallax="-40" class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 sm:h-72 sm:w-72 rounded-full bg-emerald-200/50 blur-3xl"></div>
        <div data-parallax="30" class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 sm:h-72 sm:w-72 rounded-full bg-blue-200/50 blur-3xl"></div>
        <div data-parallax="-20" class="pointer-events-none absolute top-10 left-10 h-32 w-32 rounded-full bg-purple-200/40 blur-2xl"></div>

        <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <div class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 px-3 py-1.5 text-xs font-medium text-slate-600 glass-chip" data-reveal>
                    <i data-lucide="calendar" class="h-3.5 w-3.5"></i>
                    {{ now()->translatedFormat('l, d F Y') }}
                </div>

                <h2 data-split class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    Selamat datang, {{ auth()->user()->nama_user }}
                </h2>
                <p class="mt-3 text-sm text-slate-500 sm:text-base" data-reveal>
                    Kelola data master, user, dan hak akses sistem LaporIN dengan mudah dalam satu tempat.
                </p>
            </div>

            {{-- Glass chips: ringkasan user --}}
            @if(auth()->user()->hasPermission('dashboard.user_stats'))
                <div class="flex flex-wrap gap-2 sm:gap-3" data-reveal>
                    <div class="glass-chip flex items-center gap-2.5 rounded-2xl border border-white/80 bg-white/60 px-3.5 py-2.5 shadow-sm">
                        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-blue-100"><i data-lucide="users" class="h-4 w-4 text-blue-600"></i></span>
                        <div><p class="text-[10px] font-medium uppercase tracking-wide text-slate-500">Total User</p><p class="text-base font-bold leading-none text-slate-900">{{ $stats['total_user'] ?? 0 }}</p></div>
                    </div>
                    <div class="glass-chip flex items-center gap-2.5 rounded-2xl border border-white/80 bg-white/60 px-3.5 py-2.5 shadow-sm">
                        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-100"><i data-lucide="user-check" class="h-4 w-4 text-emerald-600"></i></span>
                        <div><p class="text-[10px] font-medium uppercase tracking-wide text-slate-500">Aktif</p><p class="text-base font-bold leading-none text-slate-900">{{ $stats['user_aktif'] ?? 0 }}</p></div>
                    </div>
                    <div class="glass-chip flex items-center gap-2.5 rounded-2xl border border-white/80 bg-white/60 px-3.5 py-2.5 shadow-sm">
                        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-red-100"><i data-lucide="user-x" class="h-4 w-4 text-red-600"></i></span>
                        <div><p class="text-[10px] font-medium uppercase tracking-wide text-slate-500">Nonaktif</p><p class="text-base font-bold leading-none text-slate-900">{{ $stats['user_nonaktif'] ?? 0 }}</p></div>
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- ============ GRID UTAMA (2/3 kiri + 1/3 kanan) ============ --}}
    <div class="grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-3 lg:gap-6">

        {{-- ---------- KOLOM KIRI ---------- --}}
        <div class="space-y-4 sm:space-y-5 lg:col-span-2 lg:space-y-6">

            {{-- Statistik master --}}
            @if(auth()->user()->hasAnyPermission(['dashboard.role_stats','dashboard.gedung_stats','dashboard.line_stats','dashboard.machine_stats','dashboard.shift_stats']))
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 xl:grid-cols-5">
                    @if(auth()->user()->hasPermission('dashboard.role_stats'))
                        <div data-reveal class="group rounded-3xl border border-slate-200/70 bg-white p-4 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg sm:p-5">
                            <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-2xl bg-purple-100 transition group-hover:scale-110"><i data-lucide="shield" class="h-5 w-5 text-purple-600"></i></div>
                            <p class="mb-1 text-xs font-medium text-slate-500">Total Role</p>
                            <p data-count="{{ $stats['total_role'] ?? 0 }}" class="text-2xl font-bold text-slate-900 sm:text-3xl">{{ $stats['total_role'] ?? 0 }}</p>
                        </div>
                    @endif
                    @if(auth()->user()->hasPermission('dashboard.gedung_stats'))
                        <div data-reveal class="group rounded-3xl border border-slate-200/70 bg-white p-4 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg sm:p-5">
                            <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-2xl bg-sky-100 transition group-hover:scale-110"><i data-lucide="building-2" class="h-5 w-5 text-sky-600"></i></div>
                            <p class="mb-1 text-xs font-medium text-slate-500">Gedung</p>
                            <p data-count="{{ $stats['total_gedung'] ?? 0 }}" class="text-2xl font-bold text-slate-900 sm:text-3xl">{{ $stats['total_gedung'] ?? 0 }}</p>
                        </div>
                    @endif
                    @if(auth()->user()->hasPermission('dashboard.line_stats'))
                        <div data-reveal class="group rounded-3xl border border-slate-200/70 bg-white p-4 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg sm:p-5">
                            <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-2xl bg-indigo-100 transition group-hover:scale-110"><i data-lucide="git-branch" class="h-5 w-5 text-indigo-600"></i></div>
                            <p class="mb-1 text-xs font-medium text-slate-500">Line Produksi</p>
                            <p data-count="{{ $stats['total_line'] ?? 0 }}" class="text-2xl font-bold text-slate-900 sm:text-3xl">{{ $stats['total_line'] ?? 0 }}</p>
                        </div>
                    @endif
                    @if(auth()->user()->hasPermission('dashboard.machine_stats'))
                        <div data-reveal class="group rounded-3xl border border-slate-200/70 bg-white p-4 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg sm:p-5">
                            <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-2xl bg-slate-100 transition group-hover:scale-110"><i data-lucide="cpu" class="h-5 w-5 text-slate-600"></i></div>
                            <p class="mb-1 text-xs font-medium text-slate-500">Mesin</p>
                            <p data-count="{{ $stats['total_mesin'] ?? 0 }}" class="text-2xl font-bold text-slate-900 sm:text-3xl">{{ $stats['total_mesin'] ?? 0 }}</p>
                        </div>
                    @endif
                    @if(auth()->user()->hasPermission('dashboard.shift_stats'))
                        <div data-reveal class="group rounded-3xl border border-slate-200/70 bg-white p-4 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg sm:p-5">
                            <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-2xl bg-amber-100 transition group-hover:scale-110"><i data-lucide="clock" class="h-5 w-5 text-amber-600"></i></div>
                            <p class="mb-1 text-xs font-medium text-slate-500">Shift</p>
                            <p data-count="{{ $stats['total_shift'] ?? 0 }}" class="text-2xl font-bold text-slate-900 sm:text-3xl">{{ $stats['total_shift'] ?? 0 }}</p>
                        </div>
                    @endif
                </div>
            @endif

            {{-- Chart Perbandingan Master Data --}}
            <section data-reveal class="rounded-3xl border border-slate-200/70 bg-white p-4 shadow-sm sm:p-6">
                <div class="mb-4 flex items-start justify-between gap-3 sm:mb-6">
                    <div>
                        <h3 data-split class="text-lg font-bold text-slate-900 sm:text-xl">Perbandingan Data Master</h3>
                        <p class="mt-1 text-xs text-slate-500 sm:text-sm">Jumlah role, gedung, line, mesin, dan shift dalam sistem.</p>
                    </div>
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl border border-slate-200 bg-slate-50"><i data-lucide="bar-chart-3" class="h-5 w-5 text-blue-600"></i></span>
                </div>
                <div style="position: relative; height: 300px; width: 100%;">
                    <canvas id="masterChart"></canvas>
                </div>
            </section>

            {{-- User per role --}}
            @if(auth()->user()->hasPermission('dashboard.users_per_role'))
                <section data-reveal class="rounded-3xl border border-slate-200/70 bg-white p-4 shadow-sm sm:p-6">
                    <div class="mb-4 flex items-start justify-between gap-3 sm:mb-6">
                        <div>
                            <h3 data-split class="text-lg font-bold text-slate-900 sm:text-xl">User per Role</h3>
                            <p class="mt-1 text-xs text-slate-500 sm:text-sm">Distribusi pengguna berdasarkan hak akses.</p>
                        </div>
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl border border-slate-200 bg-slate-50"><i data-lucide="pie-chart" class="h-5 w-5 text-purple-600"></i></span>
                    </div>

                    <div class="grid grid-cols-1 items-center gap-6 md:grid-cols-2">
                        <div class="space-y-4">
                            @forelse($userPerRole as $role)
                                @php $total = $userPerRole->sum('users_count') ?: 1; $persen = round(($role->users_count / $total) * 100); @endphp
                                <div>
                                    <div class="mb-1.5 flex items-center justify-between">
                                        <span class="text-sm font-medium text-slate-700">{{ $role->nama_role }}</span>
                                        <span class="text-xs text-slate-500"><strong class="text-slate-900">{{ $role->users_count }}</strong> user · {{ $persen }}%</span>
                                    </div>
                                    <div class="h-2.5 overflow-hidden rounded-full bg-slate-100">
                                        <div data-bar class="h-full rounded-full bg-gradient-to-r from-slate-900 to-slate-600" style="width: {{ $persen }}%"></div>
                                    </div>
                                </div>
                            @empty
                                <p class="py-4 text-center text-sm text-slate-400">Belum ada role.</p>
                            @endforelse
                        </div>

                        <div class="relative flex w-full justify-center" style="height: 280px;">
                            <canvas id="roleChart"></canvas>
                        </div>
                    </div>
                </section>
            @endif
        </div>

        {{-- ---------- KOLOM KANAN ---------- --}}
        <div class="space-y-4 sm:space-y-5 lg:space-y-6">

            {{-- Chart Status User --}}
            <section data-reveal class="rounded-3xl border border-slate-200/70 bg-white p-4 shadow-sm sm:p-6">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <div>
                        <h3 data-split class="text-lg font-bold text-slate-900 sm:text-xl">Status Pengguna</h3>
                        <p class="mt-1 text-xs text-slate-500">Perbandingan user aktif dan nonaktif.</p>
                    </div>
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl border border-slate-200 bg-slate-50"><i data-lucide="pie-chart" class="h-5 w-5 text-emerald-600"></i></span>
                </div>
                <div class="relative mx-auto" style="height: 260px; width: 100%; max-width: 320px;">
                    <canvas id="userChart"></canvas>
                    <div class="pointer-events-none absolute inset-x-0 top-[38%] text-center">
                        <p class="text-2xl font-extrabold text-slate-900">{{ $stats['total_user'] ?? (($stats['user_aktif'] ?? 0) + ($stats['user_nonaktif'] ?? 0)) }}</p>
                        <p class="text-[10px] font-medium uppercase tracking-wide text-slate-500">Total User</p>
                    </div>
                </div>
            </section>

            {{-- Aksi cepat --}}
            @if(auth()->user()->hasAnyPermission(['user.create','gedung.create','line.create','shift.create']))
                <section data-reveal class="rounded-3xl border border-slate-200/70 bg-white p-4 shadow-sm sm:p-6">
                    <div class="mb-4 flex items-center gap-2">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-900"><i data-lucide="zap" class="h-4 w-4 text-white"></i></span>
                        <h3 data-split class="text-lg font-bold text-slate-900">Aksi Cepat</h3>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        @if(auth()->user()->hasPermission('user.create'))
                            <a href="{{ route('master.users.create') }}" class="group flex flex-col items-center gap-2 rounded-2xl border border-slate-200 p-4 text-slate-700 transition duration-300 hover:-translate-y-0.5 hover:border-slate-900 hover:bg-slate-900 hover:text-white">
                                <i data-lucide="user-plus" class="h-6 w-6"></i><span class="text-xs font-semibold">Tambah User</span>
                            </a>
                        @endif
                        @if(auth()->user()->hasPermission('gedung.create'))
                            <a href="{{ route('master.gedung.create') }}" class="group flex flex-col items-center gap-2 rounded-2xl border border-slate-200 p-4 text-slate-700 transition duration-300 hover:-translate-y-0.5 hover:border-slate-900 hover:bg-slate-900 hover:text-white">
                                <i data-lucide="building-2" class="h-6 w-6"></i><span class="text-xs font-semibold">Tambah Gedung</span>
                            </a>
                        @endif
                        @if(auth()->user()->hasPermission('line.create'))
                            <a href="{{ route('master.line.create') }}" class="group flex flex-col items-center gap-2 rounded-2xl border border-slate-200 p-4 text-slate-700 transition duration-300 hover:-translate-y-0.5 hover:border-slate-900 hover:bg-slate-900 hover:text-white">
                                <i data-lucide="git-branch" class="h-6 w-6"></i><span class="text-xs font-semibold">Tambah Line</span>
                            </a>
                        @endif
                        @if(auth()->user()->hasPermission('shift.create'))
                            <a href="{{ route('master.shifts.create') }}" class="group flex flex-col items-center gap-2 rounded-2xl border border-slate-200 p-4 text-slate-700 transition duration-300 hover:-translate-y-0.5 hover:border-slate-900 hover:bg-slate-900 hover:text-white">
                                <i data-lucide="clock" class="h-6 w-6"></i><span class="text-xs font-semibold">Tambah Shift</span>
                            </a>
                        @endif
                    </div>
                </section>
            @endif

            {{-- User terbaru --}}
            @if(auth()->user()->hasPermission('dashboard.recent_users'))
                <section data-reveal class="rounded-3xl border border-slate-200/70 bg-white p-4 shadow-sm sm:p-6">
                    <div class="mb-3 flex items-start justify-between gap-3">
                        <div>
                            <h3 data-split class="text-lg font-bold text-slate-900">User Baru</h3>
                            <p class="mt-1 text-xs text-slate-500">5 user terbaru dalam 7 hari terakhir</p>
                        </div>
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl border border-slate-200 bg-slate-50"><i data-lucide="user-plus" class="h-5 w-5 text-emerald-600"></i></span>
                    </div>

                    @forelse($userBaru as $u)
                        <div class="flex items-center gap-3 py-3 {{ !$loop->last ? 'border-b border-slate-100' : '' }}">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900 text-sm font-semibold text-white">{{ strtoupper(substr($u->nama_user, 0, 1)) }}</div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ $u->nama_user }}</p>
                                <p class="truncate text-xs text-slate-500">{{ $u->nik }} · {{ $u->role?->nama_role ?? '-' }}</p>
                            </div>
                            <div class="shrink-0 whitespace-nowrap rounded-full bg-slate-100 px-2 py-1 text-[10px] text-slate-500">{{ $u->created_at?->diffForHumans() }}</div>
                        </div>
                    @empty
                        <div class="py-8 text-center text-sm text-slate-400">Belum ada user baru dalam 7 hari terakhir.</div>
                    @endforelse
                </section>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
{{-- GSAP + ScrollTrigger + Lenis (CDN). Kalau sudah diinstall via npm, hapus 4 baris ini --}}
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
            // Fallback: tampilkan semua tanpa animasi
            splitEls.forEach(el => el.classList.add('is-split'));
        } else {
            gsap.registerPlugin(ScrollTrigger);

            // --- Smooth scroll (Lenis) ---
            if (typeof Lenis !== 'undefined') {
                const lenis = new Lenis({ duration: 1.15, smoothWheel: true });
                lenis.on('scroll', ScrollTrigger.update);
                gsap.ticker.add(function (time) { lenis.raf(time * 1000); });
                gsap.ticker.lagSmoothing(0);
                window.lenis = lenis;
            }

            // --- Judul muncul per kata saat scroll ---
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
                    yPercent: 0,
                    rotate: 0,
                    duration: 0.9,
                    ease: 'power4.out',
                    stagger: 0.07,
                    scrollTrigger: { trigger: el, start: 'top 88%', toggleActions: 'play none none none' }
                });
            });

            // --- Card / elemen fade-up (batch + stagger) ---
            gsap.set('[data-reveal]', { y: 40, opacity: 0 });
            ScrollTrigger.batch('[data-reveal]', {
                start: 'top 90%',
                onEnter: function (batch) {
                    gsap.to(batch, { y: 0, opacity: 1, duration: 0.8, ease: 'power3.out', stagger: 0.1, overwrite: true });
                }
            });

            // --- Progress bar user per role ---
            document.querySelectorAll('[data-bar]').forEach(function (bar) {
                gsap.from(bar, {
                    width: 0, duration: 1.2, ease: 'power3.out',
                    scrollTrigger: { trigger: bar, start: 'top 95%' }
                });
            });

            // --- Count-up angka statistik ---
            document.querySelectorAll('[data-count]').forEach(function (el) {
                const target = parseInt(el.dataset.count, 10) || 0;
                const obj = { v: 0 };
                gsap.to(obj, {
                    v: target, duration: 1.4, ease: 'power2.out',
                    onUpdate: function () { el.textContent = Math.round(obj.v); },
                    scrollTrigger: { trigger: el, start: 'top 95%', once: true }
                });
            });

            // --- Parallax blob hero ---
            document.querySelectorAll('[data-parallax]').forEach(function (el) {
                gsap.to(el, {
                    y: parseFloat(el.dataset.parallax),
                    ease: 'none',
                    scrollTrigger: { trigger: el.parentElement, start: 'top top', end: 'bottom top', scrub: true }
                });
            });

            window.addEventListener('load', function () { ScrollTrigger.refresh(); });
        }

        /* =====================================================
         *  CHART.JS
         * ===================================================== */
        if (typeof Chart === 'undefined') {
            console.error('Chart.js belum dimuat! Periksa resources/js/app.js dan jalankan npm run dev');
            return;
        }

        Chart.defaults.font.family = 'inherit';
        Chart.defaults.color = '#64748b';

        // Tooltip hitam membulat (sesuai referensi)
        const darkTooltip = {
            backgroundColor: '#0f172a',
            titleColor: '#ffffff',
            bodyColor: '#e2e8f0',
            padding: 12,
            cornerRadius: 12,
            boxPadding: 6,
            displayColors: true,
            usePointStyle: true
        };

        // --- Chart 1: Perbandingan Data Master ---
        const masterCtx = document.getElementById('masterChart');
        if (masterCtx) {
            new Chart(masterCtx, {
                type: 'bar',
                data: {
                    labels: ['Role', 'Gedung', 'Line', 'Mesin', 'Shift'],
                    datasets: [{
                        label: 'Jumlah',
                        data: [
                            {{ $stats['total_role'] ?? 0 }},
                            {{ $stats['total_gedung'] ?? 0 }},
                            {{ $stats['total_line'] ?? 0 }},
                            {{ $stats['total_mesin'] ?? 0 }},
                            {{ $stats['total_shift'] ?? 0 }}
                        ],
                        backgroundColor: [
                            'rgba(147, 51, 234, 0.85)',
                            'rgba(14, 165, 233, 0.85)',
                            'rgba(99, 102, 241, 0.85)',
                            'rgba(100, 116, 139, 0.85)',
                            'rgba(245, 158, 11, 0.85)'
                        ],
                        borderRadius: 12,
                        borderSkipped: false,
                        maxBarThickness: 44,
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: 1200, easing: 'easeOutQuart' },
                    plugins: { legend: { display: false }, tooltip: darkTooltip },
                    scales: {
                        x: { grid: { display: false }, border: { display: false } },
                        y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' }, border: { display: false } }
                    }
                }
            });
        }

        // --- Chart 2: Status Pengguna ---
        const userCtx = document.getElementById('userChart');
        if (userCtx) {
            new Chart(userCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Aktif', 'Nonaktif'],
                    datasets: [{
                        data: [
                            {{ $stats['user_aktif'] ?? 0 }},
                            {{ $stats['user_nonaktif'] ?? 0 }}
                        ],
                        backgroundColor: ['rgba(16, 185, 129, 0.85)', 'rgba(239, 68, 68, 0.85)'],
                        borderWidth: 4,
                        borderColor: '#ffffff',
                        borderRadius: 10,
                        hoverOffset: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '72%',
                    animation: { duration: 1200, easing: 'easeOutQuart' },
                    plugins: {
                        legend: { position: 'bottom', labels: { usePointStyle: true, padding: 18 } },
                        tooltip: darkTooltip
                    }
                }
            });
        }

        // --- Chart 3: User per Role ---
        const roleCtx = document.getElementById('roleChart');
        if (roleCtx) {
            const roleLabels = {!! json_encode($userPerRole->pluck('nama_role')) !!};
            const roleData = {!! json_encode($userPerRole->pluck('users_count')) !!};

            new Chart(roleCtx, {
                type: 'doughnut',
                data: {
                    labels: roleLabels,
                    datasets: [{
                        data: roleData,
                        backgroundColor: [
                            'rgba(16, 185, 129, 0.85)',
                            'rgba(59, 130, 246, 0.85)',
                            'rgba(245, 158, 11, 0.85)',
                            'rgba(139, 92, 246, 0.85)',
                            'rgba(236, 72, 153, 0.85)',
                            'rgba(100, 116, 139, 0.85)',
                            'rgba(14, 165, 233, 0.85)'
                        ],
                        borderWidth: 4,
                        borderColor: '#ffffff',
                        borderRadius: 8,
                        hoverOffset: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '65%',
                    animation: { duration: 1200, easing: 'easeOutQuart' },
                    plugins: {
                        legend: {
                            position: window.innerWidth < 640 ? 'bottom' : 'right',
                            labels: { usePointStyle: true, padding: 15, boxWidth: 10, font: { size: 12 } }
                        },
                        tooltip: Object.assign({}, darkTooltip, {
                            callbacks: {
                                label: function (context) {
                                    return ' ' + (context.label || '') + ': ' + context.parsed + ' user';
                                }
                            }
                        })
                    }
                }
            });
        }
    });
</script>
@endpush