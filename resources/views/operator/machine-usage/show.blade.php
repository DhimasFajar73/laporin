@extends('layouts.app')

@php use App\Support\Formatter; @endphp

@section('title', 'Detail Penggunaan Mesin')
@section('heading', 'Detail Penggunaan')
@section('subheading', $sesi->tanggal_shift->locale('id')->isoFormat('dddd, D MMMM YYYY'))
@section('bare_content', '1')

@section('content')
<div class="lap">
    <x-laporan.kembali :url="route('operator.machine-usage.index', $sesi->isAktif() ? [] : ['tab' => 'lalu'])" ke="Penggunaan Mesin" />

    <section class="k-hero">
        <div class="k-top">
            <div>
                <h2>{{ $sesi->mesin?->nama_mesin ?? 'Mesin tidak ditemukan' }}</h2>
                <p>{{ collect([$sesi->mesin?->kode_mesin, $sesi->mesin?->line?->nama_line_produksi])->filter()->implode(', ') ?: '-' }}</p>
            </div>
        </div>
        <dl class="l-info">
            <div><dt>Shift</dt><dd>{{ Formatter::shift($sesi->shift?->nama_shift) }}, {{ $sesi->shift_mulai_at->format('H:i') }} sampai {{ $sesi->shift_selesai_at->format('H:i') }}</dd></div>
            <div><dt>Dipakai</dt><dd>{{ $sesi->check_in_at->format('H:i') }} sampai {{ $sesi->check_out_at?->format('H:i') ?? 'sekarang' }}</dd></div>
            <div><dt>Check out</dt><dd>{{ $sesi->isAktif() ? 'Belum' : $sesi->checkOutJenisLabel() }}</dd></div>
        </dl>
    </section>

    @if($dataPerJam->isEmpty() && !$bisaUbah)
        <section class="l-card l-empty k-gap"><b>Tidak ada data mesin</b>Data per jam tidak diisi selama sesi ini.</section>
    @else
        @include('operator.machine-usage._hasil')
    @endif
</div>
@endsection
