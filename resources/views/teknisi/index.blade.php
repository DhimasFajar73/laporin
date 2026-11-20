@extends('layouts.app')

@section('title', 'Antrean Teknisi')
@section('heading', 'Antrean Teknisi')

@section('content')

{{-- ============================================ --}}
{{-- PAGE HEADER                                   --}}
{{-- ============================================ --}}
<div class="mb-5 sm:mb-6">
    <div>
        <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Antrean Teknisi</h2>
        <p class="text-sm text-slate-500 mt-1">
            Lihat gedung, lini produksi, dan shift laporan sebelum membuka detail pekerjaan.
        </p>
    </div>
</div>

{{-- ============================================ --}}
{{-- MAIN CARD                                     --}}
{{-- ============================================ --}}
<div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">

    {{-- ============================================ --}}
    {{-- TABEL LAPORAN                                 --}}
    {{-- ============================================ --}}
    <div class="overflow-x-auto">
        <table class="w-full text-sm min-w-[900px]">
            <thead class="bg-slate-50">
                <tr>
                    <th class="text-left py-3.5 px-4 sm:px-6 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Tiket</th>
                    <th class="text-left py-3.5 px-4 sm:px-6 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Mesin</th>
                    <th class="text-left py-3.5 px-4 sm:px-6 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Gedung</th>
                    <th class="text-left py-3.5 px-4 sm:px-6 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Lini Produksi</th>
                    <th class="text-left py-3.5 px-4 sm:px-6 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Shift Laporan</th>
                    <th class="text-left py-3.5 px-4 sm:px-6 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Pelapor</th>
                    <th class="text-left py-3.5 px-4 sm:px-6 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Status</th>
                    <th class="text-right py-3.5 px-4 sm:px-6 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Aksi</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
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

                                    if (!$mulai || !$selesai) {
                                        return false;
                                    }

                                    $jamMulai = substr($mulai, 0, 8);
                                    $jamSelesai = substr($selesai, 0, 8);

                                    if ($jamMulai <= $jamSelesai) {
                                        return $jamLapor >= $jamMulai
                                            && $jamLapor < $jamSelesai;
                                    }

                                    // Shift malam yang melewati tengah malam.
                                    return $jamLapor >= $jamMulai
                                        || $jamLapor < $jamSelesai;
                                });
                        }

                        $line = $item->line;
                        $gedung = $line?->gedung;
                    @endphp

                    <tr class="hover:bg-slate-50/60 transition">
                        
                        {{-- TIKET --}}
                        <td class="py-4 px-4 sm:px-6 align-middle">
                            <div class="font-mono font-semibold text-slate-900 whitespace-nowrap">
                                {{ $item->nomor_tiket ?? '-' }}
                            </div>
                            @if($waktuLapor)
                                <div class="text-[11px] text-slate-400 mt-1 whitespace-nowrap">
                                    {{ $waktuLapor->format('d/m/Y H:i') }}
                                </div>
                            @endif
                        </td>

                        {{-- MESIN --}}
                        <td class="py-4 px-4 sm:px-6 align-middle">
                            <div class="flex items-center gap-1.5 text-slate-700">
                                <i data-lucide="cpu" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                <span class="whitespace-nowrap">{{ $item->mesin?->nama_mesin ?? '-' }}</span>
                            </div>
                        </td>

                        {{-- GEDUNG --}}
                        <td class="py-4 px-4 sm:px-6 align-middle">
                            <div class="flex items-center gap-1.5 text-slate-700">
                                <i data-lucide="building-2" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                <span class="whitespace-nowrap">{{ $gedung?->nama_gedung ?? '-' }}</span>
                            </div>
                        </td>

                        {{-- LINE --}}
                        <td class="py-4 px-4 sm:px-6 align-middle">
                            <div class="flex items-center gap-1.5 text-slate-700">
                                <i data-lucide="git-branch" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                <span class="whitespace-nowrap">{{ $line?->nama_line_produksi ?? '-' }}</span>
                            </div>
                        </td>

                        {{-- SHIFT --}}
                        <td class="py-4 px-4 sm:px-6 align-middle">
                            @if($shiftLaporan)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-semibold bg-indigo-50 text-indigo-700 whitespace-nowrap">
                                    {{ $shiftLaporan->nama_shift }}
                                </span>
                                <div class="text-[10px] text-slate-400 mt-1 whitespace-nowrap">
                                    {{ substr($shiftLaporan->jam_mulai, 0, 5) }} – {{ substr($shiftLaporan->jam_selesai, 0, 5) }}
                                </div>
                            @else
                                <span class="text-slate-400 text-xs">-</span>
                            @endif
                        </td>

                        {{-- PELAPOR --}}
                        <td class="py-4 px-4 sm:px-6 align-middle">
                            <span class="text-slate-700 whitespace-nowrap">{{ $item->user?->nama_user ?? '-' }}</span>
                        </td>

                        {{-- STATUS --}}
                        <td class="py-4 px-4 sm:px-6 align-middle">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-700 whitespace-nowrap">
                                {{ $item->statusLabel() }}
                            </span>
                        </td>

                        {{-- AKSI --}}
                        <td class="py-4 px-4 sm:px-6 align-middle text-right">
                            <a href="{{ route('teknisi.laporan.show', $item) }}"
                               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold
                                      bg-slate-900 text-white hover:bg-slate-800 transition whitespace-nowrap">
                                <span>Buka Detail</span>
                                <i data-lucide="arrow-right" class="w-3 h-3"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="py-20 text-center">
                            <div class="flex flex-col items-center gap-3">
                                <div class="w-16 h-16 rounded-full bg-slate-100 flex items-center justify-center">
                                    <i data-lucide="inbox" class="w-8 h-8 text-slate-400"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-semibold text-slate-700">Antrean Kosong</p>
                                    <p class="text-xs text-slate-400 mt-1">Belum ada laporan yang perlu dikerjakan saat ini.</p>
                                </div>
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
    @if($laporan->hasPages())
        <div class="border-t border-slate-100 p-4 sm:px-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

                {{-- INFORMASI JUMLAH LAPORAN --}}
                <p class="text-xs text-slate-500">
                    Menampilkan
                    <span class="font-semibold text-slate-700">{{ $laporan->firstItem() ?? 0 }}</span>
                    sampai
                    <span class="font-semibold text-slate-700">{{ $laporan->lastItem() ?? 0 }}</span>
                    dari
                    <span class="font-semibold text-slate-700">{{ $laporan->total() }}</span>
                    laporan
                </p>

                {{-- NAVIGASI HALAMAN --}}
                <nav aria-label="Navigasi halaman antrean" class="flex flex-wrap items-center gap-1.5">

                    {{-- Sebelumnya --}}
                    @if($laporan->onFirstPage())
                        <span class="inline-flex cursor-not-allowed items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400 opacity-70">
                            <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            <span class="hidden sm:inline">Sebelumnya</span>
                        </span>
                    @else
                        <a href="{{ $laporan->appends(request()->query())->previousPageUrl() }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                            <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            <span class="hidden sm:inline">Sebelumnya</span>
                        </a>
                    @endif

                    {{-- Deretan Angka Halaman --}}
                    @foreach ($laporan->appends(request()->query())->getUrlRange(1, $laporan->lastPage()) as $page => $url)
                        @if ($page == $laporan->currentPage())
                            <span class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white min-w-[36px]">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $url }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 min-w-[36px]">
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach

                    {{-- Berikutnya --}}
                    @if($laporan->hasMorePages())
                        <a href="{{ $laporan->appends(request()->query())->nextPageUrl() }}" class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-800">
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
        </div>
    @endif

</div>

@endsection