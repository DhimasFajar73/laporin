{{-- Isian data mesin untuk halaman tambah dan kelola. $mesin kosong saat menambah. --}}
@php
    $mesin ??= null;
    $keterangan = ['baik' => 'Siap dipakai', 'rusak_ringan' => 'Masih bisa jalan', 'rusak_berat' => 'Tidak bisa dipakai', 'maintenance' => 'Sedang dirawat'];
    $kondisiDipilih = old('kondisi_mesin', $mesin?->kondisi_mesin ?? 'baik');
    $lineDipilih = (string) old('id_line_produksi', $mesin?->id_line_produksi);
@endphp

<div class="l-fields">
    <div class="l-field">
        <label class="l-label" for="kode_mesin">Kode mesin</label>
        <input class="l-in" type="text" name="kode_mesin" id="kode_mesin" value="{{ old('kode_mesin', $mesin?->kode_mesin) }}" maxlength="30" placeholder="Contoh: ASM-01" autocomplete="off" required aria-describedby="galat-kode_mesin" @error('kode_mesin') aria-invalid="true" @enderror>
        <x-laporan.galat untuk="kode_mesin" />
    </div>
    <div class="l-field">
        <label class="l-label" for="nama_mesin">Nama mesin</label>
        <input class="l-in" type="text" name="nama_mesin" id="nama_mesin" value="{{ old('nama_mesin', $mesin?->nama_mesin) }}" maxlength="100" placeholder="Contoh: Mesin Assembly 01" autocomplete="off" required aria-describedby="galat-nama_mesin" @error('nama_mesin') aria-invalid="true" @enderror>
        <x-laporan.galat untuk="nama_mesin" />
    </div>
    <div class="l-field">
        <label class="l-label" for="id_line_produksi">Line produksi</label>
        <select class="l-in" name="id_line_produksi" id="id_line_produksi" required aria-describedby="galat-id_line_produksi" @error('id_line_produksi') aria-invalid="true" @enderror>
            <option value="">Pilih line</option>
            @foreach($lines->groupBy(fn ($line) => $line->gedung?->nama_gedung ?? 'Tanpa gedung')->sortKeys() as $gedung => $isi)
                <optgroup label="{{ $gedung }}">
                    @foreach($isi as $line)
                        <option value="{{ $line->id_line_produksi }}" @selected($lineDipilih === (string) $line->id_line_produksi)>{{ $line->nama_line_produksi }}</option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
        <x-laporan.galat untuk="id_line_produksi" />
    </div>
    <div class="l-field">
        <label class="l-label" for="tanggal_instalasi">Tanggal dipasang <span>(boleh kosong)</span></label>
        <input class="l-in" type="date" name="tanggal_instalasi" id="tanggal_instalasi" value="{{ old('tanggal_instalasi', $mesin?->tanggal_instalasi?->format('Y-m-d')) }}" aria-describedby="galat-tanggal_instalasi" @error('tanggal_instalasi') aria-invalid="true" @enderror>
        <x-laporan.galat untuk="tanggal_instalasi" />
    </div>
</div>

<fieldset class="l-field">
    {{-- Kondisi saat form dibuka, supaya perubahan dari laporan tidak tertimpa isian lama. --}}
    @if($mesin)<input type="hidden" name="kondisi_awal" value="{{ $errors->has('kondisi_mesin') ? $mesin->kondisi_mesin : old('kondisi_awal', $mesin->kondisi_mesin) }}">@endif
    <legend class="l-label">{{ $mesin ? 'Kondisi saat ini' : 'Kondisi awal' }}</legend>
    <div class="l-opts">
        @foreach(array_keys(config('laporin.machine_conditions', [])) as $kondisi)
            @php $badge = App\Support\Formatter::kondisiMesinBadge($kondisi); @endphp
            <label class="l-opt" style="--c:{{ $badge['hex'] ?? '#94a3b8' }}">
                <input type="radio" name="kondisi_mesin" value="{{ $kondisi }}" @checked($kondisiDipilih === $kondisi) required>
                <i></i>
                <span><b>{{ $badge['label'] }}</b><small>{{ $keterangan[$kondisi] ?? '' }}</small></span>
            </label>
        @endforeach
    </div>
    <x-laporan.galat untuk="kondisi_mesin" />
</fieldset>
