@extends('layouts.app')

@php
    use App\Models\Shift;

    $awal = $hari->first();
    $format = fn ($t, $pola) => $t->locale('id')->isoFormat($pola);
    // Geser minggu mempertahankan hari ke berapa yang dipilih.
    $tautan = fn ($mulai, $pilih) => route('master.kalender-jadwal.index', array_filter([
        'mulai' => $mulai->toDateString(),
        'tanggal' => $pilih->toDateString(),
        'search' => $cari,
    ]));
    $libur = $masuk->get('libur', collect());
    $diHariIni = $awal->isToday() && $dipilih->isToday();
@endphp

@section('title', 'Kalender Jadwal')
@section('heading', 'Kalender Jadwal')
@section('subheading', 'Siapa masuk dan kapan')
@section('bare_content', '1')

@section('content')
<div class="lap">
    <section data-kalender>
        <div class="l-card">
            <div class="j-bar">
                <div class="j-minggu">
                    @foreach([[-7, 'caret-left', 'Tujuh hari sebelumnya'], [7, 'caret-right', 'Tujuh hari berikutnya']] as [$n, $ikon, $label])
                        <a class="l-btn ik" href="{{ $tautan($awal->addDays($n), $dipilih->addDays($n)) }}" data-mulai="{{ $awal->addDays($n)->toDateString() }}" data-tanggal="{{ $dipilih->addDays($n)->toDateString() }}" data-fokus="{{ $ikon }}" aria-label="{{ $label }}"><x-ph :name="$ikon" /></a>
                    @endforeach
                    @if($diHariIni)
                        <span class="l-btn" aria-disabled="true">Hari ini</span>
                    @else
                        <a class="l-btn" href="{{ route('master.kalender-jadwal.index', array_filter(['search' => $cari])) }}" data-mulai="" data-tanggal="">Hari ini</a>
                    @endif
                    <h2>{{ $format($awal, 'D MMM') }} sampai {{ $format($hari->last(), 'D MMM YYYY') }}</h2>
                </div>
                <form method="GET" action="{{ route('master.kalender-jadwal.index') }}" class="l-search" role="search">
                    <x-ph name="magnifying-glass" />
                    <input class="l-in" type="search" name="search" value="{{ $cari }}" placeholder="Cari nama atau NIK" aria-label="Cari orang" autocomplete="off">
                    <input type="date" name="mulai" value="{{ request('mulai') ? $awal->toDateString() : '' }}" hidden>
                    <input type="date" name="tanggal" value="{{ request('tanggal') ? $dipilih->toDateString() : '' }}" hidden>
                </form>
            </div>

            @if($baris->isEmpty())
                <div class="l-empty">
                    @if($cari !== '')
                        <b>Tidak ada yang cocok</b>Orang ini belum masuk grup, atau kata kuncinya salah.
                    @else
                        <b>Belum ada grup aktif</b>Buat grup dulu di menu Rotasi Shift.
                    @endif
                </div>
            @else
                <div class="j-kal">
                    <span class="pj"></span>
                    @foreach($hari as $t)
                        <a href="{{ $tautan($awal, $t) }}" data-mulai="{{ $awal->toDateString() }}" data-tanggal="{{ $t->toDateString() }}" data-fokus="{{ $t->toDateString() }}" @class(['hr', 'ini' => $t->isToday()]) @if($t->isSameDay($dipilih)) aria-current="date" @endif aria-label="{{ $format($t, 'dddd, D MMMM') }}">
                            <small>{{ $format($t, 'ddd') }}</small><b>{{ $t->day }}</b>
                        </a>
                    @endforeach
                    @foreach($baris as $b)
                        @if($b['url'])
                            <a class="gr" href="{{ $b['url'] }}"><span>{{ $b['nama'] }}</span><small>{{ $b['ket'] }}</small></a>
                        @else
                            <div class="gr"><span>{{ $b['nama'] }}</span><small>{{ $b['ket'] }}</small></div>
                        @endif
                        @foreach($b['hari'] as $giliran)
                            @if($giliran instanceof Shift)
                                <div class="j-sel" style="--c:{{ $giliran->warnaTampil() }}"><b>{{ $giliran->namaPendek() }}</b><small>{{ $giliran->rentangJam(' - ') }}</small></div>
                            @else
                                <div class="j-sel off"><b>{{ $giliran ? 'Libur' : 'Belum' }}</b></div>
                            @endif
                        @endforeach
                    @endforeach
                </div>
            @endif
        </div>

        @if($cari === '' && $baris->isNotEmpty())
            <div class="j-masuk">
                <h2>{{ $dipilih->isToday() ? 'Yang masuk hari ini' : 'Yang masuk ' . $format($dipilih, 'dddd, D MMMM') }}</h2>
                <div class="j-shf">
                    @foreach($shifts as $shift)
                        @include('master.kalender-jadwal.partials.kartu', ['warna' => $shift->warnaTampil(), 'judul' => $shift->nama_shift, 'ket' => $shift->rentangJam(), 'orang' => $masuk->get($shift->id_shift, collect())])
                    @endforeach
                    @if($libur->isNotEmpty())
                        @include('master.kalender-jadwal.partials.kartu', ['warna' => '#cbd5e1', 'judul' => 'Libur', 'ket' => 'Tidak bekerja hari itu', 'orang' => $libur])
                    @endif
                </div>
            </div>
        @endif
    </section>
</div>
@endsection
