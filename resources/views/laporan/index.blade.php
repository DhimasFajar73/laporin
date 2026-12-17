@extends('layouts.app')

@section('title', 'Riwayat Laporan')
@section('heading', 'Riwayat Laporan')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')

@php
    $isTeknisi = auth()->user()->role?->hak_akses === 'teknisi';
    $isOperator = auth()->user()->role?->hak_akses === 'operator';

    if ($isTeknisi) $subtitle = 'Laporan yang pernah Anda kerjakan.';
    elseif ($isOperator) $subtitle = 'Laporan yang Anda buat.';
    else $subtitle = 'Daftar laporan.';

    // Ambil value filter dari request (agar tidak hilang saat searching)
    $search = request('search');
    $statusFilter = request('status');
    $urgencyFilter = request('urgency');
    $hasFilter = $search || $statusFilter || $urgencyFilter;
@endphp

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- ============================================ --}}
    {{-- HERO                                          --}}
    {{-- ============================================ --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-blue-50/60 p-5 shadow-sm sm:p-8 lg:p-10">
        <div data-parallax="-40" class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 rounded-full bg-blue-200/50 blur-3xl sm:h-72 sm:w-72"></div>
        <div data-parallax="30" class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-emerald-200/40 blur-3xl sm:h-72 sm:w-72"></div>

        <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <div data-reveal class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 px-3 py-1.5 text-xs font-medium text-slate-600 backdrop-blur-md">
                    <i data-lucide="history" class="h-3.5 w-3.5"></i>
                    {{ $laporan->total() }} laporan terdaftar
                </div>

                <h2 data-split class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    Riwayat Laporan
                </h2>
                <p data-reveal class="mt-3 text-sm text-slate-500 sm:text-base">
                    {{ $subtitle }}
                </p>
            </div>

            @if(auth()->user()->hasPermission('laporan.create'))
                <a data-reveal href="{{ route('laporan.create') }}"
                   class="inline-flex shrink-0 items-center justify-center gap-2 self-start rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-slate-900/15 transition hover:-translate-y-0.5 hover:bg-slate-800 lg:self-auto">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    <span>Buat Laporan</span>
                </a>
            @endif
        </div>
    </section>

    {{-- ============================================ --}}
    {{-- MAIN CARD & TABEL                             --}}
    {{-- ============================================ --}}
    <section class="rounded-3xl border border-slate-200/70 bg-white shadow-sm">
        <div class="p-4 sm:p-6">

            {{-- ============================================ --}}
            {{-- SEARCH & FILTER                               --}}
            {{-- ============================================ --}}
            <form method="GET" action="{{ route('laporan.index') }}" class="mb-6 rounded-2xl border border-slate-200 bg-slate-50/50 p-3">
                <div class="flex flex-col xl:flex-row items-stretch xl:items-center gap-3">
                    
                    {{-- PENCARIAN --}}
                    <div class="relative flex-1">
                        <i data-lucide="search" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input type="text" name="search" value="{{ $search }}" placeholder="Cari no. tiket, mesin, atau deskripsi..."
                               autocomplete="off"
                               class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-11 pr-4 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                    </div>

                    {{-- FILTER STATUS --}}
                    <div class="relative w-full xl:w-48 shrink-0">
                        <i data-lucide="activity" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400 z-10"></i>
                        <select name="status" class="w-full appearance-none rounded-xl border border-slate-200 bg-white py-2.5 pl-11 pr-10 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                            <option value="">Semua Status</option>
                            <option value="menunggu_verifikasi_leader" {{ $statusFilter == 'menunggu_verifikasi_leader' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                            <option value="disetujui_leader" {{ $statusFilter == 'disetujui_leader' ? 'selected' : '' }}>Disetujui Leader</option>
                            <option value="diambil_teknisi" {{ $statusFilter == 'diambil_teknisi' ? 'selected' : '' }}>Diambil Teknisi</option>
                            <option value="dalam_pengecekan" {{ $statusFilter == 'dalam_pengecekan' ? 'selected' : '' }}>Dalam Pengecekan</option>
                            <option value="sedang_diperbaiki" {{ $statusFilter == 'sedang_diperbaiki' ? 'selected' : '' }}>Sedang Diperbaiki</option>
                            <option value="menunggu_sparepart" {{ $statusFilter == 'menunggu_sparepart' ? 'selected' : '' }}>Menunggu Sparepart</option>
                            <option value="menunggu_verifikasi_selesai" {{ $statusFilter == 'menunggu_verifikasi_selesai' ? 'selected' : '' }}>Verifikasi Akhir</option>
                            <option value="selesai" {{ $statusFilter == 'selesai' ? 'selected' : '' }}>Selesai</option>
                            <option value="ditolak_leader" {{ $statusFilter == 'ditolak_leader' ? 'selected' : '' }}>Ditolak Leader</option>
                        </select>
                        <i data-lucide="chevron-down" class="pointer-events-none absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    </div>

                    {{-- FILTER URGENSI --}}
                    <div class="relative w-full xl:w-48 shrink-0">
                        <i data-lucide="alert-triangle" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400 z-10"></i>
                        <select name="urgency" class="w-full appearance-none rounded-xl border border-slate-200 bg-white py-2.5 pl-11 pr-10 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                            <option value="">Semua Urgensi</option>
                            <option value="kritis" {{ $urgencyFilter == 'kritis' ? 'selected' : '' }}>Kritis</option>
                            <option value="tinggi" {{ $urgencyFilter == 'tinggi' ? 'selected' : '' }}>Tinggi</option>
                            <option value="sedang" {{ $urgencyFilter == 'sedang' ? 'selected' : '' }}>Sedang</option>
                            <option value="rendah" {{ $urgencyFilter == 'rendah' ? 'selected' : '' }}>Rendah</option>
                        </select>
                        <i data-lucide="chevron-down" class="pointer-events-none absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    </div>

                    {{-- TOMBOL AKSI --}}
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="submit" class="inline-flex w-full xl:w-auto items-center justify-center gap-2 rounded-xl bg-slate-900 px-6 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">
                            <i data-lucide="filter" class="h-4 w-4"></i>
                            <span>Terapkan</span>
                        </button>

                        @if($hasFilter)
                            <a href="{{ route('laporan.index') }}" title="Reset Filter"
                               class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white p-2.5 text-slate-500 transition hover:bg-slate-100 hover:text-slate-900">
                                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                            </a>
                        @endif
                    </div>

                </div>
            </form>
            
            <div class="-mx-4 overflow-x-auto border-t border-slate-100 sm:mx-0">
                <table class="table-standard w-full min-w-[900px] text-sm sm:min-w-0">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Tiket</th>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Mesin</th>
                            @unless($isTeknisi)
                                <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Line</th>
                            @endunless
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Urgensi</th>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Status</th>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                                {{ $isTeknisi ? 'Update' : 'Tanggal' }}
                            </th>
                            <th class="px-4 py-3 text-right text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($laporan as $item)
                            @php
                                $urgensi = strtolower($item->tingkat_urgensi ?? '');
                                $urgensiClass = 'bg-slate-100 text-slate-700'; $urgensiDot = 'bg-slate-400';
                                if (str_contains($urgensi, 'kritis')) { $urgensiClass = 'bg-red-50 text-red-700'; $urgensiDot = 'bg-red-500'; }
                                elseif (str_contains($urgensi, 'tinggi')) { $urgensiClass = 'bg-orange-50 text-orange-700'; $urgensiDot = 'bg-orange-500'; }
                                elseif (str_contains($urgensi, 'sedang')) { $urgensiClass = 'bg-amber-50 text-amber-700'; $urgensiDot = 'bg-amber-500'; }
                                elseif (str_contains($urgensi, 'rendah')) { $urgensiClass = 'bg-green-50 text-green-700'; $urgensiDot = 'bg-green-500'; }

                                $status = $item->status_laporan;
                                $statusClass = 'bg-blue-50 text-blue-700'; $statusDot = 'bg-blue-500';
                                switch ($status) {
                                    case 'selesai': $statusClass = 'bg-green-50 text-green-700'; $statusDot = 'bg-green-500'; break;
                                    case 'ditolak_leader': $statusClass = 'bg-red-50 text-red-700'; $statusDot = 'bg-red-500'; break;
                                    case 'menunggu_verifikasi_leader':
                                    case 'menunggu_verifikasi_selesai': $statusClass = 'bg-amber-50 text-amber-700'; $statusDot = 'bg-amber-500'; break;
                                    case 'sedang_diperbaiki':
                                    case 'dalam_pengecekan':
                                    case 'diambil_teknisi': $statusClass = 'bg-indigo-50 text-indigo-700'; $statusDot = 'bg-indigo-500'; break;
                                    case 'menunggu_sparepart':
                                    case 'perbaikan_ulang': $statusClass = 'bg-orange-50 text-orange-700'; $statusDot = 'bg-orange-500'; break;
                                }
                            @endphp

                            <tr class="border-t border-slate-100 transition hover:bg-slate-50/60">
                                {{-- TIKET --}}
                                <td class="px-4 py-4 align-middle">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900 text-brand-300">
                                            <i data-lucide="ticket" class="h-5 w-5"></i>
                                        </div>
                                        <span class="font-mono font-semibold text-slate-900 whitespace-nowrap">{{ $item->nomor_tiket }}</span>
                                    </div>
                                </td>

                                {{-- MESIN --}}
                                <td class="px-4 py-4 align-middle">
                                    @if($item->mesin?->nama_mesin)
                                        <div class="flex items-center gap-1.5 text-slate-700 text-sm">
                                            <i data-lucide="cpu" class="h-4 w-4 text-slate-400 shrink-0"></i>
                                            <span class="truncate max-w-[150px]">{{ $item->mesin->nama_mesin }}</span>
                                        </div>
                                    @else
                                        <span class="text-slate-400 text-sm">-</span>
                                    @endif
                                </td>

                                {{-- LINE --}}
                                @unless($isTeknisi)
                                    <td class="px-4 py-4 align-middle">
                                        @if($item->line?->nama_line_produksi)
                                            <div class="flex items-center gap-1.5 text-slate-600 text-sm">
                                                <i data-lucide="git-branch" class="h-4 w-4 text-slate-400 shrink-0"></i>
                                                <span class="truncate max-w-[150px]">{{ $item->line->nama_line_produksi }}</span>
                                            </div>
                                        @else
                                            <span class="text-slate-400 text-sm">-</span>
                                        @endif
                                    </td>
                                @endunless

                                {{-- URGENSI --}}
                                <td class="px-4 py-4 align-middle">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-semibold {{ $urgensiClass }} whitespace-nowrap">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $urgensiDot }}"></span>
                                        {{ $item->urgencyLabel() }}
                                    </span>
                                </td>

                                {{-- STATUS --}}
                                <td class="px-4 py-4 align-middle">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-semibold {{ $statusClass }} whitespace-nowrap">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $statusDot }}"></span>
                                        {{ $item->statusLabel() }}
                                    </span>
                                </td>

                                {{-- TANGGAL --}}
                                <td class="px-4 py-4 align-middle whitespace-nowrap">
                                    @php $tanggal = $isTeknisi ? $item->updated_at : $item->tanggal_lapor; @endphp
                                    @if($tanggal)
                                        <div class="flex items-center gap-1.5 text-slate-600 text-xs">
                                            <i data-lucide="calendar" class="h-3.5 w-3.5 text-slate-400 shrink-0"></i>
                                            <span>{{ $tanggal->format('d-m-Y H:i') }}</span>
                                        </div>
                                    @else
                                        <span class="text-slate-400 text-xs">-</span>
                                    @endif
                                </td>

                                {{-- AKSI --}}
                                <td class="px-4 py-4 align-middle text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('laporan.show', $item) }}" class="inline-flex items-center gap-1 rounded-xl bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-slate-800">
                                            <i data-lucide="eye" class="h-3 w-3"></i>
                                            <span>Detail</span>
                                        </a>
                                        @if ($item->id_user === auth()->id() && $item->status_laporan === 'ditolak_leader')
                                            <a href="{{ route('laporan.edit', $item) }}" class="inline-flex items-center gap-1 rounded-xl border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700 transition hover:bg-amber-100">
                                                <i data-lucide="pencil" class="h-3 w-3"></i>
                                                <span>Perbaiki &amp; Kirim Ulang</span>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $isTeknisi ? 6 : 7 }}" class="py-14 text-center">
                                    <div class="flex flex-col items-center gap-2 text-slate-400">
                                        <span class="flex h-16 w-16 items-center justify-center rounded-3xl bg-slate-50">
                                            <i data-lucide="inbox" class="h-8 w-8"></i>
                                        </span>
                                        <p class="text-sm">
                                            @if($hasFilter)
                                                Tidak ada laporan yang sesuai dengan filter.
                                            @elseif($isTeknisi)
                                                Belum ada laporan yang dikerjakan.
                                            @else
                                                Belum ada laporan.
                                            @endif
                                        </p>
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
                        Menampilkan <span class="font-semibold text-slate-700">{{ $laporan->firstItem() ?? 0 }}</span>
                        sampai <span class="font-semibold text-slate-700">{{ $laporan->lastItem() ?? 0 }}</span>
                        dari <span class="font-semibold text-slate-700">{{ $laporan->total() }}</span> laporan
                    </p>

                    <nav aria-label="Navigasi halaman laporan" class="flex flex-wrap items-center gap-2">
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
                            <button type="button" onclick="goToPage(document.getElementById('page-input').value, {{ $laporan->lastPage() }})" class="ml-1 rounded-lg bg-slate-100 p-1 text-slate-600 hover:bg-slate-200 hover:text-slate-900 transition">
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
            
            // Ambil URL saat ini dan ubah param page, tapi biarkan filter lain tetap ada
            const url = new URL(window.location.href);
            url.searchParams.set('page', targetPage);
            window.location.href = url.toString();
        }
    </script>
@endpush