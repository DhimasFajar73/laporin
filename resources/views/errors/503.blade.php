@extends('layouts.error')
@section('judul', 'Sebentar, sedang dirapikan')
@section('lampu', 'biru')

@section('content')
    <x-error.kartu kode="503" lampu="biru" judul="Sebentar, sedang dirapikan">
        Aplikasi ditutup sebentar supaya datanya aman. Halaman ini terbuka sendiri begitu selesai.
        <x-slot:catat>
            <div class="er-catat" role="status"><x-ph name="arrows-clockwise" /><span>Dicek lagi dalam <b data-detik="30" data-ke="{{ App\Support\HalamanError::ulang() }}">30 detik</b></span></div>
        </x-slot:catat>
        <x-slot:aksi>
            <a class="er-btn gelap" href="{{ App\Support\HalamanError::ulang() }}">Cek sekarang</a>
        </x-slot:aksi>
    </x-error.kartu>
@endsection
