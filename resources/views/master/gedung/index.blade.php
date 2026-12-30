@extends('layouts.app')

@php
    $akun = auth()->user();
    $bolehTambah = $akun->hasPermission('gedung.create');
    $bolehUbah = $akun->hasPermission('gedung.update');
    $tambahLine = $akun->hasPermission('line.create');
    $ubahLine = $akun->hasPermission('line.update');
@endphp

@section('title', 'Gedung')
@section('heading', 'Gedung')
@section('subheading', 'Gedung dan line di dalamnya')
@section('bare_content', '1')

@section('content')
<div class="lap">
    <section class="l-daftar">
        <form method="GET" action="{{ route('master.gedung.index') }}" class="g-atas" role="search">
            <div class="l-search">
                <x-ph name="magnifying-glass" />
                <input class="l-in" type="search" name="search" value="{{ request('search') }}" placeholder="Cari gedung, lokasi, atau line" aria-label="Cari gedung" autocomplete="off">
            </div>
            @if($bolehTambah)
                <button type="button" class="l-btn dark" data-buka-panel="panel-gedung-baru" aria-haspopup="dialog"><x-ph name="plus" />Tambah gedung</button>
            @endif
        </form>

        <div class="l-rows" aria-live="polite">
            @if($gedung->isEmpty())
                <div class="l-card">
                    <div class="l-empty">
                        @if(request()->filled('search'))
                            <b>Tidak ada yang cocok</b>Ubah kata kunci.
                        @else
                            <b>Belum ada gedung</b>Tambahkan gedung dulu, lalu isi dengan line.
                        @endif
                    </div>
                </div>
            @else
                <div class="g-kisi">
                    @foreach($gedung as $satu)
                        <article class="g-ged">
                            <header>
                                <span class="d-ic blue"><x-ph name="buildings" weight="duotone" /></span>
                                <div><h2>{{ $satu->nama_gedung }}</h2><p>{{ $satu->kode_gedung }}{{ $satu->lokasi ? ", {$satu->lokasi}" : '' }}</p></div>
                                @if($bolehUbah)
                                    <button type="button" class="l-x" data-buka-panel="panel-gedung-{{ $satu->id_gedung }}" aria-haspopup="dialog" aria-label="Ubah {{ $satu->nama_gedung }}" title="Ubah"><x-ph name="pencil-simple" /></button>
                                @endif
                            </header>
                            @if($satu->lines->isEmpty())
                                <div class="g-sepi">Belum ada line di gedung ini.</div>
                            @else
                                <ul>
                                    @foreach($satu->lines as $line)
                                        @php $tag = $ubahLine ? 'button' : 'div'; @endphp
                                        <li>
                                            <{{ $tag }} class="g-line" @if($ubahLine) type="button" data-buka-panel="panel-line-{{ $line->id_line_produksi }}" aria-haspopup="dialog" @endif>
                                                <span>{{ $line->nama_line_produksi }}</span>
                                                <small>{{ $line->mesins_count ? "{$line->mesins_count} mesin" : 'Belum ada mesin' }}</small>
                                                @if($ubahLine)<x-ph name="caret-right" />@endif
                                            </{{ $tag }}>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                            <footer>
                                <span>{{ $satu->lines->count() }} line, {{ $satu->lines->sum('mesins_count') }} mesin</span>
                                @if($tambahLine)
                                    <button type="button" class="l-btn sm" data-buka-panel="panel-line-baru" data-gedung="{{ $satu->id_gedung }}" aria-haspopup="dialog"><x-ph name="plus" />Tambah line</button>
                                @endif
                            </footer>
                        </article>
                    @endforeach
                </div>
                @if($gedung->hasPages())
                    <x-laporan.halaman :laporan="$gedung" satuan="gedung" />
                @endif
            @endif

            {{-- Panel ikut dimuat ulang bersama hasil pencarian. --}}
            @if($bolehTambah)
                @include('master.gedung.partials.panel', ['satu' => null])
            @endif
            @if($tambahLine)
                @include('master.line.partials.panel', ['satu' => null, 'orang' => [], 'dari' => 'gedung'])
            @endif
            @foreach($gedung as $satu)
                @includeWhen($bolehUbah, 'master.gedung.partials.panel')
                @if($ubahLine)
                    @foreach($satu->lines as $line)
                        @include('master.line.partials.panel', ['satu' => $line, 'orang' => $orang[$line->id_line_produksi] ?? [], 'dari' => 'gedung'])
                    @endforeach
                @endif
            @endforeach
        </div>
    </section>
</div>
@endsection
