@php $detik = App\Support\HalamanError::tunggu($exception); @endphp
@extends('layouts.error')
@section('judul', 'Pelan-pelan dulu, ya')
@section('lampu', 'kuning')

@section('content')
    <x-error.kartu kode="429" lampu="kuning" judul="Pelan-pelan dulu, ya">
        Permintaan dari akun atau jaringan ini terlalu sering. Tunggu sebentar, tidak perlu memuat ulang.
        <x-slot:catat>
            <div class="er-catat" role="status"><x-ph name="clock" /><span>Bisa dicoba lagi dalam <b data-detik="{{ $detik }}">{{ $detik }} detik</b></span></div>
        </x-slot:catat>
        <x-slot:aksi>
            <button type="button" class="er-btn gelap" data-ulang="{{ App\Support\HalamanError::ulang() }}" data-tunggu disabled>Coba lagi</button>
            <button type="button" class="er-btn" data-kembali>Kembali</button>
        </x-slot:aksi>
    </x-error.kartu>
@endsection
