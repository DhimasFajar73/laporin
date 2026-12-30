@extends('layouts.app')

@section('title', 'Buat Laporan')
@section('heading', 'Buat Laporan')
@section('subheading', 'Laporan dikirim ke Leader untuk diverifikasi')
@section('bare_content', '1')

@section('content')
<div class="lap">
    @include('laporan.form', ['laporan' => null])
</div>
@endsection
