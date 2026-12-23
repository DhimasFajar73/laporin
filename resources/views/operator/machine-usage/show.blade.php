@extends('layouts.app')

@section('title', 'Detail Penggunaan Mesin')
@section('heading', 'Detail Penggunaan Mesin')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')
@php
    $card = 'rounded-3xl border border-slate-200/70 bg-white shadow-sm';
@endphp

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    <section class="{{ $card }} p-5 sm:p-8">
        <a href="{{ route('operator.machine-usage.index') }}" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-600 hover:text-slate-900">
            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i> Kembali ke Penggunaan Mesin
        </a>
        <h2 class="mt-3 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl">{{ $sesi->mesin->nama_mesin ?? '-' }}</h2>
        <p class="mt-2 text-sm text-slate-500">
            {{ $sesi->mesin->kode_mesin ?? '-' }} &bull; {{ $sesi->mesin?->line?->nama_line_produksi ?? '-' }}
        </p>
        <p class="mt-1 text-sm tabular-nums text-slate-500">
            {{ $sesi->tanggal_shift->translatedFormat('d M Y') }} &bull; {{ $sesi->shift->nama_shift ?? '-' }}
            &bull; Dipakai {{ $sesi->check_in_at->format('H:i') }} &ndash; {{ $sesi->check_out_at?->format('H:i') ?? 'sekarang' }}
            @if($sesi->check_out_jenis)
                &bull; Check out {{ strtolower($sesi->checkOutJenisLabel()) }}
            @endif
        </p>
    </section>

    @include('operator.machine-usage._hasil')
</div>
@endsection

@push('scripts')
    @include('partials.motion')
@endpush
