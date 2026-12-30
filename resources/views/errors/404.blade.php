@php
    use App\Support\HalamanError;

    $dalam = HalamanError::dalam();
    [$tujuan, $label] = HalamanError::beranda();
@endphp
@extends($dalam ? 'layouts.app' : 'layouts.error', ['title' => 'Tidak ditemukan - LaporIN'])
@section('heading', 'Tidak ditemukan')
@section('subheading', 'Halaman tidak bisa ditampilkan')
@section('bare_content', '1')
@section('judul', 'Waduh, halamannya tidak ketemu')
@section('lampu', 'biru')

@section('content')
    @if($dalam)<x-error.gaya />@endif
    <x-error.kartu kode="404" lampu="biru" judul="Waduh, halamannya tidak ketemu" :dalam="$dalam">
        {{ HalamanError::pesan($exception) ?? ($dalam
            ? 'Alamatnya mungkin salah ketik, atau datanya sudah dihapus atau diarsipkan.'
            : 'Alamatnya mungkin salah ketik. Periksa lagi, atau masuk dulu kalau Anda belum login.') }}
        <x-slot:aksi>
            <a class="er-btn gelap" href="{{ $tujuan }}">{{ $label }}</a>
            <button type="button" class="er-btn" data-kembali>Kembali</button>
        </x-slot:aksi>
    </x-error.kartu>
@endsection
