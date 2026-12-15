
@extends('layouts.app')

@section('title', 'Pengalihan Teknisi')
@section('heading', 'Pengalihan Teknisi')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')

@php
    $hasFilter = request()->filled('search')
              || request()->filled('gedung')
              || request()->filled('line')
              || request()->filled('status');

    $statuses = [
        'diambil_teknisi',
        'dalam_pengecekan',
        'menunggu_sparepart',
        'sedang_diperbaiki',
        'perbaikan_ulang',
    ];

    $card = 'rounded-3xl border border-slate-200/70 bg-white shadow-sm';
    $in = 'w-full rounded-xl border border-slate-200 bg-white py-2.5 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900';
    $ico = 'pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400';
    $th = 'px-3 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap';
@endphp

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- HERO --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-blue-50/60 p-5 shadow-sm sm:p-8 lg:p-10">

        <div data-parallax="-40"
             class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 rounded-full bg-blue-200/50 blur-3xl sm:h-72 sm:w-72">
        </div>

        <div data-parallax="30"
             class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-emerald-200/40 blur-3xl sm:h-72 sm:w-72">
        </div>

        <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">

            <div class="max-w-2xl">

                <div data-reveal
                     class="glass-chip inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 py-1.5 pl-3 pr-4 text-xs font-medium text-slate-600">

                    <i data-lucide="users-round" class="h-3.5 w-3.5"></i>

                    {{ $laporan->total() }} laporan dapat dialihkan

                </div>

                <h2 data-split
                    class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">

                    Pengalihan Teknisi

                </h2>

                <p data-reveal class="mt-3 max-w-2xl text-sm text-slate-500 sm:text-base">

                    Kelola pengalihan teknisi pada laporan kerusakan dan tentukan teknisi pengganti sesuai kebutuhan perbaikan.

                </p>

            </div>

        </div>

    </section>

    {{-- MAIN CARD --}}
    <section class="{{ $card }}">

        <div class="p-4 sm:p-6">

            {{-- TOOLBAR & FILTER --}}
            <form method="GET"
            action="{{ route('leader.laporan.handover.index') }}"
            class="mb-5 rounded-2xl border border-slate-200 bg-slate-50/50 p-3">

            <div class="flex flex-wrap items-center gap-2.5">

                {{-- SEARCH --}}
                <div class="relative min-w-0 flex-1 basis-full sm:basis-0">
                    <i data-lucide="search"
                    class="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>

                    <input type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Cari tiket, mesin, teknisi, atau pelapor..."
                        class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-10 pr-4 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                </div>

                {{-- FILTER GEDUNG --}}
                <select name="gedung"
                        class="w-full min-w-0 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-slate-900 focus:outline-none sm:w-36 sm:flex-none">
                    <option value="">Semua Gedung</option>
                    @foreach($gedungs as $gedung)
                        <option value="{{ $gedung->id_gedung }}"
                            @selected(request('gedung') == $gedung->id_gedung)>
                            {{ $gedung->nama_gedung }}
                        </option>
                    @endforeach
                </select>

                {{-- FILTER LINE --}}
                <select name="line"
                        class="w-full min-w-0 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-slate-900 focus:outline-none sm:w-36 sm:flex-none">
                    <option value="">Semua Line</option>
                    @foreach($lines as $line)
                        <option value="{{ $line->id_line }}"
                            @selected(request('line') == $line->id_line)>
                            {{ $line->kode_line }}
                        </option>
                    @endforeach
                </select>

                {{-- FILTER STATUS --}}
                <select name="status"
                        class="w-full min-w-0 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-slate-900 focus:outline-none sm:w-44 sm:flex-none">
                    <option value="">Semua Status</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status }}"
                            @selected(request('status') == $status)>
                            {{ ucwords(str_replace('_', ' ', $status)) }}
                        </option>
                    @endforeach
                </select>

                {{-- BUTTON --}}
                <button type="submit"
                        class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-700">
                    <i data-lucide="filter" class="h-4 w-4"></i>
                    Terapkan
                </button>

                @if(request()->hasAny(['search', 'gedung', 'line', 'status']))
                    <a href="{{ route('leader.laporan.handover.index') }}"
                    class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-100"
                    title="Reset filter">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    </a>
                @endif

            </div>
        </form>
        
            {{-- TABEL DESKTOP --}}
            <div class="-mx-4 overflow-x-auto border-t border-slate-100 sm:mx-0">

                <table class="table-standard w-full min-w-[950px] text-sm">

                    <thead class="bg-slate-50">

                        <tr>

                            <th class="{{ $th }}">Tiket</th>

                            <th class="{{ $th }}">Mesin / Line</th>

                            <th class="{{ $th }}">Pelapor</th>

                            <th class="{{ $th }}">Teknisi Aktif</th>

                            <th class="{{ $th }}">Status</th>

                            <th class="{{ $th }} text-right">Aksi</th>

                        </tr>

                    </thead>

                    <tbody>

                        @forelse($laporan as $item)

                            @php
                                $line = $item->line;
                                $gedung = $line?->gedung;
                                $teknisi = $item->teknisiAktif;

                                $statusLabel = ucwords(
                                    str_replace('_', ' ', $item->status_laporan)
                                );
                            @endphp

                            <tr class="border-t border-slate-100 transition hover:bg-slate-50/60">

                                {{-- TIKET --}}
                                <td class="px-3 py-3 align-middle">

                                    <div>

                                        <span class="whitespace-nowrap font-mono text-xs font-semibold text-slate-900">

                                            {{ $item->nomor_tiket ?? '-' }}

                                        </span>

                                        @if($item->tanggal_lapor)

                                            <p class="mt-0.5 text-[10px] text-slate-400">

                                                {{ $item->tanggal_lapor->format('d/m/Y H:i') }}

                                            </p>

                                        @endif

                                    </div>

                                </td>

                                {{-- MESIN / LINE --}}
                                <td class="px-3 py-3 align-middle">

                                    <div class="min-w-0">

                                        <p class="truncate font-medium text-slate-800">

                                            {{ $item->mesin?->nama_mesin ?? '-' }}

                                        </p>

                                        <p class="mt-0.5 text-[11px] text-slate-400">

                                            {{ $line?->kode_line ?? '-' }}
                                            ·
                                            {{ $gedung?->nama_gedung ?? '-' }}

                                        </p>

                                    </div>

                                </td>

                                {{-- PELAPOR --}}
                                <td class="whitespace-nowrap px-3 py-3 align-middle text-slate-600">

                                    {{ $item->user?->nama_user ?? '-' }}

                                </td>

                                {{-- TEKNISI AKTIF --}}
                                <td class="px-3 py-3 align-middle">

                                    @if($teknisi)

                                        <div class="flex items-center gap-2">

                                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-blue-50 text-xs font-bold text-blue-700">

                                                {{ strtoupper(substr($teknisi->nama_user ?? 'T', 0, 1)) }}

                                            </div>

                                            <div class="min-w-0">

                                                <p class="truncate text-xs font-semibold text-slate-800">

                                                    {{ $teknisi->nama_user }}

                                                </p>

                                                <p class="text-[10px] text-slate-400">

                                                    Teknisi aktif

                                                </p>

                                            </div>

                                        </div>

                                    @else

                                        <span class="text-xs text-slate-400">
                                            Belum ada teknisi
                                        </span>

                                    @endif

                                </td>

                                {{-- STATUS --}}
                                <td class="px-3 py-3 align-middle">

                                    <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-700">

                                        <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>

                                        {{ $statusLabel }}

                                    </span>

                                </td>

                                {{-- AKSI --}}
                                <td class="px-3 py-3 text-right align-middle">

                                    @if($teknisi)

                                        <a href="{{ route('leader.laporan.handover.form', $item) }}"
                                           class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-slate-800">

                                            <span>Alihkan</span>

                                            <i data-lucide="arrow-up-right" class="h-3 w-3"></i>

                                        </a>

                                    @else

                                        <span class="text-xs text-slate-400">
                                            Tidak tersedia
                                        </span>

                                    @endif

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td colspan="6" class="py-14 text-center">

                                    <div class="flex flex-col items-center gap-2 text-slate-400">

                                        <span class="flex h-16 w-16 items-center justify-center rounded-3xl bg-slate-50">

                                            <i data-lucide="users-round" class="h-8 w-8"></i>

                                        </span>

                                        <p class="text-sm">

                                            @if($hasFilter)

                                                Tidak ditemukan laporan sesuai filter.

                                            @else

                                                Belum ada laporan yang dapat dialihkan.

                                            @endif

                                        </p>

                                        @if($hasFilter)

                                            <a href="{{ route('leader.laporan.handover.index') }}"
                                               class="mt-2 text-xs font-semibold text-slate-700 hover:text-slate-900">

                                                Hapus semua filter

                                            </a>

                                        @endif

                                    </div>

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            {{-- CARD VIEW MOBILE --}}
            <div class="mt-4 space-y-3 sm:hidden">

                @forelse($laporan as $item)

                    @php
                        $line = $item->line;
                        $teknisi = $item->teknisiAktif;
                        $statusLabel = ucwords(
                            str_replace('_', ' ', $item->status_laporan)
                        );
                    @endphp

                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">

                        {{-- HEADER CARD --}}
                        <div class="mb-3 flex items-start justify-between gap-2">

                            <div class="min-w-0">

                                <p class="font-mono text-xs font-bold text-slate-900">

                                    {{ $item->nomor_tiket ?? 'Laporan #' . $item->getKey() }}

                                </p>

                                <p class="mt-0.5 text-[10px] text-slate-400">

                                    {{ $item->tanggal_lapor?->format('d/m/Y H:i') ?? '-' }}

                                </p>

                            </div>

                            <span class="inline-flex shrink-0 items-center rounded-full bg-slate-100 px-2 py-1 text-[10px] font-semibold text-slate-700">

                                {{ $statusLabel }}

                            </span>

                        </div>

                        {{-- INFORMASI --}}
                        <div class="mb-3 grid grid-cols-2 gap-3 border-y border-slate-100 py-3">

                            <div>

                                <span class="mb-1 block text-[10px] uppercase tracking-wider text-slate-400">
                                    Mesin
                                </span>

                                <p class="truncate text-xs font-medium text-slate-800">
                                    {{ $item->mesin?->nama_mesin ?? '-' }}
                                </p>

                            </div>

                            <div>

                                <span class="mb-1 block text-[10px] uppercase tracking-wider text-slate-400">
                                    Pelapor
                                </span>

                                <p class="truncate text-xs font-medium text-slate-800">
                                    {{ $item->user?->nama_user ?? '-' }}
                                </p>

                            </div>

                            <div>

                                <span class="mb-1 block text-[10px] uppercase tracking-wider text-slate-400">
                                    Line / Gedung
                                </span>

                                <p class="truncate text-xs font-medium text-slate-800">
                                    {{ $line?->kode_line ?? '-' }}
                                    ·
                                    {{ $line?->gedung?->nama_gedung ?? '-' }}
                                </p>

                            </div>

                            <div>

                                <span class="mb-1 block text-[10px] uppercase tracking-wider text-slate-400">
                                    Teknisi Aktif
                                </span>

                                <p class="truncate text-xs font-medium text-slate-800">
                                    {{ $teknisi?->nama_user ?? '-' }}
                                </p>

                            </div>

                        </div>

                        {{-- BUTTON --}}
                        @if($teknisi)

                            <a href="{{ route('leader.laporan.handover.form', $item) }}"
                               class="flex w-full items-center justify-center gap-2 rounded-xl bg-slate-900 px-3 py-2.5 text-xs font-semibold text-white transition hover:bg-slate-800">

                                Alihkan Teknisi

                                <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>

                            </a>

                        @else

                            <span class="block rounded-xl bg-slate-50 px-3 py-2.5 text-center text-xs text-slate-400">
                                Tidak tersedia
                            </span>

                        @endif

                    </div>

                @empty

                    <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-10 text-center text-sm text-slate-500">

                        Belum ada laporan yang dapat dialihkan.

                    </div>

                @endforelse

            </div>

            {{-- PAGINATION --}}
            @if($laporan->hasPages())

                <div class="mt-5 flex flex-col gap-4 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">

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

                    <nav aria-label="Navigasi halaman" class="flex flex-wrap items-center gap-2">

                        {{-- PREVIOUS --}}
                        @if($laporan->onFirstPage())

                            <span class="inline-flex cursor-not-allowed items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400">

                                <i data-lucide="chevron-left" class="h-4 w-4"></i>

                            </span>

                        @else

                            <a href="{{ $laporan->appends(request()->query())->previousPageUrl() }}"
                               class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">

                                <i data-lucide="chevron-left" class="h-4 w-4"></i>

                            </a>

                        @endif

                        {{-- PAGE INPUT --}}
                        <div class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-1.5">

                            <span class="text-xs text-slate-500">
                                Hal
                            </span>

                            <input
                                type="number"
                                id="handover-page-input"
                                value="{{ $laporan->currentPage() }}"
                                min="1"
                                max="{{ $laporan->lastPage() }}"
                                onkeypress="if(event.key === 'Enter') { event.preventDefault(); handoverGoToPage(this.value, {{ $laporan->lastPage() }}); }"
                                class="w-12 border-0 bg-transparent p-0 text-center text-xs font-bold text-slate-900 focus:outline-none focus:ring-0 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                            >

                            <span class="text-xs text-slate-500">
                                dari {{ $laporan->lastPage() }}
                            </span>

                            <button
                                type="button"
                                onclick="handoverGoToPage(document.getElementById('handover-page-input').value, {{ $laporan->lastPage() }})"
                                class="ml-1 rounded-lg bg-slate-100 p-1 text-slate-600 transition hover:bg-slate-200 hover:text-slate-900"
                            >

                                <i data-lucide="corner-down-left" class="h-3 w-3"></i>

                            </button>

                        </div>

                        {{-- NEXT --}}
                        @if($laporan->hasMorePages())

                            <a href="{{ $laporan->appends(request()->query())->nextPageUrl() }}"
                               class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-800">

                                <i data-lucide="chevron-right" class="h-4 w-4"></i>

                            </a>

                        @else

                            <span class="inline-flex cursor-not-allowed items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400">

                                <i data-lucide="chevron-right" class="h-4 w-4"></i>

                            </span>

                        @endif

                    </nav>

                </div>

            @endif

        </div>

    </section>

</div>

@endsection

@push('scripts')

    @include('partials.motion')

    <script>
        function handoverGoToPage(page, maxPage) {
            let targetPage = parseInt(page);

            if (isNaN(targetPage) || targetPage < 1) {
                targetPage = 1;
            }

            if (targetPage > maxPage) {
                targetPage = maxPage;
            }

            const url = new URL(window.location.href);
            url.searchParams.set('page', targetPage);

            window.location.href = url.toString();
        }

        document.addEventListener('DOMContentLoaded', function () {
            if (typeof refreshIcons === 'function') {
                refreshIcons();
            }
        });
    </script>

@endpush
