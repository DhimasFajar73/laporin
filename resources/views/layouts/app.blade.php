<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'LaporIN' }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- TAMBAHAN CSS UNTUK MENCEGAH KEDIP NOTIFIKASI (ALPINE.JS) --}}
    <style>
        [x-cloak] { display: none !important; }
    </style>

    {{-- FAVICON --}}
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">

    {{-- FONT INTER --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- ALPINE.JS UNTUK DROPDOWN --}}
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>

<body class="font-sans antialiased bg-slate-100 text-slate-900">

    {{-- BACKDROP SIDEBAR MOBILE --}}
    <div
        id="sidebar-backdrop"
        onclick="toggleSidebar()"
        class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-40 hidden lg:hidden"
    ></div>

    <div class="flex min-h-screen p-2 sm:p-3 gap-2 sm:gap-3">

        {{-- ============================================ --}}
        {{-- SIDEBAR --}}
        {{-- ============================================ --}}

        <aside
            id="sidebar"
            class="sidebar fixed lg:sticky top-0 lg:top-3 left-0 z-50
                   w-[280px] sm:w-[260px] shrink-0
                   h-screen lg:h-[calc(100vh-24px)]
                   flex flex-col bg-slate-900
                   rounded-none lg:rounded-2xl
                   p-4
                   -translate-x-full lg:translate-x-0
                   transition-transform duration-300 ease-in-out"
        >

            {{-- Tombol tutup sidebar mobile --}}
            <button
                type="button"
                onclick="toggleSidebar()"
                class="lg:hidden absolute top-4 right-4 p-2 rounded-lg hover:bg-slate-800 text-slate-400 transition"
                aria-label="Tutup menu"
            >
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>

            {{-- BRAND --}}
            <a
                href="{{ auth()->check() ? route('dashboard') : route('login') }}"
                class="flex items-center px-2 mb-6 shrink-0"
            >
                <img
                    src="{{ asset('images/long.svg') }}"
                    alt="LaporIN"
                    class="h-9 w-auto max-w-full object-contain"
                >
            </a>

            @auth

                {{-- ROLE BADGE --}}
                <div class="px-3 py-2 mb-4 rounded-xl bg-brand-300/10 border border-brand-300/20 shrink-0">
                    <div class="flex items-center gap-2">
                        <div class="w-2 h-2 rounded-full bg-brand-300"></div>

                        <span class="text-xs font-semibold text-brand-300 uppercase tracking-wider">
                            {{ auth()->user()->role?->nama_role ?? 'User' }}
                        </span>
                    </div>
                </div>

                {{-- NAVIGASI --}}
                <nav class="flex-1 overflow-y-auto space-y-1 pr-1 sidebar-scroll">

                    {{-- DASHBOARD --}}
                    <a
                        href="{{ route('dashboard') }}"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition
                        {{ request()->routeIs('dashboard')
                            ? 'bg-brand-300 text-slate-900'
                            : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                    >
                        <i data-lucide="layout-dashboard" class="w-[18px] h-[18px] shrink-0"></i>
                        <span>Dashboard</span>
                    </a>

                    {{-- JADWAL SAYA (user) — SELALU MUNCUL --}}
                    <a
                        href="{{ route('shift-rotation.saya') }}"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition
                        {{ request()->routeIs('shift-rotation.saya')
                            ? 'bg-brand-300 text-slate-900'
                            : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                    >
                        <i data-lucide="calendar-days" class="w-[18px] h-[18px] shrink-0"></i>
                        <span>Jadwal Saya</span>
                    </a>

                    {{-- MENU CEO --}}
                    @if(auth()->user()->role?->hak_akses === 'ceo')

                        {{-- Laporan dan Analitik --}}
                        <a
                            href="{{ route('ceo.laporan.index') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition
                            {{ request()->routeIs('ceo.laporan.index') || request()->routeIs('ceo.laporan.show')
                                ? 'bg-brand-300 text-slate-900'
                                : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <i data-lucide="bar-chart-3" class="w-[18px] h-[18px] shrink-0"></i>
                            <span>Laporan &amp; Analitik</span>
                        </a>

                        {{-- Riwayat Laporan --}}
                        <a
                            href="{{ route('ceo.laporan.history') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition
                            {{ request()->routeIs('ceo.laporan.history')
                                ? 'bg-brand-300 text-slate-900'
                                : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <i data-lucide="archive" class="w-[18px] h-[18px] shrink-0"></i>
                            <span>Riwayat Laporan</span>
                        </a>

                    @endif

                    {{-- BUAT LAPORAN --}}
                    @access('laporan.create')
                        <a
                            href="{{ route('laporan.create') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition
                            {{ request()->routeIs('laporan.create')
                                ? 'bg-brand-300 text-slate-900'
                                : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <i data-lucide="file-plus-2" class="w-[18px] h-[18px] shrink-0"></i>
                            <span>Buat Laporan</span>
                        </a>
                    @endaccess

                    {{-- RIWAYAT LAPORAN --}}
                    @access('laporan.history')
                        @php
                            $isLeader = auth()->user()->role?->hak_akses === 'leader_area';

                            $isHistoryActive = $isLeader
                                ? request()->routeIs('leader.laporan.history')
                                : request()->routeIs('laporan.index');
                        @endphp

                        <a
                            href="{{ $isLeader ? route('leader.laporan.history') : route('laporan.index') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition
                            {{ $isHistoryActive
                                ? 'bg-brand-300 text-slate-900'
                                : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <i data-lucide="{{ $isLeader ? 'shield-check' : 'history' }}" class="w-[18px] h-[18px] shrink-0"></i>
                            <span>{{ $isLeader ? 'Riwayat Verifikasi' : 'Riwayat Laporan' }}</span>
                        </a>
                    @endaccess

                    {{-- VERIFIKASI LEADER --}}
                    @access('laporan.verify')
                        @php
                            $isVerifikasiActive =
                                request()->routeIs('leader.laporan.index')
                                || request()->routeIs('leader.laporan.verify')
                                || request()->routeIs('leader.laporan.finalVerify')
                                || request()->routeIs('leader.laporan.show');
                        @endphp

                        <a
                            href="{{ route('leader.laporan.index') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition
                            {{ $isVerifikasiActive
                                ? 'bg-brand-300 text-slate-900'
                                : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <i data-lucide="shield-check" class="w-[18px] h-[18px] shrink-0"></i>
                            <span>Verifikasi Leader</span>
                        </a>
                    @endaccess

                    {{-- ANTREAN TEKNISI --}}
                    @access('laporan.queue')
                        <a
                            href="{{ route('teknisi.laporan.index') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition
                            {{ request()->routeIs('teknisi.laporan.*')
                                ? 'bg-brand-300 text-slate-900'
                                : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <i data-lucide="wrench" class="w-[18px] h-[18px] shrink-0"></i>
                            <span>Antrean Teknisi</span>
                        </a>
                    @endaccess

                    {{-- MESIN --}}
                    @access('mesin.read')
                        <a
                            href="{{ route('mesin.index') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition
                            {{ request()->routeIs('mesin.*') && !request()->routeIs('mesin.arsip')
                                ? 'bg-brand-300 text-slate-900'
                                : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <i data-lucide="cpu" class="w-[18px] h-[18px] shrink-0"></i>
                            <span>Mesin</span>
                        </a>
                    @endaccess

                    {{-- ARSIP MESIN --}}
                    @access('mesin.read')
                        <a
                            href="{{ route('mesin.arsip') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition
                            {{ request()->routeIs('mesin.arsip')
                                ? 'bg-brand-300 text-slate-900'
                                : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <i data-lucide="archive" class="w-[18px] h-[18px] shrink-0"></i>
                            <span>Arsip Mesin</span>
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
                        <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider px-3 pt-4 pb-2">
                            Master Data
                        </p>
                    @endif

                    {{-- USERS --}}
                    @access('user.read')
                        <a
                            href="{{ route('master.users.index') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition
                            {{ request()->routeIs('master.users.*')
                                ? 'bg-brand-300 text-slate-900'
                                : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <i data-lucide="users" class="w-[18px] h-[18px] shrink-0"></i>
                            <span>Users</span>
                        </a>
                    @endaccess

                    {{-- PENGATURAN NIK --}}
                    @access('user.update')
                        <a
                            href="{{ route('master.pengaturan-nik.index') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition
                            {{ request()->routeIs('master.pengaturan-nik.*')
                                ? 'bg-brand-300 text-slate-900'
                                : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <i data-lucide="settings-2" class="w-[18px] h-[18px] shrink-0"></i>
                            <span>Pengaturan NIK</span>
                        </a>
                    @endaccess

                    {{-- ROLE DAN HAK AKSES --}}
                    @access('role.read')
                        <a
                            href="{{ route('master.roles.index') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition
                            {{ request()->routeIs('master.roles.*')
                                ? 'bg-brand-300 text-slate-900'
                                : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <i data-lucide="key-round" class="w-[18px] h-[18px] shrink-0"></i>
                            <span>Role &amp; Hak Akses</span>
                        </a>
                    @endaccess

                    {{-- GEDUNG --}}
                    @access('gedung.read')
                        <a
                            href="{{ route('master.gedung.index') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition
                            {{ request()->routeIs('master.gedung.*')
                                ? 'bg-brand-300 text-slate-900'
                                : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <i data-lucide="building-2" class="w-[18px] h-[18px] shrink-0"></i>
                            <span>Gedung</span>
                        </a>
                    @endaccess

                    {{-- LINE PRODUKSI --}}
                    @access('line.read')
                        <a
                            href="{{ route('master.line.index') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition
                            {{ request()->routeIs('master.line.*')
                                ? 'bg-brand-300 text-slate-900'
                                : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <i data-lucide="git-branch" class="w-[18px] h-[18px] shrink-0"></i>
                            <span>Line Produksi</span>
                        </a>
                    @endaccess

                    {{-- SHIFT --}}
                    @access('shift.read')
                        <a
                            href="{{ route('master.shifts.index') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition
                            {{ request()->routeIs('master.shifts.*')
                                ? 'bg-brand-300 text-slate-900'
                                : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <i data-lucide="clock" class="w-[18px] h-[18px] shrink-0"></i>
                            <span>Shift</span>
                        </a>
                    @endaccess

                    {{-- ROTASI SHIFT --}}
                    @access('shift_rotation.read')
                        <a
                            href="{{ route('master.shift-rotation.index') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition
                            {{ request()->routeIs('master.shift-rotation.*')
                                ? 'bg-brand-300 text-slate-900'
                                : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <i data-lucide="calendar-clock" class="w-[18px] h-[18px] shrink-0"></i>
                            <span>Rotasi Shift</span>
                        </a>
                    @endaccess

                    {{-- KALENDER JADWAL (admin) --}}
                    @access('shift_rotation.read')
                        <a
                            href="{{ route('master.kalender-jadwal.index') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition
                            {{ request()->routeIs('master.kalender-jadwal.*')
                                ? 'bg-brand-300 text-slate-900'
                                : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <i data-lucide="calendar-range" class="w-[18px] h-[18px] shrink-0"></i>
                            <span>Kalender Jadwal</span>
                        </a>
                    @endaccess

                </nav>

                {{-- LOGOUT --}}
                <div class="mt-4 pt-4 border-t border-slate-800 shrink-0">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf

                        <button
                            type="submit"
                            class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium text-slate-400 hover:bg-red-500/10 hover:text-red-400 transition"
                        >
                            <i data-lucide="log-out" class="w-[18px] h-[18px] shrink-0"></i>
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>

            @endauth

        </aside>


        {{-- ============================================ --}}
        {{-- MAIN CONTENT --}}
        {{-- ============================================ --}}

        <main class="flex-1 min-w-0 flex flex-col gap-2 sm:gap-3">

            {{-- TOPBAR --}}
            <header class="bg-white rounded-2xl border border-slate-200 px-3 sm:px-6 py-4 sm:py-5 flex items-center justify-between gap-3 sm:gap-4">

                <div class="flex items-center gap-2 sm:gap-3 min-w-0 flex-1">

                    {{-- Hamburger mobile --}}
                    <button
                        type="button"
                        onclick="toggleSidebar()"
                        class="lg:hidden p-2 rounded-lg hover:bg-slate-100 transition shrink-0"
                        aria-label="Buka menu"
                    >
                        <i data-lucide="menu" class="w-5 h-5 text-slate-700"></i>
                    </button>

                    <div class="min-w-0">
                        <h1 class="text-base sm:text-xl font-bold tracking-tight text-slate-900 truncate">
                            {{ $heading ?? 'Dashboard' }}
                        </h1>

                        <p class="hidden sm:block text-sm text-slate-500 mt-0.5 truncate">
                            Sistem Monitoring dan Pelaporan Kerusakan Infrastruktur Industri
                        </p>
                    </div>

                </div>

                @auth
                    <div class="flex items-center gap-2 sm:gap-3 shrink-0">

                        {{-- TOMBOL NOTIFIKASI (BEL) --}}
                        <div x-data="{ open: false }" class="relative">

                            <button @click="open = !open" @click.away="open = false" type="button"
                                    class="relative p-2.5 rounded-xl bg-slate-50 border border-slate-100
                                           hover:bg-slate-100 transition text-slate-600 focus:outline-none focus:ring-2 focus:ring-slate-900">

                                <i data-lucide="bell" class="w-5 h-5"></i>

                                @if(isset($unreadCount) && $unreadCount > 0)
                                    <span class="absolute top-2 right-2 flex h-2.5 w-2.5">
                                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                                        <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-red-500"></span>
                                    </span>
                                @endif
                            </button>

                            <div x-show="open"
                                 x-transition.opacity.duration.200ms
                                 x-cloak
                                 class="absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden z-50">

                                <div class="px-4 py-3 border-b border-slate-100 flex justify-between items-center bg-slate-50">
                                    <h3 class="font-bold text-slate-900 text-sm">Notifikasi</h3>
                                    @if(isset($unreadCount) && $unreadCount > 0)
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-blue-100 text-blue-700">
                                            {{ $unreadCount }} Baru
                                        </span>
                                    @endif
                                </div>

                                <div class="max-h-[300px] overflow-y-auto">
                                    @forelse($notifications as $notif)
                                        @php
                                            $data = $notif->data;
                                            $isUnread = is_null($notif->read_at);
                                        @endphp

                                        <a href="{{ route('notifications.read', $notif->id) }}"
                                           class="block px-4 py-3 border-b border-slate-50 hover:bg-slate-50 transition {{ $isUnread ? 'bg-blue-50/30' : '' }}">
                                            <div class="flex gap-3">
                                                <div class="w-8 h-8 rounded-full shrink-0 flex items-center justify-center
                                                            {{ $isUnread ? 'bg-blue-100 text-blue-600' : 'bg-slate-100 text-slate-500' }}">
                                                    <i data-lucide="info" class="w-4 h-4"></i>
                                                </div>

                                                <div>
                                                    <p class="text-sm text-slate-800 leading-snug {{ $isUnread ? 'font-semibold' : '' }}">
                                                        {{ $data['pesan'] ?? 'Ada update baru' }}
                                                    </p>
                                                    <p class="text-[10px] text-slate-400 mt-1">
                                                        {{ $notif->created_at->diffForHumans() }}
                                                    </p>
                                                </div>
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
                           class="flex items-center gap-2 sm:gap-3 px-2 sm:px-3 py-2 rounded-xl bg-slate-50 border border-slate-100 hover:bg-slate-100 transition cursor-pointer">

                            <x-avatar :user="auth()->user()" size="sm" />

                            <span class="hidden sm:inline text-sm font-medium text-slate-700">
                                {{ auth()->user()->nama_user ?? 'User' }}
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
                            <a
                                href="{{ route('login') }}"
                                class="inline-flex items-center gap-2 px-3 sm:px-4 py-2 rounded-xl bg-slate-900 text-white text-sm font-medium hover:bg-slate-800 transition"
                            >
                                <i data-lucide="log-in" class="w-4 h-4"></i>
                                <span class="hidden sm:inline">Login</span>
                            </a>
                        @endif

                    </div>
                @endguest

            </header>


            {{-- ============================================ --}}
            {{-- CONTENT --}}
            {{-- ============================================ --}}

            <section class="bg-white rounded-2xl border border-slate-200 p-3 sm:p-6 flex-1 min-h-0">

                {{-- SUCCESS --}}
                @if(session('success'))
                    <div class="mb-5 p-3 sm:p-4 rounded-xl bg-green-50 border border-green-100 text-sm text-green-700 flex items-start gap-3">
                        <i data-lucide="check-circle-2" class="w-5 h-5 shrink-0 mt-0.5"></i>
                        <div>{{ session('success') }}</div>
                    </div>
                @endif

                {{-- WARNING --}}
                @if(session('warning'))
                    <div class="mb-5 p-3 sm:p-4 rounded-xl bg-amber-50 border border-amber-100 text-sm text-amber-700 flex items-start gap-3">
                        <i data-lucide="alert-triangle" class="w-5 h-5 shrink-0 mt-0.5"></i>
                        <div>{{ session('warning') }}</div>
                    </div>
                @endif

                {{-- ERROR VALIDASI --}}
                @if($errors->any())
                    <div class="mb-5 p-3 sm:p-4 rounded-xl bg-red-50 border border-red-100 text-sm text-red-700 flex items-start gap-3">
                        <i data-lucide="alert-circle" class="w-5 h-5 shrink-0 mt-0.5"></i>
                        <div>
                            <strong class="block mb-1">
                                Terjadi kesalahan.
                            </strong>
                            <ul class="list-disc list-inside space-y-0.5">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                {{-- DETAIL BARIS IMPORT YANG GAGAL --}}
                @if(session('import_errors'))
                    <div class="mb-5 p-3 sm:p-4 rounded-xl bg-red-50 border border-red-100 text-sm text-red-700 flex items-start gap-3">
                        <i data-lucide="alert-circle" class="w-5 h-5 shrink-0 mt-0.5"></i>
                        <div class="min-w-0 flex-1">
                            <strong class="block mb-1">
                                Beberapa data gagal diimpor:
                            </strong>
                            <ul class="list-disc list-inside space-y-0.5">
                                @foreach(session('import_errors') as $importError)
                                    <li>
                                        {{ is_array($importError) ? implode(' ', $importError) : $importError }}
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                {{-- KONTEN HALAMAN --}}
                @yield('content')

            </section>

        </main>

    </div>


    {{-- TOAST --}}
    <div id="toast-root" class="toast-root"></div>


    {{-- LUCIDE ICONS --}}
    <script src="https://unpkg.com/lucide@latest"></script>

    <script>
        if (window.lucide) {
            lucide.createIcons();
        }

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');

            if (!sidebar || !backdrop) {
                return;
            }

            const isOpen = !sidebar.classList.contains('-translate-x-full');

            if (isOpen) {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
                document.body.style.overflow = '';
            } else {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }

            if (window.lucide) {
                lucide.createIcons();
            }
        }

        let resizeTimer;

        window.addEventListener('resize', function () {
            clearTimeout(resizeTimer);

            resizeTimer = setTimeout(function () {
                if (window.innerWidth >= 1024) {
                    const sidebar = document.getElementById('sidebar');
                    const backdrop = document.getElementById('sidebar-backdrop');

                    if (sidebar) {
                        sidebar.classList.remove('-translate-x-full');
                    }

                    if (backdrop) {
                        backdrop.classList.add('hidden');
                    }

                    document.body.style.overflow = '';
                }
            }, 200);
        });

        document.addEventListener('DOMContentLoaded', function () {
            if (window.lucide) {
                lucide.createIcons();
            }

            const sidebar = document.getElementById('sidebar');

            if (!sidebar) {
                return;
            }

            const navLinks = sidebar.querySelectorAll('nav a');

            navLinks.forEach(function (link) {
                link.addEventListener('click', function () {
                    if (window.innerWidth < 1024) {
                        toggleSidebar();
                    }
                });
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                const sidebar = document.getElementById('sidebar');

                if (
                    sidebar &&
                    !sidebar.classList.contains('-translate-x-full')
                ) {
                    toggleSidebar();
                }
            }
        });
    </script>

    @stack('scripts')

</body>
</html>