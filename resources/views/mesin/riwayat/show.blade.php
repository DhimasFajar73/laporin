@extends('layouts.app')

@section('title', 'Riwayat ' . $mesin->nama_mesin)
@section('heading', 'Riwayat Kerusakan Mesin')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')
@php
    $card = 'rounded-3xl border border-slate-200/70 bg-white shadow-sm';
@endphp

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    <section class="{{ $card }} p-5 sm:p-8">
        <a href="{{ route('mesin.riwayat', ['periode' => $periode]) }}" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-600 hover:text-slate-900">
            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i> Semua riwayat kerusakan
        </a>
        <h2 class="mt-3 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl">{{ $mesin->nama_mesin }}</h2>
        <p class="mt-2 text-sm text-slate-500">
            {{ $mesin->kode_mesin }} &bull; {{ $mesin->line?->nama_line_produksi ?? '-' }} &bull; {{ $mesin->line?->gedung?->nama_gedung ?? '-' }}
        </p>
    </section>

    <section class="{{ $card }} flex flex-wrap items-center justify-between gap-3 p-4 sm:p-5">
        <div class="flex flex-wrap gap-2">
            @foreach($pilihanPeriode as $hari => $label)
                <a href="{{ route('mesin.riwayat.show', ['mesin' => $mesin, 'periode' => $hari]) }}"
                   @if($periode === $hari) aria-current="true" @endif
                   class="rounded-full border px-3 py-1.5 text-xs font-semibold transition {{ $periode === $hari ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
        <p class="text-sm font-semibold text-slate-900">{{ $laporan->total() }} kerusakan</p>
    </section>

    @forelse($laporan as $l)
        @php
            // Catatan teknisi terbaru yang berisi tindakan; kalau belum ada, riwayat terakhir.
            $perbaikan = $l->riwayatPerbaikan->last(fn ($r) => filled($r->tindakan)) ?? $l->riwayatPerbaikan->last();
        @endphp
        <article class="{{ $card }} p-4 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="font-mono text-sm font-bold text-slate-900">{{ $l->nomor_tiket }}</p>
                <div class="flex flex-wrap gap-2 text-xs font-semibold text-slate-700">
                    <span class="rounded-full bg-slate-100 px-2.5 py-1">{{ $l->urgencyLabel() }}</span>
                    <span class="rounded-full bg-slate-100 px-2.5 py-1">{{ $l->statusLabel() }}</span>
                </div>
            </div>
            <p class="mt-1 text-xs text-slate-500">Dilaporkan {{ $l->tanggal_lapor?->format('d-m-Y H:i') ?? '-' }}</p>
            <p class="mt-3 break-words text-sm text-slate-700">{{ $l->deskripsi_kerusakan }}</p>

            <dl class="mt-4 grid grid-cols-1 gap-3 border-t border-slate-100 pt-4 text-sm sm:grid-cols-3">
                @foreach([
                    'Teknisi' => $perbaikan?->teknisi?->nama_user,
                    'Tindakan' => $perbaikan?->tindakan,
                    'Sparepart Diganti' => $perbaikan?->sparepart_diganti,
                ] as $label => $isi)
                    <div class="min-w-0">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ $label }}</dt>
                        <dd class="mt-0.5 break-words text-slate-700">{{ filled($isi) ? $isi : '-' }}</dd>
                    </div>
                @endforeach
            </dl>
        </article>
    @empty
        <section class="{{ $card }} p-8 text-center text-sm text-slate-400">Tidak ada kerusakan pada periode ini.</section>
    @endforelse

    @if($laporan->hasPages())
        <div>{{ $laporan->links() }}</div>
    @endif
</div>
@endsection
