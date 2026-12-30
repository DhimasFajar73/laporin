@extends('layouts.app')

@section('title', 'Riwayat Laporan')
@section('heading', 'Riwayat Laporan')
@section('subheading', 'Laporan yang sudah selesai atau ditolak')
@section('bare_content', '1')

@section('content')
@php
    use App\Support\DaftarLaporan;

    $tab = DaftarLaporan::tab('status', in_array($status, ['selesai', 'ditolak_leader'], true) ? $status : '', [
        'selesai' => ['Selesai', ['selesai']],
        'ditolak_leader' => ['Ditolak', ['ditolak_leader']],
    ], $jumlah);
    $namaBulan = collect(range(1, 12))->mapWithKeys(fn ($b) => [$b => now()->startOfYear()->month($b)->locale('id')->isoFormat('MMMM')]);
    $tahunIni = (string) now()->year;
    $opsiTahun = collect([$tahunIni, ...$listTahun])->map(fn ($t) => (string) $t)->unique()->mapWithKeys(fn ($t) => [$t => $t])->all() + ['semua' => 'Semua tahun'];
@endphp

<div class="lap">
    <x-laporan.daftar
        :laporan="$laporan"
        :action="route('ceo.laporan.history')"
        :tab="$tab"
        :filter="[
            'id_gedung' => DaftarLaporan::gedung($gedungs, $idGedung),
            'id_line_produksi' => DaftarLaporan::line($lines, $idLine),
            'bulan' => DaftarLaporan::filter('Bulan', 'Semua bulan', $namaBulan, $bulan),
            'tahun' => DaftarLaporan::filter('Tahun', '', $opsiTahun, $tahun, $tahunIni),
        ]"
        :kolom="['mesin', 'pelapor', 'status', 'durasi']"
        produk
        cari="Cari tiket, mesin, produk, atau kerusakan"
        :detail="fn ($item) => route('ceo.laporan.show', [$item, 'from' => 'history'])"
        kosong="Laporan akan masuk ke sini setelah selesai atau ditolak."
    >
        <x-slot:atas>
            <div class="d-stats">
                <x-stat-card label="Selesai" :value="$stats['total_selesai']" note="Sesuai penyaring" icon="check-circle" tone="green" />
                <x-stat-card label="Bulan ini" :value="$stats['bulan_ini']" note="Laporan selesai" icon="calendar-dots" tone="blue" />
                <x-stat-card label="Tahun ini" :value="$stats['tahun_ini']" note="Laporan selesai" icon="chart-line-up" tone="indigo" />
                <x-stat-card label="Ditolak" :value="$stats['total_ditolak']" note="Sesuai penyaring" icon="x-circle" tone="red" />
            </div>
        </x-slot:atas>
    </x-laporan.daftar>
</div>
@endsection
