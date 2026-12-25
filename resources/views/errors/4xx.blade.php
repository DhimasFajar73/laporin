{{--
    Kode 4xx yang tidak punya halaman sendiri. 413 muncul sebelum sesi dibaca,
    jadi halaman ini tidak boleh memakai auth(), sesi, atau database.
--}}
@php
    use App\Support\HalamanError;

    $kode = (string) $exception->getStatusCode();
    [$lampu, $rupa, $judul, $isi] = match ($kode) {
        '405' => ['biru', '404', 'Eh, salah pintu', 'Halaman ini hanya bisa dibuka lewat tombol di dalam aplikasi, bukan dari alamatnya langsung.'],
        '413' => ['kuning', '403', 'Berkasnya kebesaran', 'Ukuran kiriman melewati batas server, jadi belum ada yang tersimpan. Pakai foto yang lebih kecil atau kurangi jumlahnya, lalu kirim lagi.'],
        '409', '422' => ['kuning', '403', 'Hmm, ini belum bisa diproses', HalamanError::pesan($exception) ?? 'Datanya mungkin sudah berubah. Muat ulang halamannya, lalu coba lagi.'],
        default => ['kuning', '404', 'Hmm, ini belum bisa diproses', 'Permintaannya tidak bisa dibaca server. Muat ulang halamannya, lalu coba lagi.'],
    };
@endphp
@extends('layouts.error')
@section('judul', $judul)
@section('lampu', $lampu)

@section('content')
    <x-error.kartu :kode="$kode" :lampu="$lampu" :judul="$judul" :rupa="$rupa">
        {{ $isi }}
        <x-slot:aksi>
            @if($kode === '405')
                <a class="er-btn gelap" href="{{ url('/dashboard') }}">Ke dashboard</a>
            @else
                <a class="er-btn gelap" href="{{ HalamanError::ulang() }}">Muat ulang</a>
            @endif
            <button type="button" class="er-btn" data-kembali>Kembali</button>
        </x-slot:aksi>
    </x-error.kartu>
@endsection
