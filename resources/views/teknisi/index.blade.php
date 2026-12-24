@extends('layouts.app')

@section('title', 'Antrean Teknisi')
@section('heading', 'Antrean Teknisi')
@section('subheading', $siapDiambil . ' laporan siap diambil, line Anda didahulukan')
@section('bare_content', '1')

@section('content')
@php
    use App\Models\LaporanKerusakan;
    use App\Support\DaftarLaporan;

    $tab = DaftarLaporan::tab('status', request('status'), [
        'antrean' => ['Antrean baru', ['disetujui_leader']],
        'dikerjakan' => ['Sedang dikerjakan', ['diambil_teknisi', 'dalam_pengecekan', 'menunggu_sparepart', 'sedang_diperbaiki', 'menunggu_verifikasi_selesai']],
        'perbaikan_ulang' => ['Perbaikan ulang', ['perbaikan_ulang']],
    ], $jumlah);
@endphp

<div class="lap">
    <x-laporan.daftar
        :laporan="$laporan"
        :action="route('teknisi.laporan.index')"
        :tab="$tab"
        :filter="[
            'gedung' => DaftarLaporan::gedung($gedungs, request('gedung')),
            'line' => DaftarLaporan::line($lines, request('line')),
            'sort' => DaftarLaporan::filter('Urutkan', 'Line Anda dahulu', [
                'prioritas' => 'Urgensi tertinggi', 'terbaru' => 'Terbaru', 'terlama' => 'Terlama',
            ], request('sort')),
        ]"
        :kolom="['mesin', 'pelapor', 'shift', 'urgensi', 'status']"
        :line-anda="$myLineIds"
        :shifts="$shifts"
        cari="Cari tiket, mesin, atau pelapor"
        :detail="fn ($item) => route('teknisi.laporan.show', $item)"
        :aksi="fn ($item) => match (true) {
            $item->status_laporan === 'disetujui_leader' => [route('teknisi.laporan.show', $item) . '#ambil', 'Ambil', true],
            in_array($item->status_laporan, LaporanKerusakan::STATUS_DIKERJAKAN, true) => [route('teknisi.laporan.show', $item) . '#perbaikan', 'Lanjutkan', false],
            default => null,
        }"
        kosong="Laporan yang disetujui Leader akan masuk ke antrean ini."
    />
</div>
@endsection
