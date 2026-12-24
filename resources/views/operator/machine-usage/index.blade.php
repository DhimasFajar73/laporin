@extends('layouts.app')

@section('title', 'Penggunaan Mesin')
@section('heading', 'Penggunaan Mesin')
@section('subheading', $sesi ? 'Anda sedang memakai ' . ($sesi->mesin?->nama_mesin ?? 'mesin') : 'Mesin yang pernah Anda pakai dan hasilnya')
@section('bare_content', '1')

@section('content')
<div class="lap">
    <nav class="l-tabs k-tabs" aria-label="Pilih sesi">
        <a href="{{ route('operator.machine-usage.index', ['tab' => 'ini']) }}" data-tab="ini" @if($tab === 'ini') aria-current="true" @endif>Sesi ini</a>
        <a href="{{ route('operator.machine-usage.index', ['tab' => 'lalu']) }}" data-tab="lalu" @if($tab === 'lalu') aria-current="true" @endif>Sesi sebelumnya<small>{{ $riwayat->total() }}</small></a>
    </nav>

    <div data-isi-tab="ini" @if($tab !== 'ini') hidden @endif>
        @if($sesi)
            <x-kerja.sesi :sesi="$sesi"><x-kerja.aksi-sesi :sesi="$sesi" /></x-kerja.sesi>
            @include('operator.machine-usage._hasil')
        @else
            <section class="l-card l-empty">
                <b>Belum ada mesin yang dipakai</b>Check in dan pilih mesin untuk mulai mencatat produksi.
                @access('operator.checkin')
                    <br><a class="l-btn dark" href="{{ route('operator.checkin.index') }}">Buka Check In</a>
                @endaccess
            </section>
        @endif
    </div>

    <div data-isi-tab="lalu" @if($tab !== 'lalu') hidden @endif>
        <x-kerja.riwayat :riwayat="$riwayat" hasil />
    </div>
</div>
@endsection
