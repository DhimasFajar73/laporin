@extends('layouts.guest')

@section('title', 'Buat Password Baru - LaporIN')

{{-- Halaman penuh tanpa menu untuk password sementara. Ganti password biasa ada di popup Profil. --}}
@section('content')
<main class="lap s-dua">
    <aside class="s-kiri">
        <img src="{{ asset('images/Long.svg') }}" alt="LaporIN">
        <div>
            <h2>Satu langkah lagi sebelum mulai bekerja</h2>
            <p>Password dari Data Entry hanya untuk masuk pertama kali. Buat yang hanya Anda tahu.</p>
            <ul>
                @foreach(['Mudah Anda ingat, sulit ditebak orang lain', 'Jangan pakai NIK atau tanggal lahir', 'Jangan dibagikan, termasuk ke rekan satu line'] as $saran)
                    <li><i><x-ph name="check" /></i>{{ $saran }}</li>
                @endforeach
            </ul>
        </div>
        <small>&copy; {{ date('Y') }} LaporIN</small>
    </aside>

    <section class="s-kanan">
        <div>
            <img class="s-logo" src="{{ asset('images/Long-gelap.svg') }}" alt="LaporIN">
            <h1>Buat password baru</h1>
            <div class="s-akun">
                <x-akun.foto :user="auth()->user()" class="l-av dark" />
                <span><b>{{ auth()->user()->nama_user }}</b><small>{{ auth()->user()->nik }}</small></span>
                <em>Password sementara</em>
            </div>

            <x-akun.ganti-sandi label="Password sementara">
                <button type="submit" class="l-btn dark">Simpan dan lanjutkan</button>
            </x-akun.ganti-sandi>

            <form method="POST" action="{{ route('logout') }}" class="s-kaki">
                @csrf
                Bukan akun Anda? <button type="submit">Keluar</button>
            </form>
        </div>
    </section>
</main>
<div class="toast-stack"><div id="toast-root" class="toast-root" role="status" aria-live="polite"></div></div>
@endsection
