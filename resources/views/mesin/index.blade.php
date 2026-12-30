@extends('layouts.app')

@section('title', 'Mesin')
@section('heading', 'Mesin')
@section('subheading', 'Kondisi, penempatan line, dan stiker QR')
@section('bare_content', '1')

@section('content')
@php
    use App\Support\DaftarLaporan;
    use App\Support\Formatter;

    $tab = DaftarLaporan::kondisi(request('kondisi'), $jumlahKondisi ?? collect());
    $filter = ['gedung' => DaftarLaporan::gedung($gedungs, request('gedung'))];
    $bolehUbah = auth()->user()->hasPermission('mesin.update');
    $tujuan = fn ($m) => $bolehUbah ? route('mesin.edit', $m) : route('mesin.riwayat.show', $m);
@endphp

<div class="lap">
    <section class="l-daftar" data-total="{{ $mesin->total() }}" data-satuan="mesin">
        <div class="l-card l-list">
            <x-laporan.saringan :action="route('mesin.index')" :tab="$tab" :filter="$filter" cari="Cari kode, nama, atau line" label-cari="Cari mesin">
                <div class="push i-tombol-daftar">
                    @if($mesin->total())
                        <a class="l-btn" href="{{ route('mesin.qr.print-all', array_filter(request()->only(['search', 'kondisi', 'gedung']), 'filled')) }}"><x-ph name="printer" />Cetak {{ $mesin->total() }} QR</a>
                        <a class="l-btn" href="{{ route('mesin.export', array_filter(request()->only(['search', 'kondisi', 'gedung']), 'filled')) }}"><x-ph name="download-simple" />Export</a>
                    @endif
                    @access('mesin.create')
                        <a class="l-btn" href="{{ route('mesin.import.create') }}"><x-ph name="upload-simple" />Import</a>
                        <a class="l-btn dark" href="{{ route('mesin.create') }}"><x-ph name="plus" />Tambah mesin</a>
                    @endaccess
                </div>
            </x-laporan.saringan>

            <x-laporan.kerangka-baris class="l-muat" />

            <div class="l-rows" aria-live="polite" data-total-baru="{{ $mesin->total() }}">
                @if($mesin->isEmpty())
                    <div class="l-empty">
                        @if(DaftarLaporan::tersaring($filter, $tab))
                            <b>Tidak ada mesin yang cocok</b>Ubah kata kunci atau pilih kondisi lain.<br>
                            <a class="l-btn" href="{{ route('mesin.index') }}">Hapus filter</a>
                        @else
                            <b>Belum ada mesin</b>Mesin yang ditambahkan muncul di sini.
                        @endif
                    </div>
                @else
                    <table class="l-table m-tbl">
                        <thead>
                            <tr>
                                <th scope="col">Mesin</th>
                                <th scope="col">Line</th>
                                <th scope="col">Kondisi</th>
                                <th scope="col">Dipasang</th>
                                <th scope="col"><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($mesin as $m)
                                <tr data-href="{{ $tujuan($m) }}">
                                    <td><a href="{{ $tujuan($m) }}">{{ $m->nama_mesin }}</a><small>{{ $m->kode_mesin }}</small></td>
                                    <td>{{ $m->line?->nama_line_produksi ?? '-' }}<small>{{ $m->line?->gedung?->nama_gedung ?? '-' }}</small></td>
                                    <td><x-status-tag :badge="Formatter::kondisiMesinBadge($m->kondisi_mesin)" /></td>
                                    <td class="nw">
                                        @if($m->tanggal_instalasi){{ $m->tanggal_instalasi->locale('id')->isoFormat('D MMM YYYY') }}@else<span class="m-lama">Belum diketahui</span>@endif
                                    </td>
                                    <td class="act">
                                        <div class="m-aksi">
                                            @if($m->qr_token)
                                                <button type="button" class="l-btn sm" data-lihat-qr="stiker-{{ $m->id_mesin }}" aria-haspopup="dialog" aria-label="Lihat QR {{ $m->nama_mesin }}"><x-ph name="qr-code" />QR</button>
                                            @endif
                                            <a class="l-btn sm" href="{{ route('mesin.riwayat.show', $m) }}" aria-label="Riwayat {{ $m->nama_mesin }}">Riwayat</a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <ul class="l-cards">
                        @foreach($mesin as $m)
                            <li class="l-rc" data-href="{{ $tujuan($m) }}">
                                <div class="l-rc-m">
                                    <span class="d-ic blue"><x-ph name="cpu" weight="duotone" /></span>
                                    <span><b><a href="{{ $tujuan($m) }}">{{ $m->nama_mesin }}</a></b><small>{{ $m->kode_mesin }}</small></span>
                                    <x-status-tag :badge="Formatter::kondisiMesinBadge($m->kondisi_mesin)" />
                                </div>
                                <dl>
                                    <div><dt>Line</dt><dd>{{ $m->line?->nama_line_produksi ?? '-' }}</dd></div>
                                    <div><dt>Gedung</dt><dd>{{ Str::replaceStart('Gedung ', '', $m->line?->gedung?->nama_gedung ?? '-') }}</dd></div>
                                </dl>
                                @if($m->qr_token)
                                    <button type="button" class="l-btn" data-lihat-qr="stiker-{{ $m->id_mesin }}" aria-haspopup="dialog"><x-ph name="qr-code" />Lihat QR</button>
                                @endif
                            </li>
                        @endforeach
                    </ul>

                    {{-- Isi panel QR, dibuka oleh resources/js/mesin.js. --}}
                    @foreach($mesin->filter(fn ($m) => $m->qr_token) as $m)
                        <template id="stiker-{{ $m->id_mesin }}">
                            <div class="m-prev"><x-mesin.stiker :mesin="$m" /></div>
                            <footer>
                                <button type="button" class="l-btn" data-unduh-qr="{{ $m->kode_mesin }}"><x-ph name="download-simple" />Unduh</button>
                                <a class="l-btn dark" href="{{ route('mesin.qr.print', $m) }}"><x-ph name="printer" />Cetak stiker</a>
                            </footer>
                        </template>
                    @endforeach

                    <x-laporan.halaman :laporan="$mesin" satuan="mesin" />
                @endif
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" defer></script>
@endpush
