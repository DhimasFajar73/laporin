@extends('layouts.app')

@section('title', 'Laporan & Analitik')
@section('heading', 'Laporan & Analitik')
@section('subheading', 'Seluruh laporan kerusakan di pabrik')
@section('bare_content', '1')

@section('content')
@php
    use App\Support\DaftarLaporan;

    $namaPeriode = ['hari' => 'Hari ini', 'minggu' => 'Minggu ini', 'bulan' => 'Bulan ini', 'tahun' => 'Tahun ini', 'all' => 'Semua'];
    $tab = [
        'param' => 'periode',
        'label' => 'Periode',
        'aktif' => isset($namaPeriode[$periode]) ? $periode : 'all',
        'bawaan' => 'bulan',
        'opsi' => collect($namaPeriode)->map(fn ($label, $nilai) => ['nilai' => $nilai, 'label' => $label, 'jumlah' => $jumlah[$nilai]])->values()->all(),
    ];
@endphp

<div class="lap">
    <x-laporan.daftar
        :laporan="$laporan"
        :action="route('ceo.laporan.index')"
        :tab="$tab"
        :filter="[
            'id_gedung' => DaftarLaporan::gedung($gedungs, $idGedung),
            'id_line_produksi' => DaftarLaporan::line($lines, $idLine),
            'status' => DaftarLaporan::status($status),
            'urgensi' => DaftarLaporan::urgensi($urgensi),
        ]"
        :kolom="['mesin', 'pelapor', 'urgensi', 'status']"
        produk
        cari="Cari tiket, mesin, produk, atau kerusakan"
        :detail="fn ($item) => route('ceo.laporan.show', $item)"
    >
        <x-slot:atas>
            <div class="d-stats">
                <x-stat-card label="Total laporan" :value="$stats['total']" note="Sesuai penyaring" icon="file-text" tone="blue" />
                <x-stat-card label="Sedang proses" :value="$stats['proses']" note="Belum selesai" icon="wrench" tone="violet" />
                <x-stat-card label="Selesai" :value="$stats['selesai']" note="Sudah diverifikasi" icon="check-circle" tone="green" />
                <x-stat-card label="Ditolak" :value="$stats['ditolak']" note="Ditolak Leader" icon="x-circle" tone="red" />
            </div>
        </x-slot:atas>
        <x-slot:alat>
            <div class="push">
                <a class="l-btn" href="{{ route('ceo.laporan.export.pdf', request()->except('page')) }}" download aria-label="Unduh PDF"><x-ph name="download-simple" />PDF</a>
                <a class="l-btn" href="{{ route('ceo.laporan.export.excel', request()->except('page')) }}" download aria-label="Unduh Excel"><x-ph name="download-simple" />Excel</a>
            </div>
        </x-slot:alat>
    </x-laporan.daftar>
</div>
@endsection
