@php
    use App\Support\HalamanError;

    $dalam = HalamanError::dalam();
    $karenaRole = $dalam && HalamanError::karenaRole($exception);
    $judul = $karenaRole ? 'Eits, halaman ini bukan untuk role Anda' : 'Eits, bagian ini bukan untuk Anda';
    [$tujuan, $label] = HalamanError::beranda();
@endphp
@extends($dalam ? 'layouts.app' : 'layouts.error', ['title' => 'Tidak ada akses - LaporIN'])
@section('heading', 'Tidak ada akses')
@section('subheading', 'Halaman tidak bisa ditampilkan')
@section('bare_content', '1')
@section('judul', $judul)
@section('lampu', 'kuning')

@section('content')
    @if($dalam)<x-error.gaya />@endif
    <x-error.kartu kode="403" lampu="kuning" :judul="$judul" :dalam="$dalam">
        @if($karenaRole)
            Role {{ auth()->user()->role?->nama_role ?? 'Anda' }} tidak punya izin membukanya. Kalau Anda memang membutuhkannya, minta Data Entry mengubah hak aksesnya.
        @else
            {{ HalamanError::pesan($exception) ?? 'Halaman atau data ini hanya bisa dibuka oleh orang yang berkepentingan.' }}
        @endif
        <x-slot:aksi>
            <a class="er-btn gelap" href="{{ $tujuan }}">{{ $label }}</a>
            <button type="button" class="er-btn" data-kembali>Kembali</button>
        </x-slot:aksi>
    </x-error.kartu>
@endsection
