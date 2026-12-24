{{-- Panel tambah atau ubah satu gedung. $satu null berarti gedung baru. --}}
@php
    $kunci = 'gedung-' . ($satu?->id_gedung ?? 'baru');
    // Isian lama hanya untuk panel yang tadi dikirim.
    $dikirim = old('_panel') === $kunci;
    $isi = fn ($nama) => $dikirim ? old($nama) : $satu?->{$nama};
    $galat = fn ($nama) => $dikirim ? $errors->first($nama) : '';
    $langsung = $dikirim ? $errors->any() : (!$satu && !$errors->any() && request()->boolean('tambah'));
    $jumlahLine = $satu?->lines->count() ?? 0;
    $bisaHapus = $satu && !$jumlahLine && auth()->user()->hasPermission('gedung.delete');
@endphp
<template id="panel-{{ $kunci }}" data-judul="{{ $satu ? 'Ubah gedung' : 'Tambah gedung' }}" @if($langsung) data-langsung @endif>
    <div>
        <form method="POST" action="{{ $satu ? route('master.gedung.update', $satu) : route('master.gedung.store') }}" id="form-gedung" data-periksa="gedung" novalidate>
            @csrf
            @if($satu) @method('PUT') @endif
            <input type="hidden" name="_panel" value="{{ $kunci }}">
            <x-master.isian nama="nama_gedung" label="Nama gedung" ikon="buildings" :nilai="$isi('nama_gedung')" contoh="Contoh: Gedung Produksi A" maks="100" :galat="$galat('nama_gedung')" />
            <x-master.isian nama="kode_gedung" label="Kode gedung" ikon="hash" :nilai="$isi('kode_gedung')" contoh="Contoh: GD-A" maks="20" class="u-besar" :galat="$galat('kode_gedung')" />
            <x-master.isian nama="lokasi" label="Lokasi" ikon="map-pin" :nilai="$isi('lokasi')" contoh="Contoh: Blok C, sisi utara" maks="255" opsional :galat="$galat('lokasi')" />
            @if($jumlahLine)
                <div class="u-kena"><x-ph name="info" /><span>Gedung ini punya <b>{{ $jumlahLine }} line</b>. Gedung baru bisa dihapus setelah semua linenya dipindahkan atau dihapus.</span></div>
            @endif
        </form>
        @if($bisaHapus)
            <form method="POST" action="{{ route('master.gedung.destroy', $satu) }}" id="hapus-gedung" data-periksa="hapus-gedung" data-nama="{{ $satu->nama_gedung }}">
                @csrf
                @method('DELETE')
            </form>
        @endif
    </div>
    <footer>
        @if($bisaHapus)
            <button type="submit" form="hapus-gedung" class="l-btn"><x-ph name="trash" />Hapus</button>
        @else
            <button type="button" class="l-btn" data-tutup>Batal</button>
        @endif
        <button type="submit" form="form-gedung" class="l-btn dark">Simpan gedung</button>
    </footer>
</template>
