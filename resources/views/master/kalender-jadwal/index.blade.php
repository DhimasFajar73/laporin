@extends('layouts.app')

@section('title', 'Kalender Jadwal Rotasi')
@section('heading', 'Kalender Jadwal Rotasi')

@section('content')

{{-- ============================================ --}}
{{-- PAGE HEADER                                   --}}
{{-- ============================================ --}}
<div class="mb-5 sm:mb-6">
    <div>
        <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Kalender Jadwal Rotasi</h2>
        <p class="text-sm text-slate-500 mt-1">
            Jadwal shift semua anggota per grup rotasi, 7 hari ke depan.
        </p>
    </div>
</div>

{{-- ============================================ --}}
{{-- FILTER GRUP ROTASI                            --}}
{{-- ============================================ --}}
<div class="rounded-2xl bg-white border border-slate-200 overflow-hidden mb-4 sm:mb-5">
    <div class="p-4 sm:p-5">
        <form method="GET" class="flex flex-col sm:flex-row items-stretch sm:items-end gap-3">
            <div class="flex-1">
                <label for="jadwal" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Filter Grup Rotasi
                </label>
                <div class="relative">
                    <i data-lucide="calendar-days" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none z-10"></i>
                    <select id="jadwal" name="jadwal" onchange="this.form.submit()"
                            class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                                   focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition appearance-none">
                        <option value="">— Semua Grup —</option>
                        @foreach($jadwalAktif as $j)
                            <option value="{{ $j->id_jadwal_rotasi }}"
                                {{ (int) $jadwalDipilih === $j->id_jadwal_rotasi ? 'selected' : '' }}>
                                {{ $j->nama_jadwal }}
                            </option>
                        @endforeach
                    </select>
                    <i data-lucide="chevron-down" class="absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                </div>
            </div>
            @if($jadwalDipilih)
                <div>
                    <a href="{{ route('master.kalender-jadwal.index') }}" 
                       class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl
                              border border-slate-200 bg-white text-sm font-semibold text-slate-600
                              hover:bg-slate-50 transition shrink-0 h-[42px]">
                        <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                        <span>Reset Filter</span>
                    </a>
                </div>
            @endif
        </form>
    </div>
</div>

{{-- ============================================ --}}
{{-- TABEL KALENDER JADWAL                         --}}
{{-- ============================================ --}}
<div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm min-w-[900px]">
            <thead class="bg-slate-50 border-b border-slate-200">
                <tr>
                    <th class="text-left py-3 px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Nama</th>
                    <th class="text-left py-3 px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Grup</th>
                    @for($i = 0; $i < 7; $i++)
                        @php $tgl = \Carbon\Carbon::today()->addDays($i); @endphp
                        <th class="text-center py-3 px-2 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                            {{ $tgl->translatedFormat('D') }}<br>
                            <span class="text-[9px] text-slate-400 font-normal">{{ $tgl->format('d/m') }}</span>
                        </th>
                    @endfor
                </tr>
            </thead>

            <tbody>
                @forelse($kalender as $row)
                    <tr class="border-b border-slate-100 hover:bg-slate-50/60 transition">
                        
                        {{-- NAMA --}}
                        <td class="py-3 px-4 align-middle">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-8 h-8 rounded-lg bg-slate-900 flex items-center justify-center text-brand-300 font-semibold text-xs shrink-0">
                                    {{ strtoupper(substr($row['anggota']->user->nama_user ?? '?', 0, 1)) }}
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-slate-900 truncate">
                                        {{ $row['anggota']->user->nama_user ?? '-' }}
                                    </p>
                                    <p class="text-[10px] text-slate-500 truncate">
                                        NIK: {{ $row['anggota']->user->nik ?? '-' }}
                                        @if(!$row['anggota']->user?->status_aktif)
                                            <span class="text-red-500 font-semibold ml-1">· User nonaktif</span>
                                        @endif
                                    </p>
                                </div>
                            </div>
                        </td>

                        {{-- GRUP --}}
                        <td class="py-3 px-4 align-middle">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-semibold bg-indigo-50 text-indigo-700 whitespace-nowrap">
                                {{ $row['jadwal']->nama_jadwal }}
                            </span>
                        </td>

                        {{-- 7 HARI SHIFT --}}
                        @foreach($row['hari'] as $item)
                            <td class="py-3 px-2 align-middle text-center">
                                @if($item['shift'])
                                    <span class="inline-flex items-center justify-center px-2.5 py-1.5 rounded-lg text-[10px] font-semibold text-white whitespace-nowrap shadow-sm"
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
                        <td colspan="9" class="py-12 text-center">
                            <div class="flex flex-col items-center gap-2 text-slate-400">
                                <i data-lucide="calendar-x" class="w-10 h-10"></i>
                                <p class="text-sm">Belum ada anggota di grup rotasi mana pun.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- ============================================ --}}
    {{-- PAGINATION (Jika data banyak)                --}}
    {{-- ============================================ --}}
    {{-- Cek apakah variabel $kalender memiliki method hasPages (artinya hasil paginate) --}}
    @if(method_exists($kalender, 'hasPages') && $kalender->hasPages())
        <div class="mt-0 flex flex-col gap-4 border-t border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between">
            
            <p class="text-xs text-slate-500">
                Menampilkan
                <span class="font-semibold text-slate-700">{{ $kalender->firstItem() ?? 0 }}</span>
                sampai
                <span class="font-semibold text-slate-700">{{ $kalender->lastItem() ?? 0 }}</span>
                dari
                <span class="font-semibold text-slate-700">{{ $kalender->total() }}</span>
                anggota
            </p>

            <nav aria-label="Navigasi halaman kalender" class="flex flex-wrap items-center gap-1.5">
                {{-- Sebelumnya --}}
                @if($kalender->onFirstPage())
                    <span class="inline-flex cursor-not-allowed items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400 opacity-70">
                        <i data-lucide="chevron-left" class="h-4 w-4"></i>
                        <span class="hidden sm:inline">Sebelumnya</span>
                    </span>
                @else
                    <a href="{{ $kalender->appends(request()->query())->previousPageUrl() }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                        <i data-lucide="chevron-left" class="h-4 w-4"></i>
                        <span class="hidden sm:inline">Sebelumnya</span>
                    </a>
                @endif

                {{-- Angka --}}
                @foreach ($kalender->appends(request()->query())->getUrlRange(1, $kalender->lastPage()) as $page => $url)
                    @if ($page == $kalender->currentPage())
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
                @if($kalender->hasMorePages())
                    <a href="{{ $kalender->appends(request()->query())->nextPageUrl() }}" class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-800">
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