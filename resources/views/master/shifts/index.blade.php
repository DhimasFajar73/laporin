@extends('layouts.app')

@php
    use App\Support\Formatter;

    $akun = auth()->user();
    $bolehTambah = $akun->hasPermission('shift.create');
    $bolehUbah = $akun->hasPermission('shift.update');
    $bolehHapus = $akun->hasPermission('shift.delete');
    $sekarang = round((now()->hour * 60 + now()->minute) / 14.4, 2);
@endphp

@section('title', 'Shift')
@section('heading', 'Shift')
@section('subheading', 'Jam kerja yang dipakai di jadwal')
@section('bare_content', '1')

@section('content')
<div class="lap">
    <div class="j-atas">
        <p>{{ $shifts->where('status_aktif', true)->count() }} shift aktif</p>
        @if($bolehTambah)
            <button type="button" class="l-btn dark" data-buka-panel="panel-shift-baru" aria-haspopup="dialog"><x-ph name="plus" />Tambah shift</button>
        @endif
    </div>

    <section class="l-card">
        @if($shifts->isEmpty())
            <div class="l-empty"><b>Belum ada shift</b>Tambahkan jam kerja dulu, lalu susun gilirannya di Rotasi Shift.</div>
        @else
            <div class="j-baris j-kepala" aria-hidden="true">
                <span>Shift</span>
                <span class="j-skala pt">
                    @foreach([0, 6, 12, 18, 24] as $j)<span @class(['dekat' => abs($j / 24 * 100 - $sekarang) < 13])>{{ sprintf('%02d', $j) }}</span>@endforeach
                    <span class="j-kini" style="left:clamp(26px,{{ $sekarang }}%,calc(100% - 26px))">{{ now()->format('H:i') }}</span>
                </span>
                <span>Dipakai di</span><span></span>
            </div>
            @foreach($shifts as $shift)
                @php
                    $grup = $pemakai[$shift->id_shift];
                    $tag = $bolehUbah ? 'button' : 'div';
                @endphp
                <{{ $tag }} @if($bolehUbah) type="button" data-buka-panel="panel-shift-{{ $shift->id_shift }}" aria-haspopup="dialog" @endif @class(['j-baris', 'mati' => !$shift->status_aktif])>
                    <span><span class="j-nm"><i class="j-dot" style="--c:{{ $shift->warnaTampil() }}"></i>{{ $shift->nama_shift }}</span><small>{{ $shift->rentangJam() }}, {{ $shift->lama() }}</small></span>
                    <span class="pt"><x-jadwal.pita :shift="$shift" garis /></span>
                    <span>
                        @if(!$shift->status_aktif)
                            <x-status-tag :badge="Formatter::statusUserBadge(false)" />
                        @elseif($grup->isEmpty())
                            <span class="u-abu">Belum dipakai</span>
                        @else
                            {{ $grup->count() }} grup<small class="gn">{{ $grup->implode('nama_jadwal', ', ') }}</small>
                        @endif
                    </span>
                    @if($bolehUbah)<x-ph name="caret-right" />@endif
                </{{ $tag }}>
            @endforeach
        @endif
    </section>

    @if($bolehTambah)
        @include('master.shifts.partials.panel', ['shift' => null, 'grup' => collect()])
    @endif
    @if($bolehUbah)
        @foreach($shifts as $shift)
            @include('master.shifts.partials.panel', ['grup' => $pemakai[$shift->id_shift]])
        @endforeach
    @endif
</div>
@endsection
