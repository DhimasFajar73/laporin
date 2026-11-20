@extends('layouts.app')

@section('title', 'Riwayat Laporan')
@section('heading', 'Riwayat Laporan')

@section('content')

@php
    $isTeknisi = auth()->user()->role?->hak_akses === 'teknisi';
    $isOperator = auth()->user()->role?->hak_akses === 'operator';

    if ($isTeknisi) {
        $subtitle = 'Laporan yang pernah Anda kerjakan.';
    } elseif ($isOperator) {
        $subtitle = 'Laporan yang Anda buat.';
    } else {
        $subtitle = 'Daftar laporan.';
    }
@endphp

{{-- ============================================ --}}
{{-- PAGE HEADER                                   --}}
{{-- ============================================ --}}
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5 sm:mb-6">
    <div>
        <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Riwayat Laporan</h2>
        <p class="text-sm text-slate-500 mt-1">
            {{ $subtitle }}
        </p>
    </div>

    @if(auth()->user()->hasPermission('laporan.create'))
        <a href="{{ route('laporan.create') }}"
           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl
                  bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition shrink-0">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Buat Laporan</span>
        </a>
    @endif
</div>


{{-- ============================================ --}}
{{-- MAIN CARD                                     --}}
{{-- ============================================ --}}
<div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">

    {{-- ============================================ --}}
    {{-- TABEL LAPORAN                                 --}}
    {{-- ============================================ --}}
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50">
                <tr>
                    <th class="text-left py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Tiket</th>
                    <th class="text-left py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Mesin</th>

                    {{-- Kolom "Line" cuma buat operator --}}
                    @unless($isTeknisi)
                        <th class="text-left py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Line</th>
                    @endunless

                    <th class="text-left py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Urgensi</th>
                    <th class="text-left py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Status</th>
                    <th class="text-left py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                        {{ $isTeknisi ? 'Update Terakhir' : 'Tanggal' }}
                    </th>
                    <th class="text-right py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($laporan as $item)
                    @php
                        // Warna badge urgensi
                        $urgensi = strtolower($item->tingkat_urgensi ?? '');
                        if (str_contains($urgensi, 'kritis')) {
                            $urgensiClass = 'bg-red-50 text-red-700';
                            $urgensiDot   = 'bg-red-500';
                        } elseif (str_contains($urgensi, 'tinggi')) {
                            $urgensiClass = 'bg-orange-50 text-orange-700';
                            $urgensiDot   = 'bg-orange-500';
                        } elseif (str_contains($urgensi, 'sedang')) {
                            $urgensiClass = 'bg-amber-50 text-amber-700';
                            $urgensiDot   = 'bg-amber-500';
                        } elseif (str_contains($urgensi, 'rendah')) {
                            $urgensiClass = 'bg-green-50 text-green-700';
                            $urgensiDot   = 'bg-green-500';
                        } else {
                            $urgensiClass = 'bg-slate-100 text-slate-700';
                            $urgensiDot   = 'bg-slate-400';
                        }

                        // Warna badge status
                        $status = $item->status_laporan;
                        switch ($status) {
                            case 'selesai':
                                $statusClass = 'bg-green-50 text-green-700';
                                $statusDot   = 'bg-green-500';
                                break;
                            case 'ditolak_leader':
                                $statusClass = 'bg-red-50 text-red-700';
                                $statusDot   = 'bg-red-500';
                                break;
                            case 'menunggu_verifikasi_leader':
                            case 'menunggu_verifikasi_selesai':
                                $statusClass = 'bg-amber-50 text-amber-700';
                                $statusDot   = 'bg-amber-500';
                                break;
                            case 'sedang_diperbaiki':
                            case 'dalam_pengecekan':
                            case 'diambil_teknisi':
                                $statusClass = 'bg-indigo-50 text-indigo-700';
                                $statusDot   = 'bg-indigo-500';
                                break;
                            case 'menunggu_sparepart':
                            case 'perbaikan_ulang':
                                $statusClass = 'bg-orange-50 text-orange-700';
                                $statusDot   = 'bg-orange-500';
                                break;
                            default:
                                $statusClass = 'bg-blue-50 text-blue-700';
                                $statusDot   = 'bg-blue-500';
                        }
                    @endphp

                    <tr class="border-t border-slate-100 hover:bg-slate-50/60 transition">

                        {{-- TIKET --}}
                        <td class="py-3 px-3 sm:px-4 align-middle">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 rounded-lg bg-slate-900 flex items-center justify-center shrink-0">
                                    <i data-lucide="ticket" class="w-3.5 h-3.5 text-brand-300"></i>
                                </div>
                                <span class="font-semibold text-slate-900 font-mono whitespace-nowrap">
                                    {{ $item->nomor_tiket }}
                                </span>
                            </div>
                        </td>

                        {{-- MESIN --}}
                        <td class="py-3 px-3 sm:px-4 align-middle">
                            @if($item->mesin?->nama_mesin)
                                <div class="flex items-center gap-1.5 text-slate-700">
                                    <i data-lucide="cpu" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                    <span class="whitespace-nowrap">{{ $item->mesin->nama_mesin }}</span>
                                </div>
                            @else
                                <span class="text-slate-400 text-xs">-</span>
                            @endif
                        </td>

                        {{-- LINE (cuma buat non-teknisi) --}}
                        @unless($isTeknisi)
                            <td class="py-3 px-3 sm:px-4 align-middle">
                                @if($item->line?->nama_line_produksi)
                                    <div class="flex items-center gap-1.5 text-slate-600">
                                        <i data-lucide="git-branch" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                        <span class="whitespace-nowrap">{{ $item->line->nama_line_produksi }}</span>
                                    </div>
                                @else
                                    <span class="text-slate-400 text-xs">-</span>
                                @endif
                            </td>
                        @endunless

                        {{-- URGENSI --}}
                        <td class="py-3 px-3 sm:px-4 align-middle">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold
                                         {{ $urgensiClass }} whitespace-nowrap">
                                <span class="w-1.5 h-1.5 rounded-full {{ $urgensiDot }}"></span>
                                {{ $item->urgencyLabel() }}
                            </span>
                        </td>

                        {{-- STATUS --}}
                        <td class="py-3 px-3 sm:px-4 align-middle">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold
                                         {{ $statusClass }} whitespace-nowrap">
                                <span class="w-1.5 h-1.5 rounded-full {{ $statusDot }}"></span>
                                {{ $item->statusLabel() }}
                            </span>
                        </td>

                        {{-- TANGGAL / UPDATE --}}
                        <td class="py-3 px-3 sm:px-4 align-middle">
                            @php
                                $tanggal = $isTeknisi ? $item->updated_at : $item->tanggal_lapor;
                            @endphp
                            @if($tanggal)
                                <div class="flex items-center gap-1.5 text-slate-600 whitespace-nowrap">
                                    <i data-lucide="calendar" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                    <span class="text-xs">{{ $tanggal->format('d-m-Y H:i') }}</span>
                                </div>
                            @else
                                <span class="text-slate-400 text-xs">-</span>
                            @endif
                        </td>

                        {{-- AKSI --}}
                        <td class="py-3 px-3 sm:px-4 align-middle text-right">
                            <div class="inline-flex items-center gap-2">

                                <a href="{{ route('laporan.show', $item) }}"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold
                                          bg-slate-900 text-white hover:bg-slate-800 transition">
                                    <i data-lucide="eye" class="w-3 h-3"></i>
                                    <span>Detail</span>
                                </a>

                                {{-- Tombol "Perbaiki" cuma buat operator & status ditolak_leader --}}
                                @if (!$isTeknisi && $item->status_laporan === 'ditolak_leader')
                                    <a href="{{ route('laporan.edit', $item) }}"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold
                                              bg-amber-50 text-amber-700 border border-amber-200
                                              hover:bg-amber-100 transition">
                                        <i data-lucide="pencil" class="w-3 h-3"></i>
                                        <span>Perbaiki</span>
                                    </a>
                                @endif

                            </div>
                        </td>

                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-12 text-center">
                            <div class="flex flex-col items-center gap-3 text-slate-400">
                                <div class="w-16 h-16 rounded-full bg-slate-100 flex items-center justify-center">
                                    <i data-lucide="inbox" class="w-8 h-8"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-semibold text-slate-600">
                                        @if($isTeknisi)
                                            Belum ada laporan yang dikerjakan
                                        @else
                                            Belum ada laporan
                                        @endif
                                    </p>
                                    <p class="text-xs mt-1">
                                        @if($isTeknisi)
                                            Laporan yang Anda kerjakan akan muncul di sini.
                                        @else
                                            Laporan yang Anda buat akan muncul di sini.
                                        @endif
                                    </p>
                                </div>

                                @if(!$isTeknisi && auth()->user()->hasPermission('laporan.create'))
                                    <a href="{{ route('laporan.create') }}"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold
                                              bg-slate-900 text-white hover:bg-slate-800 transition mt-1">
                                        <i data-lucide="plus" class="w-3 h-3"></i>
                                        <span>Buat Laporan Pertama</span>
                                    </a>
                                @endif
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
        <div class="mt-0 flex flex-col gap-4 border-t border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between">
            
            <p class="text-xs text-slate-500">
                Menampilkan
                <span class="font-semibold text-slate-700">{{ $laporan->firstItem() ?? 0 }}</span>
                sampai
                <span class="font-semibold text-slate-700">{{ $laporan->lastItem() ?? 0 }}</span>
                dari
                <span class="font-semibold text-slate-700">{{ $laporan->total() }}</span>
                laporan
            </p>

            <nav aria-label="Navigasi halaman riwayat laporan" class="flex flex-wrap items-center gap-1.5">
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
    @endif

</div>

@endsection