@extends('layouts.app')

@section('title', 'Pengaturan NIK')
@section('heading', 'Pengaturan NIK')
@section('subheading', 'Format nomor untuk user baru')
@section('bare_content', '1')

@section('content')
<div class="lap">
    <div class="l-two l-atas">
        <div class="u-col">
            <form method="POST" action="{{ route('master.pengaturan-nik.update') }}" class="l-card" data-periksa="format-nik" data-pratinjau-nik="{{ route('master.pengaturan-nik.pratinjau') }}">
                @csrf
                @method('PUT')
                <div class="l-head"><h2>Format NIK otomatis</h2></div>
                <div class="l-fields">
                    <div class="l-field">
                        <label class="l-label" for="prefix">Awalan</label>
                        <input class="l-in u-besar" type="text" name="prefix" id="prefix" value="{{ old('prefix', $pengaturan->prefix) }}" maxlength="10" autocomplete="off" required aria-describedby="galat-prefix" @error('prefix') aria-invalid="true" @enderror>
                        <p class="l-help">1 sampai 10 huruf atau angka.</p>
                        <x-laporan.galat untuk="prefix" />
                    </div>
                    <div class="l-field">
                        <label class="l-label" for="jumlah_digit">Jumlah angka</label>
                        <input class="l-in" type="number" name="jumlah_digit" id="jumlah_digit" value="{{ old('jumlah_digit', $pengaturan->jumlah_digit) }}" min="1" max="19" required aria-describedby="galat-jumlah_digit" @error('jumlah_digit') aria-invalid="true" @enderror>
                        <p class="l-help">Angka di belakang awalan. NIK maksimal 20 karakter.</p>
                        <x-laporan.galat untuk="jumlah_digit" />
                    </div>
                </div>
                <div class="l-actions"><button type="submit" class="l-btn dark m-save">Simpan format</button></div>
            </form>

            <section class="l-card">
                <div class="l-head"><h2>Yang perlu diketahui</h2></div>
                <ul class="u-tips">
                    <li>NIK user yang sudah ada tidak berubah.</li>
                    <li>Format baru dipakai saat menambah user dan saat import Excel.</li>
                    <li>Awalan yang pernah dipakai melanjutkan nomor terbesarnya.</li>
                </ul>
            </section>
        </div>

        <section class="u-id" aria-live="polite">
            <small>User berikutnya mendapat NIK</small>
            <strong data-nik-ke="0">{{ $berikutnya[0] }}</strong>
            <ol>
                <li>Setelahnya<b data-nik-ke="1">{{ $berikutnya[1] }}</b></li>
                <li>Lalu<b data-nik-ke="2">{{ $berikutnya[2] }}</b></li>
            </ol>
        </section>
    </div>
</div>
@endsection
