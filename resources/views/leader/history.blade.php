@extends('layouts.app')

@section('title', 'Riwayat Verifikasi')
@section('heading', 'Riwayat Verifikasi')
@section('subheading', $total . ' laporan pernah Anda verifikasi')
@section('bare_content', '1')

@section('content')
@php
    use App\Support\DaftarLaporan;

    $tab = DaftarLaporan::tab('status', request('status'), [
        'disetujui_leader' => ['Disetujui', ['disetujui_leader']],
        'ditolak_leader' => ['Ditolak', ['ditolak_leader']],
        'perbaikan_ulang' => ['Perbaikan ulang', ['perbaikan_ulang']],
        'selesai' => ['Selesai', ['selesai']],
    ], $jumlah);
@endphp

<div class="lap">
    <x-laporan.daftar
        :laporan="$laporan"
        :action="route('leader.laporan.history')"
        :tab="$tab"
        :filter="[
            'gedung' => DaftarLaporan::gedung($gedungs, request('gedung')),
            'line' => DaftarLaporan::line($lines, request('line')),
            'jenis' => DaftarLaporan::filter('Jenis verifikasi', 'Awal dan akhir', ['awal' => 'Verifikasi awal', 'akhir' => 'Verifikasi akhir'], request('jenis')),
        ]"
        :kolom="['mesin', 'pelapor', 'hasil', 'status']"
        :line-anda="$assignedLineIds"
        cari="Cari tiket, mesin, atau pelapor"
        :detail="fn ($item) => route('leader.laporan.show', [$item, 'from' => 'history'])"
        kosong="Laporan yang Anda setujui atau tolak akan tercatat di sini."
    />
</div>
@endsection
