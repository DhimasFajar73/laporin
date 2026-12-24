@extends('layouts.app')

@section('title', 'Riwayat Kerusakan')
@section('heading', 'Riwayat kerusakan')
@section('subheading', 'Mesin yang paling sering rusak ada di atas')
@section('bare_content', '1')

@section('content')
@php
    use App\Support\DaftarLaporan;
    use App\Support\Formatter;

    $filter = ['gedung' => DaftarLaporan::gedung($gedungs, request('gedung'))];
    $detail = fn ($m) => route('mesin.riwayat.show', ['mesin' => $m, 'periode' => $periode]);
    // Urutannya menurun, jadi mesin pertama pada halaman 1 yang terbanyak.
    $terbanyak = max(1, (int) $mesin->max('jumlah_kerusakan'));
@endphp

<div class="lap">
    <section class="l-daftar" data-total="{{ $mesin->total() }}" data-satuan="mesin">
        <div class="d-stats m-tiga">
            <x-stat-card label="Total kerusakan" :value="Formatter::angka($ringkasan['kerusakan'])" icon="warning" tone="red" />
            <x-stat-card label="Mesin terdampak" :value="Formatter::angka($ringkasan['mesin'])" icon="cpu" tone="blue" />
            <x-stat-card label="Belum selesai" :value="Formatter::angka($ringkasan['belum_selesai'])" icon="clock" tone="amber" />
        </div>

        <div class="l-card l-list">
            <x-laporan.saringan :action="route('mesin.riwayat')" :tab="$tabPeriode" :filter="$filter" cari="Cari kode atau nama mesin" label-cari="Cari mesin" />
            <x-laporan.kerangka-baris class="l-muat" />

            <div class="l-rows" aria-live="polite" data-total-baru="{{ $mesin->total() }}">
                @if($mesin->isEmpty())
                    <div class="l-empty">
                        @if(DaftarLaporan::tersaring($filter))
                            <b>Tidak ada mesin yang cocok</b>Ubah kata kunci, filter, atau periodenya.
                        @else
                            <b>Tidak ada kerusakan</b>Tidak ada mesin yang dilaporkan rusak pada periode ini.
                        @endif
                    </div>
                @else
                    <table class="l-table m-tbl">
                        <thead>
                            <tr>
                                <th scope="col">Mesin</th>
                                <th scope="col">Line</th>
                                <th scope="col">Jumlah kerusakan</th>
                                <th scope="col">Terakhir rusak</th>
                                <th scope="col"><span class="sr-only">Buka</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($mesin as $m)
                                <tr data-href="{{ $detail($m) }}">
                                    <td><a href="{{ $detail($m) }}">{{ $m->nama_mesin }}</a><small>{{ $m->kode_mesin }}</small></td>
                                    <td>{{ $m->line?->nama_line_produksi ?? '-' }}<small>{{ $m->line?->gedung?->nama_gedung ?? '-' }}</small></td>
                                    <td class="m-lebar"><div class="m-bar"><b>{{ $m->jumlah_kerusakan }} kali</b><i style="width:{{ round($m->jumlah_kerusakan / $terbanyak * 100, 1) }}%"></i></div></td>
                                    <td class="nw">{{ Formatter::tanggal($m->terakhir_rusak) }}</td>
                                    <td class="act"><x-ph name="caret-right" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <ul class="l-cards">
                        @foreach($mesin as $m)
                            <li class="l-rc" data-href="{{ $detail($m) }}">
                                <div class="l-rc-m">
                                    <span><b><a href="{{ $detail($m) }}">{{ $m->nama_mesin }}</a></b><small>{{ $m->kode_mesin }}, {{ $m->line?->nama_line_produksi ?? '-' }}</small></span>
                                </div>
                                <div class="m-bar"><b>{{ $m->jumlah_kerusakan }} kali</b><i style="width:{{ round($m->jumlah_kerusakan / $terbanyak * 100, 1) }}%"></i></div>
                                <dl><div><dt>Terakhir rusak</dt><dd>{{ Formatter::tanggal($m->terakhir_rusak) }}</dd></div></dl>
                            </li>
                        @endforeach
                    </ul>

                    <x-laporan.halaman :laporan="$mesin" satuan="mesin" />
                @endif
                <p class="d-note">Laporan yang ditolak Leader tidak dihitung.</p>
            </div>
        </div>
    </section>
</div>
@endsection
