@extends('layouts.app')

@section('title', 'Pengalihan Teknisi')
@section('heading', 'Pengalihan Teknisi')
@section('subheading', $total . ' laporan di line Anda sedang dikerjakan dan bisa dialihkan')
@section('bare_content', '1')

@section('content')
@php use App\Support\DaftarLaporan; @endphp

<div class="lap">
    <x-laporan.daftar
        :laporan="$laporan"
        :action="route('leader.laporan.handover.index')"
        :filter="[
            'gedung' => DaftarLaporan::gedung($gedungs, request('gedung')),
            'line' => DaftarLaporan::line($lines, request('line')),
            'status' => DaftarLaporan::status(request('status'), $statuses),
        ]"
        :kolom="['mesin', 'teknisi', 'status']"
        cari="Cari tiket, mesin, pelapor, atau teknisi"
        :detail="fn ($item) => route('leader.laporan.show', [$item, 'from' => 'pengalihan'])"
        :aksi="fn ($item) => [route('leader.laporan.handover.form', $item), 'Alihkan', true]"
        kosong="Laporan yang sedang dikerjakan teknisi di line Anda akan muncul di sini."
    />
</div>
@endsection
