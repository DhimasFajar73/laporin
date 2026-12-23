@extends('layouts.app')

@section('title', 'Arsip Mesin')
@section('heading', 'Arsip Mesin')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')
@php
    $hasFilter = request()->filled('search')
        || request()->filled('gedung');

    $card = 'rounded-3xl border border-slate-200/70 bg-white shadow-sm';
    $in   = 'w-full rounded-xl border border-slate-200 bg-white py-2.5 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900';
    $ico  = 'pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400';
    $th   = 'px-3 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap';
@endphp

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- HERO --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-amber-50/60 p-5 shadow-sm sm:p-8 lg:p-10">
        <div class="pointer-events-none absolute -right-10 -top-16 h-56 w-56 rounded-full bg-amber-200/40 blur-3xl sm:h-72 sm:w-72"></div>
        <div class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-slate-200/50 blur-3xl sm:h-72 sm:w-72"></div>

        <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <div class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 px-3 py-1.5 text-xs font-medium text-slate-600">
                    <i data-lucide="archive" class="h-3.5 w-3.5"></i>
                    {{ $mesin->total() }} mesin diarsipkan
                </div>

                <h2 class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    Arsip Mesin
                </h2>
                <p class="mt-3 text-sm text-slate-500 sm:text-base">
                    Daftar mesin yang sudah dinonaktifkan (diarsipkan).
                </p>
            </div>

            <a href="{{ route('mesin.index') }}"
               class="inline-flex items-center gap-2 self-start rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 lg:self-auto">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                <span>Kembali ke Data Mesin</span>
            </a>
        </div>
    </section>

    {{-- MAIN CARD --}}
    <section class="{{ $card }}">
        <div class="p-4 sm:p-6">

            {{-- TOOLBAR + FILTER --}}
            <form method="GET" action="{{ route('mesin.arsip') }}" class="mb-5 rounded-2xl border border-slate-200 bg-slate-50/50 p-3">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
                    <div class="relative flex-1">
                        <i data-lucide="search" class="{{ $ico }}"></i>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode atau nama mesin..."
                               autocomplete="off" class="{{ $in }} pl-11 pr-4">
                    </div>

                    <div class="relative w-full shrink-0 lg:w-48">
                        <i data-lucide="building-2" class="{{ $ico }} z-10"></i>
                        <select name="gedung" class="{{ $in }} appearance-none pl-11 pr-10">
                            <option value="">Semua Gedung</option>
                            @foreach($gedungs as $g)
                                <option value="{{ $g->id_gedung }}" {{ (string) request('gedung') === (string) $g->id_gedung ? 'selected' : '' }}>{{ $g->nama_gedung }}</option>
                            @endforeach
                        </select>
                        <i data-lucide="chevron-down" class="pointer-events-none absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    </div>

                    <div class="flex shrink-0 items-center gap-2 mt-2 lg:mt-0">
                        <button type="submit" class="inline-flex w-full lg:w-auto items-center justify-center gap-2 rounded-xl bg-slate-900 px-6 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">
                            <i data-lucide="search" class="h-4 w-4"></i>
                            <span>Cari</span>
                        </button>

                        @if($hasFilter)
                            <a href="{{ route('mesin.arsip') }}" title="Reset Filter"
                               class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white p-2.5 text-slate-500 transition hover:bg-slate-100 hover:text-slate-900">
                                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </form>

            <div class="-mx-4 overflow-x-auto border-t border-slate-100 sm:mx-0">
                <table class="table-standard w-full min-w-[860px] text-sm sm:min-w-0">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="{{ $th }}">Kode</th>
                            <th class="{{ $th }}">Nama Mesin</th>
                            <th class="{{ $th }}">Line</th>
                            <th class="{{ $th }}">Gedung</th>
                            <th class="{{ $th }}">Tanggal Diarsipkan</th>
                            <th class="{{ $th }} text-right">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($mesin as $m)
                            <tr class="border-t border-slate-100 transition hover:bg-slate-50/60">
                                <td class="px-3 py-3 align-middle">
                                    <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-mono font-semibold text-slate-700">
                                        <i data-lucide="hash" class="h-3 w-3 text-slate-400"></i>
                                        {{ $m->kode_mesin }}
                                    </span>
                                </td>

                                <td class="px-3 py-3 align-middle">
                                    <div class="flex min-w-0 items-center gap-2">
                                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-slate-400">
                                            <i data-lucide="cpu" class="h-4 w-4 text-white"></i>
                                        </div>
                                        <span class="truncate font-medium text-slate-800">{{ $m->nama_mesin }}</span>
                                    </div>
                                </td>

                                <td class="px-3 py-3 align-middle">
                                    @if($m->line?->kode_line)
                                        <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-blue-50 px-2.5 py-1 text-[10px] font-semibold text-blue-700">
                                            <i data-lucide="git-branch" class="h-3 w-3"></i>
                                            {{ $m->line->kode_line }}
                                        </span>
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </td>

                                <td class="px-3 py-3 align-middle">
                                    @if($m->line?->gedung?->nama_gedung)
                                        <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-700">
                                            <i data-lucide="building-2" class="h-3 w-3"></i>
                                            {{ $m->line->gedung->nama_gedung }}
                                        </span>
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-3 py-3 align-middle text-slate-600">
                                    <div class="inline-flex items-center gap-1.5">
                                        <i data-lucide="calendar-x" class="h-3.5 w-3.5 text-red-500"></i>
                                        <span class="text-xs">{{ $m->deleted_at->format('d M Y H:i') }}</span>
                                    </div>
                                </td>

                                <td class="px-3 py-3 text-right align-middle">
                                    <form method="POST"
                                          action="{{ route('mesin.restore', $m->id_mesin) }}"
                                          onsubmit="return confirm('Kembalikan mesin ini ke daftar aktif?');"
                                          class="inline">
                                        @csrf
                                        @method('PUT')
                                        <button type="submit"
                                                class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100">
                                            <i data-lucide="rotate-ccw" class="h-3 w-3"></i>
                                            <span>Kembalikan</span>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-14 text-center">
                                    <div class="flex flex-col items-center gap-2 text-slate-400">
                                        <span class="flex h-16 w-16 items-center justify-center rounded-3xl bg-slate-50">
                                            <i data-lucide="archive" class="h-8 w-8"></i>
                                        </span>
                                        <p class="text-sm">
                                            @if($hasFilter)
                                                Tidak ditemukan mesin arsip sesuai filter.
                                            @else
                                                Tidak ada mesin di arsip.
                                            @endif
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($mesin->hasPages())
                <div class="mt-5 flex flex-col gap-4 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-slate-500">
                        Menampilkan <span class="font-semibold text-slate-700">{{ $mesin->firstItem() ?? 0 }}</span>
                        sampai <span class="font-semibold text-slate-700">{{ $mesin->lastItem() ?? 0 }}</span>
                        dari <span class="font-semibold text-slate-700">{{ $mesin->total() }}</span> mesin
                    </p>

                    <nav aria-label="Navigasi halaman arsip mesin" class="flex flex-wrap items-center gap-2">
                        @if($mesin->onFirstPage())
                            <span class="inline-flex cursor-not-allowed items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400">
                                <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            </span>
                        @else
                            <a href="{{ $mesin->previousPageUrl() }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            </a>
                        @endif

                        <div class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-1.5">
                            <span class="text-xs text-slate-500">Hal</span>
                            <input type="number"
                                   id="page-input"
                                   value="{{ $mesin->currentPage() }}"
                                   min="1"
                                   max="{{ $mesin->lastPage() }}"
                                   onkeypress="if(event.key === 'Enter') { event.preventDefault(); goToPage(this.value, {{ $mesin->lastPage() }}); }"
                                   class="w-12 border-0 bg-transparent p-0 text-center text-xs font-bold text-slate-900 focus:outline-none focus:ring-0 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                            <span class="text-xs text-slate-500">dari {{ $mesin->lastPage() }}</span>

                            <button type="button" onclick="goToPage(document.getElementById('page-input').value, {{ $mesin->lastPage() }})" class="ml-1 rounded-lg bg-slate-100 p-1 text-slate-600 transition hover:bg-slate-200 hover:text-slate-900">
                                <i data-lucide="corner-down-left" class="h-3 w-3"></i>
                            </button>
                        </div>

                        @if($mesin->hasMorePages())
                            <a href="{{ $mesin->nextPageUrl() }}" class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-800">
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
<script>
    function goToPage(page, maxPage) {
        let targetPage = parseInt(page);
        if (isNaN(targetPage) || targetPage < 1) targetPage = 1;
        if (targetPage > maxPage) targetPage = maxPage;

        const url = new URL(window.location.href);
        url.searchParams.set('page', targetPage);
        window.location.href = url.toString();
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (typeof refreshIcons === 'function') refreshIcons();
    });
</script>
@endpush