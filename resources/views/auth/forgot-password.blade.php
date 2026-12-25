@extends('layouts.guest')

@section('title', 'Lupa Password - LaporIN')

@section('content')
<x-masuk kata="Laporkan kerusakan mesin, pantau sampai selesai diperbaiki" isi="Operator, leader, dan teknisi melihat status yang sama, dari laporan masuk sampai mesin jalan lagi.">
    @if(session('success'))
        <div role="status">
            <h1>Permintaan terkirim</h1>
            {{-- Sama untuk semua NIK supaya akun terdaftar tidak bisa ditebak. --}}
            <p class="mk-ket tetap">Jika NIK Anda terdaftar dan aktif, Data Entry sudah menerima permintaannya.</p>
        </div>
        <ol class="mk-langkah">
            <li><b>Temui Data Entry</b>Bawa kartu identitas karyawan.</li>
            <li><b>Terima password sementara</b>Hanya untuk masuk pertama kali.</li>
            <li><b>Masuk dan buat password baru</b>LaporIN memintanya begitu Anda masuk.</li>
        </ol>
        <a class="l-btn dark mk-kirim" href="{{ route('login') }}">Kembali ke login</a>
    @else
        <a class="mk-balik" href="{{ route('login') }}"><x-ph name="arrow-left" />Login</a>
        <h1>Lupa password</h1>
        <p class="mk-ket">Masukkan NIK Anda. Data Entry akan membuatkan password sementara.</p>
        @if($errors->any())
            <x-masuk.kabar warna="merah" ikon="warning-circle" :judul="$errors->first()" />
        @endif
        <form method="POST" action="{{ route('password.forgot.store') }}" data-periksa="lupa-sandi" data-gagal="Belum terkirim">
            @csrf
            <x-masuk.nik />
            <button type="submit" class="l-btn dark mk-kirim">Kirim permintaan</button>
        </form>
    @endif
</x-masuk>
@endsection
