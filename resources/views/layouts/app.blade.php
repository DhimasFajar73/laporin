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
    </style>

    {{-- FAVICON --}}
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">

    {{-- FONT INTER (hanya weight yang dipakai: 400,500,600,700,800) --}}
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- ALPINE.JS UNTUK DROPDOWN & TOAST (defer agar tidak blocking render) --}}
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
</head>

<body class="font-sans antialiased bg-slate-100 text-slate-900">

    @php $navigation = $navigation ?? ['groups' => [], 'tabs' => []]; @endphp

    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-[130] focus:rounded-xl focus:bg-white focus:px-4 focus:py-2">Langsung ke konten</a>

    <div class="app-shell">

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

                    <form method="POST" action="{{ route('logout') }}" class="sb-out">
                        @csrf
                        <button type="submit" class="sb-link"><x-ph name="sign-out" /><span>Keluar</span></button>
                    </form>
                </aside>
            </div>
        @endauth

        {{-- ============================================ --}}
        {{-- MAIN CONTENT --}}
        {{-- ============================================ --}}
        <main id="konten" class="app-main">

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
                        <div class="app-clock" aria-live="off">
                            <b><span data-clock="time">{{ now()->format('H:i:s') }}</span> WIB</b>
                            <span data-clock="date">{{ now()->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</span>
                        </div>

                        <div class="app-notif" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                            @php $unread = $unreadCount ?? 0; @endphp
                            <button type="button" class="app-bell" @click="open = !open" :aria-expanded="open"
                                    aria-label="{{ $unread ? "Notifikasi, {$unread} belum dibaca" : 'Notifikasi' }}">
                                <x-ph name="bell" />
                                @if($unread)<em></em>@endif
                            </button>

                            <div class="app-pop" x-show="open" x-transition.opacity.duration.150ms x-cloak>
                                <h2>Notifikasi @if($unread)<em>{{ $unread }} Baru</em>@endif</h2>
                                <ul data-lenis-prevent>
                                    @forelse($notifications ?? [] as $notif)
                                        <li>
                                            <a href="{{ route('notifications.read', $notif->id) }}" @class(['new' => is_null($notif->read_at)])>
                                                {{ $notif->data['pesan'] ?? 'Ada update baru' }}
                                                <small>{{ $notif->created_at->diffForHumans() }}</small>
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
    @endauth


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