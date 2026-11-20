@extends('layouts.app')

@section('title', 'Riwayat Verifikasi')
@section('heading', 'Riwayat Verifikasi')

@section('content')

{{-- ============================================ --}}
{{-- PAGE HEADER --}}
{{-- ============================================ --}}

<div class="mb-5 sm:mb-6">

    <div class="flex items-center gap-2 mb-2">
        <a
            href="{{ route('dashboard') }}"
            class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-slate-200 bg-white text-slate-500 hover:bg-slate-50 hover:text-slate-900 transition"
        >
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
        </a>

        <span class="text-xs font-medium text-slate-400">
            Kembali ke dashboard
        </span>
    </div>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">

        <div>
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900">
                Riwayat Verifikasi
            </h2>

            <p class="text-sm text-slate-500 mt-1">
                Daftar laporan yang pernah Anda verifikasi (awal atau akhir).
            </p>
        </div>

        <a
            href="{{ route('leader.laporan.index') }}"
            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl shrink-0 bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition"
        >
            <i data-lucide="inbox" class="w-4 h-4"></i>
            <span>Antrean Verifikasi</span>
        </a>

    </div>
</div>


{{-- ============================================ --}}
{{-- TOOLBAR: SEARCH & FILTER --}}
{{-- ============================================ --}}

<form
    method="GET"
    action="{{ route('leader.laporan.history') }}"
    class="mb-5"
>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">

        {{-- SEARCH --}}
        <div class="relative lg:col-span-2">

            <i
                data-lucide="search"
                class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"
            ></i>

            <input
                type="text"
                name="search"
                value="{{ request('search') }}"
                placeholder="Cari tiket, pelapor, mesin..."
                autocomplete="off"
                class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition"
            >

        </div>


        {{-- FILTER JENIS --}}
        <div class="relative">

            <i
                data-lucide="shield-check"
                class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none z-10"
            ></i>

            <select
                name="jenis"
                class="w-full pl-10 pr-8 py-2.5 rounded-xl border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition appearance-none"
            >
                <option value="">Semua Jenis</option>

                <option
                    value="awal"
                    {{ request('jenis') === 'awal' ? 'selected' : '' }}
                >
                    Verifikasi Awal
                </option>

                <option
                    value="akhir"
                    {{ request('jenis') === 'akhir' ? 'selected' : '' }}
                >
                    Verifikasi Akhir
                </option>
            </select>

            <i
                data-lucide="chevron-down"
                class="absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"
            ></i>

        </div>


        {{-- FILTER STATUS --}}
        <div class="relative">

            <i
                data-lucide="activity"
                class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none z-10"
            ></i>

            <select
                name="status"
                class="w-full pl-10 pr-8 py-2.5 rounded-xl border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition appearance-none"
            >
                <option value="">Semua Status</option>

                <option
                    value="disetujui_leader"
                    {{ request('status') === 'disetujui_leader' ? 'selected' : '' }}
                >
                    Disetujui
                </option>

                <option
                    value="ditolak_leader"
                    {{ request('status') === 'ditolak_leader' ? 'selected' : '' }}
                >
                    Ditolak
                </option>

                <option
                    value="perbaikan_ulang"
                    {{ request('status') === 'perbaikan_ulang' ? 'selected' : '' }}
                >
                    Perbaikan Ulang
                </option>

                <option
                    value="menunggu_verifikasi_selesai"
                    {{ request('status') === 'menunggu_verifikasi_selesai' ? 'selected' : '' }}
                >
                    Nunggu Verif. Akhir
                </option>

                <option
                    value="selesai"
                    {{ request('status') === 'selesai' ? 'selected' : '' }}
                >
                    Selesai
                </option>
            </select>

            <i
                data-lucide="chevron-down"
                class="absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"
            ></i>

        </div>

    </div>


    {{-- TOMBOL CARI DAN RESET --}}
    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 mt-3">

        <button
            type="submit"
            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition"
        >
            <i data-lucide="search" class="w-4 h-4"></i>
            <span>Cari</span>
        </button>

        @if(request()->anyFilled(['search', 'status', 'jenis']))
            <a
                href="{{ route('leader.laporan.history') }}"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-semibold text-slate-600 hover:bg-slate-50 transition"
            >
                <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                <span>Reset</span>
            </a>
        @endif

    </div>
</form>


{{-- ============================================ --}}
{{-- CARD: TABEL --}}
{{-- ============================================ --}}

<div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">

    {{-- HEADER CARD --}}
    <div class="px-4 sm:px-5 py-4 border-b border-slate-100">

        <div class="flex items-center gap-2">

            <div class="w-8 h-8 rounded-lg bg-slate-900 flex items-center justify-center shrink-0">
                <i data-lucide="history" class="w-4 h-4 text-brand-300"></i>
            </div>

            <div>
                <h3 class="font-bold text-slate-900">
                    Laporan Diverifikasi
                </h3>

                <p class="text-xs text-slate-500">
                    Total
                    <span class="font-semibold text-slate-700">
                        {{ $laporan->total() }}
                    </span>
                    laporan
                </p>
            </div>

        </div>

    </div>


    {{-- TABLE --}}
    <div class="overflow-x-auto">

        <table class="w-full text-sm min-w-[1000px]">

            <thead class="bg-slate-50 border-b border-slate-100">
                <tr>

                    <th class="text-left py-3.5 px-4 sm:px-6 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                        Laporan
                    </th>

                    <th class="text-left py-3.5 px-4 sm:px-6 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                        Pelapor
                    </th>

                    <th class="text-left py-3.5 px-4 sm:px-6 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                        Mesin
                    </th>

                    <th class="text-left py-3.5 px-4 sm:px-6 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                        Line
                    </th>

                    <th class="text-left py-3.5 px-4 sm:px-6 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                        Verifikasi
                    </th>

                    <th class="text-left py-3.5 px-4 sm:px-6 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                        Status
                    </th>

                    <th class="text-right py-3.5 px-4 sm:px-6 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                        Aksi
                    </th>

                </tr>
            </thead>


            <tbody class="divide-y divide-slate-100">

                @forelse($laporan as $item)

                    <tr class="hover:bg-slate-50/60 transition">

                        {{-- LAPORAN --}}
                        <td class="py-4 px-4 sm:px-6 align-middle">

                            <div class="font-mono font-semibold text-slate-900 text-sm whitespace-nowrap">
                                {{ $item->nomor_tiket }}
                            </div>

                            <div class="text-xs text-slate-400 mt-1 whitespace-nowrap">
                                {{ $item->updated_at?->format('d M Y · H:i') }}
                            </div>

                        </td>


                        {{-- PELAPOR --}}
                        <td class="py-4 px-4 sm:px-6 align-middle">

                            <div class="flex items-center gap-3.5">

                                <div class="w-9 h-9 rounded-lg bg-slate-900 flex items-center justify-center shrink-0">
                                    <span class="text-brand-300 font-semibold text-xs">
                                        {{ strtoupper(substr($item->user?->nama_user ?? '?', 0, 1)) }}
                                    </span>
                                </div>

                                <div class="min-w-0">

                                    <div class="text-sm font-medium text-slate-900 truncate whitespace-nowrap">
                                        {{ $item->user?->nama_user ?? '-' }}
                                    </div>

                                    <div class="text-xs text-slate-400 truncate whitespace-nowrap">
                                        {{ $item->user?->nik ?? '-' }}
                                    </div>

                                </div>

                            </div>

                        </td>


                        {{-- MESIN --}}
                        <td class="py-4 px-4 sm:px-6 align-middle">

                            <div class="text-sm text-slate-700 whitespace-nowrap">
                                {{ $item->mesin?->nama_mesin ?? '-' }}
                            </div>

                        </td>


                        {{-- LINE --}}
                        <td class="py-4 px-4 sm:px-6 align-middle">

                            <div class="text-sm text-slate-700 whitespace-nowrap">
                                {{ $item->line?->nama_line_produksi ?? '-' }}
                            </div>

                        </td>


                        {{-- VERIFIKASI --}}
                        <td class="py-4 px-4 sm:px-6 align-middle">

                            <div class="flex flex-col items-start gap-1.5">

                                {{-- VERIFIKASI AWAL --}}
                                @if($item->verifikasiAwal)

                                    @php
                                        $va = $item->verifikasiAwal;
                                    @endphp

                                    <span
                                        class="inline-flex items-center gap-1.5 h-6 pl-1.5 pr-2.5 rounded-full text-[10px] font-semibold whitespace-nowrap
                                        {{ $va->hasil_verifikasi === 'disetujui'
                                            ? 'bg-blue-50 text-blue-700'
                                            : 'bg-red-50 text-red-700' }}"
                                    >

                                        <span
                                            class="inline-flex items-center justify-center w-4 h-4 rounded-full
                                            {{ $va->hasil_verifikasi === 'disetujui'
                                                ? 'bg-blue-100'
                                                : 'bg-red-100' }}"
                                        >
                                            <i
                                                data-lucide="{{ $va->hasil_verifikasi === 'disetujui' ? 'check' : 'x' }}"
                                                class="w-2.5 h-2.5"
                                            ></i>
                                        </span>

                                        <span>
                                            Awal ·
                                            {{ $va->hasil_verifikasi === 'disetujui' ? 'Disetujui' : 'Ditolak' }}
                                        </span>

                                    </span>

                                @endif


                                {{-- VERIFIKASI AKHIR --}}
                                @if($item->verifikasiAkhir)

                                    @php
                                        $vk = $item->verifikasiAkhir;
                                    @endphp

                                    <span
                                        class="inline-flex items-center gap-1.5 h-6 pl-1.5 pr-2.5 rounded-full text-[10px] font-semibold whitespace-nowrap
                                        {{ $vk->hasil_verifikasi === 'disetujui'
                                            ? 'bg-emerald-50 text-emerald-700'
                                            : 'bg-red-50 text-red-700' }}"
                                    >

                                        <span
                                            class="inline-flex items-center justify-center w-4 h-4 rounded-full
                                            {{ $vk->hasil_verifikasi === 'disetujui'
                                                ? 'bg-emerald-100'
                                                : 'bg-red-100' }}"
                                        >
                                            <i
                                                data-lucide="{{ $vk->hasil_verifikasi === 'disetujui' ? 'check' : 'x' }}"
                                                class="w-2.5 h-2.5"
                                            ></i>
                                        </span>

                                        <span>
                                            Akhir ·
                                            {{ $vk->hasil_verifikasi === 'disetujui' ? 'Disetujui' : 'Ditolak' }}
                                        </span>

                                    </span>

                                @endif


                                {{-- BELUM ADA VERIFIKASI --}}
                                @if(!$item->verifikasiAwal && !$item->verifikasiAkhir)
                                    <span class="text-xs text-slate-400">
                                        —
                                    </span>
                                @endif

                            </div>

                        </td>


                        {{-- STATUS --}}
                        <td class="py-4 px-4 sm:px-6 align-middle">

                            @php
                                $statusClass = match($item->status_laporan) {
                                    'menunggu_verifikasi_leader',
                                    'menunggu_verifikasi_selesai'
                                        => 'bg-amber-50 text-amber-700',

                                    'ditolak_leader',
                                    'perbaikan_ulang'
                                        => 'bg-red-50 text-red-700',

                                    'selesai'
                                        => 'bg-emerald-50 text-emerald-700',

                                    'disetujui_leader',
                                    'diambil_teknisi'
                                        => 'bg-blue-50 text-blue-700',

                                    default
                                        => 'bg-slate-100 text-slate-700',
                                };
                            @endphp

                            <span
                                class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-semibold whitespace-nowrap {{ $statusClass }}"
                            >
                                {{ $item->statusLabel() }}
                            </span>

                        </td>


                        {{-- AKSI --}}
                        <td class="py-4 px-4 sm:px-6 align-middle text-right">

                            <a
                                href="{{ route('leader.laporan.show', $item) }}"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-slate-900 text-white hover:bg-slate-800 transition whitespace-nowrap"
                            >
                                <span>Detail</span>
                                <i data-lucide="arrow-right" class="w-3 h-3"></i>
                            </a>

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="7" class="py-20 text-center">

                            <div class="flex flex-col items-center gap-3">

                                <div class="w-16 h-16 rounded-full bg-slate-100 flex items-center justify-center">
                                    <i
                                        data-lucide="{{ request()->anyFilled(['search', 'status', 'jenis']) ? 'search-x' : 'inbox' }}"
                                        class="w-8 h-8 text-slate-400"
                                    ></i>
                                </div>

                                <div>

                                    <p class="text-sm font-semibold text-slate-700">
                                        @if(request()->anyFilled(['search', 'status', 'jenis']))
                                            Tidak ada hasil yang cocok
                                        @else
                                            Belum ada riwayat verifikasi
                                        @endif
                                    </p>

                                    <p class="text-xs text-slate-400 mt-1">
                                        @if(request()->anyFilled(['search', 'status', 'jenis']))
                                            Coba ubah atau reset filter Anda.
                                        @else
                                            Laporan yang Anda verifikasi akan muncul di sini.
                                        @endif
                                    </p>

                                </div>


                                {{-- AKSI KETIKA HASIL KOSONG --}}
                                @if(request()->anyFilled(['search', 'status', 'jenis']))

                                    <a
                                        href="{{ route('leader.laporan.history') }}"
                                        class="mt-2 inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-semibold bg-slate-900 text-white hover:bg-slate-800 transition"
                                    >
                                        <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                        <span>Reset Filter</span>
                                    </a>

                                @else

                                    <a
                                        href="{{ route('leader.laporan.index') }}"
                                        class="mt-2 inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-semibold bg-slate-900 text-white hover:bg-slate-800 transition"
                                    >
                                        <i data-lucide="inbox" class="w-3.5 h-3.5"></i>
                                        <span>Ke Antrean Verifikasi</span>
                                    </a>

                                @endif

                            </div>

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>


    {{-- ============================================ --}}
    {{-- PAGINATION (REVISI: Sebelumnya, Angka, Berikutnya) --}}
    {{-- ============================================ --}}

    @if($laporan->hasPages())

        <div class="border-t border-slate-100 bg-slate-50/40 p-4 sm:px-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

                {{-- INFORMASI JUMLAH LAPORAN --}}
                <p class="text-xs text-slate-500">
                    Menampilkan
                    <span class="font-semibold text-slate-700">
                        {{ $laporan->firstItem() ?? 0 }}
                    </span>
                    sampai
                    <span class="font-semibold text-slate-700">
                        {{ $laporan->lastItem() ?? 0 }}
                    </span>
                    dari
                    <span class="font-semibold text-slate-700">
                        {{ $laporan->total() }}
                    </span>
                    laporan
                </p>


                {{-- NAVIGASI HALAMAN --}}
                <nav
                    aria-label="Navigasi halaman riwayat verifikasi"
                    class="flex flex-wrap items-center gap-1.5"
                >

                    {{-- SEBELUMNYA --}}
                    @if($laporan->onFirstPage())

                        <span class="inline-flex cursor-not-allowed items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400 opacity-70">
                            <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            <span class="hidden sm:inline">Sebelumnya</span>
                        </span>

                    @else

                        <a
                            href="{{ $laporan->appends(request()->query())->previousPageUrl() }}"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
                        >
                            <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            <span class="hidden sm:inline">Sebelumnya</span>
                        </a>

                    @endif


                    {{-- DERETAN ANGKA HALAMAN --}}
                    @foreach ($laporan->appends(request()->query())->getUrlRange(1, $laporan->lastPage()) as $page => $url)

                        @if ($page == $laporan->currentPage())

                            <span class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white min-w-[36px]">
                                {{ $page }}
                            </span>

                        @else

                            <a
                                href="{{ $url }}"
                                class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 min-w-[36px]"
                            >
                                {{ $page }}
                            </a>

                        @endif

                    @endforeach


                    {{-- BERIKUTNYA --}}
                    @if($laporan->hasMorePages())

                        <a
                            href="{{ $laporan->appends(request()->query())->nextPageUrl() }}"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-800"
                        >
                            <span class="hidden sm:inline">Berikutnya</span>
                            <i data-lucide="chevron-right" class="h-4 w-4"></i>
                        </a>

                    @else

                        <span class="inline-flex cursor-not-allowed items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400 opacity-70">
                            <span class="hidden sm:inline">Berikutnya</span>
                            <i data-lucide="chevron-right" class="h-4 w-4"></i>
                        </span>

                    @endif

                </nav>

            </div>
        </div>

    @endif

</div>

@endsection