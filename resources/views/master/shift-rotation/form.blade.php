@extends('layouts.app')

@php
    $baru = !$jadwal->exists;
    $asal = $baru ? route('master.shift-rotation.index') : route('master.shift-rotation.anggota', $jadwal);
    $mulai = $jadwal->tanggal_mulai?->toDateString() ?? today()->toDateString();
    $aktif = (string) old('status_aktif', (int) $jadwal->status_aktif) === '1';

    // Dipakai resources/js/jadwal.js untuk pratinjau dan peringatan perubahan hari ini.
    $data = [
        'hariIni' => today()->toDateString(),
        'anggota' => $jumlahAnggota,
        'shifts' => $shifts->map(fn ($s) => [
            'id' => $s->id_shift,
            'nama' => $s->nama_shift,
            'pendek' => $s->namaPendek(),
            'jam' => $s->rentangJam(),
            'warna' => $s->warnaTampil(),
            'aktif' => $s->status_aktif,
        ]),
        'urutan' => array_map('intval', array_values((array) old('urutan_shift', $jadwal->idShift()))),
        'lama' => $baru ? null : [
            'kerja' => $jadwal->interval_hari,
            'libur' => $jadwal->jumlah_hari_libur,
            'urutan' => $jadwal->idShift(),
            'mulai' => $mulai,
            'aktif' => $jadwal->status_aktif,
        ],
    ];
    $angka = [
        ['interval_hari', 'Hari kerja', 'Berturut-turut di shift yang sama.', 1],
        ['jumlah_hari_libur', 'Hari libur', 'Sebelum ganti ke shift berikutnya.', 0],
    ];
@endphp

@section('title', $baru ? 'Buat Grup' : 'Ubah Jadwal')
@section('heading', $baru ? 'Buat grup' : 'Ubah jadwal')
@section('subheading', $baru ? 'Atur giliran shift untuk satu grup' : $jadwal->nama_jadwal)
@section('bare_content', '1')

@section('content')
<div class="lap">
    <x-laporan.ikon-skrip :ikon="array_fill_keys(['arrow-up', 'arrow-down', 'x', 'plus', 'warning'], 'regular')" />
    <x-laporan.kembali :url="$asal" :ke="$baru ? 'semua grup' : $jadwal->nama_jadwal" />

    <form method="POST" action="{{ $baru ? route('master.shift-rotation.store') : route('master.shift-rotation.update', $jadwal) }}" class="l-two l-atas" data-periksa="grup" data-jadwal="{{ json_encode($data) }}" novalidate>
        @csrf
        @unless($baru) @method('PUT') @endunless

        <div class="u-col">
            <section class="l-card">
                <div class="l-head u-jd"><span class="d-ic blue"><x-ph name="users" weight="duotone" /></span><h2>Grup</h2></div>
                <div class="l-field">
                    <label class="l-label" for="nama_jadwal">Nama grup</label>
                    <input class="l-in" name="nama_jadwal" id="nama_jadwal" maxlength="100" value="{{ old('nama_jadwal', $jadwal->nama_jadwal) }}" placeholder="Contoh: Grup Produksi A" autocomplete="off" aria-describedby="galat-nama_jadwal">
                    <x-laporan.galat untuk="nama_jadwal" />
                </div>
                @unless($baru)
                    <fieldset class="l-field">
                        <legend class="l-label">Status</legend>
                        <div class="u-sw">
                            <label class="l-opt" style="--c:#10b981"><input type="radio" name="status_aktif" value="1" @checked($aktif)><i></i><span><b>Aktif</b><small>Jadwal berjalan</small></span></label>
                            <label class="l-opt" style="--c:#64748b"><input type="radio" name="status_aktif" value="0" @checked(!$aktif)><i></i><span><b>Nonaktif</b><small>Anggota tidak punya jadwal</small></span></label>
                        </div>
                        <x-laporan.galat untuk="status_aktif" />
                    </fieldset>
                @endunless
            </section>

            <section class="l-card">
                <div class="l-head u-jd"><span class="d-ic green"><x-ph name="arrows-clockwise" weight="duotone" /></span><h2>Urutan shift</h2></div>
                <ol class="j-urut" data-urutan></ol>
                <div class="j-tambah" data-pilihan-shift></div>
                @if($shifts->where('status_aktif', true)->isEmpty())
                    <div class="l-empty"><b>Belum ada shift aktif</b>Tambahkan jam kerja dulu di menu Shift.</div>
                @endif
                <p class="l-err" id="galat-urutan_shift" data-galat="urutan_shift" role="alert">{{ $errors->first('urutan_shift') ?: $errors->first('urutan_shift.*') }}</p>
            </section>

            <section class="l-card">
                <div class="l-head u-jd"><span class="d-ic amber"><x-ph name="calendar-dots" weight="duotone" /></span><h2>Pola kerja</h2></div>
                <div class="j-cepat">
                    @foreach([[6, 2], [6, 1], [5, 2], [4, 2]] as [$k, $l])
                        <button type="button" data-pola="{{ $k }},{{ $l }}" aria-pressed="false">{{ $k }} kerja, {{ $l }} libur</button>
                    @endforeach
                </div>
                <div class="l-fields">
                    @foreach($angka as [$nama, $label, $bantuan, $min])
                        <div class="l-field">
                            <label class="l-label" for="{{ $nama }}">{{ $label }}</label>
                            <div class="j-angka">
                                <button type="button" data-ubah="{{ $nama }}" data-n="-1" aria-label="Kurangi {{ mb_strtolower($label) }}"><x-ph name="minus" /></button>
                                <input type="number" name="{{ $nama }}" id="{{ $nama }}" min="{{ $min }}" max="60" inputmode="numeric" value="{{ old($nama, $jadwal->{$nama}) }}" aria-describedby="galat-{{ $nama }}">
                                <button type="button" data-ubah="{{ $nama }}" data-n="1" aria-label="Tambah {{ mb_strtolower($label) }}"><x-ph name="plus" /></button>
                            </div>
                            <p class="l-help">{{ $bantuan }}</p>
                            <x-laporan.galat :untuk="$nama" />
                        </div>
                    @endforeach
                </div>
                <div class="l-field">
                    <label class="l-label" for="tanggal_mulai">Hari pertama giliran</label>
                    <input class="l-in" type="date" name="tanggal_mulai" id="tanggal_mulai" value="{{ old('tanggal_mulai', $mulai) }}" aria-describedby="galat-tanggal_mulai">
                    <p class="l-help">Semua anggota memulai shift urutan 1 di tanggal ini.</p>
                    <x-laporan.galat untuk="tanggal_mulai" />
                </div>
            </section>
        </div>

        <section class="l-card j-lengket">
            <div class="l-head"><h2>Hasilnya</h2></div>
            <div data-hasil aria-live="polite"></div>
            <div class="l-actions"><a class="l-btn" href="{{ $asal }}">Batal</a><button type="submit" class="l-btn dark m-save">{{ $baru ? 'Buat grup' : 'Simpan jadwal' }}</button></div>
        </section>
    </form>
</div>
@endsection
