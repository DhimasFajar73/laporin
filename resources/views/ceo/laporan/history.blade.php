@extends('layouts.app')

@section('title', 'Riwayat Laporan')
@section('heading', 'Riwayat Laporan')

@section('content')

{{-- ============================================ --}}
{{-- HEADER                                        --}}
{{-- ============================================ --}}
<div class="mb-5 sm:mb-6">
    <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Riwayat Laporan</h2>
    <p class="text-sm text-slate-500 mt-1">
        Arsip laporan kerusakan yang telah selesai atau ditolak.
    </p>
</div>


{{-- ============================================ --}}
{{-- STAT CARDS                                    --}}
{{-- ============================================ --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-4 sm:mb-5">

    <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 hover:shadow-md transition">
        <div class="flex items-start justify-between mb-3">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-emerald-100 flex items-center justify-center shrink-0">
                <i data-lucide="check-circle-2" class="w-4 h-4 sm:w-5 sm:h-5 text-emerald-600"></i>
            </div>
        </div>
        <p class="text-[11px] sm:text-xs font-medium text-slate-500 mb-1">Total Selesai</p>
        <p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $stats['total_selesai'] }}</p>
    </div>

    <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 hover:shadow-md transition">
        <div class="flex items-start justify-between mb-3">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-blue-100 flex items-center justify-center shrink-0">
                <i data-lucide="calendar" class="w-4 h-4 sm:w-5 sm:h-5 text-blue-600"></i>
            </div>
        </div>
        <p class="text-[11px] sm:text-xs font-medium text-slate-500 mb-1">Bulan Ini</p>
        <p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $stats['bulan_ini'] }}</p>
    </div>

    <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 hover:shadow-md transition">
        <div class="flex items-start justify-between mb-3">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-indigo-100 flex items-center justify-center shrink-0">
                <i data-lucide="trending-up" class="w-4 h-4 sm:w-5 sm:h-5 text-indigo-600"></i>
            </div>
        </div>
        <p class="text-[11px] sm:text-xs font-medium text-slate-500 mb-1">Tahun Ini</p>
        <p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $stats['tahun_ini'] }}</p>
    </div>

    <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 hover:shadow-md transition">
        <div class="flex items-start justify-between mb-3">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-red-100 flex items-center justify-center shrink-0">
                <i data-lucide="x-circle" class="w-4 h-4 sm:w-5 sm:h-5 text-red-600"></i>
            </div>
        </div>
        <p class="text-[11px] sm:text-xs font-medium text-slate-500 mb-1">Total Ditolak</p>
        <p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $stats['total_ditolak'] }}</p>
    </div>

</div>


{{-- ============================================ --}}
{{-- FILTER CARD                                   --}}
{{-- ============================================ --}}
<div class="rounded-2xl bg-white border border-slate-200 overflow-hidden mb-4 sm:mb-5">

    <div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex items-center gap-2">
        <div class="w-8 h-8 rounded-lg bg-slate-900 flex items-center justify-center shrink-0">
            <i data-lucide="filter" class="w-4 h-4 text-brand-300"></i>
        </div>
        <div>
            <h3 class="font-bold text-slate-900">Filter Riwayat</h3>
            <p class="text-xs text-slate-500">Saring arsip laporan sesuai kebutuhan</p>
        </div>
    </div>

    <form method="GET" action="{{ route('ceo.laporan.history') }}" class="p-4 sm:p-5">

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 mb-4">

            {{-- TAHUN --}}
            <div>
                <label for="tahun" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Tahun
                </label>
                <div class="relative">
                    <i data-lucide="calendar" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none z-10"></i>
                    <select name="tahun" id="tahun"
                            class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                                   focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition appearance-none">
                        <option value="">Semua Tahun</option>
                        @foreach($listTahun as $t)
                            <option value="{{ $t }}" {{ (string) $tahun === (string) $t ? 'selected' : '' }}>
                                {{ $t }}
                            </option>
                        @endforeach
                    </select>
                    <i data-lucide="chevron-down" class="absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                </div>
            </div>

            {{-- BULAN --}}
            <div>
                <label for="bulan" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Bulan
                </label>
                <div class="relative">
                    <i data-lucide="calendar-days" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none z-10"></i>
                    <select name="bulan" id="bulan"
                            class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                                   focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition appearance-none">
                        <option value="">Semua Bulan</option>
                        @php
                            $namaBulan = [
                                1 => 'Januari', 2 => 'Februari', 3 => 'Maret',
                                4 => 'April', 5 => 'Mei', 6 => 'Juni',
                                7 => 'Juli', 8 => 'Agustus', 9 => 'September',
                                10 => 'Oktober', 11 => 'November', 12 => 'Desember',
                            ];
                        @endphp
                        @foreach($namaBulan as $num => $nama)
                            <option value="{{ $num }}" {{ (string) $bulan === (string) $num ? 'selected' : '' }}>
                                {{ $nama }}
                            </option>
                        @endforeach
                    </select>
                    <i data-lucide="chevron-down" class="absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                </div>
            </div>

            {{-- GEDUNG --}}
            <div>
                <label for="id_gedung" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Gedung
                </label>
                <div class="relative">
                    <i data-lucide="building-2" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none z-10"></i>
                    <select name="id_gedung" id="id_gedung"
                            class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                                   focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition appearance-none">
                        <option value="">Semua Gedung</option>
                        @foreach($gedungs as $g)
                            <option value="{{ $g->id_gedung }}" {{ (string) $idGedung === (string) $g->id_gedung ? 'selected' : '' }}>
                                {{ $g->nama_gedung }}
                            </option>
                        @endforeach
                    </select>
                    <i data-lucide="chevron-down" class="absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                </div>
            </div>

            {{-- LINE --}}
            <div>
                <label for="id_line_produksi" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Line Produksi
                </label>
                <div class="relative">
                    <i data-lucide="git-branch" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none z-10"></i>
                    <select name="id_line_produksi" id="id_line_produksi"
                            class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                                   focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition appearance-none">
                        <option value="">Semua Line</option>
                        @foreach($lines as $l)
                            <option value="{{ $l->id_line_produksi }}" {{ (string) $idLine === (string) $l->id_line_produksi ? 'selected' : '' }}>
                                {{ $l->nama_line_produksi }} — {{ $l->gedung?->nama_gedung }}
                            </option>
                        @endforeach
                    </select>
                    <i data-lucide="chevron-down" class="absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                </div>
            </div>

            {{-- SEARCH --}}
            <div class="sm:col-span-2">
                <label for="search" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Cari
                </label>
                <div class="relative">
                    <i data-lucide="search" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                    <input type="text" name="search" id="search"
                           value="{{ $search }}"
                           placeholder="Cari nomor tiket / deskripsi..."
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                                  focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition">
                </div>
            </div>

        </div>

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-end gap-2">
            <a href="{{ route('ceo.laporan.history') }}"
               class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl
                      border border-slate-200 bg-white text-sm font-semibold text-slate-600
                      hover:bg-slate-100 transition">
                <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                <span>Reset</span>
            </a>

            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl
                           bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition">
                <i data-lucide="search" class="w-4 h-4"></i>
                <span>Terapkan Filter</span>
            </button>
        </div>

    </form>

</div>


{{-- ============================================ --}}
{{-- TABLE RIWAYAT                                 --}}
{{-- ============================================ --}}
<div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">

    <div class="px-4 sm:px-5 py-4 border-b border-slate-100">
        <h3 class="font-bold text-slate-900">Arsip Laporan</h3>
        <p class="text-xs text-slate-500">
            Menampilkan {{ $laporan->firstItem() ?? 0 }}–{{ $laporan->lastItem() ?? 0 }}
            dari {{ $laporan->total() }} arsip
        </p>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 border-b border-slate-200">
                <tr>
                    <th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Tiket</th>
                    <th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Tanggal</th>
                    <th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Mesin</th>
                    <th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Line</th>
                    <th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Pelapor</th>
                    <th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Status</th>
                    <th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Durasi</th>
                    <th class="text-right py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($laporan as $item)
                    @php
                        // Hitung durasi (MTTR) — dari lapor sampai selesai
                        $selesaiAt = $item->riwayatPerbaikan
                            ->where('status_pekerjaan', 'selesai')
                            ->sortByDesc('waktu_selesai')
                            ->first()?->waktu_selesai;

                        $durasi = null;
                        if ($item->status_laporan === 'selesai' && $selesaiAt && $item->tanggal_lapor) {
                            $durasi = $item->tanggal_lapor->diffInMinutes($selesaiAt);
                        }
                    @endphp
                    <tr class="border-b border-slate-100 hover:bg-slate-50/60 transition">

                        <td class="py-3 px-3 sm:px-5 align-top">
                            <div class="font-mono font-semibold text-slate-900 whitespace-nowrap">
                                {{ $item->nomor_tiket }}
                            </div>
                        </td>

                        <td class="py-3 px-3 sm:px-5 align-top text-slate-600 text-xs whitespace-nowrap">
                            {{ $item->tanggal_lapor?->format('d M Y') ?? '-' }}
                            <div class="text-slate-400 text-[10px]">
                                {{ $item->tanggal_lapor?->format('H:i') ?? '' }}
                            </div>
                        </td>

                        <td class="py-3 px-3 sm:px-5 align-top">
                            <div class="text-slate-700 whitespace-nowrap">
                                {{ $item->mesin?->nama_mesin ?? '-' }}
                            </div>
                            <div class="text-[10px] text-slate-400 font-mono">
                                {{ $item->mesin?->kode_mesin ?? '-' }}
                            </div>
                        </td>

                        <td class="py-3 px-3 sm:px-5 align-top">
                            <div class="text-slate-700 whitespace-nowrap">
                                {{ $item->line?->nama_line_produksi ?? '-' }}
                            </div>
                            <div class="text-[10px] text-slate-400">
                                {{ $item->line?->gedung?->nama_gedung ?? '-' }}
                            </div>
                        </td>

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

                        <td class="py-3 px-3 sm:px-5 align-top">
                            @if($item->status_laporan === 'selesai')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold whitespace-nowrap bg-green-50 text-green-700">
                                    <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>
                                    Selesai
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold whitespace-nowrap bg-red-50 text-red-700">
                                    <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                    Ditolak
                                </span>
                            @endif
                        </td>

                        <td class="py-3 px-3 sm:px-5 align-top">
                            @if($durasi !== null)
                                @php
                                    $jam = floor($durasi / 60);
                                    $menit = $durasi % 60;
                                @endphp
                                <span class="text-xs font-semibold text-slate-900">
                                    {{ $jam }}j {{ $menit }}m
                                </span>
                            @else
                                <span class="text-xs text-slate-400">-</span>
                            @endif
                        </td>

                        <td class="py-3 px-3 sm:px-5 align-top text-right">
                            <a href="{{ route('ceo.laporan.show', $item) }}"
                               class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold
                                      bg-slate-900 text-white hover:bg-slate-800 transition whitespace-nowrap">
                                <span>Detail</span>
                                <i data-lucide="arrow-right" class="w-3 h-3"></i>
                            </a>
                        </td>

                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="py-12 text-center">
                            <div class="flex flex-col items-center gap-2 text-slate-400">
                                <i data-lucide="archive" class="w-12 h-12"></i>
                                <p class="text-sm">Belum ada arsip laporan.</p>
                                <p class="text-xs">Laporan yang sudah selesai akan muncul di sini.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($laporan->hasPages())
        <div class="px-4 sm:px-5 py-4 border-t border-slate-100">
            {{ $laporan->links() }}
        </div>
    @endif

</div>

@endsection