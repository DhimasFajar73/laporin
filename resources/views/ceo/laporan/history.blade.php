@extends('layouts.app')

@section('title', 'Riwayat Laporan')
@section('heading', 'Riwayat Laporan')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')
@php
    $hasFilter = request()->filled('search') 
              || request()->filled('tahun') 
              || request()->filled('bulan')
              || request()->filled('id_gedung')
              || request()->filled('id_line_produksi');

    $card = 'rounded-3xl border border-slate-200/70 bg-white shadow-sm';
    $in   = 'w-full rounded-xl border border-slate-200 bg-white py-2.5 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900';
    $ico  = 'pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400';
    $th   = 'px-3 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap';
@endphp

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- HERO --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-blue-50/60 p-5 shadow-sm sm:p-8 lg:p-10">
        <div data-parallax="-40" class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 rounded-full bg-blue-200/50 blur-3xl sm:h-72 sm:w-72"></div>
        <div data-parallax="30" class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-emerald-200/40 blur-3xl sm:h-72 sm:w-72"></div>

        <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <div data-reveal class="glass-chip inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 py-1.5 pl-3 pr-4 text-xs font-medium text-slate-600">
                    <i data-lucide="archive" class="h-3.5 w-3.5"></i>
                    {{ $laporan->total() }} arsip terekam
                </div>

                <h2 data-split class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    Riwayat Laporan
                </h2>
                <p data-reveal class="mt-3 max-w-2xl text-sm text-slate-500 sm:text-base">
                    Arsip laporan kerusakan yang telah selesai atau ditolak.
                </p>
            </div>
            
            <a href="{{ route('ceo.laporan.index') }}" data-reveal
               class="inline-flex shrink-0 items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                <span>Kembali ke Analitik</span>
            </a>
        </div>
    </section>

    {{-- STAT CARDS --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        @foreach([
            ['label' => 'Total Selesai', 'value' => $stats['total_selesai'] ?? 0, 'icon' => 'check-circle-2', 'bg' => 'bg-emerald-100', 'color' => 'text-emerald-600'],
            ['label' => 'Bulan Ini', 'value' => $stats['bulan_ini'] ?? 0, 'icon' => 'calendar', 'bg' => 'bg-blue-100', 'color' => 'text-blue-600'],
            ['label' => 'Tahun Ini', 'value' => $stats['tahun_ini'] ?? 0, 'icon' => 'trending-up', 'bg' => 'bg-indigo-100', 'color' => 'text-indigo-600'],
            ['label' => 'Total Ditolak', 'value' => $stats['total_ditolak'] ?? 0, 'icon' => 'x-circle', 'bg' => 'bg-red-100', 'color' => 'text-red-600'],
        ] as $stat)
            <div data-reveal class="group rounded-3xl border border-slate-200/70 bg-white p-4 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg sm:p-5">
                <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-2xl {{ $stat['bg'] }} transition group-hover:scale-110">
                    <i data-lucide="{{ $stat['icon'] }}" class="h-5 w-5 {{ $stat['color'] }}"></i>
                </div>
                <p class="mb-1 text-xs font-medium text-slate-500">{{ $stat['label'] }}</p>
                <p data-count="{{ $stat['value'] }}" class="text-2xl font-bold tabular-nums text-slate-900 sm:text-3xl">{{ $stat['value'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- MAIN CARD --}}
    <section class="{{ $card }}">
        <div class="p-4 sm:p-6">

            {{-- FILTER --}}
            <form method="GET" action="{{ route('ceo.laporan.history') }}" class="mb-5 rounded-2xl border border-slate-200 bg-slate-50/50 p-3">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 xl:items-end">
                    
                    <div>
                        <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Tahun</label>
                        <div class="relative">
                            <i data-lucide="calendar" class="{{ $ico }}"></i>
                            <select name="tahun" class="{{ $in }} appearance-none pl-10 pr-10 text-xs">
                                <option value="">Semua Tahun</option>
                                @foreach($listTahun as $t)
                                    <option value="{{ $t }}" {{ (string) $tahun === (string) $t ? 'selected' : '' }}>{{ $t }}</option>
                                @endforeach
                            </select>
                            <i data-lucide="chevron-down" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Bulan</label>
                        <div class="relative">
                            <i data-lucide="calendar-days" class="{{ $ico }}"></i>
                            <select name="bulan" class="{{ $in }} appearance-none pl-10 pr-10 text-xs">
                                <option value="">Semua Bulan</option>
                                @foreach([1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'] as $num => $nama)
                                    <option value="{{ $num }}" {{ (string) $bulan === (string) $num ? 'selected' : '' }}>{{ $nama }}</option>
                                @endforeach
                            </select>
                            <i data-lucide="chevron-down" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Gedung</label>
                        <div class="relative">
                            <i data-lucide="building-2" class="{{ $ico }}"></i>
                            <select name="id_gedung" class="{{ $in }} appearance-none pl-10 pr-10 text-xs">
                                <option value="">Semua Gedung</option>
                                @foreach($gedungs as $g)
                                    <option value="{{ $g->id_gedung }}" {{ (string) $idGedung === (string) $g->id_gedung ? 'selected' : '' }}>{{ $g->nama_gedung }}</option>
                                @endforeach
                            </select>
                            <i data-lucide="chevron-down" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Line Produksi</label>
                        <div class="relative">
                            <i data-lucide="git-branch" class="{{ $ico }}"></i>
                            <select name="id_line_produksi" class="{{ $in }} appearance-none pl-10 pr-10 text-xs">
                                <option value="">Semua Line</option>
                                @foreach($lines as $l)
                                    <option value="{{ $l->id_line_produksi }}" {{ (string) $idLine === (string) $l->id_line_produksi ? 'selected' : '' }}>{{ $l->nama_line_produksi }}</option>
                                @endforeach
                            </select>
                            <i data-lucide="chevron-down" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        </div>
                    </div>

                    <div class="sm:col-span-2 xl:col-span-1">
                        <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Pencarian</label>
                        <div class="relative">
                            <i data-lucide="search" class="{{ $ico }}"></i>
                            <input type="text" name="search" value="{{ $search }}" placeholder="Cari tiket, mesin, produk..." class="{{ $in }} pl-10 pr-4 text-xs">
                        </div>
                    </div>

                    <div class="flex items-center gap-2 sm:col-span-2 xl:col-span-1 xl:justify-end">
                        <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-slate-800 xl:w-auto">
                            <span>Terapkan</span>
                        </button>
                        @if($hasFilter)
                            <a href="{{ route('ceo.laporan.history') }}" title="Reset" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white p-2.5 text-slate-500 transition hover:bg-slate-100 hover:text-slate-900">
                                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                            </a>
                        @endif
                    </div>

                </div>
            </form>

            {{-- TABEL --}}
            <div class="-mx-4 overflow-x-auto border-t border-slate-100 sm:mx-0">
                <table class="table-standard w-full min-w-[900px] text-sm sm:min-w-0">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="{{ $th }}">Tiket</th>
                            <th class="{{ $th }}">Tanggal</th>
                            <th class="{{ $th }}">Mesin / Line</th>
                            <th class="{{ $th }}">Pelapor</th>
                            <th class="{{ $th }}">Status</th>
                            <th class="{{ $th }}">Durasi (MTTR)</th>
                            <th class="{{ $th }} text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($laporan as $item)
                            @php
                                $selesaiAt = $item->riwayatPerbaikan->where('status_pekerjaan', 'selesai')->sortByDesc('waktu_selesai')->first()?->waktu_selesai;
                                $durasi = null;
                                if ($item->status_laporan === 'selesai' && $selesaiAt && $item->tanggal_lapor) {
                                    $durasi = $item->tanggal_lapor->diffInMinutes($selesaiAt);
                                }
                            @endphp
                            <tr class="border-t border-slate-100 transition hover:bg-slate-50/60">
                                <td class="px-3 py-3 align-middle">
                                    <span class="font-mono text-xs font-semibold text-slate-900 whitespace-nowrap">{{ $item->nomor_tiket }}</span>
                                </td>
                                <td class="px-3 py-3 align-middle whitespace-nowrap">
                                    <p class="text-xs font-medium text-slate-800">{{ $item->tanggal_lapor?->format('d M Y') ?? '-' }}</p>
                                    <p class="text-[10px] text-slate-400">{{ $item->tanggal_lapor?->format('H:i') ?? '' }}</p>
                                </td>
                                <td class="px-3 py-3 align-middle">
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-slate-800">{{ $item->mesin?->nama_mesin ?? '-' }}</p>
                                        <p class="text-[10px] text-slate-400">Produk: {{ $item->produk ?: '-' }}</p>
                                        <p class="text-[10px] text-slate-400">{{ $item->line?->nama_line_produksi ?? '-' }} · {{ $item->line?->gedung?->nama_gedung ?? '-' }}</p>
                                    </div>
                                </td>
                                <td class="px-3 py-3 align-middle">
                                    <div class="flex items-center gap-2">
                                        <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-slate-900 text-[10px] font-semibold text-brand-300">
                                            {{ strtoupper(substr($item->user?->nama_user ?? '?', 0, 1)) }}
                                        </div>
                                        <span class="truncate text-slate-700 text-xs">{{ $item->user?->nama_user ?? '-' }}</span>
                                    </div>
                                </td>
                                <td class="px-3 py-3 align-middle">
                                    @if($item->status_laporan === 'selesai')
                                        <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-green-50 px-2.5 py-1 text-[10px] font-semibold text-green-700">
                                            <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span> Selesai
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-red-50 px-2.5 py-1 text-[10px] font-semibold text-red-700">
                                            <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span> Ditolak
                                        </span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 align-middle">
                                    @if($durasi !== null)
                                        <span class="text-xs font-semibold text-slate-900">{{ floor($durasi / 60) }}j {{ $durasi % 60 }}m</span>
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-right align-middle">
                                    <a href="{{ route('ceo.laporan.show', $item) }}" class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-slate-800">
                                        <span>Detail</span>
                                        <i data-lucide="arrow-up-right" class="h-3 w-3"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-14 text-center">
                                    <div class="flex flex-col items-center gap-2 text-slate-400">
                                        <span class="flex h-16 w-16 items-center justify-center rounded-3xl bg-slate-50">
                                            <i data-lucide="archive" class="h-8 w-8"></i>
                                        </span>
                                        <p class="text-sm">Belum ada arsip laporan.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- PAGINATION --}}
            @if($laporan->hasPages())
                <div class="mt-5 flex flex-col gap-4 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-slate-500">
                        Menampilkan <span class="font-semibold text-slate-700">{{ $laporan->firstItem() ?? 0 }}</span> sampai <span class="font-semibold text-slate-700">{{ $laporan->lastItem() ?? 0 }}</span> dari <span class="font-semibold text-slate-700">{{ $laporan->total() }}</span>
                    </p>
                    <nav aria-label="Navigasi halaman" class="flex flex-wrap items-center gap-2">
                        @if($laporan->onFirstPage())
                            <span class="inline-flex cursor-not-allowed items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400"><i data-lucide="chevron-left" class="h-4 w-4"></i></span>
                        @else
                            <a href="{{ $laporan->appends(request()->query())->previousPageUrl() }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"><i data-lucide="chevron-left" class="h-4 w-4"></i></a>
                        @endif
                        <div class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-1.5">
                            <span class="text-xs text-slate-500">Hal</span>
                            <input type="number" id="page-input" value="{{ $laporan->currentPage() }}" min="1" max="{{ $laporan->lastPage() }}" onkeypress="if(event.key === 'Enter') { event.preventDefault(); goToPage(this.value, {{ $laporan->lastPage() }}); }" class="w-12 border-0 bg-transparent p-0 text-center text-xs font-bold text-slate-900 focus:outline-none focus:ring-0 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                            <span class="text-xs text-slate-500">dari {{ $laporan->lastPage() }}</span>
                            <button type="button" onclick="goToPage(document.getElementById('page-input').value, {{ $laporan->lastPage() }})" class="ml-1 rounded-lg bg-slate-100 p-1 text-slate-600 transition hover:bg-slate-200 hover:text-slate-900"><i data-lucide="corner-down-left" class="h-3 w-3"></i></button>
                        </div>
                        @if($laporan->hasMorePages())
                            <a href="{{ $laporan->appends(request()->query())->nextPageUrl() }}" class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-800"><i data-lucide="chevron-right" class="h-4 w-4"></i></a>
                        @else
                            <span class="inline-flex cursor-not-allowed items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400"><i data-lucide="chevron-right" class="h-4 w-4"></i></span>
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