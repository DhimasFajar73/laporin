@extends('layouts.error')
@section('judul', 'Aduh, servernya sedang sakit')
@section('lampu', 'merah')

@section('content')
    <x-error.kartu :kode="$kode ?? '500'" lampu="merah" judul="Aduh, servernya sedang sakit">
        Ini bukan kesalahan Anda. Kalau tadi sedang menyimpan sesuatu, cek dulu apakah sudah masuk sebelum mengirim ulang.
        <x-slot:catat>
            <div class="er-catat"><x-ph name="clock" /><span>Terjadi <b>{{ now('Asia/Jakarta')->locale('id')->isoFormat('D MMM YYYY, HH:mm') }} WIB</b>. Sebutkan waktu ini kalau melapor ke admin.</span></div>
        </x-slot:catat>
        <x-slot:aksi>
            <a class="er-btn gelap" href="{{ App\Support\HalamanError::ulang() }}">Coba lagi</a>
            <a class="er-btn" href="{{ url('/dashboard') }}">Ke dashboard</a>
        </x-slot:aksi>
    </x-error.kartu>
@endsection
