@extends('layouts.qr')

@php
    $jumlah = $daftarMesin->count();
    $lembar = $daftarMesin->chunk(6);
@endphp

@section('title', 'Cetak QR ' . ($massal ? "{$jumlah} mesin" : $daftarMesin->first()->kode_mesin))
@section('kelas', 'm-cetak')

@push('styles')
    <style>@page { size: A4 portrait; margin: 0; }</style>
@endpush

@section('content')
    <a class="l-back" href="{{ $kembaliUrl }}"><x-ph name="arrow-left" />Kembali</a>

    <section @class(['l-card m-pbar', 'salah' => $alamatLokal]) @unless($massal || $alamatLokal) data-cetak-otomatis @endunless>
        @if($alamatLokal)
            <p role="alert"><b>Jangan cetak dulu.</b> Alamat di dalam QR adalah {{ config('app.url') }}, yang hanya bisa dibuka dari komputer ini. Ganti APP_URL di file .env ke alamat server yang bisa dibuka dari HP.</p>
        @else
            <p><b>{{ $jumlah }} stiker, {{ $lembar->count() }} lembar A4.</b> Alamat di dalam QR: {{ config('app.url') }}. Kalau alamat server berubah, stiker harus dicetak ulang.</p>
        @endif
        <button type="button" class="l-btn dark" data-cetak><x-ph name="printer" />Cetak sekarang</button>
    </section>

    @foreach($lembar as $isi)
        <div class="m-lembar">
            @foreach($isi as $mesin)
                <x-mesin.stiker :mesin="$mesin" />
            @endforeach
        </div>
    @endforeach
@endsection

@push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" defer></script>
@endpush
