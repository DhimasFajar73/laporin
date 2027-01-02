@extends('layouts.guest')

@section('title', 'Login - LaporIN')

@section('content')
@php
    // Sisa waktu dari percobaan terakhir (session) atau dari pemeriksaan saat halaman dibuka.
    $kunci = max(0, (int) session('lockout_seconds', $lockoutSeconds ?? 0));
@endphp
<x-masuk rupa="login" kata="Selamat bekerja." isi="Lihat kondisi mesin di line Anda sebelum shift dimulai.">
    <h1>Masuk ke LaporIN</h1>
    <p class="mk-ket">Pakai NIK dan password Anda.</p>

    @if($kunci > 0)
        <x-masuk.kabar warna="merah" ikon="clock" judul="Terlalu banyak percobaan" data-kabar-kunci>
            Tunggu sampai waktunya habis.
            <div class="mk-sisa"><i></i></div>
        </x-masuk.kabar>
    @elseif($errors->any())
        <x-masuk.kabar warna="merah" ikon="warning-circle" :judul="$errors->first()">
            @if($errors->first('nik') === 'NIK atau password salah.') Periksa lagi, atau minta password baru lewat Lupa password. @endif
        </x-masuk.kabar>
    @endif
    @if(session('success'))
        <x-masuk.kabar warna="hijau" ikon="check-circle" :judul="session('success')" />
    @endif
    @if(session('warning'))
        <x-masuk.kabar warna="kuning" ikon="warning-circle" :judul="session('warning')" />
    @endif

    <form method="POST" action="{{ route('login.store') }}" data-periksa="login" data-gagal="Belum masuk" @if($kunci > 0) data-kunci="{{ $kunci }}" @endif>
        @csrf
        <x-masuk.nik :mati="$kunci > 0" :fokus="!old('nik')" />
        <div class="l-field">
            <label class="l-label" for="password">Password</label>
            <div class="u-ik u-mata">
                <x-ph name="lock-key" />
                <input class="l-in" type="password" name="password" id="password" placeholder="Masukkan password" autocomplete="current-password" required aria-describedby="galat-password" @disabled($kunci > 0) @if(old('nik') && $kunci === 0) autofocus @endif>
                <button type="button" data-lihat-sandi aria-pressed="false" aria-label="Tampilkan password" @disabled($kunci > 0)><x-ph name="eye" /><x-ph name="eye-slash" /></button>
            </div>
            <p class="mk-caps" data-caps role="status" hidden><x-ph name="arrow-fat-line-up" />Caps Lock menyala</p>
            <p class="l-err" id="galat-password" data-galat="password" role="alert"></p>
        </div>
        <div class="mk-sebaris">
            <label class="mk-ingat"><input type="checkbox" name="remember" value="1" @disabled($kunci > 0)>Ingat saya</label>
            <a class="mk-taut" href="{{ route('password.forgot') }}">Lupa password?</a>
        </div>
        <button type="submit" class="l-btn dark mk-kirim" data-proses="Memeriksa" @disabled($kunci > 0)>{{ $kunci > 0 ? "Coba lagi dalam {$kunci} detik" : 'Masuk' }}</button>
    </form>
    <p class="mk-kaki">Belum punya akun? Hubungi Data Entry.</p>
    <p class="mk-pasang" data-pasang hidden><button type="button" class="mk-taut"><x-ph name="download-simple" />Pasang aplikasi</button></p>
</x-masuk>
@endsection
