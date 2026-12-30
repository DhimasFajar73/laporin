@extends('layouts.app')

@section('title', 'Tambah Mesin')
@section('heading', 'Tambah mesin')
@section('subheading', 'QR dibuat otomatis setelah disimpan')
@section('bare_content', '1')

@section('content')
<div class="lap">
    <x-laporan.kembali :url="route('mesin.index')" ke="daftar mesin" />

    <div class="l-two l-atas">
        <form method="POST" action="{{ route('mesin.store') }}" class="l-card" data-periksa="mesin">
            @csrf
            <div class="l-head"><h2>Data mesin</h2></div>
            @include('mesin._form-fields')
            <div class="l-actions">
                <a class="l-btn" href="{{ route('mesin.index') }}">Batal</a>
                <button type="submit" class="l-btn dark m-save">Simpan mesin</button>
            </div>
        </form>

        <section class="l-card">
            <div class="l-head"><div><h2>Stiker mesin</h2><p>Begini tampilannya saat dicetak.</p></div></div>
            <div class="m-prev"><x-mesin.stiker data-pratinjau /></div>
        </section>
    </div>
</div>
@endsection
