@extends('layouts.app')

@section('title', 'Line Produksi')
@section('heading', 'Line Produksi')
@section('subheading', 'Line, gedungnya, dan isinya')
@section('bare_content', '1')

@section('content')
@php
    use App\Support\DaftarLaporan;

    $filter = ['gedung' => DaftarLaporan::gedung($semuaGedung, is_scalar(request('gedung')) ? request('gedung') : '')];
    $bolehTambah = auth()->user()->hasPermission('line.create');
    $bolehUbah = auth()->user()->hasPermission('line.update');
    $jumlahOrang = fn ($line) => array_sum($orang[$line->id_line_produksi] ?? []);
@endphp

<div class="lap">
    <section class="l-daftar{{ $bolehUbah ? '' : ' m-diam' }}" data-total="{{ $lines->total() }}" data-satuan="line">
        <div class="l-card l-list">
            <x-laporan.saringan :action="route('master.line.index')" :filter="$filter" cari="Cari nama, kode, atau gedung" label-cari="Cari line">
                <x-slot:aksi>
                    @if($bolehTambah)
                        <button type="button" class="l-btn dark g-tambah" data-buka-panel="panel-line-baru" aria-haspopup="dialog"><x-ph name="plus" />Tambah line</button>
                    @endif
                </x-slot:aksi>
            </x-laporan.saringan>

            <x-laporan.kerangka-baris class="l-muat" />

            <div class="l-rows" aria-live="polite" data-total-baru="{{ $lines->total() }}">
                @if($lines->isEmpty())
                    <div class="l-empty">
                        @if(DaftarLaporan::tersaring($filter))
                            <b>Tidak ada line yang cocok</b>Ubah kata kunci atau filter gedung.<br>
                            <a class="l-btn" href="{{ route('master.line.index') }}">Hapus filter</a>
                        @else
                            <b>Belum ada line</b>Line yang ditambahkan muncul di sini.
                        @endif
                    </div>
                @else
                    <table class="l-table">
                        <thead>
                            <tr>
                                <th scope="col">Line</th>
                                <th scope="col">Kode</th>
                                <th scope="col">Gedung</th>
                                <th scope="col">Mesin</th>
                                <th scope="col">Orang ditempatkan</th>
                                @if($bolehUbah)<th scope="col"><span class="sr-only">Buka</span></th>@endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($lines as $line)
                                <tr @if($bolehUbah) data-buka-panel="panel-line-{{ $line->id_line_produksi }}" @endif>
                                    <td>@if($bolehUbah)<button type="button" class="g-nama" aria-haspopup="dialog">{{ $line->nama_line_produksi }}</button>@else<b class="g-nama">{{ $line->nama_line_produksi }}</b>@endif @if($line->deskripsi)<small>{{ $line->deskripsi }}</small>@endif</td>
                                    <td class="nw">{{ $line->kode_line }}</td>
                                    <td>{{ $line->gedung?->nama_gedung ?? '-' }}</td>
                                    <td class="nw">@if($line->mesins_count){{ $line->mesins_count }} mesin @else<span class="u-abu">Belum ada</span>@endif</td>
                                    <td class="nw">@if($jumlahOrang($line)){{ $jumlahOrang($line) }} orang @else<span class="u-abu">Belum ada</span>@endif</td>
                                    @if($bolehUbah)<td class="act"><x-ph name="caret-right" /></td>@endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <ul class="l-cards">
                        @foreach($lines as $line)
                            <li class="l-rc g-rc" @if($bolehUbah) data-buka-panel="panel-line-{{ $line->id_line_produksi }}" @endif>
                                <div class="l-rc-m">
                                    <span class="d-ic netral"><x-ph name="factory" weight="duotone" /></span>
                                    <span><b>@if($bolehUbah)<button type="button" class="g-nama" aria-haspopup="dialog">{{ $line->nama_line_produksi }}</button>@else{{ $line->nama_line_produksi }}@endif</b><small>{{ $line->kode_line }}, {{ $line->gedung?->nama_gedung ?? '-' }}</small></span>
                                </div>
                                <dl><div><dt>Mesin</dt><dd>{{ $line->mesins_count ?: 'Belum ada' }}</dd></div><div><dt>Orang</dt><dd>{{ $jumlahOrang($line) ?: 'Belum ada' }}</dd></div></dl>
                            </li>
                        @endforeach
                    </ul>

                    <x-laporan.halaman :laporan="$lines" satuan="line" />
                @endif

                {{-- Panel ikut dimuat ulang bersama hasil pencarian. --}}
                @includeWhen($bolehTambah, 'master.line.partials.panel', ['satu' => null, 'orang' => []])
                @if($bolehUbah)
                    @foreach($lines as $line)
                        @include('master.line.partials.panel', ['satu' => $line, 'orang' => $orang[$line->id_line_produksi] ?? []])
                    @endforeach
                @endif
            </div>
        </div>
    </section>
</div>
@endsection
