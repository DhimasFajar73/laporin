@extends('layouts.app')

@section('title', 'Riwayat Laporan')
@section('heading', 'Riwayat Laporan')
@section('subheading', $total . ($isTeknisi ? ' laporan pernah Anda kerjakan' : ' laporan kerusakan'))
@section('bare_content', '1')

@section('content')
@php
    use App\Support\DaftarLaporan;

    $label = ['menunggu' => 'Menunggu', 'proses' => 'Diproses', 'ditolak' => 'Ditolak', 'dikerjakan' => 'Dikerjakan', 'verifikasi' => 'Menunggu verifikasi', 'selesai' => 'Selesai'];
    $tab = DaftarLaporan::tab(
        'tahap',
        isset($kelompok[(string) request('tahap')]) ? request('tahap') : '',
        collect($kelompok)->map(fn ($statuses, $kunci) => [$label[$kunci], $statuses])->all(),
        $jumlah
    );
    $bolehBuat = auth()->user()->hasPermission('laporan.create');
@endphp

<div class="lap" @if(session('laporan_terkirim')) data-laporan-terkirim @endif>
    <x-laporan.daftar
        :laporan="$laporan"
        :action="route('laporan.index')"
        :tab="$tab"
        :filter="[
            'status' => DaftarLaporan::status(request('status')),
            'urgency' => DaftarLaporan::urgensi(request('urgency')),
        ]"
        :kolom="['mesin', 'urgensi', 'status', $isTeknisi ? 'diperbarui' : 'tanggal']"
        :detail="fn ($item) => route('laporan.show', [$item, 'from' => 'laporan'])"
        :aksi="fn ($item) => $item->status_laporan === 'ditolak_leader' && (int) $item->id_user === (int) auth()->id()
            ? [route('laporan.edit', $item), 'Perbaiki', true]
            : null"
        :kosong="$bolehBuat ? 'Laporan yang Anda buat akan muncul di sini.' : 'Laporan akan muncul di sini setelah masuk.'"
    >
        @if($bolehBuat)
            <x-slot:alat>
                <div class="push cta"><a class="l-btn dark" href="{{ route('laporan.create') }}"><x-ph name="plus" />Buat laporan</a></div>
            </x-slot:alat>
        @endif
    </x-laporan.daftar>
</div>
@endsection
