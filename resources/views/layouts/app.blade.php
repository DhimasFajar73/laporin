<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title ?? 'LaporIN' }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="user-id" content="{{ auth()->id() }}">

    {{-- Preconnect: paralelkan DNS/TLS handshake untuk resource eksternal --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://unpkg.com" crossorigin>

    {{-- Terapkan status sidebar (collapsed/expanded) SEBELUM render agar tidak kedip --}}
    <script>
        try {
            if (localStorage.getItem('sidebar-collapsed') === '1') {
                document.documentElement.setAttribute('data-sb', 'collapsed');
            }
        } catch (e) {}
    </script>

    <style>
        [x-cloak] { display: none !important; }

        /* ===== SIDEBAR ===== */
        #sidebar { transition: transform .3s ease, width .3s ease; }
        .sb-collapse-btn svg { transition: transform .3s ease; }
        .sb-mini-logo, .sb-divider { display: none; }

        /* Cegah scroll body saat sidebar mobile terbuka (pakai class, bukan inline style) */
        body.no-scroll { overflow: hidden; touch-action: none; }

        /* Mode ringkas (icon only) hanya untuk desktop */
        @media (min-width: 1024px) {
            html[data-sb="collapsed"] #sidebar { width: 84px; }
            html[data-sb="collapsed"] .nav-label,
            html[data-sb="collapsed"] .sb-hide { display: none; }
            html[data-sb="collapsed"] .nav-item { justify-content: center; padding-left: 0; padding-right: 0; }
            html[data-sb="collapsed"] .sb-full-logo { display: none; }
            html[data-sb="collapsed"] .sb-mini-logo { display: block; }
            html[data-sb="collapsed"] .sb-divider { display: block; }
            html[data-sb="collapsed"] .sb-role { display: none; }
            html[data-sb="collapsed"] .sb-user { justify-content: center; padding-left: 0; padding-right: 0; }
            html[data-sb="collapsed"] .sb-collapse-btn svg { transform: rotate(180deg); }
        }

        /* Hormati preferensi reduce-motion OS */
        @media (prefers-reduced-motion: reduce) {
            #sidebar, .sb-collapse-btn svg { transition: none !important; }
            .animate-ping { animation: none !important; }
        }
    </style>

    {{-- FAVICON --}}
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">

    {{-- FONT INTER (hanya weight yang dipakai: 400,600,700,800) --}}
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- ALPINE.JS UNTUK DROPDOWN & TOAST (defer agar tidak blocking render) --}}
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
</head>

<body class="font-sans antialiased bg-slate-100 text-slate-900">

    {{-- BACKDROP SIDEBAR MOBILE (tanpa backdrop-blur — jauh lebih ringan di HP low-end) --}}
    <div
        id="sidebar-backdrop"
        onclick="toggleSidebar()"
        class="fixed inset-0 bg-slate-900/70 z-40 hidden lg:hidden"
    ></div>

    <div class="flex min-h-screen p-2 sm:p-3 gap-2 sm:gap-3">

        {{-- ============================================ --}}
        {{-- SIDEBAR --}}
        {{-- ============================================ --}}

        <aside
            id="sidebar"
            class="sidebar fixed lg:sticky top-0 lg:top-3 left-0 z-50
                   w-[280px] sm:w-[260px] lg:w-[260px] shrink-0
                   h-screen lg:h-[calc(100vh-24px)]
                   flex flex-col bg-slate-900
                   rounded-none lg:rounded-3xl
                   p-4 shadow-xl shadow-slate-900/10
                   -translate-x-full lg:translate-x-0"
        >

            {{-- Tombol collapse (desktop) --}}
            <button
                type="button"
                onclick="toggleCollapse()"
                class="sb-collapse-btn hidden lg:flex absolute -right-3 top-9 z-10 h-6 w-6 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-700 shadow-md hover:bg-slate-900 hover:text-white hover:border-slate-900 transition"
                aria-label="Ciutkan sidebar"
            >
                <i data-lucide="chevron-left" class="w-3.5 h-3.5"></i>
            </button>

            {{-- Tombol tutup sidebar mobile --}}
            <button
                type="button"
                onclick="toggleSidebar()"
                class="lg:hidden absolute top-4 right-4 p-2 rounded-xl hover:bg-slate-800 text-slate-400 transition"
                aria-label="Tutup menu"
            >
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>

            {{-- BRAND --}}
            <a
                href="{{ auth()->check() ? route('dashboard') : route('login') }}"
                class="flex items-center justify-center lg:justify-start px-2 mb-5 shrink-0 h-10"
            >
                <img
                    src="{{ asset('images/Long.svg') }}"
                    alt="LaporIN"
                    class="sb-full-logo h-9 w-auto max-w-full object-contain"
                >
                <img
                    src="{{ asset('images/Logo.png') }}"
                    alt="LaporIN"
                    class="sb-mini-logo h-10 w-10 object-contain"
                >
            </a>

            @auth
                @php
                    $item = 'nav-item group flex items-center gap-3 px-3 py-2.5 rounded-2xl text-sm font-medium transition duration-200';
                    $on   = 'bg-brand-300 text-slate-900 shadow-lg shadow-brand-300/20';
                    $off  = 'text-slate-300 hover:bg-slate-800 hover:text-white';
                    $ico  = 'w-[18px] h-[18px] shrink-0';
                @endphp

                {{-- ROLE BADGE --}}
                <div class="sb-role px-3 py-2 mb-4 rounded-2xl bg-brand-300/10 border border-brand-300/20 shrink-0">
                    <div class="flex items-center justify-center lg:justify-start gap-2">
                        <div class="w-2 h-2 rounded-full bg-brand-300 shrink-0"></div>
                        <span class="sb-hide text-xs font-semibold text-brand-300 uppercase tracking-wider truncate">
                            {{ auth()->user()->role?->nama_role ?? 'User' }}
                        </span>
                    </div>
                </div>

                {{-- NAVIGASI --}}
                <nav data-lenis-prevent class="flex-1 overflow-y-auto space-y-1 pr-1 sidebar-scroll">

                    {{-- DASHBOARD --}}
                    <a href="{{ route('dashboard') }}" title="Dashboard"
                       class="{{ $item }} {{ request()->routeIs('dashboard') ? $on : $off }}">
                        <i data-lucide="layout-dashboard" class="{{ $ico }}"></i>
                        <span class="nav-label truncate">Dashboard</span>
                    </a>

                    {{-- JADWAL SAYA (user) — SELALU MUNCUL --}}
                    <a href="{{ route('shift-rotation.saya') }}" title="Jadwal Saya"
                       class="{{ $item }} {{ request()->routeIs('shift-rotation.saya') ? $on : $off }}">
                        <i data-lucide="calendar-days" class="{{ $ico }}"></i>
                        <span class="nav-label truncate">Jadwal Saya</span>
                    </a>

                    {{-- PESAN (semua user) --}}
                    <a href="{{ route('chat.index') }}" title="Pesan"
                       class="{{ $item }} relative {{ request()->routeIs('chat.*') ? $on : $off }}">
                        <i data-lucide="message-circle" class="{{ $ico }}"></i>
                        <span class="nav-label truncate">Pesan</span>
                        <span data-chat-badge class="hidden absolute right-2 top-1/2 -translate-y-1/2 min-w-5 rounded-full bg-red-500 px-1.5 py-0.5 text-center text-[10px] font-bold leading-none text-white"></span>
                    </a>

                    {{-- OPERATOR: CHECK IN / CHECK OUT --}}
                    @access('operator.checkin')
                        <a href="{{ route('operator.checkin.index') }}" title="Check In Operator"
                           class="{{ $item }} {{ request()->routeIs('operator.checkin.*') ? $on : $off }}">
                            <i data-lucide="fingerprint" class="{{ $ico }}"></i>
                            <span class="nav-label truncate">Check In</span>
                        </a>
                    @endaccess

                    {{-- OPERATOR: DATA MESIN PER JAM --}}
                    @access('operator.machine_data')
                        <a href="{{ route('operator.machine-data.index') }}" title="Data Mesin per Jam"
                           class="{{ $item }} {{ request()->routeIs('operator.machine-data.*') ? $on : $off }}">
                            <i data-lucide="clipboard-list" class="{{ $ico }}"></i>
                            <span class="nav-label truncate">Data Mesin</span>
                        </a>
                    @endaccess

                    {{-- OPERATOR: PENGGUNAAN MESIN --}}
                    @access('operator.machine_data')
                        <a href="{{ route('operator.machine-usage.index') }}" title="Penggunaan Mesin"
                           class="{{ $item }} {{ request()->routeIs('operator.machine-usage.*') ? $on : $off }}">
                            <i data-lucide="gauge" class="{{ $ico }}"></i>
                            <span class="nav-label truncate">Penggunaan Mesin</span>
                        </a>
                    @endaccess

                    {{-- MENU CEO --}}
                    @if(auth()->user()->role?->hak_akses === 'ceo')

                        {{-- Laporan dan Analitik --}}
                        <a href="{{ route('ceo.laporan.index') }}" title="Laporan & Analitik"
                           class="{{ $item }} {{ request()->routeIs('ceo.laporan.index') || request()->routeIs('ceo.laporan.show') ? $on : $off }}">
                            <i data-lucide="bar-chart-3" class="{{ $ico }}"></i>
                            <span class="nav-label truncate">Laporan &amp; Analitik</span>
                        </a>

                        {{-- Riwayat Laporan --}}
                        <a href="{{ route('ceo.laporan.history') }}" title="Riwayat Laporan"
                           class="{{ $item }} {{ request()->routeIs('ceo.laporan.history') ? $on : $off }}">
                            <i data-lucide="archive" class="{{ $ico }}"></i>
                            <span class="nav-label truncate">Riwayat Laporan</span>
                        </a>

                    @endif

                    {{-- BUAT LAPORAN --}}
                    @access('laporan.create')
                        <a href="{{ route('laporan.create') }}" title="Buat Laporan"
                           class="{{ $item }} {{ request()->routeIs('laporan.create') ? $on : $off }}">
                            <i data-lucide="file-plus-2" class="{{ $ico }}"></i>
                            <span class="nav-label truncate">Buat Laporan</span>
                        </a>
                    @endaccess

                    {{-- RIWAYAT LAPORAN UNTUK ROLE SELAIN LEADER --}}
                    @access('laporan.history')
                        @if(auth()->user()->role?->hak_akses !== 'leader_area')
                            <a href="{{ route('laporan.index') }}" title="Riwayat Laporan"
                               class="{{ $item }} {{ request()->routeIs('laporan.index') ? $on : $off }}">
                                <i data-lucide="history" class="{{ $ico }}"></i>
                                <span class="nav-label truncate">Riwayat Laporan</span>
                            </a>
                        @endif
                    @endaccess

                {{-- ============================================ --}}
                {{-- MENU LEADER AREA --}}
                {{-- ============================================ --}}

                @access('laporan.verify')

                    {{-- HASIL PRODUKSI LINE --}}
                    <a href="{{ route('leader.produksi.index') }}"
                    title="Hasil Produksi"
                    class="{{ $item }} {{ request()->routeIs('leader.produksi.*') ? $on : $off }}">

                        <i data-lucide="chart-column" class="{{ $ico }}"></i>

                        <span class="nav-label truncate">Hasil Produksi</span>
                    </a>

                    {{-- VERIFIKASI --}}
                    @php
                        $isVerifikasiActive = request()->routeIs(
                            'leader.laporan.index',
                            'leader.laporan.verify',
                            'leader.laporan.finalVerify',
                            'leader.laporan.show'
                        );
                    @endphp

                    <a href="{{ route('leader.laporan.index') }}"
                    title="Verifikasi"
                    class="{{ $item }} {{ $isVerifikasiActive ? $on : $off }}">

                        <i data-lucide="shield-check" class="{{ $ico }}"></i>

                        <span class="nav-label truncate">Verifikasi</span>
                    </a>

                    {{-- RIWAYAT VERIFIKASI --}}
                    <a href="{{ route('leader.laporan.history') }}"
                    title="Riwayat Verifikasi"
                    class="{{ $item }} {{ request()->routeIs('leader.laporan.history') ? $on : $off }}">

                        <i data-lucide="history" class="{{ $ico }}"></i>

                        <span class="nav-label truncate">Riwayat Verifikasi</span>
                    </a>

                    {{-- PENGALIHAN TEKNISI --}}
                    <a href="{{ route('leader.laporan.handover.index') }}"
                    title="Pengalihan Teknisi"
                    class="{{ $item }} {{ request()->routeIs('leader.laporan.handover.*') ? $on : $off }}">

                        <i data-lucide="users-round" class="{{ $ico }}"></i>

                        <span class="nav-label truncate">Pengalihan Teknisi</span>
                    </a>

                @endaccess

                    {{-- ANTREAN TEKNISI --}}
                    @access('laporan.queue')
                        <a href="{{ route('teknisi.laporan.index') }}" title="Antrean Teknisi"
                           class="{{ $item }} {{ request()->routeIs('teknisi.laporan.*') ? $on : $off }}">
                            <i data-lucide="wrench" class="{{ $ico }}"></i>
                            <span class="nav-label truncate">Antrean Teknisi</span>
                        </a>
                    @endaccess

                    {{-- MESIN --}}
                    @access('mesin.read')
                        <a href="{{ route('mesin.index') }}" title="Mesin"
                           class="{{ $item }} {{ request()->routeIs('mesin.*') && !request()->routeIs('mesin.arsip', 'mesin.riwayat', 'mesin.riwayat.*') ? $on : $off }}">
                            <i data-lucide="cpu" class="{{ $ico }}"></i>
                            <span class="nav-label truncate">Mesin</span>
                        </a>
                    @endaccess

                    {{-- RIWAYAT KERUSAKAN MESIN --}}
                    @access('mesin.read')
                        <a href="{{ route('mesin.riwayat') }}" title="Riwayat Kerusakan"
                           class="{{ $item }} {{ request()->routeIs('mesin.riwayat', 'mesin.riwayat.*') ? $on : $off }}">
                            <i data-lucide="history" class="{{ $ico }}"></i>
                            <span class="nav-label truncate">Riwayat Kerusakan</span>
                        </a>
                    @endaccess

                    {{-- ARSIP MESIN --}}
                    @access('mesin.read')
                        <a href="{{ route('mesin.arsip') }}" title="Arsip Mesin"
                           class="{{ $item }} {{ request()->routeIs('mesin.arsip') ? $on : $off }}">
                            <i data-lucide="archive" class="{{ $ico }}"></i>
                            <span class="nav-label truncate">Arsip Mesin</span>
                        </a>
                    @endaccess

                    {{-- ============================================ --}}
                    {{-- MASTER DATA --}}
                    {{-- ============================================ --}}

                    @if(
                        auth()->user()->hasPermission('user.read') ||
                        auth()->user()->hasPermission('user.update') ||
                        auth()->user()->hasPermission('role.read') ||
                        auth()->user()->hasPermission('gedung.read') ||
                        auth()->user()->hasPermission('line.read') ||
                        auth()->user()->hasPermission('shift.read') ||
                        auth()->user()->hasPermission('shift_rotation.read')
                    )
                        <p class="sb-hide text-[11px] font-semibold text-slate-500 uppercase tracking-wider px-3 pt-5 pb-2">
                            Master Data
                        </p>
                        <div class="sb-divider my-3 mx-2 h-px bg-slate-800"></div>
                    @endif

                    {{-- USERS --}}
                    @access('user.read')
                        <a href="{{ route('master.users.index') }}" title="Users"
                           class="{{ $item }} {{ request()->routeIs('master.users.*') ? $on : $off }}">
                            <i data-lucide="users" class="{{ $ico }}"></i>
                            <span class="nav-label truncate">Users</span>
                        </a>
                    @endaccess

                    {{-- PENGATURAN NIK --}}
                    @access('user.update')
                        <a href="{{ route('master.pengaturan-nik.index') }}" title="Pengaturan NIK"
                           class="{{ $item }} {{ request()->routeIs('master.pengaturan-nik.*') ? $on : $off }}">
                            <i data-lucide="settings-2" class="{{ $ico }}"></i>
                            <span class="nav-label truncate">Pengaturan NIK</span>
                        </a>
                    @endaccess

                    {{-- ROLE DAN HAK AKSES --}}
                    @access('role.read')
                        <a href="{{ route('master.roles.index') }}" title="Role & Hak Akses"
                           class="{{ $item }} {{ request()->routeIs('master.roles.*') ? $on : $off }}">
                            <i data-lucide="key-round" class="{{ $ico }}"></i>
                            <span class="nav-label truncate">Role &amp; Hak Akses</span>
                        </a>
                    @endaccess

                    {{-- GEDUNG --}}
                    @access('gedung.read')
                        <a href="{{ route('master.gedung.index') }}" title="Gedung"
                           class="{{ $item }} {{ request()->routeIs('master.gedung.*') ? $on : $off }}">
                            <i data-lucide="building-2" class="{{ $ico }}"></i>
                            <span class="nav-label truncate">Gedung</span>
                        </a>
                    @endaccess

                    {{-- LINE PRODUKSI --}}
                    @access('line.read')
                        <a href="{{ route('master.line.index') }}" title="Line Produksi"
                           class="{{ $item }} {{ request()->routeIs('master.line.*') ? $on : $off }}">
                            <i data-lucide="git-branch" class="{{ $ico }}"></i>
                            <span class="nav-label truncate">Line Produksi</span>
                        </a>
                    @endaccess

                    {{-- SHIFT --}}
                    @access('shift.read')
                        <a href="{{ route('master.shifts.index') }}" title="Shift"
                           class="{{ $item }} {{ request()->routeIs('master.shifts.*') ? $on : $off }}">
                            <i data-lucide="clock" class="{{ $ico }}"></i>
                            <span class="nav-label truncate">Shift</span>
                        </a>
                    @endaccess

                    {{-- ROTASI SHIFT --}}
                    @access('shift_rotation.read')
                        <a href="{{ route('master.shift-rotation.index') }}" title="Rotasi Shift"
                           class="{{ $item }} {{ request()->routeIs('master.shift-rotation.*') ? $on : $off }}">
                            <i data-lucide="calendar-clock" class="{{ $ico }}"></i>
                            <span class="nav-label truncate">Rotasi Shift</span>
                        </a>
                    @endaccess

                    {{-- KALENDER JADWAL (admin) --}}
                    @access('shift_rotation.read')
                        <a href="{{ route('master.kalender-jadwal.index') }}" title="Kalender Jadwal"
                           class="{{ $item }} {{ request()->routeIs('master.kalender-jadwal.*') ? $on : $off }}">
                            <i data-lucide="calendar-range" class="{{ $ico }}"></i>
                            <span class="nav-label truncate">Kalender Jadwal</span>
                        </a>
                    @endaccess

                    {{-- ============================================ --}}
                    {{-- SISTEM & KEAMANAN                            --}}
                    {{-- ============================================ --}}

                    @access('audit.read')
                        <p class="sb-hide text-[11px] font-semibold text-slate-500 uppercase tracking-wider px-3 pt-5 pb-2">
                            Sistem & Keamanan
                        </p>
                        <div class="sb-divider my-3 mx-2 h-px bg-slate-800"></div>

                        <a href="{{ route('system.audit-log.index') }}" title="Audit Log"
                           class="{{ $item }} {{ request()->routeIs('system.audit-log.*') ? $on : $off }}">
                            <i data-lucide="scroll-text" class="{{ $ico }}"></i>
                            <span class="nav-label truncate">Audit Log</span>
                        </a>
                    @endaccess

                </nav>

                {{-- USER + LOGOUT --}}
                <div class="mt-4 pt-4 border-t border-slate-800 shrink-0 space-y-2">

                    <a href="{{ route('profile.edit') }}" title="{{ auth()->user()->nama_user ?? 'User' }} · {{ auth()->user()->role?->nama_role ?? 'User' }}"
                       class="sb-user flex items-center gap-3 px-2 py-2 rounded-2xl bg-slate-800/60 hover:bg-slate-800 transition">
                        <x-avatar :user="auth()->user()" size="sm" />
                        <div class="sb-hide min-w-0">
                            <p class="text-sm font-semibold text-white truncate">{{ auth()->user()->nama_user ?? 'User' }}</p>
                            <p class="text-[11px] text-slate-400 truncate">{{ auth()->user()->role?->nama_role ?? 'User' }}</p>
                        </div>
                    </a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf

                        <button type="submit" title="Keluar"
                                class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-2xl text-sm font-medium text-slate-400 hover:bg-red-500/10 hover:text-red-400 transition">
                            <i data-lucide="log-out" class="{{ $ico }}"></i>
                            <span class="nav-label">Keluar</span>
                        </button>
                    </form>
                </div>

            @endauth

        </aside>


        {{-- ============================================ --}}
        {{-- MAIN CONTENT --}}
        {{-- ============================================ --}}

        <main class="flex-1 min-w-0 flex flex-col gap-2 sm:gap-3">

            {{-- TOPBAR (sticky + jam realtime + notifikasi responsif) --}}
            @unless(View::hasSection('hide_header'))
            <div class="sticky top-0 z-30 -mt-2 pt-2 sm:-mt-3 sm:pt-3 bg-slate-100">
            <header class="relative rounded-2xl sm:rounded-3xl border border-slate-200/80 bg-gradient-to-r from-white via-white to-slate-50 px-3 sm:px-6 py-3 sm:py-4 flex items-center justify-between gap-3 sm:gap-4 shadow-sm">

                {{-- ===== KIRI: hamburger + judul ===== --}}
                <div class="flex items-center gap-2.5 sm:gap-4 min-w-0 flex-1">

                    {{-- Hamburger mobile --}}
                    <button
                        type="button"
                        onclick="toggleSidebar()"
                        class="lg:hidden flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white hover:bg-slate-100 transition shrink-0"
                        aria-label="Buka menu"
                    >
                        <i data-lucide="menu" class="w-5 h-5 text-slate-700"></i>
                    </button>

                    <div class="min-w-0">
                        <h1 class="text-base sm:text-xl font-extrabold tracking-tight text-slate-900 truncate leading-tight">
                            @yield('heading', $heading ?? 'Dashboard')
                        </h1>

                        <p class="hidden sm:block text-xs lg:text-sm text-slate-500 mt-0.5 truncate">
                            @yield('subheading', 'Sistem Monitoring dan Pelaporan Kerusakan Infrastruktur Industri')
                        </p>

                        {{-- Jam ringkas (mobile) --}}
                        <p class="sm:hidden flex items-center gap-1.5 text-[11px] font-medium text-slate-500 mt-0.5">
                            <span class="relative flex h-1.5 w-1.5">
                                <span class="motion-safe:animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                            </span>
                            <span data-clock="short" class="tabular-nums">--</span>
                            <span data-clock="time" class="tabular-nums font-semibold text-slate-700">--:--:--</span>
                            <span data-clock="tz">WIB</span>
                        </p>
                    </div>

                </div>

                @auth
                    {{-- ===== KANAN ===== --}}
                    <div class="flex items-center gap-2 sm:gap-3 shrink-0">

                        {{-- JAM REALTIME (tablet/desktop) --}}
                        <div class="hidden sm:flex items-center gap-3 rounded-2xl bg-slate-900 pl-3 pr-4 py-2 text-white shadow-lg shadow-slate-900/10" aria-live="off">
                            <span class="relative flex h-2 w-2">
                                <span class="motion-safe:animate-ping absolute inline-flex h-full w-full rounded-full bg-brand-300 opacity-75"></span>
                                <span class="relative inline-flex h-2 w-2 rounded-full bg-brand-300"></span>
                            </span>
                            <div class="leading-tight">
                                <p class="text-sm font-bold tabular-nums tracking-wide">
                                    <span data-clock="time">--:--:--</span>
                                    <span data-clock="tz" class="ml-1 text-[10px] font-semibold text-slate-400">WIB</span>
                                </p>
                                <p data-clock="date" class="hidden md:block text-[11px] text-slate-400 whitespace-nowrap">-</p>
                                <p data-clock="short" class="md:hidden text-[11px] text-slate-400 whitespace-nowrap">-</p>
                            </div>
                        </div>

                        {{-- TOMBOL NOTIFIKASI (BEL) --}}
                        <div x-data="{ open: false }" @keydown.escape.window="open = false" class="sm:relative">

                            <button @click="open = !open" @click.away="open = false" type="button"
                                    aria-label="Notifikasi"
                                    :aria-expanded="open"
                                    class="relative flex h-10 w-10 sm:h-11 sm:w-11 items-center justify-center rounded-xl sm:rounded-2xl border border-slate-200 bg-white
                                           hover:bg-slate-100 transition text-slate-600 focus:outline-none focus:ring-2 focus:ring-slate-900"
                                    :class="open ? 'bg-slate-100' : ''">

                                <i data-lucide="bell" class="w-5 h-5"></i>

                                @if(isset($unreadCount) && $unreadCount > 0)
                                    <span class="absolute -top-1.5 -right-1.5 flex h-5 min-w-5 items-center justify-center">
                                        <span class="motion-safe:animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-60"></span>
                                        <span class="relative inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white ring-2 ring-white">
                                            {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                                        </span>
                                    </span>
                                @endif
                            </button>

                            {{-- Dropdown Notifikasi --}}
                            <div x-show="open"
                                 x-transition.opacity.duration.200ms
                                 x-cloak
                                 class="fixed inset-x-3 top-[76px] z-50
                                        sm:absolute sm:inset-x-auto sm:right-0 sm:top-full sm:mt-3 sm:w-96
                                        bg-white rounded-2xl shadow-2xl shadow-slate-900/10 border border-slate-200 overflow-hidden">

                                <div class="px-4 py-3 border-b border-slate-100 flex justify-between items-center bg-slate-50">
                                    <h3 class="font-bold text-slate-900 text-sm">Notifikasi</h3>
                                    @if(isset($unreadCount) && $unreadCount > 0)
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-blue-100 text-blue-700">
                                            {{ $unreadCount }} Baru
                                        </span>
                                    @endif
                                </div>

                                {{-- Batasi render ke 10 item agar DOM tidak berat --}}
                                <div data-lenis-prevent class="max-h-[55vh] sm:max-h-[360px] overflow-y-auto overscroll-contain">
                                    @forelse(($notifications ?? collect())->take(10) as $notif)
                                        @php
                                            $data = $notif->data;
                                            $isUnread = is_null($notif->read_at);
                                        @endphp

                                        <a href="{{ route('notifications.read', $notif->id) }}"
                                           class="block px-4 py-3 border-b border-slate-50 hover:bg-slate-50 transition {{ $isUnread ? 'bg-blue-50/30' : '' }}">
                                            <div class="flex gap-3">
                                                <div class="w-9 h-9 rounded-full shrink-0 flex items-center justify-center
                                                            {{ $isUnread ? 'bg-blue-100 text-blue-600' : 'bg-slate-100 text-slate-500' }}">
                                                    <i data-lucide="info" class="w-4 h-4"></i>
                                                </div>

                                                <div class="min-w-0 flex-1">
                                                    <p class="text-sm text-slate-800 leading-snug break-words {{ $isUnread ? 'font-semibold' : '' }}">
                                                        {{ $data['pesan'] ?? 'Ada update baru' }}
                                                    </p>
                                                    <p class="text-[10px] text-slate-400 mt-1">
                                                        {{ $notif->created_at->diffForHumans() }}
                                                    </p>
                                                </div>

                                                @if($isUnread)
                                                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-blue-500"></span>
                                                @endif
                                            </div>
                                        </a>
                                    @empty
                                        <div class="px-4 py-8 text-center text-slate-500">
                                            <i data-lucide="bell-off" class="w-8 h-8 mx-auto mb-2 text-slate-300"></i>
                                            <p class="text-sm">Belum ada notifikasi.</p>
                                        </div>
                                    @endforelse
                                </div>

                                <div class="p-3 border-t border-slate-100 text-center bg-slate-50">
                                    <a href="{{ route('notifications.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">
                                        Lihat Semua Notifikasi
                                    </a>
                                </div>
                            </div>
                        </div>

                        {{-- PROFIL USER --}}
                        <a href="{{ route('profile.edit') }}"
                           class="flex items-center gap-2 sm:gap-3 rounded-xl sm:rounded-2xl border border-slate-200 bg-white p-1 sm:py-1.5 sm:pl-1.5 sm:pr-4 hover:bg-slate-100 transition cursor-pointer">

                            <x-avatar :user="auth()->user()" size="sm" />

                            <span class="hidden sm:block leading-tight min-w-0">
                                <span class="block text-sm font-semibold text-slate-800 truncate max-w-[140px]">
                                    {{ auth()->user()->nama_user ?? 'User' }}
                                </span>
                                <span class="block text-[11px] text-slate-500 truncate max-w-[140px]">
                                    {{ auth()->user()->role?->nama_role ?? 'User' }}
                                </span>
                            </span>

                        </a>
                    </div>
                @endauth

                @guest
                    <div class="shrink-0">
                        @if(request()->routeIs('login'))
                            <span class="hidden sm:inline text-sm text-slate-500">
                                Silakan masuk ke sistem
                            </span>
                        @else
                            <a href="{{ route('login') }}" class="inline-flex items-center gap-2 px-3 sm:px-4 py-2 rounded-xl bg-slate-900 text-white text-sm font-medium hover:bg-slate-800 transition">
                                <i data-lucide="log-in" class="w-4 h-4"></i>
                                <span class="hidden sm:inline">Login</span>
                            </a>
                        @endif
                    </div>
                @endguest

            </header>
            </div>
            @endunless

            {{-- Saat topbar disembunyikan, tombol menu mobile tetap tersedia --}}
            @if(View::hasSection('hide_header'))
                <div class="lg:hidden sticky top-2 z-30 -mb-1 h-11 pointer-events-none">
                    <button
                        type="button"
                        onclick="toggleSidebar()"
                        class="pointer-events-auto flex h-11 w-11 items-center justify-center rounded-2xl bg-slate-900 text-white shadow-lg shadow-slate-900/20 active:scale-95 transition"
                        aria-label="Buka menu"
                    >
                        <i data-lucide="menu" class="w-5 h-5"></i>
                    </button>
                </div>
            @endif


            {{-- ============================================ --}}
            {{-- CONTENT --}}
            {{-- ============================================ --}}

            <section class="{{ View::hasSection('bare_content') ? '' : 'bg-white rounded-2xl border border-slate-200 p-3 sm:p-6' }} flex-1 min-h-0">
                @yield('content')
            </section>

        </main>

    </div>


    {{-- Wadah popup "Update Laporan" realtime, diisi oleh resources/js/app.js --}}
    <div id="toast-root" class="toast-root" role="status" aria-live="polite"></div>

    {{-- ============================================ --}}
    {{-- FLOATING TOAST NOTIFICATIONS (TOP-RIGHT)     --}}
    {{-- ============================================ --}}
    <div class="fixed {{ View::hasSection('hide_header') ? 'top-4' : 'top-20' }} right-3 left-3 sm:left-auto z-[110] flex flex-col items-end gap-3 pointer-events-none sm:max-w-md w-auto">

        {{-- SUCCESS TOAST --}}
        @if(session('success'))
            <div x-data="{ show: true }"
                 x-show="show"
                 x-init="setTimeout(() => show = false, 4000)"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 -translate-y-4 sm:-translate-y-0 sm:translate-x-8"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:translate-x-0"
                 x-transition:leave-end="opacity-0 -translate-y-4 sm:-translate-y-0 sm:translate-x-8"
                 class="pointer-events-auto w-full flex items-start gap-3 rounded-2xl bg-white p-4 shadow-lg border border-emerald-100">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-100">
                    <i data-lucide="check-circle-2" class="w-5 h-5 text-emerald-600"></i>
                </div>
                <div class="flex-1 min-w-0 pt-0.5">
                    <p class="text-sm font-bold text-slate-900">Berhasil!</p>
                    <p class="text-sm text-slate-600 mt-0.5 leading-relaxed">{{ session('success') }}</p>
                </div>
                <button @click="show = false" class="shrink-0 text-slate-400 hover:text-slate-600 transition">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
        @endif

        {{-- WARNING TOAST --}}
        @if(session('warning'))
            <div x-data="{ show: true }"
                 x-show="show"
                 x-init="setTimeout(() => show = false, 5000)"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 -translate-y-4 sm:-translate-y-0 sm:translate-x-8"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:translate-x-0"
                 x-transition:leave-end="opacity-0 -translate-y-4 sm:-translate-y-0 sm:translate-x-8"
                 class="pointer-events-auto w-full flex items-start gap-3 rounded-2xl bg-white p-4 shadow-lg border border-amber-100">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-amber-100">
                    <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-600"></i>
                </div>
                <div class="flex-1 min-w-0 pt-0.5">
                    <p class="text-sm font-bold text-slate-900">Peringatan</p>
                    <p class="text-sm text-slate-600 mt-0.5 leading-relaxed">{{ session('warning') }}</p>
                </div>
                <button @click="show = false" class="shrink-0 text-slate-400 hover:text-slate-600 transition">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
        @endif

        {{-- ERROR VALIDATION TOAST --}}
        @if($errors->any())
            <div x-data="{ show: true }"
                 x-show="show"
                 x-init="setTimeout(() => show = false, 7000)"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 -translate-y-4 sm:-translate-y-0 sm:translate-x-8"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:translate-x-0"
                 x-transition:leave-end="opacity-0 -translate-y-4 sm:-translate-y-0 sm:translate-x-8"
                 class="pointer-events-auto w-full flex items-start gap-3 rounded-2xl bg-white p-4 shadow-lg border border-red-100">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-red-100">
                    <i data-lucide="alert-circle" class="w-5 h-5 text-red-600"></i>
                </div>
                <div class="flex-1 min-w-0 pt-0.5">
                    <p class="text-sm font-bold text-slate-900">Terjadi Kesalahan</p>
                    <ul class="list-disc list-inside space-y-1 mt-1 text-sm text-slate-600 leading-relaxed">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                <button @click="show = false" class="shrink-0 text-slate-400 hover:text-slate-600 transition">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
        @endif

        {{-- IMPORT ERRORS TOAST --}}
        @if(session('import_errors'))
            <div x-data="{ show: true }"
                 x-show="show"
                 x-init="setTimeout(() => show = false, 10000)"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 -translate-y-4 sm:-translate-y-0 sm:translate-x-8"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:translate-x-0"
                 x-transition:leave-end="opacity-0 -translate-y-4 sm:-translate-y-0 sm:translate-x-8"
                 class="pointer-events-auto w-full flex items-start gap-3 rounded-2xl bg-white p-4 shadow-lg border border-red-100">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-red-100">
                    <i data-lucide="alert-circle" class="w-5 h-5 text-red-600"></i>
                </div>
                <div class="flex-1 min-w-0 pt-0.5">
                    <p class="text-sm font-bold text-slate-900">Beberapa data gagal diimpor</p>
                    <ul class="list-disc list-inside space-y-1 mt-1 text-sm text-slate-600 leading-relaxed max-h-40 overflow-y-auto custom-scrollbar">
                        @foreach(session('import_errors') as $importError)
                            <li>{{ is_array($importError) ? implode(' ', $importError) : $importError }}</li>
                        @endforeach
                    </ul>
                </div>
                <button @click="show = false" class="shrink-0 text-slate-400 hover:text-slate-600 transition">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
        @endif

    </div>


    {{-- LUCIDE ICONS (pin versi + defer → tidak blocking render) --}}
    <script defer src="https://unpkg.com/lucide@0.462.0/dist/umd/lucide.min.js"></script>

    <script>
        // ============================================
        // LUCIDE — debounced refresh (hindari proses DOM berulang)
        // ============================================
        let lucideBusy = false;
        function refreshIcons() {
            if (lucideBusy || !window.lucide) return;
            lucideBusy = true;
            requestAnimationFrame(() => {
                window.lucide.createIcons();
                lucideBusy = false;
            });
        }

        // ============================================
        // SIDEBAR collapse (desktop)
        // ============================================
        function toggleCollapse() {
            const root = document.documentElement;
            const collapsed = root.getAttribute('data-sb') === 'collapsed';

            if (collapsed) {
                root.removeAttribute('data-sb');
            } else {
                root.setAttribute('data-sb', 'collapsed');
            }

            try { localStorage.setItem('sidebar-collapsed', collapsed ? '0' : '1'); } catch (e) {}
        }

        // ============================================
        // SIDEBAR mobile
        // ============================================
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');

            if (!sidebar || !backdrop) return;

            const isOpen = !sidebar.classList.contains('-translate-x-full');

            if (isOpen) {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
                document.body.classList.remove('no-scroll');
            } else {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
                document.body.classList.add('no-scroll');
            }

            if (window.lenis) {
                isOpen ? window.lenis.start() : window.lenis.stop();
            }

            // Ikon di dalam sidebar sudah ada dari awal; tidak perlu refresh.
        }

        // ============================================
        // INIT
        // ============================================
        document.addEventListener('DOMContentLoaded', function () {
            refreshIcons();

            // Auto-close sidebar mobile saat nav link diklik
            const sidebar = document.getElementById('sidebar');
            if (!sidebar) return;

            sidebar.querySelectorAll('nav a').forEach(function (link) {
                link.addEventListener('click', function () {
                    if (window.innerWidth < 1024) toggleSidebar();
                });
            });
        });

        // Lucide CDN di-defer → pastikan ikon ter-render setelah load
        window.addEventListener('load', refreshIcons);

        // ============================================
        // RESIZE — hanya reset saat breakpoint berubah
        // ============================================
        let resizeTimer;
        let wasDesktop = window.innerWidth >= 1024;

        window.addEventListener('resize', function () {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function () {
                const isDesktop = window.innerWidth >= 1024;
                if (isDesktop === wasDesktop) return; // tidak ada perubahan breakpoint → skip
                wasDesktop = isDesktop;

                if (isDesktop) {
                    const sidebar = document.getElementById('sidebar');
                    const backdrop = document.getElementById('sidebar-backdrop');
                    if (sidebar) sidebar.classList.remove('-translate-x-full');
                    if (backdrop) backdrop.classList.add('hidden');
                    document.body.classList.remove('no-scroll');
                    if (window.lenis) window.lenis.start();
                }
            }, 200);
        });

        // Escape → tutup sidebar mobile
        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') return;
            const sidebar = document.getElementById('sidebar');
            if (sidebar && !sidebar.classList.contains('-translate-x-full')) {
                toggleSidebar();
            }
        });
    </script>

    {{-- ============================================ --}}
    {{-- JAM REALTIME (cache elemen + pause saat hidden) --}}
    {{-- ============================================ --}}
    <script>
        (function () {
            const pad = function (n) { return String(n).padStart(2, '0'); };
            const dateLong  = new Intl.DateTimeFormat('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
            const dateShort = new Intl.DateTimeFormat('id-ID', { weekday: 'short', day: 'numeric', month: 'short' });
            const tzFmt     = new Intl.DateTimeFormat('id-ID', { timeZoneName: 'short' });

            // Cache NodeList sekali saja — bukan query tiap detik
            const els = {
                time:  document.querySelectorAll('[data-clock="time"]'),
                date:  document.querySelectorAll('[data-clock="date"]'),
                short: document.querySelectorAll('[data-clock="short"]'),
                tz:    document.querySelectorAll('[data-clock="tz"]'),
            };

            function setAll(key, value) {
                const list = els[key];
                for (let i = 0; i < list.length; i++) {
                    if (list[i].textContent !== value) list[i].textContent = value;
                }
            }

            let timer = null;

            function tick() {
                const now = new Date();
                const tzPart = tzFmt.formatToParts(now).find(function (p) { return p.type === 'timeZoneName'; });

                setAll('time',  pad(now.getHours()) + ':' + pad(now.getMinutes()) + ':' + pad(now.getSeconds()));
                setAll('date',  dateLong.format(now));
                setAll('short', dateShort.format(now));
                setAll('tz',    tzPart ? tzPart.value : '');

                timer = setTimeout(tick, 1000 - now.getMilliseconds());
            }

            function start() { if (!timer) tick(); }
            function stop()  { clearTimeout(timer); timer = null; }

            // Pause saat tab tidak aktif → hemat baterai & CPU
            document.addEventListener('visibilitychange', function () {
                document.hidden ? stop() : start();
            });

            start();
        })();
    </script>

    @stack('scripts')

    {{-- Pencarian langsung pada tabel (tanpa reload halaman). --}}
    @include('partials.live-search')

    {{-- ============================================ --}}
    {{-- Usability: Double Submit Prevention          --}}
    {{-- ============================================ --}}
    <script>
        document.addEventListener('submit', function (e) {
            const form = e.target;

            // Ambil tombol submit
            const btn = form.querySelector('button[type="submit"]');

            // Abaikan jika tidak ada tombol atau sudah disabled
            if (!btn || btn.disabled) return;

            // Jangan ganggu form yang memiliki onsubmit
            // Misalnya form konfirmasi delete
            if (form.hasAttribute('onsubmit')) return;

            // Cegah submit berulang
            btn.disabled = true;

            const originalHTML = btn.innerHTML;
            const originalClasses = btn.className;

            // Tampilkan loading indicator
            btn.innerHTML = `
                <svg
                    class="animate-spin h-4 w-4 inline-block mr-2"
                    viewBox="0 0 24 24"
                    fill="none"
                >
                    <circle
                        cx="12"
                        cy="12"
                        r="10"
                        stroke="currentColor"
                        stroke-width="4"
                        opacity="0.25"
                    />
                    <path
                        d="M4 12a8 8 0 018-8"
                        stroke="currentColor"
                        stroke-width="4"
                        stroke-linecap="round"
                    />
                </svg>
                Memproses...
            `;

            // Fallback: aktifkan kembali setelah 30 detik
            setTimeout(function () {
                btn.disabled = false;
                btn.innerHTML = originalHTML;
                btn.className = originalClasses;
            }, 30000);
        });
    </script>

    {{-- ============================================ --}}
    {{-- Usability: Keyboard Shortcut                 --}}
    {{-- ============================================ --}}
    <script>
        document.addEventListener('keydown', function (e) {

            // Ctrl/Cmd + K → fokus ke kotak pencarian
            if (
                (e.ctrlKey || e.metaKey) &&
                e.key.toLowerCase() === 'k'
            ) {
                e.preventDefault();

                const searchInput = document.querySelector(
                    'input[name="search"], input[type="search"]'
                );

                if (searchInput) {
                    searchInput.focus();
                    searchInput.select?.();
                }
            }

            // ESC → tutup semua modal Alpine.js
            if (e.key === 'Escape') {
                document.querySelectorAll('[x-data]').forEach(function (el) {
                    const data = el._x_dataStack?.[0];

                    if (data && 'open' in data) {
                        data.open = false;
                    }
                });
            }
        });
    </script>

</body>
</html>