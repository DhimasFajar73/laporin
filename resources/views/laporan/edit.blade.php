@extends('layouts.app')

@section('title', 'Perbaiki Laporan')
@section('heading', 'Perbaiki Laporan')
@section('subheading', $laporan->nomor_tiket)
@section('bare_content', '1')

@section('content')
<div class="lap">
    <x-laporan.kembali :url="route('laporan.index')" ke="Riwayat Laporan" />
    <x-laporan.ditolak :laporan="$laporan" />
    @include('laporan.form', ['laporan' => $laporan])
</div>
@endsection
