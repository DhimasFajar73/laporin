@extends('layouts.app')

@section('title', 'Shift')
@section('heading', 'Shift')

@section('content')

{{-- ============================================ --}}
{{-- PAGE HEADER                                   --}}
{{-- ============================================ --}}
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5 sm:mb-6">
    <div>
        <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Shift</h2>
        <p class="text-sm text-slate-500 mt-1">
            Kelola shift kerja produksi.
        </p>
    </div>

    @if(auth()->user()->hasPermission('shift.create'))
        <a href="{{ route('master.shifts.create') }}"
           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl
                  bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition shrink-0">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah Shift</span>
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
        <form method="GET" action="{{ route('master.shifts.index') }}" class="mb-5">

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">

                <div class="relative flex-1">
                    <i data-lucide="search" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari nama shift, jam, atau warna..."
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
                    <a href="{{ route('master.shifts.index') }}"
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
        {{-- TABEL SHIFT                                   --}}
        {{-- ============================================ --}}
        <div class="overflow-x-auto -mx-4 sm:mx-0 border-t border-slate-100">
            <table class="w-full text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="text-left py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Shift</th>
                        <th class="text-left py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Jam</th>
                        <th class="text-left py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Warna</th>
                        <th class="text-left py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Status</th>
                        <th class="text-right py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($shifts as $shift)
                        <tr class="border-t border-slate-100 hover:bg-slate-50/60 transition">

                            {{-- NAMA SHIFT --}}
                            <td class="py-3 px-3 sm:px-4 align-middle">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-9 h-9 rounded-lg bg-slate-900 flex items-center justify-center shrink-0">
                                        <i data-lucide="clock" class="w-4 h-4 text-brand-300"></i>
                                    </div>
                                    <span class="font-semibold text-slate-900 whitespace-nowrap">
                                        {{ $shift->nama_shift }}
                                    </span>
                                </div>
                            </td>

                            {{-- JAM --}}
                            <td class="py-3 px-3 sm:px-4 align-middle">
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg
                                             bg-slate-100 text-slate-700 text-xs font-mono font-semibold
                                             whitespace-nowrap">
                                    <i data-lucide="timer" class="w-3 h-3 text-slate-400"></i>
                                    {{ $shift->jam_mulai }}
                                    <span class="text-slate-400">→</span>
                                    {{ $shift->jam_selesai }}
                                </div>
                            </td>

                            {{-- WARNA --}}
                            <td class="py-3 px-3 sm:px-4 align-middle">
                                @if($shift->warna)
                                    <div class="flex items-center gap-2">
                                        <span class="w-5 h-5 rounded-md border border-slate-200 shrink-0"
                                              style="background-color: {{ $shift->warna }};"></span>
                                        <code class="text-[11px] text-slate-600 font-mono">
                                            {{ $shift->warna }}
                                        </code>
                                    </div>
                                @else
                                    <span class="text-slate-400 text-xs">-</span>
                                @endif
                            </td>

                            {{-- STATUS --}}
                            <td class="py-3 px-3 sm:px-4 align-middle">
                                @if($shift->status_aktif)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold
                                                 bg-green-50 text-green-700 whitespace-nowrap">
                                        <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold
                                                 bg-red-50 text-red-700 whitespace-nowrap">
                                        <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                        Nonaktif
                                    </span>
                                @endif
                            </td>

                            {{-- AKSI --}}
                            <td class="py-3 px-3 sm:px-4 align-middle text-right">
                                <div class="inline-flex items-center gap-2">

                                    @if(auth()->user()->hasPermission('shift.update'))
                                        <a href="{{ route('master.shifts.edit', $shift) }}"
                                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold
                                                  bg-slate-900 text-white hover:bg-slate-800 transition">
                                            <i data-lucide="settings-2" class="w-3 h-3"></i>
                                            <span>Edit</span>
                                        </a>
                                    @endif

                                    @if(auth()->user()->hasPermission('shift.delete'))
                                        <form method="POST"
                                              action="{{ route('master.shifts.destroy', $shift) }}"
                                              onsubmit="return confirm('Hapus shift ini?');"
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
                                    <i data-lucide="clock" class="w-10 h-10"></i>
                                    <p class="text-sm">
                                        @if($search !== '')
                                            Shift "<strong class="text-slate-600">{{ $search }}</strong>" tidak ditemukan.
                                        @else
                                            Belum ada shift.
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
        @if($shifts->hasPages())
            <div class="mt-5 flex flex-col gap-4 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">

                {{-- INFORMASI JUMLAH SHIFT --}}
                <p class="text-xs text-slate-500">
                    Menampilkan
                    <span class="font-semibold text-slate-700">{{ $shifts->firstItem() ?? 0 }}</span>
                    sampai
                    <span class="font-semibold text-slate-700">{{ $shifts->lastItem() ?? 0 }}</span>
                    dari
                    <span class="font-semibold text-slate-700">{{ $shifts->total() }}</span>
                    shift
                </p>

                {{-- NAVIGASI HALAMAN --}}
                <nav aria-label="Navigasi halaman shift" class="flex flex-wrap items-center gap-1.5">

                    {{-- Tombol Sebelumnya --}}
                    @if($shifts->onFirstPage())
                        <span class="inline-flex cursor-not-allowed items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400 opacity-70">
                            <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            <span class="hidden sm:inline">Sebelumnya</span>
                        </span>
                    @else
                        <a href="{{ $shifts->appends(request()->query())->previousPageUrl() }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                            <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            <span class="hidden sm:inline">Sebelumnya</span>
                        </a>
                    @endif

                    {{-- Deretan Angka Halaman --}}
                    @foreach ($shifts->appends(request()->query())->getUrlRange(1, $shifts->lastPage()) as $page => $url)
                        @if ($page == $shifts->currentPage())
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
                    @if($shifts->hasMorePages())
                        <a href="{{ $shifts->appends(request()->query())->nextPageUrl() }}" class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-800">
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