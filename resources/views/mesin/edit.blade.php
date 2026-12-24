@extends('layouts.app')

@php
    use App\Support\Formatter;

    $sebutan = "{$mesin->nama_mesin} ({$mesin->kode_mesin})";
@endphp

@section('title', $mesin->nama_mesin)
@section('heading', 'Mesin')
@section('subheading', 'Ubah data dan kelola stiker QR')
@section('bare_content', '1')

@section('content')
<div class="lap">
    <x-laporan.kembali :url="route('mesin.index')" ke="daftar mesin" />

    <section class="l-hero m-hero">
        <div>
            <x-status-tag :badge="Formatter::kondisiMesinBadge($mesin->kondisi_mesin)" />
            <h2>{{ $mesin->nama_mesin }}</h2>
            <dl>
                <div><dt>Kode</dt><dd>{{ $mesin->kode_mesin }}</dd></div>
                <div><dt>Line</dt><dd>{{ $mesin->line?->nama_line_produksi ?? '-' }}</dd></div>
                <div><dt>Gedung</dt><dd>{{ $mesin->line?->gedung?->nama_gedung ?? '-' }}</dd></div>
                <div><dt>Dipasang</dt><dd>{{ $mesin->tanggal_instalasi?->locale('id')->isoFormat('D MMM YYYY') ?? 'Belum diketahui' }}</dd></div>
            </dl>
            @if($mesin->qr_token)
                <div class="m-act">
                    @access('mesin.read')
                        <a class="l-btn m-lime" href="{{ route('mesin.qr.print', $mesin) }}"><x-ph name="printer" />Cetak stiker</a>
                    @endaccess
                    <button type="button" class="l-btn" data-unduh-qr="{{ $mesin->kode_mesin }}"><x-ph name="download-simple" />Unduh QR</button>
                    <a class="l-btn" href="{{ route('qr.handle', $mesin->qr_token) }}" target="_blank" rel="noopener"><x-ph name="eye" />Lihat hasil scan</a>
                </div>
            @endif
        </div>
        <x-mesin.stiker :mesin="$mesin" />
    </section>

    <div class="l-two">
        <form method="POST" action="{{ route('mesin.update', $mesin) }}" class="l-card" data-periksa="mesin">
            @csrf
            @method('PUT')
            <div class="l-head"><div><h2>Data mesin</h2><p>Mengubah data tidak mengganti QR.</p></div></div>
            @include('mesin._form-fields')
            <div class="l-actions"><button type="submit" class="l-btn dark m-save">Simpan perubahan</button></div>
        </form>

        <div class="m-two">
            <section class="l-card">
                <div class="l-head">
                    <h2>Kerusakan terakhir</h2>
                    @if($kerusakanTerakhir->isNotEmpty() && auth()->user()->hasPermission('mesin.read'))
                        <a class="d-link" href="{{ route('mesin.riwayat.show', ['mesin' => $mesin, 'periode' => 365]) }}">Lihat semua</a>
                    @endif
                </div>
                @if($kerusakanTerakhir->isEmpty())
                    <p class="m-kosong">Belum pernah dilaporkan rusak.</p>
                @else
                    <ul class="m-list">
                        @foreach($kerusakanTerakhir as $laporan)
                            <li>
                                <b>{{ Str::limit($laporan->deskripsi_kerusakan ?: '-', 120) }}</b>
                                <small>{{ Formatter::tanggal($laporan->tanggal_lapor) }}</small>
                                <x-status-tag :badge="Formatter::statusLaporanBadge($laporan->status_laporan)" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="l-card m-bahaya">
                <form method="POST" action="{{ route('mesin.qr.regenerate', $mesin) }}" data-periksa="ganti-qr" data-nama="{{ $mesin->nama_mesin }}">
                    @csrf
                    <b>Ganti QR</b>
                    <p>Pakai kalau stiker hilang atau disalahgunakan. Stiker lama langsung tidak berlaku.</p>
                    <button type="submit" class="l-btn"><x-ph name="arrows-clockwise" />Buat QR baru</button>
                </form>
                @access('mesin.delete')
                    <form method="POST" action="{{ route('mesin.destroy', $mesin) }}" data-periksa="arsip-mesin" data-nama="{{ $sebutan }}">
                        @csrf
                        @method('DELETE')
                        <b>Arsipkan mesin</b>
                        <p>Mesin hilang dari daftar dan QR-nya tidak bisa dibuka. Bisa dikembalikan dari Arsip.</p>
                        <button type="submit" class="l-btn"><x-ph name="archive" />Arsipkan</button>
                    </form>
                @endaccess
            </section>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" defer></script>
@endpush
