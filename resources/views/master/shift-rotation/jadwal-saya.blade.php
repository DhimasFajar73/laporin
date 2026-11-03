@extends('layouts.app')

@section('content')

<div class="mb-6 flex justify-between items-end">
    <div>
        <h2 class="text-xl font-bold text-slate-900">Jadwal Rotasi Saya</h2>
        <p class="text-sm text-slate-500 mt-1">Pantau shift kamu saat ini dan jadwal ke depan.</p>
    </div>
    <div class="text-right hidden sm:block">
        <p class="text-xs text-slate-400 uppercase tracking-wider font-semibold">Hari Ini</p>
        <p class="text-sm font-bold text-slate-800">{{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}</p>
    </div>
</div>

@if($anggotaRotasi->isEmpty())
    <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center shadow-sm">
        <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4 border border-slate-100">
            <i data-lucide="calendar-x" class="w-10 h-10 text-slate-400"></i>
        </div>
        <h3 class="text-lg font-bold text-slate-900 mb-1">Belum Ada Jadwal</h3>
        <p class="text-sm text-slate-500 max-w-md mx-auto">
            Kamu belum terdaftar di grup rotasi mana pun. Hubungi admin atau leader area untuk dimasukkan ke dalam jadwal shift.
        </p>
    </div>
@else
    <div class="space-y-8">
        @foreach($anggotaRotasi as $anggota)
            @php
                $jadwal = $anggota->jadwalRotasi;
                $shift = $shiftSekarang[$anggota->id_anggota_rotasi] ?? null;
                
                // Hitung statistik 7 hari
                $stats = [];
                $timeline = [];
                for ($i = 0; $i < 7; $i++) {
                    $tgl = \Carbon\Carbon::today()->addDays($i);
                    $s = app(\App\Services\ShiftRotationService::class)->calculateForMember($anggota, $tgl);
                    $timeline[] = ['tgl' => $tgl, 'shift' => $s];
                    if ($s) {
                        $stats[$s->nama_shift] = ($stats[$s->nama_shift] ?? 0) + 1;
                    }
                }
            @endphp

            <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
                
                {{-- HEADER & WARNA DINAMIS --}}
                <div class="px-6 py-5 border-b border-slate-100 flex justify-between items-center gap-4 flex-wrap bg-gradient-to-r from-slate-50 to-white">
                    <div>
                        <h3 class="text-lg font-extrabold text-slate-900 flex items-center gap-2">
                            <i data-lucide="layers" class="w-5 h-5 text-indigo-500"></i>
                            {{ $jadwal->nama_jadwal }}
                        </h3>
                        <p class="text-xs text-slate-500 mt-1 font-medium">
                            Interval: {{ $jadwal->interval_hari }} hari · Dimulai: {{ \Carbon\Carbon::parse($jadwal->tanggal_mulai)->translatedFormat('d M Y') }}
                        </p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-[10px] font-bold uppercase tracking-wider {{ $jadwal->status_aktif ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                        <span class="w-2 h-2 rounded-full {{ $jadwal->status_aktif ? 'bg-green-500 animate-pulse' : 'bg-red-500' }}"></span>
                        {{ $jadwal->status_aktif ? 'Jadwal Aktif' : 'Jadwal Nonaktif' }}
                    </span>
                </div>

                <div class="p-6 grid grid-cols-1 lg:grid-cols-3 gap-8">
                    
                    {{-- KOLOM KIRI: SHIFT SEKARANG & STATISTIK --}}
                    <div class="space-y-6 lg:col-span-1">
                        <div>
                            <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">Shift Saat Ini</h4>
                            
                            @if(!auth()->user()->status_aktif)
                                <div class="p-4 rounded-2xl bg-red-50 border border-red-100 flex items-start gap-3 text-sm text-red-700">
                                    <i data-lucide="user-x" class="w-5 h-5 shrink-0 mt-0.5"></i>
                                    <p>Akun kamu sedang <strong>nonaktif</strong>. Shift tidak akan dihitung sampai akun diaktifkan kembali.</p>
                                </div>
                            @elseif($shift)
                                <div class="p-6 rounded-3xl flex flex-col items-center text-center border-2 shadow-sm relative overflow-hidden" 
                                     style="background-color: {{ $shift->warna ?? '#6366f1' }}10; border-color: {{ $shift->warna ?? '#6366f1' }}30;">
                                    
                                    <div class="w-16 h-16 rounded-2xl flex items-center justify-center text-white shrink-0 shadow-lg mb-3"
                                         style="background-color: {{ $shift->warna ?? '#6366f1' }};">
                                        <i data-lucide="clock" class="w-8 h-8"></i>
                                    </div>
                                    <div class="text-2xl font-black text-slate-900 mb-1">{{ $shift->nama_shift }}</div>
                                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white text-xs font-bold shadow-sm" style="color: {{ $shift->warna ?? '#6366f1' }};">
                                        <i data-lucide="timer" class="w-3.5 h-3.5"></i>
                                        {{ substr($shift->jam_mulai, 0, 5) }} – {{ substr($shift->jam_selesai, 0, 5) }}
                                    </div>
                                </div>
                            @else
                                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex items-start gap-3 text-sm text-slate-500">
                                    <i data-lucide="info" class="w-5 h-5 shrink-0 mt-0.5"></i>
                                    <p>Rotasi belum dimulai atau di luar periode aktif.</p>
                                </div>
                            @endif
                        </div>

                        {{-- STATISTIK MINGGU INI --}}
                        @if($jadwal->status_aktif && auth()->user()->status_aktif)
                            <div>
                                <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">Statistik 7 Hari</h4>
                                <div class="bg-slate-50 rounded-2xl p-4 border border-slate-200 space-y-2">
                                    @forelse($stats as $nama => $jml)
                                        <div class="flex justify-between items-center text-sm">
                                            <span class="font-medium text-slate-700">{{ $nama }}</span>
                                            <span class="font-bold text-slate-900 bg-white px-2 py-0.5 rounded shadow-sm border border-slate-100">{{ $jml }}x</span>
                                        </div>
                                    @empty
                                        <p class="text-xs text-slate-500 text-center">Tidak ada jadwal shift minggu ini.</p>
                                    @endforelse
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- KOLOM KANAN: TIMELINE --}}
                    <div class="lg:col-span-2">
                        @if($jadwal->status_aktif && auth()->user()->status_aktif)
                            <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-4">Timeline 7 Hari Ke Depan</h4>
                            
                            <div class="relative border-l-2 border-slate-100 ml-3 space-y-4 pb-2">
                                @foreach($timeline as $i => $item)
                                    @php $isHariIni = $i === 0; @endphp
                                    
                                    <div class="relative pl-6">
                                        {{-- DOT --}}
                                        <div class="absolute -left-[9px] top-1.5 w-4 h-4 rounded-full border-4 border-white shadow-sm
                                                    {{ $isHariIni ? 'bg-indigo-500 scale-125' : 'bg-slate-300' }}"></div>
                                        
                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3 rounded-xl transition hover:bg-slate-50 border border-transparent hover:border-slate-100">
                                            
                                            {{-- TANGGAL --}}
                                            <div class="flex items-center gap-3 min-w-[140px]">
                                                <div class="text-center bg-white rounded-lg border border-slate-200 px-3 py-1 shadow-sm">
                                                    <div class="text-[10px] font-bold text-slate-400 uppercase">{{ $item['tgl']->translatedFormat('D') }}</div>
                                                    <div class="text-sm font-black text-slate-900">{{ $item['tgl']->format('d/m') }}</div>
                                                </div>
                                                @if($isHariIni)
                                                    <span class="text-[10px] font-bold bg-indigo-100 text-indigo-700 px-2 py-0.5 rounded-full uppercase tracking-wider">Hari Ini</span>
                                                @endif
                                            </div>

                                            {{-- SHIFT --}}
                                            <div class="flex-1 sm:text-right">
                                                @if($item['shift'])
                                                    <span class="inline-flex items-center gap-2 px-4 py-1.5 rounded-lg text-sm font-bold text-white shadow-sm"
                                                          style="background-color: {{ $item['shift']->warna ?? '#6366f1' }};">
                                                        {{ $item['shift']->nama_shift }}
                                                        <span class="text-[10px] font-medium opacity-80 border-l border-white/30 pl-2">
                                                            {{ substr($item['shift']->jam_mulai, 0, 5) }}–{{ substr($item['shift']->jam_selesai, 0, 5) }}
                                                        </span>
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-2 px-4 py-1.5 rounded-lg text-sm font-medium text-slate-500 bg-slate-100 border border-slate-200">
                                                        <i data-lucide="moon" class="w-4 h-4 opacity-50"></i> Libur / Belum Mulai
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                </div>
            </div>
        @endforeach
    </div>
@endif

@endsection