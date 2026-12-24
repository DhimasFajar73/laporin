@extends('layouts.app')

@php
    use App\Support\Formatter;

    $tempat = collect([$mesin->kode_mesin, $mesin->line?->nama_line_produksi, $mesin->line?->gedung?->nama_gedung])->filter()->join(', ');
@endphp

@section('title', 'Riwayat ' . $mesin->nama_mesin)
@section('heading', 'Riwayat kerusakan')
@section('subheading', 'Catatan kerusakan dan perbaikan satu mesin')
@section('bare_content', '1')

@section('content')
<div class="lap">
    <x-laporan.kembali :url="route('mesin.riwayat', ['periode' => $periode])" ke="riwayat kerusakan" />

    <section class="l-hero">
        <div class="l-hero-top">
            <div><h2>{{ $mesin->nama_mesin }}</h2><p>{{ $tempat }}</p></div>
            <x-status-tag :badge="Formatter::kondisiMesinBadge($mesin->kondisi_mesin)" />
        </div>
        @access('mesin.update')
            <div class="m-act"><a class="l-btn" href="{{ route('mesin.edit', $mesin) }}"><x-ph name="cpu" />Kelola mesin</a></div>
        @endaccess
    </section>

    <section class="l-card m-gap">
        <div class="l-bar">
            <nav class="l-tabs tetap" aria-label="Periode">
                @foreach($pilihanPeriode as $hari => $label)
                    <a href="{{ route('mesin.riwayat.show', ['mesin' => $mesin, 'periode' => $hari]) }}" @if($periode === $hari) aria-current="true" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            <span class="m-total"><b>{{ $laporan->total() }}</b> kerusakan</span>
        </div>

        @forelse($laporan as $item)
            <article class="m-rep">
                <header>
                    <div>
                        <h3>{{ $item->deskripsi_kerusakan ?: '-' }}</h3>
                        <small>{{ $item->nomor_tiket }}, dilaporkan {{ Formatter::tanggal($item->tanggal_lapor) }}</small>
                    </div>
                    <span>
                        <x-status-tag :badge="Formatter::urgensiBadge($item->tingkat_urgensi)" />
                        <x-status-tag :badge="Formatter::statusLaporanBadge($item->status_laporan)" />
                    </span>
                </header>
                @forelse($item->riwayatPerbaikan as $perbaikan)
                    <dl>
                        <div><dt>Teknisi</dt><dd>{{ $perbaikan->teknisi?->nama_user ?? '-' }}</dd></div>
                        <div><dt>Tindakan</dt><dd>{{ $perbaikan->tindakan ?: 'Belum dicatat' }}</dd></div>
                        <div><dt>Sparepart diganti</dt><dd>{{ $perbaikan->sparepart_diganti ?: 'Tidak ada' }}</dd></div>
                    </dl>
                @empty
                    <p class="m-kosong">{{ in_array($item->status_laporan, ['menunggu_verifikasi_leader', 'disetujui_leader'], true) ? 'Belum ditangani Teknisi.' : 'Tidak ada catatan perbaikan.' }}</p>
                @endforelse
            </article>
        @empty
            <div class="l-empty"><b>Tidak ada kerusakan</b>Mesin ini tidak dilaporkan rusak pada periode ini.</div>
        @endforelse

        @if($laporan->isNotEmpty())
            <x-laporan.halaman :laporan="$laporan" satuan="kerusakan" />
        @endif
    </section>
</div>
@endsection
