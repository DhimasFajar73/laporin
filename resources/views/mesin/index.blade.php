@extends('layouts.app')

@section('title', 'Mesin')
@section('heading', 'Mesin')

@section('content')

{{-- ============================================ --}}
{{-- PAGE HEADER --}}
{{-- ============================================ --}}
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5 sm:mb-6">
    <div>
        <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Mesin</h2>
        <p class="text-sm text-slate-500 mt-1">Data mesin berdasarkan SQL LaporIN.</p>
    </div>

    {{-- Tombol Tambah --}}
    @access('mesin.create')
        <a href="{{ route('mesin.create') }}"
           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition shrink-0">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah Mesin</span>
        </a>
    @endaccess
</div>

{{-- ============================================ --}}
{{-- MAIN CARD --}}
{{-- ============================================ --}}
<div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">

    {{-- TABEL MESIN --}}
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50">
                <tr>
                    <th class="text-left py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                        Kode
                    </th>

                    <th class="text-left py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                        Nama
                    </th>

                    <th class="text-left py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                        Line
                    </th>

                    <th class="text-left py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                        Kondisi
                    </th>

                    <th class="text-left py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                        Instalasi
                    </th>

                    <th class="text-right py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                        Aksi
                    </th>
                </tr>
            </thead>

            <tbody>
                @forelse($mesin as $m)

                    @php
                        $kondisiLabel = config(
                            'laporin.machine_conditions.' . $m->kondisi_mesin,
                            $m->kondisi_mesin
                        );

                        $kondisiLower = strtolower($m->kondisi_mesin ?? '');

                        if (str_contains($kondisiLower, 'baik')) {
                            $badgeClass = 'bg-green-50 text-green-700';
                            $dotClass = 'bg-green-500';
                        } elseif (str_contains($kondisiLower, 'maintenance')) {
                            $badgeClass = 'bg-amber-50 text-amber-700';
                            $dotClass = 'bg-amber-500';
                        } elseif (str_contains($kondisiLower, 'rusak')) {
                            $badgeClass = 'bg-red-50 text-red-700';
                            $dotClass = 'bg-red-500';
                        } else {
                            $badgeClass = 'bg-slate-100 text-slate-700';
                            $dotClass = 'bg-slate-400';
                        }
                    @endphp

                    <tr class="border-t border-slate-100 hover:bg-slate-50/60 transition">

                        {{-- KODE --}}
                        <td class="py-3 px-3 sm:px-4 align-middle">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-mono font-semibold whitespace-nowrap">
                                <i data-lucide="hash" class="w-3 h-3 text-slate-400"></i>
                                {{ $m->kode_mesin }}
                            </span>
                        </td>

                        {{-- NAMA --}}
                        <td class="py-3 px-3 sm:px-4 align-middle">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-9 h-9 rounded-lg bg-slate-900 flex items-center justify-center shrink-0">
                                    <i data-lucide="cpu" class="w-4 h-4 text-brand-300"></i>
                                </div>

                                <span class="font-semibold text-slate-900 whitespace-nowrap">
                                    {{ $m->nama_mesin }}
                                </span>
                            </div>
                        </td>

                        {{-- LINE --}}
                        <td class="py-3 px-3 sm:px-4 align-middle">
                            @if($m->line?->kode_line)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 text-xs font-mono font-semibold whitespace-nowrap">
                                    <i data-lucide="git-branch" class="w-3 h-3"></i>
                                    {{ $m->line->kode_line }}
                                </span>
                            @else
                                <span class="text-slate-400 text-xs">-</span>
                            @endif
                        </td>

                        {{-- KONDISI --}}
                        <td class="py-3 px-3 sm:px-4 align-middle">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold {{ $badgeClass }} whitespace-nowrap">
                                <span class="w-1.5 h-1.5 rounded-full {{ $dotClass }}"></span>
                                {{ $kondisiLabel }}
                            </span>
                        </td>

                        {{-- INSTALASI --}}
                        <td class="py-3 px-3 sm:px-4 align-middle">
                            @if($m->tanggal_instalasi)
                                <div class="flex items-center gap-1.5 text-slate-600 whitespace-nowrap">
                                    <i data-lucide="calendar" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                    <span class="text-xs">
                                        {{ $m->tanggal_instalasi->format('d-m-Y') }}
                                    </span>
                                </div>
                            @else
                                <span class="text-slate-400 text-xs">-</span>
                            @endif
                        </td>

                        {{-- AKSI --}}
                        <td class="py-3 px-3 sm:px-4 align-middle text-right">
                            <div class="inline-flex items-center gap-2">

                                {{-- EDIT --}}
                                @access('mesin.update')
                                    <a href="{{ route('mesin.edit', $m) }}"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-900 text-white hover:bg-slate-800 transition">
                                        <i data-lucide="settings-2" class="w-3 h-3"></i>
                                        <span>Edit</span>
                                    </a>
                                @endaccess

                                {{-- ARSIP --}}
                                <form method="POST"
                                      action="{{ route('mesin.destroy', $m) }}"
                                      onsubmit="return confirm('Pindahkan mesin ini ke arsip?');"
                                      class="inline">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 transition">
                                        <i data-lucide="archive" class="w-3 h-3"></i>
                                        <span>Arsip</span>
                                    </button>
                                </form>

                            </div>
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="6" class="py-12 text-center">
                            <div class="flex flex-col items-center gap-2 text-slate-400">
                                <i data-lucide="cpu" class="w-10 h-10"></i>
                                <p class="text-sm">Belum ada mesin.</p>
                            </div>
                        </td>
                    </tr>

                @endforelse
            </tbody>
        </table>
    </div>

    {{-- PAGINATION --}}
    @if($mesin->hasPages())

        <div class="mt-0 flex flex-col gap-4 border-t border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between">

            <p class="text-xs text-slate-500">
                Menampilkan
                <span class="font-semibold text-slate-700">
                    {{ $mesin->firstItem() ?? 0 }}
                </span>

                sampai

                <span class="font-semibold text-slate-700">
                    {{ $mesin->lastItem() ?? 0 }}
                </span>

                dari

                <span class="font-semibold text-slate-700">
                    {{ $mesin->total() }}
                </span>

                mesin
            </p>

            <nav aria-label="Navigasi halaman mesin" class="flex flex-wrap items-center gap-1.5">

                {{-- SEBELUMNYA --}}
                @if($mesin->onFirstPage())

                    <span class="inline-flex cursor-not-allowed items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400 opacity-70">
                        <i data-lucide="chevron-left" class="h-4 w-4"></i>
                        <span class="hidden sm:inline">Sebelumnya</span>
                    </span>

                @else

                    <a href="{{ $mesin->previousPageUrl() }}"
                       class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                        <i data-lucide="chevron-left" class="h-4 w-4"></i>
                        <span class="hidden sm:inline">Sebelumnya</span>
                    </a>

                @endif

                {{-- ANGKA --}}
                @foreach ($mesin->getUrlRange(1, $mesin->lastPage()) as $page => $url)

                    @if ($page == $mesin->currentPage())

                        <span class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white min-w-[36px]">
                            {{ $page }}
                        </span>

                    @else

                        <a href="{{ $url }}"
                           class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 min-w-[36px]">
                            {{ $page }}
                        </a>

                    @endif

                @endforeach

                {{-- BERIKUTNYA --}}
                @if($mesin->hasMorePages())

                    <a href="{{ $mesin->nextPageUrl() }}"
                       class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-800">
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

@endsection