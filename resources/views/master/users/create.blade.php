@extends('layouts.app')

@section('title', 'Tambah User')
@section('heading', 'Tambah user')
@section('subheading', 'Buat akun untuk orang baru')
@section('bare_content', '1')

@section('content')
@php $nikSendiri = old('nik_cara') === 'sendiri'; @endphp

<div class="lap">
    <x-konfirmasi-sandi />
    <x-laporan.kembali :url="route('master.users.index')" ke="daftar user" />

    <form method="POST" action="{{ route('master.users.store') }}" class="l-two l-atas" data-periksa="user" autocomplete="off">
        @csrf
        <div class="u-col">
            <section class="l-card">
                <div class="l-head u-jd"><span class="d-ic blue"><x-ph name="identification-card" weight="duotone" /></span><h2>Identitas</h2></div>

                <fieldset class="l-field">
                    <legend class="l-label">NIK</legend>
                    <div class="u-sw">
                        <label class="l-opt" style="--c:#84cc16">
                            <input type="radio" name="nik_cara" value="otomatis" @checked(!$nikSendiri)>
                            <span><b>{{ $nikBerikutnya }}</b><small>Nomor otomatis berikutnya</small></span>
                        </label>
                        <label class="l-opt" style="--c:#84cc16">
                            <input type="radio" name="nik_cara" value="sendiri" @checked($nikSendiri)>
                            <span><b>Isi sendiri</b><small>NIK sudah ditentukan</small></span>
                        </label>
                    </div>
                    <div class="u-ik u-nik" data-nik-sendiri @if(!$nikSendiri) hidden @endif>
                        <x-ph name="identification-card" />
                        <input class="l-in u-besar" type="text" name="nik" id="nik" value="{{ old('nik') }}" maxlength="20" placeholder="Contoh: {{ $nikBerikutnya }}" aria-label="NIK" aria-describedby="galat-nik" @error('nik') aria-invalid="true" @enderror>
                    </div>
                    <x-laporan.galat untuk="nik" />
                </fieldset>

                <div class="l-field">
                    <label class="l-label" for="nama_user">Nama lengkap</label>
                    <div class="u-ik"><x-ph name="user" /><input class="l-in" type="text" name="nama_user" id="nama_user" value="{{ old('nama_user') }}" maxlength="120" required aria-describedby="galat-nama_user" @error('nama_user') aria-invalid="true" @enderror></div>
                    <x-laporan.galat untuk="nama_user" />
                </div>

                <div class="l-fields">
                    <div class="l-field">
                        <label class="l-label" for="email">Email <span>(boleh kosong)</span></label>
                        <div class="u-ik"><x-ph name="envelope-simple" /><input class="l-in" type="email" name="email" id="email" value="{{ old('email') }}" maxlength="150" placeholder="nama@email.com" aria-describedby="galat-email" data-validate-email @error('email') aria-invalid="true" @enderror></div>
                        <x-laporan.galat untuk="email" />
                    </div>
                    <div class="l-field">
                        <label class="l-label" for="nomor_telepon">Telepon <span>(boleh kosong)</span></label>
                        <div class="u-ik"><x-ph name="phone" /><input class="l-in" type="tel" name="nomor_telepon" id="nomor_telepon" value="{{ old('nomor_telepon') }}" maxlength="30" placeholder="0812 3456 7890" aria-describedby="galat-nomor_telepon" data-validate-phone @error('nomor_telepon') aria-invalid="true" @enderror></div>
                        <x-laporan.galat untuk="nomor_telepon" />
                    </div>
                    <div class="l-field">
                        <label class="l-label" for="kota_lahir">Kota lahir <span>(boleh kosong)</span></label>
                        <div class="u-ik"><x-ph name="map-pin" /><input class="l-in" type="text" name="kota_lahir" id="kota_lahir" value="{{ old('kota_lahir') }}" maxlength="50" aria-describedby="galat-kota_lahir" @error('kota_lahir') aria-invalid="true" @enderror></div>
                        <x-laporan.galat untuk="kota_lahir" />
                    </div>
                    <div class="l-field">
                        <label class="l-label" for="tanggal_lahir">Tanggal lahir <span>(boleh kosong)</span></label>
                        <div class="u-ik"><x-ph name="cake" /><input class="l-in" type="date" name="tanggal_lahir" id="tanggal_lahir" value="{{ old('tanggal_lahir') }}" aria-describedby="galat-tanggal_lahir" @error('tanggal_lahir') aria-invalid="true" @enderror></div>
                        <x-laporan.galat untuk="tanggal_lahir" />
                    </div>
                </div>
            </section>

            <section class="l-card">
                <div class="l-head u-jd"><span class="d-ic amber"><x-ph name="briefcase" weight="duotone" /></span><h2>Masa kerja dan status</h2></div>
                <x-user.masa-kerja />
            </section>
        </div>

        <section class="l-card">
            <div class="l-head u-jd"><span class="d-ic green"><x-ph name="lock-key" weight="duotone" /></span><h2>Akses</h2></div>

            <div class="l-field">
                <label class="l-label" for="id_role">Role</label>
                <div class="u-ik">
                    <x-ph name="shield-check" />
                    <select class="l-in" name="id_role" id="id_role" required aria-describedby="galat-id_role" @error('id_role') aria-invalid="true" @enderror>
                        <option value="">Pilih role</option>
                        @foreach($roles as $role)
                            <option value="{{ $role->id_role }}" @selected((string) old('id_role') === (string) $role->id_role)>{{ $role->nama_role }}</option>
                        @endforeach
                    </select>
                </div>
                <x-laporan.galat untuk="id_role" />
            </div>

            <x-user.sandi nama="password" label="Password" />

            <label class="u-cek">
                <input type="checkbox" name="wajib_ganti_password" value="1" @checked(old('wajib_ganti_password'))>
                <span><b>Wajib ganti password</b><small>User diminta membuat password sendiri saat pertama login.</small></span>
            </label>

            <div class="l-actions">
                <a class="l-btn" href="{{ route('master.users.index') }}">Batal</a>
                <button type="submit" class="l-btn dark m-save">Simpan user</button>
            </div>
            <p class="u-ket">Setelah disimpan, Anda bisa langsung menempatkannya di line.</p>
        </section>
    </form>
</div>
@endsection
