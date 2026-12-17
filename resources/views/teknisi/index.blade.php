@extends('layouts.app')

@section('title', 'Antrean Teknisi')
@section('heading', 'Antrean Teknisi')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')
@php
    $hasFilter = request()->filled('search') 
              || request()->filled('gedung') 
              || request()->filled('line') 
              || request()->filled('status')
              || request()->filled('sort');

    $card = 'rounded-3xl border border-slate-200/70 bg-white shadow-sm';
    $in   = 'w-full rounded-xl border border-slate-200 bg-white py-2.5 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900';
    $ico  = 'pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400';
    $th   = 'px-3 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap';
@endphp

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- ============ HERO ============ --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-blue-50/60 p-5 shadow-sm sm:p-8 lg:p-10">
        <div data-parallax="-40" class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 rounded-full bg-blue-200/50 blur-3xl sm:h-72 sm:w-72"></div>
        <div data-parallax="30" class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-emerald-200/40 blur-3xl sm:h-72 sm:w-72"></div>

        <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <div data-reveal class="glass-chip inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 py-1.5 pl-3 pr-4 text-xs font-medium text-slate-600">
                    <i data-lucide="list-checks" class="h-3.5 w-3.5"></i>
                    {{ $laporan->total() }} tiket dalam antrean
                </div>

                <h2 data-split class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    Antrean Teknisi
                </h2>
                <p data-reveal class="mt-3 max-w-2xl text-sm text-slate-500 sm:text-base">
                    Semua tiket yang disetujui Leader dari seluruh line tampil di sini. Tiket dari area penempatan Anda diprioritaskan di paling atas.
                </p>
            </div>
        </div>
    </section>

    {{-- ============ MAIN CARD ============ --}}
    <section class="{{ $card }}">
        <div class="p-4 sm:p-6">

            {{-- TOOLBAR & FILTER --}}
            <form method="GET" action="{{ route('teknisi.laporan.index') }}" class="mb-5 rounded-2xl border border-slate-200 bg-slate-50/50 p-3">
                <div class="flex flex-col gap-3 xl:flex-row xl:items-center">
                    
                    {{-- Search Bar --}}
                    <div class="relative flex-1">
                        <i data-lucide="search" class="{{ $ico }}"></i>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nomor tiket, mesin, atau pelapor..."
                               autocomplete="off" class="{{ $in }} pl-10 pr-4">
                    </div>

                    {{-- Filter Dropdowns --}}
                    <div class="grid grid-cols-2 gap-2 sm:flex sm:items-center sm:gap-2">
                        
                        {{-- Filter Gedung --}}
                        <div class="relative w-full sm:w-36 shrink-0">
                            <select name="gedung" class="{{ $in }} appearance-none pl-3 pr-8 text-xs">
                                <option value="">Semua Gedung</option>
                                @foreach($gedungs as $g)
                                    <option value="{{ $g->id_gedung }}" {{ request('gedung') == $g->id_gedung ? 'selected' : '' }}>{{ $g->nama_gedung }}</option>
                                @endforeach
                            </select>
                            <i data-lucide="chevron-down" class="pointer-events-none absolute right-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400"></i>
                        </div>

                        {{-- Filter Line --}}
                        <div class="relative w-full sm:w-36 shrink-0">
                            <select name="line" class="{{ $in }} appearance-none pl-3 pr-8 text-xs">
                                <option value="">Semua Line</option>
                                @foreach($lines as $l)
                                    <option value="{{ $l->id_line_produksi }}" {{ request('line') == $l->id_line_produksi ? 'selected' : '' }}>{{ $l->kode_line }}</option>
                                @endforeach
                            </select>
                            <i data-lucide="chevron-down" class="pointer-events-none absolute right-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400"></i>
                        </div>

                        {{-- Filter Status --}}
                        <div class="relative w-full sm:w-36 shrink-0">
                            <select name="status" class="{{ $in }} appearance-none pl-3 pr-8 text-xs">
                                <option value="">Semua Status</option>
                                <option value="antrean" {{ request('status') === 'antrean' ? 'selected' : '' }}>Antrean Baru</option>
                                <option value="dikerjakan" {{ request('status') === 'dikerjakan' ? 'selected' : '' }}>Sedang Dikerjakan</option>
                                <option value="perbaikan_ulang" {{ request('status') === 'perbaikan_ulang' ? 'selected' : '' }}>Perbaikan Ulang</option>
                            </select>
                            <i data-lucide="chevron-down" class="pointer-events-none absolute right-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400"></i>
                        </div>

                        {{-- Filter Urutan --}}
                        <div class="relative w-full sm:w-40 shrink-0">
                            <select name="sort" class="{{ $in }} appearance-none pl-3 pr-8 text-xs">
                                <option value="">Urutan Default</option>
                                <option value="terbaru" {{ request('sort') === 'terbaru' ? 'selected' : '' }}>Tiket Terbaru</option>
                                <option value="terlama" {{ request('sort') === 'terlama' ? 'selected' : '' }}>Tiket Terlama</option>
                                <option value="prioritas" {{ request('sort') === 'prioritas' ? 'selected' : '' }}>Urgensi Tertinggi</option>
                            </select>
                            <i data-lucide="chevron-down" class="pointer-events-none absolute right-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400"></i>
                        </div>

                    </div>

                    {{-- Tombol Aksi --}}
                    <div class="flex shrink-0 items-center gap-2 mt-2 xl:mt-0">
                        <button type="submit" class="inline-flex w-full xl:w-auto items-center justify-center gap-2 rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">
                            <span>Terapkan</span>
                        </button>

                        @if($hasFilter)
                            <a href="{{ route('teknisi.laporan.index') }}" title="Reset Filter"
                               class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white p-2.5 text-slate-500 transition hover:bg-slate-100 hover:text-slate-900">
                                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </form>

            {{-- TABEL (DESKTOP) --}}
            <div class="-mx-4 overflow-x-auto border-t border-slate-100 sm:mx-0">
                <table class="table-standard w-full min-w-[1000px] text-sm sm:min-w-0">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="{{ $th }}">Tiket</th>
                            <th class="{{ $th }}">Mesin</th>
                            <th class="{{ $th }}">Gedung</th>
                            <th class="{{ $th }}">Lini Produksi</th>
                            <th class="{{ $th }}">Shift Laporan</th>
                            <th class="{{ $th }}">Pelapor</th>
                            <th class="{{ $th }}">Status</th>
                            <th class="{{ $th }} text-right">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($laporan as $item)
                            @php
                                $waktuLapor = $item->tanggal_lapor;
                                $shiftLaporan = null;

                                if ($waktuLapor) {
                                    $jamLapor = $waktuLapor->format('H:i:s');

                                    $shiftLaporan = \App\Models\Shift::query()
                                        ->where('status_aktif', true)
                                        ->get()
                                        ->first(function ($shift) use ($jamLapor) {
                                            $mulai = $shift->jam_mulai;
                                            $selesai = $shift->jam_selesai;

                                            if (!$mulai || !$selesai) return false;

                                            $jamMulai = substr($mulai, 0, 8);
                                            $jamSelesai = substr($selesai, 0, 8);

                                            if ($jamMulai <= $jamSelesai) {
                                                return $jamLapor >= $jamMulai && $jamLapor < $jamSelesai;
                                            }

                                            return $jamLapor >= $jamMulai || $jamLapor < $jamSelesai;
                                        });
                                }

                                $line = $item->line;
                                $gedung = $line?->gedung;
                                
                                // Cek apakah baris ini masuk ke Line penempatan teknisi
                                $isMyLine = in_array($item->id_line_produksi, $myLineIds);
                            @endphp

                            <tr class="border-t border-slate-100 transition hover:bg-slate-50/60 {{ $isMyLine ? 'bg-blue-50/20' : '' }}">
                                {{-- TIKET --}}
                                <td class="px-3 py-3 align-middle">
                                    <div class="flex items-center gap-2">
                                        @if($isMyLine)
                                            <span class="inline-flex items-center justify-center rounded bg-blue-100 p-1 text-blue-600" title="Tugas di Line Anda">
                                                <i data-lucide="star" class="h-3 w-3 fill-current"></i>
                                            </span>
                                        @endif
                                        <div>
                                            <span class="font-mono text-xs font-semibold text-slate-900 whitespace-nowrap">{{ $item->nomor_tiket ?? '-' }}</span>
                                            @if($waktuLapor)
                                                <p class="mt-0.5 text-[10px] text-slate-400">{{ $waktuLapor->format('d/m/Y H:i') }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                {{-- MESIN --}}
                                <td class="px-3 py-3 align-middle">
                                    <div class="flex min-w-0 items-center gap-2">
                                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                                            <i data-lucide="cpu" class="h-4 w-4"></i>
                                        </div>
                                        <span class="truncate font-medium text-slate-800">{{ $item->mesin?->nama_mesin ?? '-' }}</span>
                                    </div>
                                </td>

                                {{-- GEDUNG --}}
                                <td class="px-3 py-3 align-middle text-slate-600 whitespace-nowrap">
                                    {{ $gedung?->nama_gedung ?? '-' }}
                                </td>

                                {{-- LINE --}}
                                <td class="px-3 py-3 align-middle">
                                    @if($line?->kode_line)
                                        <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full {{ $isMyLine ? 'bg-blue-100 text-blue-800' : 'bg-blue-50 text-blue-700' }} px-2.5 py-1 text-[10px] font-semibold">
                                            <i data-lucide="git-branch" class="h-3 w-3"></i>
                                            {{ $line->kode_line }}
                                        </span>
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </td>

                                {{-- SHIFT --}}
                                <td class="px-3 py-3 align-middle">
                                    @if($shiftLaporan)
                                        <span class="inline-flex items-center whitespace-nowrap rounded-full bg-indigo-50 px-2.5 py-1 text-[10px] font-semibold text-indigo-700">
                                            {{ $shiftLaporan->nama_shift }}
                                        </span>
                                        <p class="mt-0.5 text-[10px] text-slate-400 whitespace-nowrap">
                                            {{ substr($shiftLaporan->jam_mulai, 0, 5) }} – {{ substr($shiftLaporan->jam_selesai, 0, 5) }}
                                        </p>
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </td>

                                {{-- PELAPOR --}}
                                <td class="px-3 py-3 align-middle text-slate-600 whitespace-nowrap">
                                    {{ $item->user?->nama_user ?? '-' }}
                                </td>

                                {{-- STATUS --}}
                                <td class="px-3 py-3 align-middle">
                                    <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                                        {{ $item->statusLabel() }}
                                    </span>
                                </td>

                                {{-- AKSI --}}
                                <td class="px-3 py-3 text-right align-middle">
                                    <a href="{{ route('teknisi.laporan.show', $item) }}"
                                       class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-slate-800">
                                        <span>Detail</span>
                                        <i data-lucide="arrow-up-right" class="h-3 w-3"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-14 text-center">
                                    <div class="flex flex-col items-center gap-2 text-slate-400">
                                        <span class="flex h-16 w-16 items-center justify-center rounded-3xl bg-slate-50">
                                            <i data-lucide="inbox" class="h-8 w-8"></i>
                                        </span>
                                        <p class="text-sm">
                                            @if($hasFilter)
                                                Tidak ditemukan laporan sesuai filter.
                                            @else
                                                Antrean masih kosong.
                                            @endif
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- CARD VIEW (MOBILE) --}}
            <div class="space-y-3 sm:hidden mt-4">
                @foreach($laporan as $item)
                    @php
                        $isMyLine = in_array($item->id_line_produksi, $myLineIds);
                    @endphp
                    <div class="rounded-2xl border {{ $isMyLine ? 'border-blue-200 bg-blue-50/30' : 'border-slate-200 bg-white' }} p-4 shadow-sm">
                        <div class="flex items-start justify-between gap-2 mb-3">
                            <div class="flex items-center gap-1.5">
                                @if($isMyLine)
                                    <i data-lucide="star" class="h-3.5 w-3.5 text-blue-600 fill-current"></i>
                                @endif
                                <div>
                                    <p class="font-mono text-xs font-bold text-slate-900">{{ $item->nomor_tiket ?? '-' }}</p>
                                    <p class="text-[10px] text-slate-400">{{ $item->tanggal_lapor ? $item->tanggal_lapor->format('d/m/Y H:i') : '-' }}</p>
                                </div>
                            </div>
                            <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-700">
                                {{ $item->statusLabel() }}
                            </span>
                        </div>
                        
                        <div class="grid grid-cols-2 gap-2 text-xs mb-3">
                            <div>
                                <span class="block text-[10px] text-slate-400 uppercase tracking-wider mb-0.5">Mesin</span>
                                <span class="font-medium text-slate-800 truncate block">{{ $item->mesin?->nama_mesin ?? '-' }}</span>
                            </div>
                            <div>
                                <span class="block text-[10px] text-slate-400 uppercase tracking-wider mb-0.5">Line</span>
                                <span class="font-medium {{ $isMyLine ? 'text-blue-700' : 'text-slate-800' }} truncate block">{{ $item->line?->nama_line_produksi ?? '-' }}</span>
                            </div>
                            <div>
                                <span class="block text-[10px] text-slate-400 uppercase tracking-wider mb-0.5">Pelapor</span>
                                <span class="font-medium text-slate-800 truncate block">{{ $item->user?->nama_user ?? '-' }}</span>
                            </div>
                            <div>
                                <span class="block text-[10px] text-slate-400 uppercase tracking-wider mb-0.5">Gedung</span>
                                <span class="font-medium text-slate-800 truncate block">{{ $item->line?->gedung?->nama_gedung ?? '-' }}</span>
                            </div>
                        </div>

                        <a href="{{ route('teknisi.laporan.show', $item) }}"
                           class="flex w-full items-center justify-center gap-1.5 rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-800">
                            Buka Detail Pekerjaan
                            <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                        </a>
                    </div>
                @endforeach
            </div>

            {{-- PAGINATION --}}
            @if($laporan->hasPages())
                <div class="mt-5 flex flex-col gap-4 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-slate-500">
                        Menampilkan <span class="font-semibold text-slate-700">{{ $laporan->firstItem() ?? 0 }}</span>
                        sampai <span class="font-semibold text-slate-700">{{ $laporan->lastItem() ?? 0 }}</span>
                        dari <span class="font-semibold text-slate-700">{{ $laporan->total() }}</span> laporan
                    </p>

                    <nav aria-label="Navigasi halaman antrean" class="flex flex-wrap items-center gap-2">
                        @if($laporan->onFirstPage())
                            <span class="inline-flex cursor-not-allowed items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400">
                                <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            </span>
                        @else
                            <a href="{{ $laporan->appends(request()->query())->previousPageUrl() }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            </a>
                        @endif

                        <div class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-1.5">
                            <span class="text-xs text-slate-500">Hal</span>
                            <input type="number" id="page-input" value="{{ $laporan->currentPage() }}" min="1" max="{{ $laporan->lastPage() }}"
                                   onkeypress="if(event.key === 'Enter') { event.preventDefault(); goToPage(this.value, {{ $laporan->lastPage() }}); }"
                                   class="w-12 border-0 bg-transparent p-0 text-center text-xs font-bold text-slate-900 focus:outline-none focus:ring-0 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                            <span class="text-xs text-slate-500">dari {{ $laporan->lastPage() }}</span>
                            <button type="button" onclick="goToPage(document.getElementById('page-input').value, {{ $laporan->lastPage() }})" class="ml-1 rounded-lg bg-slate-100 p-1 text-slate-600 transition hover:bg-slate-200 hover:text-slate-900">
                                <i data-lucide="corner-down-left" class="h-3 w-3"></i>
                            </button>
                        </div>

                        @if($laporan->hasMorePages())
                            <a href="{{ $laporan->appends(request()->query())->nextPageUrl() }}" class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-800">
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