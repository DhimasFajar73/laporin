@extends('layouts.app')

@section('title', 'Import Mesin')
@section('heading', 'Import mesin')
@section('subheading', 'Tambah atau perbarui banyak mesin sekaligus')
@section('bare_content', '1')

@section('content')
<div class="lap">
    <x-laporan.kembali :url="route('mesin.index')" ke="daftar mesin" />
    <x-impor :atur="$atur" />
</div>
@endsection
