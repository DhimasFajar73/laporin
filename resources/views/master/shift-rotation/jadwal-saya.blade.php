@extends('layouts.app')

@section('title', 'Jadwal Rotasi Saya')
@section('heading', 'Jadwal Rotasi Saya')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')
@php
    $authUser = auth()->user();
    $userAktif = (bool) $authUser->status_aktif;
    $card = 'rounded-3xl border border-slate-200/70 bg-white shadow-sm';
@endphp

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- ============ HERO ============ --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-indigo-50/60 p-5 sm:p-8 lg:p-10 shadow-sm">
        <div data-parallax="-40" class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 sm:h-72 sm:w-72 rounded-full bg-indigo-200/50 blur-3xl"></div>
        <div data-parallax="30" class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 sm:h-72 sm:w-72 rounded-full bg-emerald-200/40 blur-3xl"></div>
        <div data-parallax="-20" class="pointer-events-none absolute top-10 left-10 h-32 w-32 rounded-full bg-amber-200/40 blur-2xl"></div>

        <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <div data-reveal class="glass-chip inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 px-3 py-1.5 text-xs font-medium text-slate-600">
                    <i data-lucide="calendar-days" class="h-3.5 w-3.5"></i>
                    Rotasi Shift
                </div>

                <h2 data-split class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    Jadwal Rotasi Saya
                </h2>
                <p data-reveal class="mt-3 text-sm text-slate-500 sm:text-base">
                    Pantau shift kamu saat ini dan jadwal ke depan.
                </p>
            </div>

            {{-- Jam & tanggal realtime (diupdate oleh script jam di layout) --}}
            <div data-reveal class="glass-chip flex items-center gap-4 self-start rounded-3xl border border-white/80 bg-white/70 px-4 py-3 shadow-sm lg:self-auto">
                <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-slate-900">
                    <i data-lucide="clock" class="h-5 w-5 text-white"></i>
                </span>
                <div class="leading-tight">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Hari Ini</p>
                    <p class="text-xl font-extrabold tabular-nums text-slate-900">
                        <span data-clock="time">{{ now()->format('H:i:s') }}</span>
                        <span data-clock="tz" class="ml-0.5 text-[10px] font-semibold text-slate-400"></span>
                    </p>
                    <p data-clock="date" class="text-xs font-medium text-slate-500">{{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}</p>
                </div>
            </div>
        </div>
    </section>

    @if($anggotaRotasi->isEmpty())
        {{-- ============ KOSONG ============ --}}
        <div data-reveal class="{{ $card }} relative overflow-hidden px-6 py-14 text-center sm:py-20">
            <div class="pointer-events-none absolute left-1/2 top-0 h-48 w-48 -translate-x-1/2 rounded-full bg-slate-200/60 blur-3xl"></div>
            <div class="relative">
                <div class="mx-auto mb-5 flex h-20 w-20 items-center justify-center rounded-3xl border border-slate-100 bg-slate-50">
                    <i data-lucide="calendar-x" class="h-10 w-10 text-slate-400"></i>
                </div>
                <h3 data-split class="text-lg font-bold text-slate-900 sm:text-xl">Belum Ada Jadwal</h3>
                <p class="mx-auto mt-2 max-w-md text-sm text-slate-500">
                    Kamu belum terdaftar di grup rotasi mana pun. Hubungi admin atau leader area untuk dimasukkan ke dalam jadwal shift.
                </p>
            </div>
        </div>
    @else
        <div class="space-y-4 sm:space-y-5 lg:space-y-6">
            @foreach($anggotaRotasi as $anggota)
                @php
                    $jadwal = $anggota->jadwalRotasi;
                    $shift = $shiftSekarang[$anggota->id_anggota_rotasi] ?? null;
                    $warnaShift = $shift->warna ?? '#6366f1';

                    // Hitung statistik 7 hari
                    $stats = [];
                    $shiftColors = [];
                    $timeline = [];
                    for ($i = 0; $i < 7; $i++) {
                        $tgl = \Carbon\Carbon::today()->addDays($i);
                        $s = app(\App\Services\ShiftRotationService::class)->calculateForMember($anggota, $tgl);
                        $timeline[] = ['tgl' => $tgl, 'shift' => $s];
                        if ($s) {
                            $stats[$s->nama_shift] = ($stats[$s->nama_shift] ?? 0) + 1;
                            $shiftColors[$s->nama_shift] = $s->warna ?? '#6366f1';
                        }
                    }
                    $hariKerja = array_sum($stats);
                    $tampilkanJadwal = $jadwal->status_aktif && $userAktif;
                @endphp

                <section data-reveal class="{{ $card }} overflow-hidden">

                    {{-- HEADER GRUP --}}
                    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white p-4 sm:p-6">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl border border-slate-200 bg-white">
                                <i data-lucide="layers" class="h-5 w-5 text-indigo-500"></i>
                            </span>
                            <div class="min-w-0">
                                <h3 data-split class="text-lg font-extrabold text-slate-900 sm:text-xl">{{ $jadwal->nama_jadwal }}</h3>
                                <p class="mt-0.5 text-xs font-medium text-slate-500">
                                    Interval {{ $jadwal->interval_hari }} hari · Dimulai {{ \Carbon\Carbon::parse($jadwal->tanggal_mulai)->translatedFormat('d M Y') }}
                                </p>
                            </div>
                        </div>

                        <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider {{ $jadwal->status_aktif ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                            <span class="h-2 w-2 rounded-full {{ $jadwal->status_aktif ? 'animate-pulse bg-emerald-500' : 'bg-red-500' }}"></span>
                            {{ $jadwal->status_aktif ? 'Jadwal Aktif' : 'Jadwal Nonaktif' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 gap-6 p-4 sm:p-6 lg:grid-cols-3 lg:gap-8">

                        {{-- ===== KIRI: SHIFT SAAT INI + STATISTIK ===== --}}
                        <div class="space-y-6 lg:col-span-1">
                            <div>
                                <h4 class="mb-3 text-xs font-bold uppercase tracking-wider text-slate-400">Shift Saat Ini</h4>

                                @if(!$userAktif)
                                    <div class="flex items-start gap-3 rounded-2xl border border-red-100 bg-red-50 p-4 text-sm text-red-700">
                                        <i data-lucide="user-x" class="mt-0.5 h-5 w-5 shrink-0"></i>
                                        <p>Akun kamu sedang <strong>nonaktif</strong>. Shift tidak akan dihitung sampai akun diaktifkan kembali.</p>
                                    </div>
                                @elseif($shift)
                                    <div class="relative overflow-hidden rounded-3xl p-6 text-center text-white shadow-lg"
                                         style="background: linear-gradient(135deg, {{ $warnaShift }}, {{ $warnaShift }}cc); box-shadow: 0 12px 30px -12px {{ $warnaShift }}99;">
                                        <div class="pointer-events-none absolute -right-6 -top-6 h-32 w-32 rounded-full bg-white/15 blur-2xl"></div>
                                        <div class="pointer-events-none absolute -bottom-8 -left-8 opacity-15"><i data-lucide="clock" class="h-32 w-32"></i></div>

                                        <div class="relative">
                                            <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-white/20 ring-1 ring-white/30">
                                                <i data-lucide="clock" class="h-7 w-7"></i>
                                            </div>
                                            <div class="text-2xl font-black sm:text-3xl">{{ $shift->nama_shift }}</div>
                                            <div class="glass-chip mt-3 inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1 text-xs font-bold shadow-sm" style="color: {{ $warnaShift }};">
                                                <i data-lucide="timer" class="h-3.5 w-3.5"></i>
                                                {{ substr($shift->jam_mulai, 0, 5) }} – {{ substr($shift->jam_selesai, 0, 5) }}
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <div class="flex items-start gap-3 rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-500">
                                        <i data-lucide="info" class="mt-0.5 h-5 w-5 shrink-0"></i>
                                        <p>Rotasi belum dimulai atau di luar periode aktif.</p>
                                    </div>
                                @endif
                            </div>

                            {{-- STATISTIK 7 HARI --}}
                            @if($tampilkanJadwal)
                                <div>
                                    <div class="mb-3 flex items-center justify-between">
                                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400">Statistik 7 Hari</h4>
                                        <span class="text-[11px] font-semibold text-slate-500">{{ $hariKerja }} hari kerja · {{ 7 - $hariKerja }} libur</span>
                                    </div>
                                    <div class="space-y-3 rounded-2xl border border-slate-200 bg-slate-50 p-4">
                                        @forelse($stats as $nama => $jml)
                                            <div>
                                                <div class="mb-1.5 flex items-center justify-between text-sm">
                                                    <span class="flex items-center gap-2 font-medium text-slate-700">
                                                        <span class="h-2.5 w-2.5 rounded-full" style="background: {{ $shiftColors[$nama] }}"></span>
                                                        {{ $nama }}
                                                    </span>
                                                    <span class="rounded-lg border border-slate-100 bg-white px-2 py-0.5 text-xs font-bold text-slate-900 shadow-sm">{{ $jml }}x</span>
                                                </div>
                                                <div class="h-2 overflow-hidden rounded-full bg-white">
                                                    <div data-bar class="h-full rounded-full" style="width: {{ round(($jml / 7) * 100) }}%; background: {{ $shiftColors[$nama] }}"></div>
                                                </div>
                                            </div>
                                        @empty
                                            <p class="text-center text-xs text-slate-500">Tidak ada jadwal shift minggu ini.</p>
                                        @endforelse
                                    </div>
                                </div>
                            @endif
                        </div>

                        {{-- ===== KANAN: TIMELINE 7 HARI ===== --}}
                        <div class="lg:col-span-2">
                            @if($tampilkanJadwal)
                                <h4 class="mb-4 text-xs font-bold uppercase tracking-wider text-slate-400">Timeline 7 Hari ke Depan</h4>

                                <ol class="relative space-y-3">
                                    {{-- garis penghubung --}}
                                    <span class="absolute bottom-6 left-[27px] top-6 w-px bg-slate-200" aria-hidden="true"></span>

                                    @foreach($timeline as $i => $item)
                                        @php $isHariIni = $i === 0; @endphp

                                        <li class="relative z-10 flex items-center gap-3 sm:gap-4">
                                            {{-- Tile tanggal --}}
                                            <div class="w-14 shrink-0 rounded-2xl border py-2 text-center shadow-sm {{ $isHariIni ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-200 bg-white text-slate-900' }}">
                                                <div class="text-[10px] font-bold uppercase {{ $isHariIni ? 'text-slate-300' : 'text-slate-400' }}">{{ $item['tgl']->translatedFormat('D') }}</div>
                                                <div class="text-sm font-black">{{ $item['tgl']->format('d/m') }}</div>
                                            </div>

                                            {{-- Kartu shift --}}
                                            <div class="flex min-w-0 flex-1 flex-wrap items-center justify-between gap-2 rounded-2xl border p-3 transition hover:shadow-md sm:px-4 {{ $isHariIni ? 'border-indigo-200 bg-indigo-50/60 ring-1 ring-indigo-200' : 'border-slate-100 bg-white hover:border-slate-200' }}">
                                                @if($isHariIni)
                                                    <span class="rounded-full bg-indigo-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-indigo-700">Hari Ini</span>
                                                @else
                                                    <span class="text-xs font-medium text-slate-400">{{ $item['tgl']->translatedFormat('l') }}</span>
                                                @endif

                                                @if($item['shift'])
                                                    <span class="inline-flex items-center gap-2 rounded-xl px-3.5 py-1.5 text-sm font-bold text-white shadow-sm"
                                                          style="background-color: {{ $item['shift']->warna ?? '#6366f1' }};">
                                                        {{ $item['shift']->nama_shift }}
                                                        <span class="border-l border-white/30 pl-2 text-[10px] font-medium opacity-90">
                                                            {{ substr($item['shift']->jam_mulai, 0, 5) }}–{{ substr($item['shift']->jam_selesai, 0, 5) }}
                                                        </span>
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-100 px-3.5 py-1.5 text-sm font-medium text-slate-500">
                                                        <i data-lucide="moon" class="h-4 w-4 opacity-50"></i> Libur / Belum Mulai
                                                    </span>
                                                @endif
                                            </div>
                                        </li>
                                    @endforeach
                                </ol>
                            @endif
                        </div>

                    </div>
                </section>
            @endforeach
        </div>
    @endif

</div>
@endsection

@push('scripts')
    @include('partials.motion')
@endpush