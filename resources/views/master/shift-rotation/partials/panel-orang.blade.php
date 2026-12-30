{{--
    Panel memilih orang untuk dimasukkan ke grup. $pilihanGrup berisi lebih dari
    satu grup bila grupnya ikut dipilih; $grupLain: id_user => nama grup aktifnya.
--}}
@php
    [$terkunci, $bebas] = $orang->partition(fn ($u) => $grupLain->has($u->id_user));
    $lama = array_map('strval', (array) old('id_user', []));
    // Daftar ini bisa ribuan orang: panggil langsung, tanpa komponen per baris.
    $inisial = fn ($nama) => \App\Helpers\AvatarHelper::initials($nama ?: '?');
    $pesan = $errors->first('id_user') ?: $errors->first('id_user.*');
@endphp
<template id="panel-orang" data-judul="{{ $judul }}" data-tinggi @if($errors->hasAny(['id_user', 'id_user.*', 'tanggal_mulai_rotasi'])) data-langsung @endif>
    <form method="POST" action="{{ route('master.shift-rotation.anggota.store', $pilihanGrup->first()) }}" id="form-orang" data-periksa="orang" novalidate>
        @csrf
        @if($pilihanGrup->count() > 1)
            <div class="l-field">
                <label class="l-label" for="pilih-grup">Masukkan ke grup</label>
                <select class="l-in" name="_grup" id="pilih-grup">
                    @foreach($pilihanGrup as $grup)
                        <option value="{{ $grup->id_jadwal_rotasi }}" data-url="{{ route('master.shift-rotation.anggota.store', $grup) }}" @selected((string) old('_grup') === (string) $grup->id_jadwal_rotasi)>{{ $grup->nama_jadwal }}</option>
                    @endforeach
                </select>
            </div>
        @else
            <p class="u-ket u-siapa">{{ $pilihanGrup->first()->nama_jadwal }}</p>
        @endif
        <div class="l-field">
            <label class="l-label" for="tanggal_mulai_rotasi">Mulai ikut jadwal</label>
            <input class="l-in" type="date" name="tanggal_mulai_rotasi" id="tanggal_mulai_rotasi" value="{{ old('tanggal_mulai_rotasi', today()->toDateString()) }}">
            <p class="l-help">Langsung mengikuti giliran shift grup pada tanggal itu.</p>
            <x-laporan.galat untuk="tanggal_mulai_rotasi" />
        </div>
        <div class="l-search j-cari">
            <x-ph name="magnifying-glass" />
            <input class="l-in" type="search" data-cari-orang placeholder="Cari nama, NIK, atau role" aria-label="Cari user" autocomplete="off">
        </div>
        <p class="l-err" data-galat="id_user" role="alert">{{ $pesan }}</p>
        <div class="j-orang">
            @if($bebas->count() > 1)
                <label data-baris-semua><input type="checkbox" data-pilih-semua><span class="nm">Pilih semua (<span data-jumlah-bebas>{{ $bebas->count() }}</span>)</span></label>
            @endif
            @foreach($bebas as $u)
                <label data-orang="{{ mb_strtolower("{$u->nama_user} {$u->nik} {$u->role?->nama_role}") }}">
                    <input type="checkbox" name="id_user[]" value="{{ $u->id_user }}" @checked(in_array((string) $u->id_user, $lama, true))>
                    <span class="l-av" aria-hidden="true">{{ $inisial($u->nama_user) }}</span>
                    <span class="nm">{{ $u->nama_user }}<small>{{ $u->nik }}, {{ $u->role?->nama_role ?? 'Belum ada role' }}</small></span>
                </label>
            @endforeach
            @if($terkunci->isNotEmpty())
                <h3 data-judul-terkunci>Sudah punya grup lain</h3>
                @foreach($terkunci as $u)
                    <label data-orang="{{ mb_strtolower("{$u->nama_user} {$u->nik} {$u->role?->nama_role}") }}" data-terkunci>
                        <input type="checkbox" disabled>
                        <span class="l-av" aria-hidden="true">{{ $inisial($u->nama_user) }}</span>
                        <span class="nm">{{ $u->nama_user }}<small>{{ $u->nik }}, sudah di {{ $grupLain[$u->id_user] }}</small></span>
                    </label>
                @endforeach
            @endif
            <div class="l-empty" data-orang-kosong @if($orang->isNotEmpty()) hidden @endif>
                @if($orang->isEmpty())
                    <b>Semua user aktif sudah ada di grup ini</b>
                @else
                    <b>Tidak ada yang cocok</b>Ubah kata kunci.
                @endif
            </div>
        </div>
    </form>
    <footer>
        <button type="button" class="l-btn" data-tutup>Batal</button>
        <button type="submit" form="form-orang" class="l-btn dark" data-simpan-orang disabled>Pilih orangnya dulu</button>
    </footer>
</template>
