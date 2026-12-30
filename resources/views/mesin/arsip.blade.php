@extends('layouts.app')

@section('title', 'Arsip Mesin')
@section('heading', 'Arsip mesin')
@section('subheading', 'Mesin yang sudah tidak dipakai')
@section('bare_content', '1')

@section('content')
@php
    use App\Support\DaftarLaporan;
    use App\Support\Formatter;

    $filter = ['gedung' => DaftarLaporan::gedung($gedungs, request('gedung'))];
    $bolehKembalikan = auth()->user()->hasPermission('mesin.update');
@endphp

<div class="lap">
    <section class="l-daftar m-diam" data-total="{{ $mesin->total() }}" data-satuan="mesin">
        <div class="l-card l-list">
            <x-laporan.saringan :action="route('mesin.arsip')" :filter="$filter" cari="Cari kode, nama, atau line" label-cari="Cari mesin di arsip" />
            <x-laporan.kerangka-baris class="l-muat" />

            <div class="l-rows" aria-live="polite" data-total-baru="{{ $mesin->total() }}">
                @if($mesin->isEmpty())
                    <div class="l-empty">
                        @if(DaftarLaporan::tersaring($filter))
                            <b>Tidak ada mesin yang cocok</b>Ubah kata kunci atau filternya.<br>
                            <a class="l-btn" href="{{ route('mesin.arsip') }}">Hapus filter</a>
                        @else
                            <b>Arsip kosong</b>Mesin yang diarsipkan muncul di sini.
                        @endif
                    </div>
                @else
                    <table class="l-table m-tbl">
                        <thead>
                            <tr>
                                <th scope="col">Mesin</th>
                                <th scope="col">Line</th>
                                <th scope="col">Diarsipkan</th>
                                <th scope="col"><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($mesin as $m)
                                <tr>
                                    <td><b>{{ $m->nama_mesin }}</b><small>{{ $m->kode_mesin }}</small></td>
                                    <td>{{ $m->line?->nama_line_produksi ?? '-' }}<small>{{ $m->line?->gedung?->nama_gedung ?? '-' }}</small></td>
                                    <td class="nw">{{ Formatter::tanggal($m->deleted_at) }}</td>
                                    <td class="act">
                                        @if($bolehKembalikan)
                                            <x-mesin.kembalikan :mesin="$m" class="sm" />
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <ul class="l-cards">
                        @foreach($mesin as $m)
                            <li class="l-rc">
                                <div class="l-rc-m">
                                    <span class="d-ic netral"><x-ph name="archive" weight="duotone" /></span>
                                    <span><b>{{ $m->nama_mesin }}</b><small>{{ $m->kode_mesin }}</small></span>
                                </div>
                                <dl>
                                    <div><dt>Line</dt><dd>{{ $m->line?->nama_line_produksi ?? '-' }}</dd></div>
                                    <div><dt>Diarsipkan</dt><dd>{{ Formatter::tanggal($m->deleted_at) }}</dd></div>
                                </dl>
                                @if($bolehKembalikan)
                                    <x-mesin.kembalikan :mesin="$m" />
                                @endif
                            </li>
                        @endforeach
                    </ul>

                    <x-laporan.halaman :laporan="$mesin" satuan="mesin" />
                @endif
            </div>
        </div>
    </section>
</div>
@endsection
