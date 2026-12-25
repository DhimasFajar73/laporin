@extends('layouts.error')
@section('judul', 'Formnya sudah ketiduran')
@section('lampu', 'kuning')

@section('content')
    <x-error.kartu kode="419" lampu="kuning" judul="Formnya sudah ketiduran">
        Demi keamanan, formnya sudah tidak berlaku. Isian terakhir belum tersimpan, jadi muat ulang lalu kirim lagi.
        <x-slot:aksi>
            <a class="er-btn gelap" href="{{ App\Support\HalamanError::ulang() }}">Muat ulang</a>
            <button type="button" class="er-btn" data-kembali>Kembali</button>
        </x-slot:aksi>
    </x-error.kartu>
@endsection
