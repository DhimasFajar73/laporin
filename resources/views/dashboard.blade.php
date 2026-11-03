@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')

@section('content')

{{-- ============================================ --}}
{{-- WELCOME BANNER                                --}}
{{-- ============================================ --}}
<div class="mb-5 sm:mb-6">
    <h2 class="text-xl sm:text-2xl font-bold text-slate-900">
        Selamat datang, {{ auth()->user()->nama_user }} 
    </h2>
    <p class="text-sm text-slate-500 mt-1">
        Pantau kondisi laporan dan aktivitas pemeliharaan secara terpusat.
    </p>
</div>


{{-- ============================================ --}}
{{-- STAT CARDS — 5 KOLOM RESPONSIF                --}}
{{-- ============================================ --}}
<div class="grid grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4 mb-4 sm:mb-5" data-realtime-dashboard>

    {{-- Total Laporan --}}
    <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 hover:shadow-md transition">
        <div class="flex items-start justify-between mb-3">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-blue-100 flex items-center justify-center shrink-0">
                <i data-lucide="file-text" class="w-4 h-4 sm:w-5 sm:h-5 text-blue-600"></i>
            </div>
        </div>
        <p class="text-[11px] sm:text-xs font-medium text-slate-500 mb-1">Total Laporan</p>
        <p id="stat-total" class="text-2xl sm:text-3xl font-bold text-slate-900">
            {{ $stats['total_laporan'] }}
        </p>
    </div>

    {{-- Menunggu --}}
    <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 hover:shadow-md transition">
        <div class="flex items-start justify-between mb-3">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-amber-100 flex items-center justify-center shrink-0">
                <i data-lucide="clock" class="w-4 h-4 sm:w-5 sm:h-5 text-amber-600"></i>
            </div>
        </div>
        <p class="text-[11px] sm:text-xs font-medium text-slate-500 mb-1">Menunggu</p>
        <p id="stat-menunggu" class="text-2xl sm:text-3xl font-bold text-slate-900">
            {{ $stats['menunggu'] }}
        </p>
    </div>

    {{-- Dalam Proses --}}
    <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 hover:shadow-md transition">
        <div class="flex items-start justify-between mb-3">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-purple-100 flex items-center justify-center shrink-0">
                <i data-lucide="wrench" class="w-4 h-4 sm:w-5 sm:h-5 text-purple-600"></i>
            </div>
        </div>
        <p class="text-[11px] sm:text-xs font-medium text-slate-500 mb-1">Dalam Proses</p>
        <p id="stat-proses" class="text-2xl sm:text-3xl font-bold text-slate-900">
            {{ $stats['proses'] }}
        </p>
    </div>

    {{-- Selesai --}}
    <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 hover:shadow-md transition">
        <div class="flex items-start justify-between mb-3">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-green-100 flex items-center justify-center shrink-0">
                <i data-lucide="check-circle-2" class="w-4 h-4 sm:w-5 sm:h-5 text-green-600"></i>
            </div>
        </div>
        <p class="text-[11px] sm:text-xs font-medium text-slate-500 mb-1">Selesai</p>
        <p id="stat-selesai" class="text-2xl sm:text-3xl font-bold text-slate-900">
            {{ $stats['selesai'] }}
        </p>
    </div>

    {{-- Mesin --}}
    <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 hover:shadow-md transition col-span-2 lg:col-span-1">
        <div class="flex items-start justify-between mb-3">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-slate-100 flex items-center justify-center shrink-0">
                <i data-lucide="cpu" class="w-4 h-4 sm:w-5 sm:h-5 text-slate-600"></i>
            </div>
        </div>
        <p class="text-[11px] sm:text-xs font-medium text-slate-500 mb-1">Mesin</p>
        <p id="stat-mesin" class="text-2xl sm:text-3xl font-bold text-slate-900">
            {{ $stats['mesin'] }}
        </p>
    </div>

</div>


{{-- ============================================ --}}
{{-- LAPORAN TERBARU                               --}}
{{-- ============================================ --}}
<div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">

    {{-- Header --}}
    <div class="flex items-center justify-between gap-3 px-4 sm:px-5 py-4 border-b border-slate-100">
        <h3 class="font-bold text-slate-900">Laporan Terbaru</h3>
        @if(Route::has('laporan.index'))
            <a href="{{ route('laporan.index') }}"
               class="hidden sm:inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-slate-900 transition">
                <span>Lihat Semua</span>
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
        @endif
    </div>

    {{-- Tabel (scroll horizontal di mobile) --}}
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50">
                <tr>
                    <th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Tiket</th>
                    <th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Pelapor</th>
                    <th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Mesin</th>
                    <th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Urgensi</th>
                    <th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Status</th>
                    <th class="text-right py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recent as $item)
                    <tr class="border-b border-slate-100 hover:bg-slate-50/60 transition">

                        {{-- Tiket --}}
                        <td class="py-3 px-3 sm:px-5 align-top">
                            <div class="font-semibold text-slate-900 whitespace-nowrap">
                                {{ $item->nomor_tiket }}
                            </div>
                        </td>

                        {{-- Pelapor --}}
                        <td class="py-3 px-3 sm:px-5 align-top">
                            <div class="flex items-center gap-2">
                                <div class="w-7 h-7 rounded-lg bg-slate-900 flex items-center justify-center text-brand-300 font-semibold text-xs shrink-0">
                                    {{ strtoupper(substr($item->user?->nama_user ?? '?', 0, 1)) }}
                                </div>
                                <span class="text-slate-700 whitespace-nowrap">
                                    {{ $item->user?->nama_user ?? '-' }}
                                </span>
                            </div>
                        </td>

                        {{-- Mesin --}}
                        <td class="py-3 px-3 sm:px-5 align-top">
                            <div class="text-slate-700 whitespace-nowrap">
                                {{ $item->mesin?->nama_mesin ?? '-' }}
                            </div>
                        </td>

                        {{-- Urgensi --}}
                        <td class="py-3 px-3 sm:px-5 align-top">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold whitespace-nowrap
                                @switch($item->tingkat_urgensi)
                                    @case('rendah')
                                        bg-green-50 text-green-700
                                        @break
                                    @case('sedang')
                                        bg-amber-50 text-amber-700
                                        @break
                                    @case('tinggi')
                                        bg-orange-50 text-orange-700
                                        @break
                                    @case('kritis')
                                        bg-red-50 text-red-700
                                        @break
                                    @default
                                        bg-slate-100 text-slate-600
                                @endswitch">
                                <span class="w-1.5 h-1.5 rounded-full
                                    @switch($item->tingkat_urgensi)
                                        @case('rendah')
                                            bg-green-500
                                            @break
                                        @case('sedang')
                                            bg-amber-500
                                            @break
                                        @case('tinggi')
                                            bg-orange-500
                                            @break
                                        @case('kritis')
                                            bg-red-500
                                            @break
                                        @default
                                            bg-slate-400
                                    @endswitch">
                                </span>
                                {{ $item->urgencyLabel() }}
                            </span>
                        </td>

                        {{-- Status --}}
                        <td class="py-3 px-3 sm:px-5 align-top">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-semibold whitespace-nowrap bg-slate-100 text-slate-700">
                                {{ $item->statusLabel() }}
                            </span>
                        </td>

                        {{-- Aksi --}}
                        <td class="py-3 px-3 sm:px-5 align-top text-right">
                            <a href="{{ route('laporan.show', $item) }}"
                               class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold
                                      bg-slate-900 text-white hover:bg-slate-800 transition">
                                <span>Detail</span>
                                <i data-lucide="arrow-right" class="w-3 h-3"></i>
                            </a>
                        </td>

                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-12 text-center">
                            <div class="flex flex-col items-center gap-2 text-slate-400">
                                <i data-lucide="inbox" class="w-10 h-10"></i>
                                <p class="text-sm">Belum ada laporan.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Footer link (mobile) --}}
    @if(Route::has('laporan.index'))
        <div class="sm:hidden px-4 py-3 border-t border-slate-100 text-center">
            <a href="{{ route('laporan.index') }}"
               class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-slate-900 transition">
                <span>Lihat Semua Laporan</span>
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
        </div>
    @endif

</div>

@endsection