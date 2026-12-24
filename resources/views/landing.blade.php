<!doctype html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>LaporIN — Pelaporan Kerusakan Mesin Lebih Cepat dan Terpantau</title>
    <meta name="description" content="LaporIN adalah sistem monitoring dan pelaporan kerusakan infrastruktur industri: buat laporan, verifikasi berjenjang, antrean teknisi, dan analitik dalam satu alur.">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- FAVICON --}}
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">

    {{-- FONT INTER --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- ALPINE.JS (menu mobile) --}}
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        [x-cloak] { display: none !important; }
        html { scroll-padding-top: 88px; }

        @keyframes lp-float   { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-12px); } }
        @keyframes lp-float-2 { 0%,100% { transform: translateY(0); } 50% { transform: translateY(10px); } }
        .lp-float   { animation: lp-float 7s ease-in-out infinite; }
        .lp-float-2 { animation: lp-float-2 8s ease-in-out infinite; }

        /* grid halus untuk background hero */
        .lp-grid {
            background-image:
                linear-gradient(to right, rgba(255,255,255,.05) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(255,255,255,.05) 1px, transparent 1px);
            background-size: 56px 56px;
            -webkit-mask-image: radial-gradient(ellipse at 50% 30%, #000 20%, transparent 70%);
                    mask-image: radial-gradient(ellipse at 50% 30%, #000 20%, transparent 70%);
        }

        details > summary { list-style: none; }
        details > summary::-webkit-details-marker { display: none; }

        @media (prefers-reduced-motion: reduce) {
            .lp-float, .lp-float-2 { animation: none; }
        }
    </style>
</head>

<body class="bg-white font-sans text-slate-900 antialiased">

{{-- ============================================ --}}
{{-- NAVBAR                                        --}}
{{-- ============================================ --}}
<header x-data="{ open: false, scrolled: false }"
        @scroll.window="scrolled = window.scrollY > 24"
        class="fixed inset-x-0 top-0 z-50 px-3 pt-3 sm:px-6">

    <div class="mx-auto flex max-w-6xl items-center justify-between rounded-2xl border px-4 py-3 backdrop-blur-xl transition-all duration-300 sm:px-6"
         :class="scrolled ? 'border-white/10 bg-slate-900/85 shadow-2xl shadow-slate-900/20' : 'border-white/10 bg-slate-900/40'">

        <a href="#beranda" class="flex shrink-0 items-center">
            <img src="{{ asset('images/Long.svg') }}" alt="LaporIN" class="h-8 w-auto">
        </a>

        <nav class="hidden items-center gap-1 md:flex" aria-label="Navigasi utama">
            <a href="#fitur"  class="rounded-xl px-3.5 py-2 text-sm font-medium text-slate-300 transition hover:bg-white/10 hover:text-white">Fitur</a>
            <a href="#alur"   class="rounded-xl px-3.5 py-2 text-sm font-medium text-slate-300 transition hover:bg-white/10 hover:text-white">Alur Kerja</a>
            <a href="#peran"  class="rounded-xl px-3.5 py-2 text-sm font-medium text-slate-300 transition hover:bg-white/10 hover:text-white">Peran</a>
            <a href="#faq"    class="rounded-xl px-3.5 py-2 text-sm font-medium text-slate-300 transition hover:bg-white/10 hover:text-white">FAQ</a>
        </nav>

        <div class="flex items-center gap-2">
            @auth
                <a href="{{ route('dashboard') }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-brand-300 px-4 py-2 text-sm font-semibold text-slate-900 transition hover:brightness-110">
                    <i data-lucide="layout-dashboard" class="h-4 w-4"></i>
                    <span class="hidden sm:inline">Buka Dashboard</span>
                    <span class="sm:hidden">Dashboard</span>
                </a>
            @else
                <a href="{{ route('login') }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-brand-300 px-4 py-2 text-sm font-semibold text-slate-900 transition hover:brightness-110">
                    <i data-lucide="log-in" class="h-4 w-4"></i>
                    <span>Masuk</span>
                </a>
            @endauth

            <button type="button" @click="open = !open"
                    class="flex h-10 w-10 items-center justify-center rounded-xl border border-white/10 text-white transition hover:bg-white/10 md:hidden"
                    :aria-expanded="open" aria-label="Menu">
                <i data-lucide="menu" class="h-5 w-5" x-show="!open"></i>
                <i data-lucide="x" class="h-5 w-5" x-show="open" x-cloak></i>
            </button>
        </div>
    </div>

    {{-- Menu mobile --}}
    <div x-show="open" x-cloak
         x-transition.opacity.duration.200ms
         @click.away="open = false"
         class="mx-auto mt-2 max-w-6xl rounded-2xl border border-white/10 bg-slate-900/95 p-2 shadow-2xl backdrop-blur-xl md:hidden">
        <a @click="open = false" href="#fitur"  class="block rounded-xl px-4 py-3 text-sm font-medium text-slate-200 hover:bg-white/10">Fitur</a>
        <a @click="open = false" href="#alur"   class="block rounded-xl px-4 py-3 text-sm font-medium text-slate-200 hover:bg-white/10">Alur Kerja</a>
        <a @click="open = false" href="#peran"  class="block rounded-xl px-4 py-3 text-sm font-medium text-slate-200 hover:bg-white/10">Peran</a>
        <a @click="open = false" href="#faq"    class="block rounded-xl px-4 py-3 text-sm font-medium text-slate-200 hover:bg-white/10">FAQ</a>
    </div>
</header>


<main>

{{-- ============================================ --}}
{{-- HERO                                          --}}
{{-- ============================================ --}}
<section id="beranda" class="relative overflow-hidden bg-slate-900 pb-20 pt-32 text-white sm:pb-28 sm:pt-40">
    <div class="lp-grid pointer-events-none absolute inset-0"></div>
    <div data-parallax="-60" class="pointer-events-none absolute -top-24 right-[-6rem] h-96 w-96 rounded-full bg-brand-300/20 blur-3xl"></div>
    <div data-parallax="40"  class="pointer-events-none absolute -bottom-32 left-[-6rem] h-96 w-96 rounded-full bg-blue-500/20 blur-3xl"></div>

    <div class="relative z-10 mx-auto grid max-w-6xl items-center gap-14 px-4 sm:px-6 lg:grid-cols-[1.05fr_1fr] lg:gap-10">

        {{-- Teks --}}
        <div>
            <div data-reveal class="glass-chip inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 py-1.5 pl-2 pr-4 text-xs font-medium text-slate-200">
                <span class="flex h-5 w-5 items-center justify-center rounded-full bg-brand-300"><i data-lucide="wrench" class="h-3 w-3 text-slate-900"></i></span>
                Monitoring &amp; Pelaporan Kerusakan Infrastruktur Industri
            </div>

            <h1 data-split class="mt-6 text-4xl font-extrabold leading-[1.08] tracking-tight sm:text-5xl lg:text-6xl">
                Laporkan kerusakan mesin, selesaikan lebih cepat.
            </h1>

            <p data-reveal class="mt-6 max-w-xl text-base leading-relaxed text-slate-300 sm:text-lg">
                LaporIN menyatukan pelaporan, verifikasi, penanganan teknisi, dan analitik dalam satu alur yang jelas —
                dari lantai produksi sampai meja pimpinan.
            </p>

            <div data-reveal class="mt-8 flex flex-col gap-3 sm:flex-row">
                @auth
                    <a href="{{ route('dashboard') }}"
                       class="group inline-flex items-center justify-center gap-2 rounded-2xl bg-brand-300 px-6 py-3.5 text-sm font-bold text-slate-900 shadow-lg shadow-brand-300/20 transition hover:-translate-y-0.5 hover:brightness-110">
                        Buka Dashboard
                        <i data-lucide="arrow-right" class="h-4 w-4 transition group-hover:translate-x-0.5"></i>
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="group inline-flex items-center justify-center gap-2 rounded-2xl bg-brand-300 px-6 py-3.5 text-sm font-bold text-slate-900 shadow-lg shadow-brand-300/20 transition hover:-translate-y-0.5 hover:brightness-110">
                        Masuk ke LaporIN
                        <i data-lucide="arrow-right" class="h-4 w-4 transition group-hover:translate-x-0.5"></i>
                    </a>
                @endauth
                <a href="#alur"
                   class="inline-flex items-center justify-center gap-2 rounded-2xl border border-white/15 bg-white/5 px-6 py-3.5 text-sm font-semibold text-white transition hover:bg-white/10">
                    <i data-lucide="play-circle" class="h-4 w-4"></i>
                    Lihat Alur Kerja
                </a>
            </div>

            <ul data-reveal class="mt-10 flex flex-wrap gap-x-6 gap-y-3 text-sm text-slate-400">
                <li class="flex items-center gap-2"><i data-lucide="check-circle-2" class="h-4 w-4 text-brand-300"></i> Verifikasi berjenjang</li>
                <li class="flex items-center gap-2"><i data-lucide="check-circle-2" class="h-4 w-4 text-brand-300"></i> Hak akses per peran</li>
                <li class="flex items-center gap-2"><i data-lucide="check-circle-2" class="h-4 w-4 text-brand-300"></i> Nyaman di HP</li>
            </ul>
        </div>

        {{-- Ilustrasi dashboard (dibuat dengan HTML, bukan gambar) --}}
        <div data-reveal class="relative mx-auto w-full max-w-lg lg:max-w-none">
            <div class="lp-float relative rounded-3xl border border-white/10 bg-white p-4 text-slate-900 shadow-2xl shadow-black/30 sm:p-5">
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <p class="text-sm font-bold">Laporan Terbaru</p>
                        <p class="text-[11px] text-slate-500">Status terkini tiap tiket</p>
                    </div>
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-500">Ilustrasi</span>
                </div>

                <ul class="space-y-2.5">
                    <li class="flex items-center gap-3 rounded-2xl border border-slate-100 bg-slate-50/70 p-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100"><i data-lucide="cpu" class="h-5 w-5 text-amber-600"></i></span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold">Mesin Press 02</p>
                            <p class="truncate text-[11px] text-slate-500">Line A · Gedung 1</p>
                        </div>
                        <span class="shrink-0 rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-semibold text-amber-700">Menunggu verifikasi</span>
                    </li>
                    <li class="flex items-center gap-3 rounded-2xl border border-slate-100 bg-slate-50/70 p-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-100"><i data-lucide="wrench" class="h-5 w-5 text-blue-600"></i></span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold">Conveyor 01</p>
                            <p class="truncate text-[11px] text-slate-500">Line B · Gedung 1</p>
                        </div>
                        <span class="shrink-0 rounded-full bg-blue-50 px-2.5 py-1 text-[10px] font-semibold text-blue-700">Dalam perbaikan</span>
                    </li>
                    <li class="flex items-center gap-3 rounded-2xl border border-slate-100 bg-slate-50/70 p-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100"><i data-lucide="check-circle-2" class="h-5 w-5 text-emerald-600"></i></span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold">Mesin Cutting 03</p>
                            <p class="truncate text-[11px] text-slate-500">Line C · Gedung 2</p>
                        </div>
                        <span class="shrink-0 rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-semibold text-emerald-700">Selesai</span>
                    </li>
                </ul>
            </div>

            {{-- kartu melayang: kondisi mesin --}}
            <div class="lp-float-2 absolute -right-2 -top-6 hidden w-48 rounded-2xl border border-white/10 bg-slate-800 p-4 shadow-2xl sm:block lg:-right-6">
                <p class="text-[11px] font-medium text-slate-400">Kondisi Baik</p>
                <p class="mt-1 text-2xl font-extrabold text-white">78<span class="text-sm font-semibold text-slate-400">%</span></p>
                <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-700"><div class="h-full w-[78%] rounded-full bg-emerald-400"></div></div>
            </div>

            {{-- kartu melayang: shift --}}
            <div class="lp-float absolute -bottom-6 -left-2 hidden items-center gap-3 rounded-2xl bg-gradient-to-br from-indigo-500 to-indigo-600 p-3 pr-5 text-white shadow-2xl shadow-indigo-900/40 sm:flex lg:-left-8">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/20"><i data-lucide="clock" class="h-5 w-5"></i></span>
                <div class="leading-tight">
                    <p class="text-[10px] font-medium text-indigo-100">Shift saat ini</p>
                    <p class="text-sm font-bold">Shift 1 · 07:00–15:00</p>
                </div>
            </div>
        </div>
    </div>
</section>


{{-- ============================================ --}}
{{-- FITUR (bento)                                 --}}
{{-- ============================================ --}}
<section id="fitur" class="relative bg-slate-50 py-20 sm:py-28">
    <div class="mx-auto max-w-6xl px-4 sm:px-6">

        <div class="mx-auto max-w-2xl text-center">
            <span data-reveal class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600">
                <i data-lucide="sparkles" class="h-3.5 w-3.5 text-indigo-500"></i> Fitur
            </span>
            <h2 data-split class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl lg:text-5xl">
                Semua yang dibutuhkan tim maintenance
            </h2>
            <p data-reveal class="mt-4 text-base text-slate-500 sm:text-lg">
                Dirancang untuk alur kerja pabrik: cepat dipakai di lapangan, rapi untuk dipantau pimpinan.
            </p>
        </div>

        <div class="mt-12 grid gap-4 sm:mt-16 sm:gap-5 md:grid-cols-6">

            {{-- Buat laporan (lebar) --}}
            <article data-reveal class="group relative overflow-hidden rounded-3xl border border-slate-200/70 bg-white p-6 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl sm:p-8 md:col-span-4">
                <div class="pointer-events-none absolute -right-10 -top-10 h-40 w-40 rounded-full bg-emerald-100 blur-2xl"></div>
                <span class="relative flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-100 transition group-hover:scale-110"><i data-lucide="file-plus-2" class="h-6 w-6 text-emerald-600"></i></span>
                <h3 class="relative mt-5 text-xl font-bold">Buat laporan dalam hitungan detik</h3>
                <p class="relative mt-2 max-w-md text-sm leading-relaxed text-slate-500">
                    Pilih mesin, tentukan tingkat urgensi, dan kirim. Setiap laporan mendapat nomor tiket sehingga mudah dilacak dari awal sampai selesai.
                </p>
                <div class="relative mt-6 flex flex-wrap gap-2">
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">Nomor tiket otomatis</span>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">Tingkat urgensi</span>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">Riwayat laporan</span>
                </div>
            </article>

            {{-- Verifikasi --}}
            <article data-reveal class="group rounded-3xl border border-slate-200/70 bg-white p-6 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl sm:p-8 md:col-span-2">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-100 transition group-hover:scale-110"><i data-lucide="shield-check" class="h-6 w-6 text-amber-600"></i></span>
                <h3 class="mt-5 text-xl font-bold">Verifikasi berjenjang</h3>
                <p class="mt-2 text-sm leading-relaxed text-slate-500">Leader area memeriksa laporan sebelum diteruskan, dan memberi verifikasi akhir setelah perbaikan.</p>
            </article>

            {{-- Antrean teknisi --}}
            <article data-reveal class="group rounded-3xl border border-slate-200/70 bg-white p-6 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl sm:p-8 md:col-span-2">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-violet-100 transition group-hover:scale-110"><i data-lucide="list-checks" class="h-6 w-6 text-violet-600"></i></span>
                <h3 class="mt-5 text-xl font-bold">Antrean teknisi</h3>
                <p class="mt-2 text-sm leading-relaxed text-slate-500">Teknisi melihat pekerjaan yang menunggu, mengambil tugas, dan memperbarui status perbaikan.</p>
            </article>

            {{-- Analitik (lebar, dengan mini chart) --}}
            <article data-reveal class="group relative overflow-hidden rounded-3xl bg-slate-900 p-6 text-white shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl sm:p-8 md:col-span-4">
                <div class="pointer-events-none absolute -bottom-16 -right-10 h-56 w-56 rounded-full bg-brand-300/20 blur-3xl"></div>
                <div class="relative grid items-center gap-6 sm:grid-cols-2">
                    <div>
                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white/10 transition group-hover:scale-110"><i data-lucide="bar-chart-3" class="h-6 w-6 text-brand-300"></i></span>
                        <h3 class="mt-5 text-xl font-bold">Analitik untuk pimpinan</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-300">Tren laporan, status, mesin dan line dengan laporan terbanyak — difilter berdasarkan rentang tanggal.</p>
                    </div>
                    <div class="flex h-32 items-end justify-center gap-2" aria-hidden="true">
                        <span class="w-6 rounded-t-lg bg-white/20" style="height:35%"></span>
                        <span class="w-6 rounded-t-lg bg-white/30" style="height:55%"></span>
                        <span class="w-6 rounded-t-lg bg-white/20" style="height:42%"></span>
                        <span class="w-6 rounded-t-lg bg-brand-300"  style="height:90%"></span>
                        <span class="w-6 rounded-t-lg bg-white/30" style="height:62%"></span>
                        <span class="w-6 rounded-t-lg bg-white/20" style="height:48%"></span>
                        <span class="w-6 rounded-t-lg bg-white/30" style="height:70%"></span>
                    </div>
                </div>
            </article>

            {{-- Rotasi shift --}}
            <article data-reveal class="group rounded-3xl border border-slate-200/70 bg-white p-6 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl sm:p-8 md:col-span-3">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-100 transition group-hover:scale-110"><i data-lucide="calendar-clock" class="h-6 w-6 text-indigo-600"></i></span>
                <h3 class="mt-5 text-xl font-bold">Jadwal rotasi shift</h3>
                <p class="mt-2 text-sm leading-relaxed text-slate-500">Setiap orang bisa melihat shift saat ini dan timeline 7 hari ke depan langsung dari akunnya.</p>
            </article>

            {{-- Hak akses --}}
            <article data-reveal class="group rounded-3xl border border-slate-200/70 bg-white p-6 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl sm:p-8 md:col-span-3">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-100 transition group-hover:scale-110"><i data-lucide="key-round" class="h-6 w-6 text-sky-600"></i></span>
                <h3 class="mt-5 text-xl font-bold">Hak akses per peran</h3>
                <p class="mt-2 text-sm leading-relaxed text-slate-500">Menu, dashboard, dan tindakan menyesuaikan peran — setiap orang hanya melihat yang memang menjadi tanggung jawabnya.</p>
            </article>
        </div>
    </div>
</section>


{{-- ============================================ --}}
{{-- ALUR KERJA                                    --}}
{{-- ============================================ --}}
<section id="alur" class="bg-white py-20 sm:py-28">
    <div class="mx-auto max-w-6xl px-4 sm:px-6">

        <div class="mx-auto max-w-2xl text-center">
            <span data-reveal class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-600">
                <i data-lucide="route" class="h-3.5 w-3.5 text-emerald-500"></i> Alur Kerja
            </span>
            <h2 data-split class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl lg:text-5xl">
                Dari laporan sampai selesai, empat langkah
            </h2>
            <p data-reveal class="mt-4 text-base text-slate-500 sm:text-lg">
                Setiap pihak tahu apa gilirannya, dan status laporan selalu terlihat.
            </p>
        </div>

        <ol class="relative mt-14 grid gap-5 sm:mt-16 md:grid-cols-2 lg:grid-cols-4">
            <span class="pointer-events-none absolute left-0 right-0 top-[34px] hidden h-px bg-gradient-to-r from-transparent via-slate-200 to-transparent lg:block" aria-hidden="true"></span>

            <li data-reveal class="relative rounded-3xl border border-slate-200/70 bg-white p-6 shadow-sm">
                <span class="relative z-10 flex h-[68px] w-[68px] items-center justify-center rounded-2xl bg-emerald-100 ring-8 ring-white"><i data-lucide="file-plus-2" class="h-7 w-7 text-emerald-600"></i></span>
                <p class="mt-5 text-xs font-bold uppercase tracking-wider text-emerald-600">Langkah 1</p>
                <h3 class="mt-1 text-lg font-bold">Buat laporan</h3>
                <p class="mt-2 text-sm leading-relaxed text-slate-500">Pelapor memilih mesin dan mengisi detail kerusakan beserta tingkat urgensinya.</p>
            </li>

            <li data-reveal class="relative rounded-3xl border border-slate-200/70 bg-white p-6 shadow-sm">
                <span class="relative z-10 flex h-[68px] w-[68px] items-center justify-center rounded-2xl bg-amber-100 ring-8 ring-white"><i data-lucide="shield-check" class="h-7 w-7 text-amber-600"></i></span>
                <p class="mt-5 text-xs font-bold uppercase tracking-wider text-amber-600">Langkah 2</p>
                <h3 class="mt-1 text-lg font-bold">Verifikasi leader</h3>
                <p class="mt-2 text-sm leading-relaxed text-slate-500">Leader area memeriksa dan memverifikasi laporan sebelum masuk ke antrean teknisi.</p>
            </li>

            <li data-reveal class="relative rounded-3xl border border-slate-200/70 bg-white p-6 shadow-sm">
                <span class="relative z-10 flex h-[68px] w-[68px] items-center justify-center rounded-2xl bg-violet-100 ring-8 ring-white"><i data-lucide="wrench" class="h-7 w-7 text-violet-600"></i></span>
                <p class="mt-5 text-xs font-bold uppercase tracking-wider text-violet-600">Langkah 3</p>
                <h3 class="mt-1 text-lg font-bold">Perbaikan teknisi</h3>
                <p class="mt-2 text-sm leading-relaxed text-slate-500">Teknisi mengambil tugas dari antrean dan memperbarui progres sampai mesin pulih.</p>
            </li>

            <li data-reveal class="relative rounded-3xl border border-slate-200/70 bg-white p-6 shadow-sm">
                <span class="relative z-10 flex h-[68px] w-[68px] items-center justify-center rounded-2xl bg-sky-100 ring-8 ring-white"><i data-lucide="badge-check" class="h-7 w-7 text-sky-600"></i></span>
                <p class="mt-5 text-xs font-bold uppercase tracking-wider text-sky-600">Langkah 4</p>
                <h3 class="mt-1 text-lg font-bold">Verifikasi akhir &amp; arsip</h3>
                <p class="mt-2 text-sm leading-relaxed text-slate-500">Hasil diverifikasi, laporan tersimpan sebagai riwayat, dan masuk ke analitik.</p>
            </li>
        </ol>

        <p data-reveal class="mt-8 flex items-center justify-center gap-2 text-center text-sm text-slate-500">
            <i data-lucide="bell" class="h-4 w-4 text-slate-400"></i>
            Pihak terkait menerima notifikasi setiap ada pembaruan status laporan.
        </p>
    </div>
</section>


{{-- ============================================ --}}
{{-- PREVIEW DASHBOARD                             --}}
{{-- ============================================ --}}
<section class="relative overflow-hidden bg-slate-900 py-20 text-white sm:py-28">
    <div data-parallax="-50" class="pointer-events-none absolute -right-24 top-0 h-96 w-96 rounded-full bg-brand-300/15 blur-3xl"></div>

    <div class="relative z-10 mx-auto grid max-w-6xl items-center gap-12 px-4 sm:px-6 lg:grid-cols-2 lg:gap-16">
        <div>
            <span data-reveal class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-3 py-1.5 text-xs font-semibold text-slate-200">
                <i data-lucide="layout-dashboard" class="h-3.5 w-3.5 text-brand-300"></i> Dashboard
            </span>
            <h2 data-split class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl lg:text-5xl">
                Kondisi mesin terlihat sekilas
            </h2>
            <p data-reveal class="mt-4 text-base leading-relaxed text-slate-300 sm:text-lg">
                Dashboard menyesuaikan peran: ringkasan mesin, line produksi, shift, laporan terbaru, dan mesin yang butuh perhatian — tanpa perlu membuka banyak halaman.
            </p>

            <ul data-reveal class="mt-8 space-y-4">
                <li class="flex items-start gap-3"><span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-300"><i data-lucide="check" class="h-3.5 w-3.5 text-slate-900"></i></span><span class="text-sm text-slate-200 sm:text-base">Persentase mesin kondisi baik, rusak, dan maintenance</span></li>
                <li class="flex items-start gap-3"><span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-300"><i data-lucide="check" class="h-3.5 w-3.5 text-slate-900"></i></span><span class="text-sm text-slate-200 sm:text-base">Tren laporan dengan filter rentang tanggal</span></li>
                <li class="flex items-start gap-3"><span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-300"><i data-lucide="check" class="h-3.5 w-3.5 text-slate-900"></i></span><span class="text-sm text-slate-200 sm:text-base">Top mesin dan line produksi dengan laporan terbanyak</span></li>
            </ul>
        </div>

        {{-- Ilustrasi --}}
        <div data-reveal class="rounded-3xl border border-white/10 bg-white/5 p-4 backdrop-blur sm:p-6">
            <div class="grid grid-cols-2 gap-3 sm:gap-4">
                <div class="col-span-2 flex items-center justify-between rounded-2xl bg-slate-800 p-4 sm:p-5">
                    <div>
                        <p class="text-xs text-slate-400">Total Keseluruhan Mesin</p>
                        <p class="mt-1 text-4xl font-extrabold">9</p>
                    </div>
                    <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-white/10"><i data-lucide="cpu" class="h-7 w-7 text-brand-300"></i></span>
                </div>

                <div class="rounded-2xl bg-white p-4 text-slate-900">
                    <p class="text-xs text-slate-500">Proporsi Kondisi</p>
                    <div class="mx-auto mt-3 flex h-24 w-24 items-center justify-center rounded-full"
                         style="background: conic-gradient(#10b981 0 78%, #ef4444 78% 89%, #f59e0b 89% 100%);">
                        <div class="flex h-16 w-16 items-center justify-center rounded-full bg-white text-sm font-extrabold">78%</div>
                    </div>
                </div>

                <div class="rounded-2xl bg-white p-4 text-slate-900">
                    <p class="text-xs text-slate-500">Tren Laporan</p>
                    <div class="mt-3 flex h-24 items-end gap-1.5" aria-hidden="true">
                        <span class="flex-1 rounded-t-md bg-blue-200" style="height:30%"></span>
                        <span class="flex-1 rounded-t-md bg-blue-300" style="height:55%"></span>
                        <span class="flex-1 rounded-t-md bg-blue-200" style="height:40%"></span>
                        <span class="flex-1 rounded-t-md bg-blue-500" style="height:85%"></span>
                        <span class="flex-1 rounded-t-md bg-blue-300" style="height:60%"></span>
                        <span class="flex-1 rounded-t-md bg-blue-400" style="height:72%"></span>
                    </div>
                </div>
            </div>
            <p class="mt-4 text-center text-[11px] text-slate-400">Tampilan ilustrasi — data asli mengikuti sistem Anda.</p>
        </div>
    </div>
</section>


{{-- ============================================ --}}
{{-- PERAN                                         --}}
{{-- ============================================ --}}
<section id="peran" class="bg-slate-50 py-20 sm:py-28">
    <div class="mx-auto max-w-6xl px-4 sm:px-6">

        <div class="mx-auto max-w-2xl text-center">
            <span data-reveal class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600">
                <i data-lucide="users" class="h-3.5 w-3.5 text-sky-500"></i> Peran
            </span>
            <h2 data-split class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl lg:text-5xl">
                Satu sistem, tampilan sesuai tugas
            </h2>
            <p data-reveal class="mt-4 text-base text-slate-500 sm:text-lg">
                Setiap peran mendapat menu dan dashboard yang relevan.
            </p>
        </div>

        <div class="mt-12 grid gap-4 sm:mt-16 sm:grid-cols-2 sm:gap-5 lg:grid-cols-3">

            <article data-reveal class="group rounded-3xl border border-slate-200/70 bg-white p-6 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-100 transition group-hover:scale-110"><i data-lucide="user-cog" class="h-6 w-6 text-sky-600"></i></span>
                <h3 class="mt-4 text-lg font-bold">Operator</h3>
                <p class="mt-1.5 text-sm leading-relaxed text-slate-500">Membuat laporan kerusakan, melihat riwayat laporan, dan memantau jadwal shift sendiri.</p>
            </article>

            <article data-reveal class="group rounded-3xl border border-slate-200/70 bg-white p-6 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-100 transition group-hover:scale-110"><i data-lucide="shield-check" class="h-6 w-6 text-indigo-600"></i></span>
                <h3 class="mt-4 text-lg font-bold">Leader Area</h3>
                <p class="mt-1.5 text-sm leading-relaxed text-slate-500">Memverifikasi laporan masuk, memberi verifikasi akhir, dan menelusuri riwayat verifikasi.</p>
            </article>

            <article data-reveal class="group rounded-3xl border border-slate-200/70 bg-white p-6 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-100 transition group-hover:scale-110"><i data-lucide="wrench" class="h-6 w-6 text-amber-600"></i></span>
                <h3 class="mt-4 text-lg font-bold">Teknisi</h3>
                <p class="mt-1.5 text-sm leading-relaxed text-slate-500">Mengambil tugas dari antrean, mengerjakan perbaikan, dan memperbarui status laporan.</p>
            </article>

            <article data-reveal class="group rounded-3xl border border-slate-200/70 bg-white p-6 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-100 transition group-hover:scale-110"><i data-lucide="settings" class="h-6 w-6 text-emerald-600"></i></span>
                <h3 class="mt-4 text-lg font-bold">Maintenance Support</h3>
                <p class="mt-1.5 text-sm leading-relaxed text-slate-500">Mendukung penanganan di line produksi sesuai penempatan yang ditetapkan.</p>
            </article>

            <article data-reveal class="group rounded-3xl border border-slate-200/70 bg-white p-6 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-purple-100 transition group-hover:scale-110"><i data-lucide="database" class="h-6 w-6 text-purple-600"></i></span>
                <h3 class="mt-4 text-lg font-bold">Data Entry</h3>
                <p class="mt-1.5 text-sm leading-relaxed text-slate-500">Mengelola user, role, gedung, line produksi, mesin, shift, dan rotasi jadwal.</p>
            </article>

            <article data-reveal class="group rounded-3xl border border-slate-200/70 bg-white p-6 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-900 transition group-hover:scale-110"><i data-lucide="chart-no-axes-combined" class="h-6 w-6 text-brand-300"></i></span>
                <h3 class="mt-4 text-lg font-bold">CEO / Pimpinan</h3>
                <p class="mt-1.5 text-sm leading-relaxed text-slate-500">Memantau laporan dan analitik untuk pengambilan keputusan, lengkap dengan riwayat laporan.</p>
            </article>
        </div>
    </div>
</section>


{{-- ============================================ --}}
{{-- FAQ                                           --}}
{{-- ============================================ --}}
<section id="faq" class="bg-white py-20 sm:py-28">
    <div class="mx-auto max-w-3xl px-4 sm:px-6">

        <div class="text-center">
            <span data-reveal class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-600">
                <i data-lucide="help-circle" class="h-3.5 w-3.5 text-amber-500"></i> FAQ
            </span>
            <h2 data-split class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl lg:text-5xl">
                Pertanyaan yang sering muncul
            </h2>
        </div>

        <div class="mt-10 space-y-3 sm:mt-14"
             x-data>
            @php
                $faqs = [
                    ['Bagaimana cara mendapatkan akun?', 'Akun dibuat oleh Data Entry. Hubungi admin atau Data Entry di perusahaan Anda untuk dibuatkan akun beserta perannya.'],
                    ['Saya lupa password, apa yang harus dilakukan?', 'Klik "Lupa password?" di halaman login, lalu temui Data Entry. Mereka dapat mereset password Anda, dan Anda akan diminta membuat password baru saat login berikutnya.'],
                    ['Apakah menu setiap orang sama?', 'Tidak. Menu, dashboard, dan tindakan yang tersedia mengikuti peran dan hak akses akun, jadi setiap orang hanya melihat yang relevan.'],
                    ['Apakah LaporIN bisa dipakai lewat HP?', 'Bisa. Tampilannya responsif sehingga nyaman dipakai di HP, tablet, maupun komputer.'],
                    ['Bagaimana saya tahu laporan saya sudah diproses?', 'Status laporan selalu terlihat di riwayat laporan, dan Anda menerima notifikasi saat ada pembaruan status.'],
                ];
            @endphp

            @foreach($faqs as [$q, $a])
                <details data-reveal class="group overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition open:shadow-md">
                    <summary class="flex cursor-pointer items-center justify-between gap-4 px-5 py-4 text-left sm:px-6 sm:py-5">
                        <span class="text-sm font-semibold text-slate-900 sm:text-base">{{ $q }}</span>
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-100 transition group-open:rotate-45 group-open:bg-slate-900">
                            <i data-lucide="plus" class="h-4 w-4 text-slate-600 group-open:text-white"></i>
                        </span>
                    </summary>
                    <p class="px-5 pb-5 text-sm leading-relaxed text-slate-500 sm:px-6 sm:text-base">{{ $a }}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>


{{-- ============================================ --}}
{{-- CTA                                           --}}
{{-- ============================================ --}}
<section class="bg-white px-4 pb-20 sm:px-6 sm:pb-28">
    <div class="relative mx-auto max-w-6xl overflow-hidden rounded-[2rem] bg-slate-900 px-6 py-14 text-center text-white sm:px-12 sm:py-20">
        <div class="lp-grid pointer-events-none absolute inset-0"></div>
        <div data-parallax="-40" class="pointer-events-none absolute -top-24 left-1/2 h-72 w-72 -translate-x-1/2 rounded-full bg-brand-300/25 blur-3xl"></div>

        <div class="relative z-10 mx-auto max-w-2xl">
            <h2 data-split class="text-3xl font-extrabold tracking-tight sm:text-4xl lg:text-5xl">
                Siap melaporkan kerusakan dengan lebih rapi?
            </h2>
            <p data-reveal class="mt-4 text-base text-slate-300 sm:text-lg">
                Masuk dengan akun Anda dan mulai pantau kondisi mesin hari ini.
            </p>
            <div data-reveal class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                @auth
                    <a href="{{ route('dashboard') }}"
                       class="group inline-flex items-center justify-center gap-2 rounded-2xl bg-brand-300 px-7 py-4 text-sm font-bold text-slate-900 shadow-lg shadow-brand-300/20 transition hover:-translate-y-0.5 hover:brightness-110">
                        Buka Dashboard <i data-lucide="arrow-right" class="h-4 w-4 transition group-hover:translate-x-0.5"></i>
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="group inline-flex items-center justify-center gap-2 rounded-2xl bg-brand-300 px-7 py-4 text-sm font-bold text-slate-900 shadow-lg shadow-brand-300/20 transition hover:-translate-y-0.5 hover:brightness-110">
                        Masuk ke LaporIN <i data-lucide="arrow-right" class="h-4 w-4 transition group-hover:translate-x-0.5"></i>
                    </a>
                @endauth
            </div>
        </div>
    </div>
</section>

</main>


{{-- ============================================ --}}
{{-- FOOTER                                        --}}
{{-- ============================================ --}}
<footer class="bg-slate-900 text-slate-400">
    <div class="mx-auto flex max-w-6xl flex-col gap-8 px-4 py-12 sm:px-6 md:flex-row md:items-center md:justify-between">
        <div class="max-w-sm">
            <img src="{{ asset('images/Long.svg') }}" alt="LaporIN" class="h-8 w-auto">
            <p class="mt-4 text-sm leading-relaxed">Sistem Monitoring dan Pelaporan Kerusakan Infrastruktur Industri.</p>
        </div>

        <nav class="flex flex-wrap gap-x-6 gap-y-2 text-sm" aria-label="Footer">
            <a href="#fitur"  class="transition hover:text-white">Fitur</a>
            <a href="#alur"   class="transition hover:text-white">Alur Kerja</a>
            <a href="#peran"  class="transition hover:text-white">Peran</a>
            <a href="#faq"    class="transition hover:text-white">FAQ</a>
            @guest
                <a href="{{ route('login') }}" class="font-semibold text-brand-300 transition hover:brightness-110">Masuk</a>
            @endguest
        </nav>
    </div>

    <div class="border-t border-white/10">
        <p class="mx-auto max-w-6xl px-4 py-6 text-xs sm:px-6">© {{ date('Y') }} LaporIN. Seluruh hak cipta dilindungi.</p>
    </div>
</footer>


{{-- LUCIDE ICONS --}}
<script src="https://unpkg.com/lucide@latest"></script>
<script>
    if (window.lucide) { lucide.createIcons(); }

    document.addEventListener('DOMContentLoaded', function () {
        if (window.lucide) { lucide.createIcons(); }

        // Scroll halus ke anchor (memakai Lenis kalau aktif)
        document.querySelectorAll('a[href^="#"]').forEach(function (link) {
            link.addEventListener('click', function (e) {
                const id = this.getAttribute('href');
                if (id.length < 2) return;
                const target = document.querySelector(id);
                if (!target) return;

                e.preventDefault();
                if (window.lenis) {
                    window.lenis.scrollTo(target, { offset: -88, duration: 1.2 });
                } else {
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });

        // FAQ: ikon lucide di dalam <summary> tetap dirender saat dibuka
        document.querySelectorAll('details').forEach(function (d) {
            d.addEventListener('toggle', function () {
                if (window.ScrollTrigger) ScrollTrigger.refresh();
            });
        });
    });
</script>

{{-- Animasi: Lenis + GSAP + ScrollTrigger (partial bersama) --}}
@include('partials.motion')

</body>
</html>