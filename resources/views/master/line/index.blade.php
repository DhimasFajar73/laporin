@extends('layouts.app')

@section('title', 'Line Produksi')
@section('heading', 'Line Produksi')

@section('content')

{{-- ============================================ --}}
{{-- PAGE HEADER                                   --}}
{{-- ============================================ --}}
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5 sm:mb-6">
    <div>
        <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Line Produksi</h2>
        <p class="text-sm text-slate-500 mt-1">
            Kelola line produksi berdasarkan gedung.
        </p>
    </div>

    @if(auth()->user()->hasPermission('line.create'))
        <a href="{{ route('master.line.create') }}"
           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl
                  bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition shrink-0">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah Line</span>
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
        <form method="GET" action="{{ route('master.line.index') }}" class="mb-5">

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">

                <div class="relative flex-1">
                    <i data-lucide="search" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari kode line, nama line, deskripsi, atau gedung..."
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
                    <a href="{{ route('master.line.index') }}"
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
        {{-- TABEL LINE                                    --}}
        {{-- ============================================ --}}
        <div class="overflow-x-auto -mx-4 sm:mx-0 border-t border-slate-100">
            <table class="w-full text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="text-left py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Kode</th>
                        <th class="text-left py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Nama Line</th>
                        <th class="text-left py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Gedung</th>
                        <th class="text-center py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Mesin</th>
                        <th class="text-right py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($lines as $item)
                        <tr class="border-t border-slate-100 hover:bg-slate-50/60 transition">

                            {{-- KODE --}}
                            <td class="py-3 px-3 sm:px-4 align-middle">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg
                                             bg-slate-100 text-slate-700 text-xs font-mono font-semibold
                                             whitespace-nowrap">
                                    <i data-lucide="hash" class="w-3 h-3 text-slate-400"></i>
                                    {{ $item->kode_line }}
                                </span>
                            </td>

                            {{-- NAMA LINE --}}
                            <td class="py-3 px-3 sm:px-4 align-middle">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-9 h-9 rounded-lg bg-slate-900 flex items-center justify-center shrink-0">
                                        <i data-lucide="git-branch" class="w-4 h-4 text-brand-300"></i>
                                    </div>
                                    <span class="font-semibold text-slate-900 whitespace-nowrap">
                                        {{ $item->nama_line_produksi }}
                                    </span>
                                </div>
                            </td>

                            {{-- GEDUNG --}}
                            <td class="py-3 px-3 sm:px-4 align-middle">
                                @if($item->gedung)
                                    <div class="flex items-center gap-1.5 text-slate-600">
                                        <i data-lucide="building-2" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                        <span class="whitespace-nowrap">{{ $item->gedung->nama_gedung }}</span>
                                    </div>
                                @else
                                    <span class="text-slate-400 text-xs">-</span>
                                @endif
                            </td>

                            {{-- MESIN COUNT --}}
                            <td class="py-3 px-3 sm:px-4 align-middle text-center">
                                @if($item->mesins_count > 0)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold
                                                 bg-blue-50 text-blue-700">
                                        <i data-lucide="cpu" class="w-3 h-3"></i>
                                        {{ $item->mesins_count }}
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

                                    @if(auth()->user()->hasPermission('line.update'))
                                        <a href="{{ route('master.line.edit', $item) }}"
                                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold
                                                  bg-slate-900 text-white hover:bg-slate-800 transition">
                                            <i data-lucide="settings-2" class="w-3 h-3"></i>
                                            <span>Edit</span>
                                        </a>
                                    @endif

                                    @if(auth()->user()->hasPermission('line.delete'))
                                        <form method="POST"
                                              action="{{ route('master.line.destroy', $item) }}"
                                              onsubmit="return confirm('Hapus line ini?');"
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
                                    <i data-lucide="git-branch" class="w-10 h-10"></i>
                                    <p class="text-sm">
                                        @if($search !== '')
                                            Line "<strong class="text-slate-600">{{ $search }}</strong>" tidak ditemukan.
                                        @else
                                            Belum ada line.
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
        @if($lines->hasPages())
            <div class="mt-5 flex flex-col gap-4 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">

                {{-- INFORMASI JUMLAH LINE --}}
                <p class="text-xs text-slate-500">
                    Menampilkan
                    <span class="font-semibold text-slate-700">{{ $lines->firstItem() ?? 0 }}</span>
                    sampai
                    <span class="font-semibold text-slate-700">{{ $lines->lastItem() ?? 0 }}</span>
                    dari
                    <span class="font-semibold text-slate-700">{{ $lines->total() }}</span>
                    line
                </p>

                {{-- NAVIGASI HALAMAN --}}
                <nav aria-label="Navigasi halaman line produksi" class="flex flex-wrap items-center gap-1.5">

                    {{-- Tombol Sebelumnya --}}
                    @if($lines->onFirstPage())
                        <span class="inline-flex cursor-not-allowed items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400 opacity-70">
                            <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            <span class="hidden sm:inline">Sebelumnya</span>
                        </span>
                    @else
                        <a href="{{ $lines->appends(request()->query())->previousPageUrl() }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                            <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            <span class="hidden sm:inline">Sebelumnya</span>
                        </a>
                    @endif

                    {{-- Deretan Angka Halaman --}}
                    @foreach ($lines->appends(request()->query())->getUrlRange(1, $lines->lastPage()) as $page => $url)
                        @if ($page == $lines->currentPage())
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
                    @if($lines->hasMorePages())
                        <a href="{{ $lines->appends(request()->query())->nextPageUrl() }}" class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-800">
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