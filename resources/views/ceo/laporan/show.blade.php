@extends('layouts.app')

@section('title', 'Detail Laporan (CEO)')
@section('heading', 'Detail Laporan')

@section('content')

@php
    // Warna badge urgensi
    $urgensi = strtolower($laporan->tingkat_urgensi ?? '');
    if (str_contains($urgensi, 'kritis')) {
        $urgensiClass = 'bg-red-50 text-red-700 border-red-200';
        $urgensiDot   = 'bg-red-500';
    } elseif (str_contains($urgensi, 'tinggi')) {
        $urgensiClass = 'bg-orange-50 text-orange-700 border-orange-200';
        $urgensiDot   = 'bg-orange-500';
    } elseif (str_contains($urgensi, 'sedang')) {
        $urgensiClass = 'bg-amber-50 text-amber-700 border-amber-200';
        $urgensiDot   = 'bg-amber-500';
    } elseif (str_contains($urgensi, 'rendah')) {
        $urgensiClass = 'bg-green-50 text-green-700 border-green-200';
        $urgensiDot   = 'bg-green-500';
    } else {
        $urgensiClass = 'bg-slate-100 text-slate-700 border-slate-200';
        $urgensiDot   = 'bg-slate-400';
    }

    // Warna badge status
    $statusClass = 'bg-blue-50 text-blue-700';
    $statusDot   = 'bg-blue-500';
    switch ($laporan->status_laporan) {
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
    }
@endphp

{{-- HEADER --}}
<div class="mb-5 sm:mb-6">
    <div class="flex items-center gap-2 mb-2">
        <a href="{{ route('ceo.laporan.index') }}"
           class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-slate-200 bg-white
                  text-slate-500 hover:bg-slate-50 hover:text-slate-900 transition">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
        </a>
        <span class="text-xs font-medium text-slate-400">Kembali ke Laporan &amp; Analitik</span>
    </div>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <div class="w-8 h-8 rounded-lg bg-slate-900 flex items-center justify-center shrink-0">
                    <i data-lucide="ticket" class="w-4 h-4 text-brand-300"></i>
                </div>
                <h2 class="text-xl sm:text-2xl font-bold text-slate-900 font-mono">
                    {{ $laporan->nomor_tiket }}
                </h2>
            </div>
            <p class="text-sm text-slate-500 mt-1">
                Detail laporan dan riwayat proses (Read-only).
            </p>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold {{ $urgensiClass }}">
                <span class="w-1.5 h-1.5 rounded-full {{ $urgensiDot }}"></span>
                {{ $laporan->urgencyLabel() }}
            </span>

            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold {{ $statusClass }}">
                <span class="w-1.5 h-1.5 rounded-full {{ $statusDot }}"></span>
                {{ $laporan->statusLabel() }}
            </span>
        </div>
    </div>
</div>


{{-- GRID INFO + VERIFIKASI --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-5 mb-4 sm:mb-5">

    {{-- INFO LAPORAN --}}
    <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
        <div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex items-center gap-2">
            <div class="w-8 h-8 rounded-lg bg-blue-100 flex items-center justify-center shrink-0">
                <i data-lucide="info" class="w-4 h-4 text-blue-600"></i>
            </div>
            <h3 class="font-bold text-slate-900">Informasi Laporan</h3>
        </div>

        <div class="p-4 sm:p-5">
            <dl class="space-y-3.5 text-sm">

                <div class="flex flex-col sm:flex-row sm:items-start gap-1 sm:gap-4">
                    <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider sm:w-32 sm:shrink-0">Pelapor</dt>
                    <dd class="text-slate-900 font-medium">{{ $laporan->user?->nama_user ?? '-' }}</dd>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-start gap-1 sm:gap-4">
                    <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider sm:w-32 sm:shrink-0">Mesin</dt>
                    <dd class="flex items-center gap-1.5 text-slate-700">
                        <i data-lucide="cpu" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                        <span>{{ $laporan->mesin?->nama_mesin ?? '-' }}</span>
                    </dd>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-start gap-1 sm:gap-4">
                    <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider sm:w-32 sm:shrink-0">Line</dt>
                    <dd class="flex items-center gap-1.5 text-slate-700">
                        <i data-lucide="git-branch" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                        <span>{{ $laporan->line?->nama_line_produksi ?? '-' }}</span>
                    </dd>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-start gap-1 sm:gap-4">
                    <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider sm:w-32 sm:shrink-0">Tanggal Lapor</dt>
                    <dd class="flex items-center gap-1.5 text-slate-700">
                        <i data-lucide="calendar" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                        <span>{{ $laporan->tanggal_lapor?->format('d-m-Y H:i') ?? '-' }}</span>
                    </dd>
                </div>

                <div class="pt-3 border-t border-slate-100">
                    <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Deskripsi Kerusakan</dt>
                    <dd class="text-slate-700 leading-relaxed whitespace-pre-line">
                        {{ $laporan->deskripsi_kerusakan ?: '-' }}
                    </dd>
                </div>

            </dl>
        </div>
    </div>

    {{-- VERIFIKASI --}}
    <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
        <div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex items-center gap-2">
            <div class="w-8 h-8 rounded-lg bg-emerald-100 flex items-center justify-center shrink-0">
                <i data-lucide="shield-check" class="w-4 h-4 text-emerald-600"></i>
            </div>
            <h3 class="font-bold text-slate-900">Verifikasi</h3>
        </div>

        <div class="p-4 sm:p-5">
            @forelse ($laporan->verifikasi as $v)
                <div class="relative flex gap-3 pb-5 last:pb-0">
                    @if(!$loop->last)
                        <div class="absolute left-[11px] top-6 bottom-0 w-px bg-slate-200"></div>
                    @endif

                    <div class="relative z-10 w-6 h-6 rounded-full flex items-center justify-center shrink-0 mt-0.5
                                {{ $v->hasil_verifikasi === 'disetujui' ? 'bg-emerald-100' : 'bg-red-100' }}">
                        <i data-lucide="{{ $v->hasil_verifikasi === 'disetujui' ? 'check' : 'x' }}"
                           class="w-3 h-3 {{ $v->hasil_verifikasi === 'disetujui' ? 'text-emerald-600' : 'text-red-600' }}"></i>
                    </div>

                    <div class="flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <strong class="text-sm text-slate-900">
                                {{ $v->jenis_verifikasi === 'verifikasi_awal' ? 'Verifikasi Awal' : 'Verifikasi Akhir' }}
                            </strong>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold
                                         {{ $v->hasil_verifikasi === 'disetujui' ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700' }}">
                                {{ ucfirst($v->hasil_verifikasi) }}
                            </span>
                        </div>

                        <p class="text-xs text-slate-600">
                            oleh <strong class="text-slate-800">{{ $v->leader?->nama_user ?? '-' }}</strong>
                        </p>

                        @if ($v->catatan_verifikasi)
                            <p class="text-xs text-slate-600 mt-1.5 italic">"{{ $v->catatan_verifikasi }}"</p>
                        @endif

                        @if ($v->created_at)
                            <p class="text-[10px] text-slate-400 mt-1.5">{{ $v->created_at->format('d-m-Y H:i') }}</p>
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-8 text-center">
                    <div class="flex flex-col items-center gap-2 text-slate-400">
                        <i data-lucide="clock" class="w-8 h-8"></i>
                        <p class="text-sm">Belum ada verifikasi.</p>
                    </div>
                </div>
            @endforelse
        </div>
    </div>

</div>


{{-- RIWAYAT PERBAIKAN --}}
<div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">

    <div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex items-center gap-2">
        <div class="w-8 h-8 rounded-lg bg-purple-100 flex items-center justify-center shrink-0">
            <i data-lucide="wrench" class="w-4 h-4 text-purple-600"></i>
        </div>
        <h3 class="font-bold text-slate-900">Riwayat Perbaikan</h3>
    </div>

    <div class="p-4 sm:p-5">
        <div class="space-y-4">
            @forelse ($laporan->riwayatPerbaikan as $r)
                <div class="relative flex gap-3 pb-5 last:pb-0">
                    @if(!$loop->last)
                        <div class="absolute left-[11px] top-6 bottom-0 w-px bg-slate-200"></div>
                    @endif

                    <div class="relative z-10 w-6 h-6 rounded-full bg-purple-100 flex items-center justify-center shrink-0 mt-0.5">
                        <i data-lucide="wrench" class="w-3 h-3 text-purple-600"></i>
                    </div>

                    <div class="flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <strong class="text-sm text-slate-900">
                                {{ config('laporin.repair_statuses.' . $r->status_pekerjaan, $r->status_pekerjaan) }}
                            </strong>
                        </div>

                        <p class="text-xs text-slate-600">
                            oleh <strong class="text-slate-800">{{ $r->teknisi?->nama_user ?? '-' }}</strong>
                        </p>

                        <div class="mt-2 space-y-1.5">
                            @if ($r->tindakan)
                                <div class="flex gap-2 text-xs">
                                    <span class="font-semibold text-slate-500 shrink-0">Tindakan:</span>
                                    <span class="text-slate-700">{{ $r->tindakan }}</span>
                                </div>
                            @endif

                            @if ($r->sparepart_diganti)
                                <div class="flex gap-2 text-xs">
                                    <span class="font-semibold text-slate-500 shrink-0">Sparepart:</span>
                                    <span class="text-slate-700">{{ $r->sparepart_diganti }}</span>
                                </div>
                            @endif

                            @if ($r->catatan)
                                <div class="flex gap-2 text-xs">
                                    <span class="font-semibold text-slate-500 shrink-0">Catatan:</span>
                                    <span class="text-slate-700 italic">"{{ $r->catatan }}"</span>
                                </div>
                            @endif
                        </div>

                        @if ($r->created_at)
                            <p class="text-[10px] text-slate-400 mt-2">{{ $r->created_at->format('d-m-Y H:i') }}</p>
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-8 text-center">
                    <div class="flex flex-col items-center gap-2 text-slate-400">
                        <i data-lucide="wrench" class="w-8 h-8"></i>
                        <p class="text-sm">Belum ada riwayat perbaikan.</p>
                    </div>
                </div>
            @endforelse
        </div>
    </div>

</div>

@endsection