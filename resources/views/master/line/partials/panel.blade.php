{{--
    Panel tambah atau ubah satu line, dipakai halaman Line dan Gedung.
    $satu null berarti line baru; $orang berisi sebutan => jumlah yang bertugas.
--}}
@php
    $kunci = 'line-' . ($satu?->id_line_produksi ?? 'baru');
    $dikirim = old('_panel') === $kunci;
    $isi = fn ($nama) => $dikirim ? old($nama) : $satu?->{$nama};
    $galat = fn ($nama) => $dikirim ? $errors->first($nama) : '';
    $dari ??= 'line';
    $langsung = $dikirim ? $errors->any() : (!$satu && $dari === 'line' && !$errors->any() && request()->boolean('tambah'));
    $jumlahOrang = array_sum($orang);
    $penghalang = $satu?->penghalangHapus($jumlahOrang);
    $bisaHapus = $satu && $penghalang === null && auth()->user()->hasPermission('line.delete');
@endphp
<template id="panel-{{ $kunci }}" data-judul="{{ $satu ? 'Ubah line' : 'Tambah line' }}" @if($langsung) data-langsung @endif>
    <div>
        <form method="POST" action="{{ $satu ? route('master.line.update', $satu) : route('master.line.store') }}" id="form-line" data-periksa="line" novalidate>
            @csrf
            @if($satu) @method('PUT') @endif
            <input type="hidden" name="_panel" value="{{ $kunci }}">
            <input type="hidden" name="_dari" value="{{ $dari }}">
            @if($satu)
                <dl class="g-isi">
                    <div><dt>Mesin</dt><dd>{{ $satu->mesins_count ?: 'Belum ada' }}</dd></div>
                    <div><dt>Orang ditempatkan</dt><dd>{{ $jumlahOrang ?: 'Belum ada' }}</dd>@if($orang)<small>{{ collect($orang)->map(fn ($n, $sebutan) => "{$n} {$sebutan}")->implode(', ') }}</small>@endif</div>
                </dl>
            @endif
            <div class="l-field">
                <label class="l-label" for="id_gedung">Gedung</label>
                <div class="u-ik">
                    <x-ph name="buildings" />
                    <select class="l-in" name="id_gedung" id="id_gedung" aria-describedby="galat-id_gedung" @if($galat('id_gedung')) aria-invalid="true" @endif>
                        <option value="">Pilih gedung</option>
                        @foreach($semuaGedung as $g)
                            <option value="{{ $g->id_gedung }}" @selected((string) $isi('id_gedung') === (string) $g->id_gedung)>{{ $g->nama_gedung }}</option>
                        @endforeach
                    </select>
                </div>
                <p class="l-err" id="galat-id_gedung" data-galat="id_gedung" role="alert">{{ $galat('id_gedung') }}</p>
            </div>
            <x-master.isian nama="nama_line_produksi" label="Nama line" ikon="factory" :nilai="$isi('nama_line_produksi')" contoh="Contoh: Line Assembly 1" maks="100" :galat="$galat('nama_line_produksi')" />
            <x-master.isian nama="kode_line" label="Kode line" ikon="hash" :nilai="$isi('kode_line')" contoh="Contoh: LN-01" maks="20" class="u-besar" :galat="$galat('kode_line')" />
            <x-master.isian nama="deskripsi" label="Keterangan" ikon="text-align-left" :nilai="$isi('deskripsi')" contoh="Contoh: Perakitan awal" maks="255" opsional :galat="$galat('deskripsi')" />
            @if($penghalang)
                <div class="u-kena"><x-ph name="info" /><span>Line ini belum bisa dihapus karena {{ $penghalang }}</span></div>
            @endif
        </form>
        @if($bisaHapus)
            <form method="POST" action="{{ route('master.line.destroy', $satu) }}" id="hapus-line" data-periksa="hapus-line" data-nama="{{ $satu->nama_line_produksi }}">
                @csrf
                @method('DELETE')
                <input type="hidden" name="_dari" value="{{ $dari }}">
            </form>
        @endif
    </div>
    <footer>
        @if($bisaHapus)
            <button type="submit" form="hapus-line" class="l-btn"><x-ph name="trash" />Hapus</button>
        @else
            <button type="button" class="l-btn" data-tutup>Batal</button>
        @endif
        <button type="submit" form="form-line" class="l-btn dark">Simpan line</button>
    </footer>
</template>
