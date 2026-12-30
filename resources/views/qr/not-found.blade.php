@extends('layouts.qr')

@section('title', 'QR tidak dikenal')

@section('content')
    <section class="q-ket tengah">
        <span class="d-ic red"><x-ph name="qr-code" weight="duotone" /></span>
        <h1 class="q-j">QR tidak dikenal</h1>
        <p>Stikernya mungkin sudah diganti, atau mesinnya sudah diarsipkan. Minta stiker baru ke Maintenance Support.</p>
    </section>

    @auth
        <a class="l-btn dark" href="{{ route('qr.scan') }}"><x-ph name="scan" />Scan ulang</a>
        <a class="l-btn" href="{{ route('dashboard') }}">Ke Dashboard</a>
    @else
        <a class="l-btn dark" href="{{ route('login') }}"><x-ph name="sign-in" />Masuk ke LaporIN</a>
        <a class="l-btn" href="{{ route('landing') }}">Ke beranda</a>
    @endauth
@endsection
