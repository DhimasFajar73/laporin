@extends('layouts.app')

@section('title', 'Verifikasi Laporan')
@section('heading', 'Verifikasi Laporan')
@section('subheading', $jumlahMenunggu . ' laporan menunggu keputusan Anda')
@section('bare_content', '1')

@section('content')
@php
    use App\Support\DaftarLaporan;

    $tab = DaftarLaporan::tab('status', request('status'), [
        'menunggu_verifikasi_leader' => ['Verifikasi awal', ['menunggu_verifikasi_leader']],
        'menunggu_verifikasi_selesai' => ['Verifikasi akhir', ['menunggu_verifikasi_selesai']],
        'disetujui_leader' => ['Disetujui', ['disetujui_leader']],
        'perbaikan_ulang' => ['Perbaikan ulang', ['perbaikan_ulang']],
    ], $jumlah);
@endphp

<div class="lap">
    <x-laporan.daftar
        :laporan="$laporan"
        :action="route('leader.laporan.index')"
        :tab="$tab"
        :filter="[
            'gedung' => DaftarLaporan::gedung($gedungs, request('gedung')),
            'line' => DaftarLaporan::line($lines, request('line')),
            'sort' => DaftarLaporan::filter('Urutkan', 'Prioritas utama', [
                'status' => 'Berdasarkan status', 'urgency' => 'Urgensi tertinggi', 'latest' => 'Terbaru', 'oldest' => 'Terlama',
            ], request('sort') === 'priority' ? '' : request('sort')),
        ]"
        :kolom="['mesin', 'pelapor', 'urgensi', 'status']"
        :line-anda="$assignedLineIds"
        cari="Cari tiket, mesin, atau pelapor"
        :detail="fn ($item) => route('leader.laporan.show', [$item, 'from' => 'index'])"
        :aksi="fn ($item) => in_array($item->id_laporan_kerusakan, $bisaDiverifikasi)
            ? [route('leader.laporan.show', [$item, 'from' => 'index']) . '#verifikasi', 'Verifikasi', true]
            : null"
    />
</div>
@endsection
