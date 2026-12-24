@extends('layouts.app')

@section('title', 'Detail Laporan')
@section('heading', 'Detail Laporan')
@section('subheading', collect([$laporan->mesin?->nama_mesin, $laporan->line?->nama_line_produksi])->filter()->implode(', '))
@section('bare_content', '1')

@section('content')
@php $dariRiwayat = request('from') === 'history'; @endphp

<div class="lap">
    <x-laporan.kembali :url="route($dariRiwayat ? 'ceo.laporan.history' : 'ceo.laporan.index')" :ke="$dariRiwayat ? 'Riwayat Laporan' : 'Laporan & Analitik'" />
    <x-laporan.hero :laporan="$laporan" />
    <div class="l-two">
        <div><x-laporan.info :laporan="$laporan" /></div>
        <x-laporan.riwayat :laporan="$laporan" analisis />
    </div>
</div>
@endsection
