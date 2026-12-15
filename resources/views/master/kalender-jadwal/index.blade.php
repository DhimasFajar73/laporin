@extends('layouts.app')

@section('title', 'Kalender Jadwal Rotasi')
@section('heading', 'Kalender Jadwal Rotasi')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- ============================================ --}}
    {{-- HERO                                          --}}
    {{-- ============================================ --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-blue-50/60 p-5 shadow-sm sm:p-8 lg:p-10">
        <div data-parallax="-40" class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 rounded-full bg-blue-200/50 blur-3xl sm:h-72 sm:w-72"></div>
        <div data-parallax="30" class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-emerald-200/40 blur-3xl sm:h-72 sm:w-72"></div>
        <div data-parallax="-20" class="pointer-events-none absolute left-10 top-10 h-32 w-32 rounded-full bg-purple-200/40 blur-2xl"></div>

        <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <div data-reveal class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 px-3 py-1.5 text-xs font-medium text-slate-600 backdrop-blur-md">
                    <i data-lucide="calendar-range" class="h-3.5 w-3.5"></i>
                    Jadwal 7 Hari ke Depan
                </div>

                <h2 data-split class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    Kalender Jadwal Rotasi
                </h2>
                <p data-reveal class="mt-3 text-sm text-slate-500 sm:text-base">
                    Jadwal shift semua anggota per grup rotasi.
                </p>
            </div>
        </div>
    </section>

    {{-- ============================================ --}}
    {{-- MAIN CARD                                     --}}
    {{-- ============================================ --}}
    <section class="rounded-3xl border border-slate-200/70 bg-white shadow-sm">
        <div class="p-4 sm:p-6">

            {{-- FILTER GRUP ROTASI --}}
            <form method="GET" action="{{ route('master.kalender-jadwal.index') }}" class="mb-6 rounded-2xl border border-slate-200 bg-slate-50/50 p-3">
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    
                    <div class="relative flex-1">
                        <i data-lucide="filter" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400 z-10"></i>
                        <select id="jadwal" name="jadwal" 
                                class="w-full appearance-none rounded-xl border border-slate-200 bg-white py-2.5 pl-11 pr-10 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                            <option value="">— Semua Grup Rotasi —</option>
                            @foreach($jadwalAktif as $j)
                                <option value="{{ $j->id_jadwal_rotasi }}" {{ (int) $jadwalDipilih === $j->id_jadwal_rotasi ? 'selected' : '' }}>
                                    {{ $j->nama_jadwal }}
                                </option>
                            @endforeach
                        </select>
                        <i data-lucide="chevron-down" class="pointer-events-none absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <button type="submit" class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-slate-900 px-6 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">
                            <i data-lucide="search" class="h-4 w-4"></i>
                            <span>Tampilkan</span>
                        </button>

                        @if($jadwalDipilih)
                            <a href="{{ route('master.kalender-jadwal.index') }}" title="Reset Filter"
                               class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white p-2.5 text-slate-500 transition hover:bg-slate-100 hover:text-slate-900">
                                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                            </a>
                        @endif
                    </div>

                </div>
            </form>

            {{-- TABEL KALENDER JADWAL --}}
            <div class="-mx-4 overflow-x-auto border-t border-slate-100 sm:mx-0">
                <table class="table-standard w-full min-w-[1000px] text-sm sm:min-w-0">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Nama</th>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Grup</th>
                            @for($i = 0; $i < 7; $i++)
                                @php $tgl = \Carbon\Carbon::today()->addDays($i); @endphp
                                <th class="px-2 py-3 text-center text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                                    {{ $tgl->translatedFormat('D') }}<br>
                                    <span class="text-[9px] font-normal text-slate-400">{{ $tgl->format('d/m') }}</span>
                                </th>
                            @endfor
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($kalender as $row)
                            <tr class="border-t border-slate-100 transition hover:bg-slate-50/60">
                                
                                {{-- NAMA KARYAWAN --}}
                                <td class="px-4 py-4 align-middle">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900 text-sm font-semibold text-brand-300">
                                            {{ strtoupper(substr($row['anggota']->user->nama_user ?? '?', 0, 1)) }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="truncate font-semibold text-slate-900">
                                                {{ $row['anggota']->user->nama_user ?? '-' }}
                                            </div>
                                            <div class="text-xs text-slate-500 truncate">
                                                NIK: {{ $row['anggota']->user->nik ?? '-' }}
                                                @if(!$row['anggota']->user?->status_aktif)
                                                    <span class="text-red-500 font-semibold ml-1">· Nonaktif</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                {{-- GRUP ROTASI --}}
                                <td class="px-4 py-4 align-middle">
                                    <span class="inline-flex items-center rounded-full bg-indigo-50 px-2.5 py-1 text-[10px] font-semibold text-indigo-700 whitespace-nowrap">
                                        {{ $row['jadwal']->nama_jadwal }}
                                    </span>
                                </td>

                                {{-- 7 HARI SHIFT --}}
                                @foreach($row['hari'] as $item)
                                    <td class="px-2 py-4 align-middle text-center">
                                        @if($item['shift'])
                                            <span class="inline-flex items-center justify-center rounded-lg px-2.5 py-1.5 text-[10px] font-semibold text-white whitespace-nowrap shadow-sm"
                                                  style="background-color: {{ $item['shift']->warna ?? '#6366f1' }};">
                                                {{ $item['shift']->nama_shift }}
                                            </span>
                                        @else
                                            <span class="text-slate-300">—</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-14 text-center">
                                    <div class="flex flex-col items-center gap-2 text-slate-400">
                                        <span class="flex h-16 w-16 items-center justify-center rounded-3xl bg-slate-50">
                                            <i data-lucide="calendar-x" class="h-8 w-8"></i>
                                        </span>
                                        <p class="text-sm">Belum ada anggota di grup rotasi mana pun.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- PAGINATION --}}
            @if(method_exists($kalender, 'hasPages') && $kalender->hasPages())
                <div class="mt-5 flex flex-col gap-4 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-slate-500">
                        Menampilkan <span class="font-semibold text-slate-700">{{ $kalender->firstItem() ?? 0 }}</span>
                        sampai <span class="font-semibold text-slate-700">{{ $kalender->lastItem() ?? 0 }}</span>
                        dari <span class="font-semibold text-slate-700">{{ $kalender->total() }}</span> anggota
                    </p>

                    <nav aria-label="Navigasi halaman kalender" class="flex flex-wrap items-center gap-2">
                        @if($kalender->onFirstPage())
                            <span class="inline-flex cursor-not-allowed items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400">
                                <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            </span>
                        @else
                            <a href="{{ $kalender->appends(request()->query())->previousPageUrl() }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            </a>
                        @endif

                        <div class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-1.5">
                            <span class="text-xs text-slate-500">Hal</span>
                            <input type="number" id="page-input" value="{{ $kalender->currentPage() }}" min="1" max="{{ $kalender->lastPage() }}"
                                   onkeypress="if(event.key === 'Enter') { event.preventDefault(); goToPage(this.value, {{ $kalender->lastPage() }}); }"
                                   class="w-12 border-0 bg-transparent p-0 text-center text-xs font-bold text-slate-900 focus:outline-none focus:ring-0 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                            <span class="text-xs text-slate-500">dari {{ $kalender->lastPage() }}</span>
                            <button type="button" onclick="goToPage(document.getElementById('page-input').value, {{ $kalender->lastPage() }})" class="ml-1 rounded-lg bg-slate-100 p-1 text-slate-600 hover:bg-slate-200 hover:text-slate-900 transition">
                                <i data-lucide="corner-down-left" class="h-3 w-3"></i>
                            </button>
                        </div>

                        @if($kalender->hasMorePages())
                            <a href="{{ $kalender->appends(request()->query())->nextPageUrl() }}" class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-800">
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
    </script>
@endpush