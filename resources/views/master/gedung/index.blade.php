@extends('layouts.app')

@section('title', 'Gedung')
@section('heading', 'Gedung')

@section('content')

{{-- ============================================ --}}
{{-- PAGE HEADER                                   --}}
{{-- ============================================ --}}
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5 sm:mb-6">
    <div>
        <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Gedung</h2>
        <p class="text-sm text-slate-500 mt-1">
            Kelola data gedung perusahaan.
        </p>
    </div>

    @if(auth()->user()->hasPermission('gedung.create'))
        <a href="{{ route('master.gedung.create') }}"
           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl
                  bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition shrink-0">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah Gedung</span>
        </a>
    @endif
</div>

{{-- Catatan: Alert success & errors sudah ditangani global di layouts/app.blade.php --}}


{{-- ============================================ --}}
{{-- MAIN CARD                                     --}}
{{-- ============================================ --}}
<div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">

    <div class="p-4 sm:p-5">

        {{-- ============================================ --}}
        {{-- SEARCH                                        --}}
        {{-- ============================================ --}}
        <form method="GET" action="{{ route('master.gedung.index') }}" class="mb-5">

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">

                <div class="relative flex-1">
                    <i data-lucide="search" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari kode gedung, nama gedung, atau lokasi..."
                        autocomplete="off"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm
                               focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition"
                    >
                </div>

                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl
                               bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition shrink-0">
                    <i data-lucide="search" class="w-4 h-4"></i>
                    <span>Cari</span>
                </button>

                @if($search !== '')
                    <a href="{{ route('master.gedung.index') }}"
                       class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl
                              border border-slate-200 bg-white text-sm font-semibold text-slate-600
                              hover:bg-slate-50 transition shrink-0">
                        <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                        <span>Reset</span>
                    </a>
                @endif

            </div>
        </form>


        {{-- ============================================ --}}
        {{-- TABEL GEDUNG                                  --}}
        {{-- ============================================ --}}
        <div class="overflow-x-auto -mx-4 sm:mx-0 border-t border-slate-100">
            <table class="w-full text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="text-left py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Kode</th>
                        <th class="text-left py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Nama</th>
                        <th class="text-left py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Lokasi</th>
                        <th class="text-center py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Line</th>
                        <th class="text-right py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($gedung as $item)
                        <tr class="border-t border-slate-100 hover:bg-slate-50/60 transition">

                            {{-- KODE --}}
                            <td class="py-3 px-3 sm:px-4 align-middle">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg
                                             bg-slate-100 text-slate-700 text-xs font-mono font-semibold
                                             whitespace-nowrap">
                                    <i data-lucide="hash" class="w-3 h-3 text-slate-400"></i>
                                    {{ $item->kode_gedung }}
                                </span>
                            </td>

                            {{-- NAMA --}}
                            <td class="py-3 px-3 sm:px-4 align-middle">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-9 h-9 rounded-lg bg-slate-900 flex items-center justify-center shrink-0">
                                        <i data-lucide="building-2" class="w-4 h-4 text-brand-300"></i>
                                    </div>
                                    <span class="font-semibold text-slate-900 whitespace-nowrap">
                                        {{ $item->nama_gedung }}
                                    </span>
                                </div>
                            </td>

                            {{-- LOKASI --}}
                            <td class="py-3 px-3 sm:px-4 align-middle">
                                @if($item->lokasi)
                                    <div class="flex items-center gap-1.5 text-slate-600">
                                        <i data-lucide="map-pin" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                        <span class="whitespace-nowrap">{{ $item->lokasi }}</span>
                                    </div>
                                @else
                                    <span class="text-slate-400 text-xs">-</span>
                                @endif
                            </td>

                            {{-- LINE COUNT --}}
                            <td class="py-3 px-3 sm:px-4 align-middle text-center">
                                @if($item->lines_count > 0)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold
                                                 bg-blue-50 text-blue-700">
                                        <i data-lucide="git-branch" class="w-3 h-3"></i>
                                        {{ $item->lines_count }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold
                                                 bg-slate-100 text-slate-500">
                                        0
                                    </span>
                                @endif
                            </td>

                            {{-- AKSI --}}
                            <td class="py-3 px-3 sm:px-4 align-middle text-right">
                                <div class="inline-flex items-center gap-2">

                                    @if(auth()->user()->hasPermission('gedung.update'))
                                        <a href="{{ route('master.gedung.edit', $item) }}"
                                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold
                                                  bg-slate-900 text-white hover:bg-slate-800 transition">
                                            <i data-lucide="settings-2" class="w-3 h-3"></i>
                                            <span>Edit</span>
                                        </a>
                                    @endif

                                    @if(auth()->user()->hasPermission('gedung.delete'))
                                        <form method="POST"
                                              action="{{ route('master.gedung.destroy', $item) }}"
                                              onsubmit="return confirm('Hapus gedung ini?');"
                                              class="inline">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold
                                                           bg-red-50 text-red-700 border border-red-200
                                                           hover:bg-red-100 transition">
                                                <i data-lucide="trash-2" class="w-3 h-3"></i>
                                                <span>Hapus</span>
                                            </button>
                                        </form>
                                    @endif

                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center">
                                <div class="flex flex-col items-center gap-2 text-slate-400">
                                    <i data-lucide="building-2" class="w-10 h-10"></i>
                                    <p class="text-sm">
                                        @if($search !== '')
                                            Gedung "<strong class="text-slate-600">{{ $search }}</strong>" tidak ditemukan.
                                        @else
                                            Belum ada gedung.
                                        @endif
                                    </p>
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
        @if($gedung->hasPages())
            <div class="mt-5 flex flex-col gap-4 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">

                {{-- INFORMASI JUMLAH GEDUNG --}}
                <p class="text-xs text-slate-500">
                    Menampilkan
                    <span class="font-semibold text-slate-700">{{ $gedung->firstItem() ?? 0 }}</span>
                    sampai
                    <span class="font-semibold text-slate-700">{{ $gedung->lastItem() ?? 0 }}</span>
                    dari
                    <span class="font-semibold text-slate-700">{{ $gedung->total() }}</span>
                    gedung
                </p>

                {{-- NAVIGASI HALAMAN --}}
                <nav aria-label="Navigasi halaman gedung" class="flex flex-wrap items-center gap-1.5">

                    {{-- Tombol Sebelumnya --}}
                    @if($gedung->onFirstPage())
                        <span class="inline-flex cursor-not-allowed items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400 opacity-70">
                            <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            <span class="hidden sm:inline">Sebelumnya</span>
                        </span>
                    @else
                        <a href="{{ $gedung->appends(request()->query())->previousPageUrl() }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                            <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            <span class="hidden sm:inline">Sebelumnya</span>
                        </a>
                    @endif

                    {{-- Deretan Angka Halaman --}}
                    @foreach ($gedung->appends(request()->query())->getUrlRange(1, $gedung->lastPage()) as $page => $url)
                        @if ($page == $gedung->currentPage())
                            <span class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white min-w-[36px]">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $url }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 min-w-[36px]">
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach

                    {{-- Tombol Berikutnya --}}
                    @if($gedung->hasMorePages())
                        <a href="{{ $gedung->appends(request()->query())->nextPageUrl() }}" class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-800">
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
        @endif

    </div>
</div>

@endsection