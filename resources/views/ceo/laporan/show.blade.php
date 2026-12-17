@extends('layouts.app')

@section('title', 'Detail Laporan (CEO)')
@section('heading', 'Detail Laporan')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')
@php
    $urgensi = strtolower($laporan->tingkat_urgensi ?? '');
    if (str_contains($urgensi, 'kritis')) { $urgensiClass = 'bg-red-50 text-red-700 border-red-200'; $urgensiDot = 'bg-red-500'; }
    elseif (str_contains($urgensi, 'tinggi')) { $urgensiClass = 'bg-orange-50 text-orange-700 border-orange-200'; $urgensiDot = 'bg-orange-500'; }
    elseif (str_contains($urgensi, 'sedang')) { $urgensiClass = 'bg-amber-50 text-amber-700 border-amber-200'; $urgensiDot = 'bg-amber-500'; }
    elseif (str_contains($urgensi, 'rendah')) { $urgensiClass = 'bg-green-50 text-green-700 border-green-200'; $urgensiDot = 'bg-green-500'; }
    else { $urgensiClass = 'bg-slate-100 text-slate-700 border-slate-200'; $urgensiDot = 'bg-slate-400'; }

    $statusClass = 'bg-blue-50 text-blue-700'; $statusDot = 'bg-blue-500';
    switch ($laporan->status_laporan) {
        case 'selesai': $statusClass = 'bg-green-50 text-green-700'; $statusDot = 'bg-green-500'; break;
        case 'ditolak_leader': $statusClass = 'bg-red-50 text-red-700'; $statusDot = 'bg-red-500'; break;
        case 'menunggu_verifikasi_leader': case 'menunggu_verifikasi_selesai': $statusClass = 'bg-amber-50 text-amber-700'; $statusDot = 'bg-amber-500'; break;
    }
@endphp

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- HERO / HEADER --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-blue-50/60 p-5 shadow-sm sm:p-8 lg:p-10">
        <div data-parallax="-40" class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 rounded-full bg-blue-200/50 blur-3xl sm:h-72 sm:w-72"></div>
        <div data-parallax="30" class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-emerald-200/40 blur-3xl sm:h-72 sm:w-72"></div>

        <div class="relative z-10">
            <a href="{{ route('ceo.laporan.index') }}" data-reveal class="glass-chip inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 py-1.5 pl-1.5 pr-4 text-xs font-medium text-slate-600 transition hover:bg-white hover:text-slate-900">
                <span class="flex h-7 w-7 items-center justify-center rounded-full bg-slate-900"><i data-lucide="arrow-left" class="h-3.5 w-3.5 text-white"></i></span>
                Kembali ke Analitik
            </a>

            <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 data-split class="text-2xl font-extrabold leading-tight tracking-tight text-slate-900 font-mono sm:text-4xl">
                        {{ $laporan->nomor_tiket }}
                    </h2>
                    <p data-reveal class="mt-2 text-sm text-slate-500">Detail laporan dan riwayat proses (Read-only).</p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold {{ $urgensiClass }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $urgensiDot }}"></span> {{ $laporan->urgencyLabel() }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold {{ $statusClass }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $statusDot }}"></span> {{ $laporan->statusLabel() }}
                    </span>
                </div>
            </div>
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-5">

        {{-- INFO LAPORAN --}}
        <section data-reveal class="rounded-3xl border border-slate-200/70 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 p-4 sm:p-6 flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-blue-50 ring-1 ring-blue-100"><i data-lucide="info" class="h-5 w-5 text-blue-600"></i></span>
                <div><h3 class="font-bold text-slate-900">Informasi Laporan</h3></div>
            </div>
            <div class="p-4 sm:p-6">
                <dl class="space-y-4 text-sm">
                    <div class="flex flex-col sm:flex-row sm:items-start gap-1 sm:gap-4">
                        <dt class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider sm:w-32 sm:shrink-0">Pelapor</dt>
                        <dd class="text-slate-900 font-medium">{{ $laporan->user?->nama_user ?? '-' }}</dd>
                    </div>
                    <div class="flex flex-col sm:flex-row sm:items-start gap-1 sm:gap-4">
                        <dt class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider sm:w-32 sm:shrink-0">Produk</dt>
                        <dd class="text-slate-700">{{ $laporan->produk ?: '-' }}</dd>
                    </div>
                    <div class="flex flex-col sm:flex-row sm:items-start gap-1 sm:gap-4">
                        <dt class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider sm:w-32 sm:shrink-0">Mesin</dt>
                        <dd class="flex items-center gap-1.5 text-slate-700"><i data-lucide="cpu" class="h-3.5 w-3.5 text-slate-400 shrink-0"></i> <span>{{ $laporan->mesin?->nama_mesin ?? '-' }}</span></dd>
                    </div>
                    <div class="flex flex-col sm:flex-row sm:items-start gap-1 sm:gap-4">
                        <dt class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider sm:w-32 sm:shrink-0">Line / Gedung</dt>
                        <dd class="flex items-center gap-1.5 text-slate-700"><i data-lucide="git-branch" class="h-3.5 w-3.5 text-slate-400 shrink-0"></i> <span>{{ $laporan->line?->nama_line_produksi ?? '-' }} · {{ $laporan->line?->gedung?->nama_gedung ?? '-' }}</span></dd>
                    </div>
                    <div class="flex flex-col sm:flex-row sm:items-start gap-1 sm:gap-4">
                        <dt class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider sm:w-32 sm:shrink-0">Tanggal Lapor</dt>
                        <dd class="flex items-center gap-1.5 text-slate-700"><i data-lucide="calendar" class="h-3.5 w-3.5 text-slate-400 shrink-0"></i> <span>{{ $laporan->tanggal_lapor?->format('d-m-Y H:i') ?? '-' }}</span></dd>
                    </div>
                    <div class="pt-4 border-t border-slate-100">
                        <dt class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-2">Deskripsi Kerusakan</dt>
                        <dd class="text-slate-700 leading-relaxed text-sm whitespace-pre-line bg-slate-50 p-4 rounded-2xl border border-slate-100">{{ $laporan->deskripsi_kerusakan ?: '-' }}</dd>
                    </div>
                </dl>
            </div>
        </section>

        {{-- VERIFIKASI TIMELINE --}}
        <section data-reveal class="rounded-3xl border border-slate-200/70 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 p-4 sm:p-6 flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 ring-1 ring-emerald-100"><i data-lucide="shield-check" class="h-5 w-5 text-emerald-600"></i></span>
                <div><h3 class="font-bold text-slate-900">Riwayat Verifikasi</h3></div>
            </div>
            <div class="p-4 sm:p-6">
                <div class="space-y-4">
                    @forelse ($laporan->verifikasi as $v)
                        <div class="relative flex gap-3 pb-5 last:pb-0">
                            @if(!$loop->last) <div class="absolute left-[11px] top-6 bottom-0 w-px bg-slate-200"></div> @endif
                            <div class="relative z-10 w-6 h-6 rounded-full flex items-center justify-center shrink-0 mt-0.5 {{ $v->hasil_verifikasi === 'disetujui' ? 'bg-emerald-100 text-emerald-600' : 'bg-red-100 text-red-600' }}">
                                <i data-lucide="{{ $v->hasil_verifikasi === 'disetujui' ? 'check' : 'x' }}" class="w-3.5 h-3.5"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2 mb-1">
                                    <strong class="text-sm text-slate-900">{{ $v->jenis_verifikasi === 'verifikasi_awal' ? 'Verifikasi Awal' : 'Verifikasi Akhir' }}</strong>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $v->hasil_verifikasi === 'disetujui' ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700' }}">{{ ucfirst($v->hasil_verifikasi) }}</span>
                                </div>
                                <p class="text-xs text-slate-600">oleh <strong class="text-slate-800">{{ $v->leader?->nama_user ?? '-' }}</strong></p>
                                @if ($v->catatan_verifikasi) <p class="text-xs text-slate-600 mt-1.5 italic bg-slate-50 p-2 rounded-lg">"{{ $v->catatan_verifikasi }}"</p> @endif
                                @if ($v->created_at) <p class="text-[10px] text-slate-400 mt-2">{{ $v->created_at->format('d-m-Y H:i') }}</p> @endif
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center text-slate-400">
                            <i data-lucide="clock" class="w-8 h-8 mx-auto mb-2"></i>
                            <p class="text-sm">Belum ada verifikasi.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </section>
    </div>

    {{-- RIWAYAT PERBAIKAN TIMELINE --}}
    <section data-reveal class="rounded-3xl border border-slate-200/70 bg-white shadow-sm overflow-hidden">
        <div class="border-b border-slate-100 p-4 sm:p-6 flex items-center gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-purple-50 ring-1 ring-purple-100"><i data-lucide="wrench" class="h-5 w-5 text-purple-600"></i></span>
            <div><h3 class="font-bold text-slate-900">Riwayat Perbaikan Teknisi</h3></div>
        </div>
        <div class="p-4 sm:p-6">
            <div class="space-y-4">
                @forelse ($laporan->riwayatPerbaikan as $r)
                    <div class="relative flex gap-3 pb-5 last:pb-0">
                        @if(!$loop->last) <div class="absolute left-[11px] top-6 bottom-0 w-px bg-slate-200"></div> @endif
                        <div class="relative z-10 w-6 h-6 rounded-full bg-purple-100 flex items-center justify-center shrink-0 mt-0.5 text-purple-600"><i data-lucide="wrench" class="w-3.5 h-3.5"></i></div>
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2 mb-1">
                                <strong class="text-sm text-slate-900">{{ config('laporin.repair_statuses.' . $r->status_pekerjaan, $r->status_pekerjaan) }}</strong>
                            </div>
                            <p class="text-xs text-slate-600">oleh <strong class="text-slate-800">{{ $r->teknisi?->nama_user ?? '-' }}</strong></p>
                            <div class="mt-2 space-y-1.5 bg-slate-50 p-3 rounded-xl border border-slate-100">
                                @if ($r->tindakan) <div class="flex gap-2 text-xs"><span class="font-semibold text-slate-500 shrink-0 w-20">Tindakan:</span> <span class="text-slate-700">{{ $r->tindakan }}</span></div> @endif
                                @if ($r->penyebab) <div class="flex gap-2 text-xs"><span class="font-semibold text-slate-500 shrink-0 w-20">Penyebab:</span> <span class="text-slate-700">{{ $r->penyebab }}</span></div> @endif
                                @if ($r->downtime_menit !== null) <div class="flex gap-2 text-xs"><span class="font-semibold text-slate-500 shrink-0 w-20">Downtime:</span> <span class="text-slate-700">{{ $r->downtime_menit }} menit</span></div> @endif
                                @if ($r->sparepart_diganti) <div class="flex gap-2 text-xs"><span class="font-semibold text-slate-500 shrink-0 w-20">Sparepart:</span> <span class="text-slate-700">{{ $r->sparepart_diganti }}</span></div> @endif
                                @if ($r->catatan) <div class="flex gap-2 text-xs"><span class="font-semibold text-slate-500 shrink-0 w-20">Catatan:</span> <span class="text-slate-700 italic">"{{ $r->catatan }}"</span></div> @endif
                            </div>
                            @if ($r->created_at) <p class="text-[10px] text-slate-400 mt-2">{{ $r->created_at->format('d-m-Y H:i') }}</p> @endif
                        </div>
                    </div>
                @empty
                    <div class="py-8 text-center text-slate-400">
                        <i data-lucide="wrench" class="w-8 h-8 mx-auto mb-2"></i>
                        <p class="text-sm">Belum ada riwayat perbaikan.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
    @include('partials.motion')
@endpush