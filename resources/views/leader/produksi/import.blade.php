@extends('layouts.app')

@section('title', 'Import Produksi')
@section('heading', 'Import produksi')
@section('subheading', 'Masukkan hasil produksi harian untuk mesin di line Anda')
@section('bare_content', '1')

@section('content')
@php
    use App\Support\Formatter;
    use Illuminate\Support\Carbon;
@endphp

<div class="lap">
    <x-laporan.kembali :url="route('leader.produksi.index')" ke="Hasil Produksi" />

    <div class="u-col">
    @if($adaLine)
        <x-impor :atur="$atur" />
    @else
        <section class="l-card l-empty"><b>Anda belum memiliki penempatan line yang aktif</b>Hubungi Data Entry untuk mengatur penempatan.</section>
    @endif

    <section class="l-card" id="riwayat" data-selain-impor>
        <div class="l-head"><div><h2>Riwayat import</h2><p>Kalau ada yang salah, batalkan import-nya, lalu import lagi file yang sudah benar.</p></div></div>
        @if($riwayat->isEmpty())
            <div class="l-empty"><b>Belum ada import</b>Import yang sudah disimpan muncul di sini.</div>
        @else
            <ul class="i-riwayat">
                @foreach($riwayat as $satu)
                    @php [$dari, $sampai] = [Formatter::hari(Carbon::parse($satu->dari)), Formatter::hari(Carbon::parse($satu->sampai))]; @endphp
                    <li>
                        <div>
                            <h3 data-asli>{{ $satu->sumber }}</h3>
                            <p><span>Di-import oleh</span> <span data-asli>{{ $satu->oleh }}</span>, {{ Formatter::tanggal(Carbon::parse($satu->waktu)) }}</p>
                        </div>
                        <form method="POST" action="{{ route('leader.produksi.import.destroy', $satu->kode_impor) }}" data-batal-impor data-sumber="{{ $satu->sumber }}" data-baris="{{ $satu->baris }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="l-btn">Batalkan import</button>
                        </form>
                        <dl>
                            <div><dt>Periode</dt><dd>{{ $dari === $sampai ? $dari : "{$dari} sampai {$sampai}" }}</dd></div>
                            <div><dt>Mesin</dt><dd>{{ $satu->mesin }}</dd></div>
                            <div><dt>Baris</dt><dd>{{ Formatter::angka($satu->baris) }}</dd></div>
                            <div><dt>Produksi</dt><dd>{{ Formatter::angka((int) $satu->produksi) }}</dd></div>
                        </dl>
                        @if($satu->dilewati)<span class="i-tag tetap">{{ $satu->dilewati }} baris memakai data operator</span>@endif
                    </li>
                @endforeach
            </ul>
            @if($riwayat->hasPages())<x-laporan.halaman :laporan="$riwayat" satuan="import" />@endif
        @endif
    </section>
    </div>
</div>
@endsection
