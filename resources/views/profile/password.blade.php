@extends('layouts.guest')

@section('title', 'Buat Password Baru - LaporIN')

{{-- Halaman penuh tanpa menu untuk password sementara. Ganti password biasa ada di popup Profil. --}}
@section('content')
<x-masuk class="mk-sandi" :beranda="false" kata="Satu langkah lagi sebelum mulai bekerja" isi="Password dari Data Entry hanya untuk masuk pertama kali. Buat yang mudah Anda ingat, dan jangan pakai NIK atau tanggal lahir.">
    <h1>Buat password baru</h1>
    <div class="s-akun">
        <x-akun.foto :user="auth()->user()" class="l-av dark" />
        <span><b>{{ auth()->user()->nama_user }}</b><small>{{ auth()->user()->nik }}</small></span>
        <em>Password sementara</em>
    </div>

    <x-akun.ganti-sandi label="Password sementara">
        <button type="submit" class="l-btn dark mk-kirim" data-proses="Menyimpan">Simpan dan lanjutkan</button>
    </x-akun.ganti-sandi>

    <form method="POST" action="{{ route('logout') }}" class="mk-kaki">
        @csrf
        Bukan akun Anda? <button type="submit" class="mk-taut">Keluar</button>
    </form>
</x-masuk>
@endsection
