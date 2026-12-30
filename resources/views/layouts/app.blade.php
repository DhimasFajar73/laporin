<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    {{-- interactive-widget: keyboard HP mengecilkan halaman. Tanpa ini Chrome Android menyisakan ruang kosong di atas keyboard. --}}
    <meta name="viewport" content="width=device-width, initial-scale=1, interactive-widget=resizes-content">
    <title>{{ $title ?? 'LaporIN' }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="user-id" content="{{ auth()->id() }}">
    @if(config('broadcasting.default') === 'reverb')<meta name="realtime" content="reverb">@endif


    {{-- Preconnect: paralelkan DNS/TLS handshake untuk resource eksternal --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://unpkg.com" crossorigin>

    @include('partials.tampilan', ['panel' => true])

    {{-- Terapkan status sidebar (collapsed/expanded) SEBELUM render agar tidak kedip --}}
    <script>
        try {
            if (localStorage.getItem('sidebar-collapsed') === '1') {
                document.documentElement.setAttribute('data-sb', 'collapsed');
            }
        } catch (e) {}

        // Isi disembunyikan sampai resources/js/gerak.js menyiapkan animasinya, dengan batas waktu bila skrip gagal dimuat.
        if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
            document.documentElement.classList.add('gerak-siap');
            setTimeout(function () { document.documentElement.classList.remove('gerak-siap'); }, 1500);
        }
    </script>

    <style>
        [x-cloak] { display: none !important; }
    </style>

    {{-- FAVICON --}}
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">

    {{-- FONT INTER (hanya weight yang dipakai: 400,500,600,700,800) --}}
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>@@view-transition { navigation: auto; }</style>
    @auth
        {{-- Tunggu sampai navbar terbaca sebelum halaman digambar, supaya tanda menu aktif ikut dalam transisi. --}}
        <link rel="expect" href="#tabbar-menu" blocking="render">
    @endauth
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- ALPINE.JS UNTUK DROPDOWN & TOAST (defer agar tidak blocking render) --}}
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
</head>

<body class="font-sans antialiased bg-slate-100 text-slate-900">

    @php $navigation = $navigation ?? ['groups' => [], 'tabs' => []]; @endphp

    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-[130] focus:rounded-xl focus:bg-white focus:px-4 focus:py-2">Langsung ke konten</a>

    <div class="app-shell">

<<<<<<< HEAD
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
                           class="{{ $item }} {{ request()->routeIs('mesin.*') && !request()->routeIs('mesin.arsip') ? $on : $off }}">
                            <i data-lucide="cpu" class="{{ $ico }}"></i>
                            <span class="nav-label truncate">Mesin</span>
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
=======
        @auth
            {{-- ============================================ --}}
            {{-- SIDEBAR (di ponsel/tablet menjadi menu bawah) --}}
            {{-- Isi menu: App\Support\Navigation              --}}
            {{-- ============================================ --}}
            <div class="sb-backdrop"></div>
            <div class="sb-rail">
                <aside id="sidebar" class="sb" aria-label="Menu utama">
                    <div class="sb-brand">
                        <a href="{{ route('dashboard') }}"><img src="{{ asset('images/Long.svg') }}" alt="LaporIN"></a>
                        <button type="button" id="sb-toggle" class="sb-toggle" aria-label="Ciutkan sidebar">
                            <x-ph name="caret-double-left" />
>>>>>>> redesign-dashboard
                        </button>
                    </div>

                    <nav class="sb-nav" data-lenis-prevent aria-label="Navigasi">
                        @foreach($navigation['groups'] as $group)
                            @if($group['title'])
                                <h2><span>{{ $group['title'] }}</span></h2>
                            @endif
                            @foreach($group['items'] as $key => $item)
                                <a href="{{ $item['url'] }}" class="sb-link" @if($item['active']) aria-current="page" @endif>
                                    <x-ph :name="$item['icon']" :weight="$item['active'] ? 'fill' : 'regular'" />
                                    <span>{{ $item['label'] }}</span>
                                    @if($key === 'chat')
                                        <em data-chat-badge class="nav-badge hidden"></em>
                                    @elseif($item['badge'])
                                        <em class="nav-badge">{{ $item['badge'] > 99 ? '99+' : $item['badge'] }}</em>
                                    @endif
                                </a>
                            @endforeach
                        @endforeach
                    </nav>

                    <div class="sb-out">
                        <button type="button" class="sb-link tp-menu"><x-ph name="sliders-horizontal" /><span>Tampilan</span></button>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="sb-link"><x-ph name="sign-out" /><span>Keluar</span></button>
                        </form>
                    </div>
                </aside>
                {{-- Menu tetap di posisi gulir halaman sebelumnya. Langsung di sini, bukan di shell.js, supaya tidak sempat tampil dari atas. --}}
                <script>
                    (function () {
                        var nav = document.querySelector('.sb-nav');
                        try { nav.scrollTop = sessionStorage.getItem('sidebar-gulir') || 0; } catch (e) {}
                        var aktif = nav.querySelector('[aria-current]');
                        if (!aktif) return;
                        var kotak = nav.getBoundingClientRect(), menu = aktif.getBoundingClientRect();
                        if (menu.top < kotak.top) nav.scrollTop -= kotak.top - menu.top + 12;
                        else if (menu.bottom > kotak.bottom) nav.scrollTop += menu.bottom - kotak.bottom + 12;
                    })();
                </script>
            </div>
        @endauth

        {{-- ============================================ --}}
        {{-- MAIN CONTENT --}}
        {{-- ============================================ --}}
        <main id="konten" class="app-main">

            @include('situs.pandu')

            @unless(View::hasSection('hide_header'))
                <header class="app-head">
                    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="app-mark">
                        <img src="{{ asset('images/Logo.png') }}" alt="LaporIN">
                    </a>

                    <div class="app-hello">
                        <h1>@yield('heading', $heading ?? 'LaporIN')</h1>
                        <p>@yield('subheading', 'Sistem Monitoring dan Pelaporan Kerusakan Infrastruktur Industri')</p>
                    </div>

                    @auth
                        <button type="button" class="app-clock w-jam" title="Jam dunia" aria-haspopup="dialog">
                            <span class="w-lain" hidden></span>
                            <span class="w-wib">
                                <b><span data-clock="time">{{ now()->format('H:i:s') }}</span> WIB</b>
                                <span data-clock="date">{{ now()->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</span>
                            </span>
                        </button>

                        <div class="app-notif" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                            @php $unread = $unreadCount ?? 0; @endphp
                            <button type="button" class="app-bell" @click="open = !open" :aria-expanded="open"
                                    aria-label="{{ $unread ? "Notifikasi, {$unread} belum dibaca" : 'Notifikasi' }}">
                                <x-ph name="bell" />
                                @if($unread)<em></em>@endif
                            </button>

                            <div class="app-pop" x-show="open" x-transition.scale.95.origin.top.right.duration.300ms x-cloak>
                                <h2>Notifikasi @if($unread)<em>{{ $unread }} Baru</em>@endif</h2>
                                <ul class="n-pop" data-lenis-prevent>
                                    @forelse($notifications ?? [] as $notif)
                                        @php $kabar = \App\Support\KabarNotifikasi::tampilan($notif); @endphp
                                        <li>
                                            <a href="{{ route('notifications.read', $notif->id) }}" @class(['baru' => is_null($notif->read_at)])>
                                                <span class="d-ic {{ $kabar['nada'] }}"><x-ph :name="$kabar['ikon']" weight="duotone" /></span>
                                                <span><b>{{ $kabar['judul'] }}</b>{{ $kabar['pesan'] }}<small>{{ $notif->created_at->locale('id')->diffForHumans() }}</small></span>
                                            </a>
                                        </li>
                                    @empty
                                        <li class="empty-note">Belum ada notifikasi.</li>
                                    @endforelse
                                </ul>
                                <a href="{{ route('notifications.index') }}" class="app-pop-all">Lihat semua notifikasi</a>
                            </div>
                        </div>

                        <a href="{{ route('profile.edit') }}" class="app-me" aria-label="Profil {{ auth()->user()->nama_user }}">
                            <x-avatar :user="auth()->user()" size="sm" />
                            <span class="app-who">
                                <b>{{ auth()->user()->nama_user }}</b>
                                <small>{{ auth()->user()->role?->nama_role ?? 'User' }}</small>
                            </span>
                        </a>
                    @endauth

                    @guest
                        @unless(request()->routeIs('login'))
                            <a href="{{ route('login') }}" class="inline-flex items-center rounded-xl bg-slate-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-slate-800">Masuk</a>
                        @endunless
                    @endguest
                </header>
            @endunless

            {{-- ============================================ --}}
            {{-- CONTENT --}}
            {{-- ============================================ --}}

            <section class="{{ View::hasSection('bare_content') ? '' : 'bg-white rounded-2xl border border-slate-200 p-3 sm:p-6' }} flex-1 min-h-0">
                @yield('content')
            </section>

        </main>

    </div>

    @auth
        {{-- Navbar bawah untuk ponsel dan tablet --}}
        <nav class="tabbar" aria-label="Navigasi cepat">
            @foreach($navigation['tabs'] as $key => $item)
                <a href="{{ $item['url'] }}" @if($item['active']) aria-current="page" @endif>
                    <x-ph :name="$item['icon']" :weight="$item['active'] ? 'fill' : 'regular'" />
                    <span>{{ $item['label'] }}</span>
                    @if($key === 'chat')
                        <em data-chat-badge class="nav-badge hidden"></em>
                    @elseif($item['badge'])
                        <em class="nav-badge" aria-label="{{ $item['badge'] }} menunggu">{{ $item['badge'] > 99 ? '99+' : $item['badge'] }}</em>
                    @endif
                </a>
            @endforeach
            <button type="button" id="tabbar-menu" aria-expanded="false" aria-controls="sidebar">
                <x-ph name="list" />
                <span>Menu</span>
            </button>
        </nav>

        {{-- Panel Tampilan: tab di tepi kanan laptop, dan Menu di ponsel. Isinya dari resources/js/tampilan.js. --}}
        <button type="button" class="tp-tab" popovertarget="tampilan"><x-ph name="sliders-horizontal" /><span>Tampilan</span></button>
        <div id="tampilan" class="tp-panel" popover role="dialog" aria-label="Tampilan"></div>
    @endauth


    {{-- ============================================ --}}
    {{-- NOTIFIKASI MELAYANG (tengah atas)            --}}
    {{-- ============================================ --}}
    <div class="toast-stack">

        {{-- Popup "Update Laporan" realtime, diisi oleh resources/js/app.js --}}
        <div id="toast-root" class="toast-root" role="status" aria-live="polite"></div>

        {{-- SUCCESS TOAST --}}
        @if(session('success'))
            <div x-data="{ show: true }"
                 x-show="show"
                 x-init="setTimeout(() => show = false, 4000)"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 -translate-y-4"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0"
                 x-transition:leave-end="opacity-0 -translate-y-4"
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
                 x-transition:enter-start="opacity-0 -translate-y-4"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0"
                 x-transition:leave-end="opacity-0 -translate-y-4"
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
        @if($errors->any() || session('error'))
            <div x-data="{ show: true }"
                 x-show="show"
                 x-init="setTimeout(() => show = false, 7000)"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 -translate-y-4"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0"
                 x-transition:leave-end="opacity-0 -translate-y-4"
                 class="pointer-events-auto w-full flex items-start gap-3 rounded-2xl bg-white p-4 shadow-lg border border-red-100">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-red-100">
                    <i data-lucide="alert-circle" class="w-5 h-5 text-red-600"></i>
                </div>
                <div class="flex-1 min-w-0 pt-0.5">
                    <p class="text-sm font-bold text-slate-900">Terjadi Kesalahan</p>
                    @foreach(array_filter([session('error'), ...$errors->all()]) as $error)
                        <p class="text-sm text-slate-600 mt-0.5 leading-relaxed">{{ $error }}</p>
                    @endforeach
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
        // INIT
        // ============================================
        document.addEventListener('DOMContentLoaded', function () {
            refreshIcons();
        });

        // Lucide CDN di-defer → pastikan ikon ter-render setelah load
        window.addEventListener('load', refreshIcons);
    </script>

    {{-- ============================================ --}}
    {{-- JAM REALTIME (cache elemen + pause saat hidden) --}}
    {{-- ============================================ --}}
    <script>
        (function () {
            // Selalu WIB, sama dengan zona waktu server, walau zona perangkat berbeda.
            const zone = 'Asia/Jakarta';
            const timeFmt   = new Intl.DateTimeFormat('en-GB', { timeZone: zone, hour: '2-digit', minute: '2-digit', second: '2-digit' });
            const dateLong  = new Intl.DateTimeFormat('id-ID', { timeZone: zone, weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
            const dateShort = new Intl.DateTimeFormat('id-ID', { timeZone: zone, weekday: 'short', day: 'numeric', month: 'short' });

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

                setAll('time',  timeFmt.format(now));
                setAll('date',  dateLong.format(now));
                setAll('short', dateShort.format(now));
                setAll('tz',    'WIB');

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