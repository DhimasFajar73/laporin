@extends('layouts.app')

@php
    use App\Support\Formatter;

    $akun = auth()->user();
    $bolehIsi = $akun->hasPermission('shift_rotation.assign') && $grupAktif->isNotEmpty();
@endphp

@section('title', 'Rotasi Shift')
@section('heading', 'Rotasi Shift')
@section('subheading', 'Grup kerja dan giliran shiftnya')
@section('bare_content', '1')

@section('content')
<div class="lap">
    @if($tanpaJadwal->isNotEmpty())
        <section class="u-pw">
            <span class="d-ic"><x-ph name="calendar-x" weight="duotone" /></span>
            <span><b>{{ $tanpaJadwal->count() }} operator belum punya jadwal</b>Mereka tidak bisa check in sampai masuk ke grup.</span>
            @if($bolehIsi)
                <button type="button" class="l-btn" data-buka-panel="panel-orang" aria-haspopup="dialog">Masukkan ke grup</button>
            @endif
        </section>
    @endif

    <div class="j-atas">
        <p>{{ $grupAktif->count() }} grup aktif</p>
        @if($akun->hasPermission('shift_rotation.create'))
            <a class="l-btn dark" href="{{ route('master.shift-rotation.create') }}"><x-ph name="plus" />Buat grup</a>
        @endif
    </div>

    @if($grup->isEmpty())
        <section class="l-card l-empty"><b>Belum ada grup</b>Buat grup, atur giliran shiftnya, lalu masukkan orangnya.</section>
    @else
        <div class="j-grup">
            @foreach($grup as $giliran)
                @php
                    [$warna, $teks] = $giliran->kini();
                    $anggota = $giliran->jadwal->anggotaAktif;
                @endphp
                <a href="{{ route('master.shift-rotation.anggota', $giliran->jadwal) }}">
                    <header><h2>{{ $giliran->jadwal->nama_jadwal }}</h2><x-status-tag :badge="Formatter::statusUserBadge($giliran->jadwal->status_aktif)" /></header>
                    <div class="j-kini-g">
                        <strong><i class="j-dot" style="--c:{{ $warna }}"></i>{{ $teks }}</strong>
                        <p @class(['u-belum' => $giliran->rusak()])>@if($giliran->rusak())<x-ph name="warning" />@endif{{ $giliran->kalimat() }}</p>
                    </div>
                    <x-jadwal.siklus :giliran="$giliran" />
                    <div class="j-kaki">
                        @if($anggota->isEmpty())
                            <span class="u-belum"><x-ph name="warning" />Belum ada anggota</span>
                        @else
                            <span class="j-tumpuk">@foreach($anggota->take(4) as $a)<x-laporan.inisial :nama="$a->user->nama_user" />@endforeach</span>{{ $anggota->count() }} anggota
                        @endif
                    </div>
                </a>
            @endforeach
        </div>
    @endif

    @if($bolehIsi && $tanpaJadwal->isNotEmpty())
        @include('master.shift-rotation.partials.panel-orang', ['judul' => 'Belum punya jadwal', 'orang' => $tanpaJadwal, 'pilihanGrup' => $grupAktif, 'grupLain' => collect()])
    @endif
</div>
@endsection
