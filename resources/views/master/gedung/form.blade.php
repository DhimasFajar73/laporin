@extends('layouts.app')

@php
    $isEdit = isset($gedung);
@endphp

@section('title', $isEdit ? 'Edit Gedung' : 'Tambah Gedung')
@section('heading', $isEdit ? 'Edit Gedung' : 'Tambah Gedung')

@section('content')

{{-- ============================================ --}}
{{-- PAGE HEADER                                   --}}
{{-- ============================================ --}}
<div class="mb-5 sm:mb-6">

    {{-- Breadcrumb --}}
    <div class="flex items-center gap-2 mb-2">
        <a href="{{ route('master.gedung.index') }}"
           class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-slate-200 bg-white
                  text-slate-500 hover:bg-slate-50 hover:text-slate-900 transition">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
        </a>
        <span class="text-xs font-medium text-slate-400">Kembali ke daftar gedung</span>
    </div>

    <h2 class="text-xl sm:text-2xl font-bold text-slate-900">
        {{ $isEdit ? 'Edit Gedung' : 'Tambah Gedung Baru' }}
    </h2>
    <p class="text-sm text-slate-500 mt-1">
        {{ $isEdit ? 'Perbarui data gedung perusahaan.' : 'Tambahkan data gedung perusahaan.' }}
    </p>
</div>

{{-- Catatan: Alert errors sudah ditangani global di layouts/app.blade.php --}}


{{-- ============================================ --}}
{{-- FORM CARD                                     --}}
{{-- ============================================ --}}
<form
    method="POST"
    action="{{ $isEdit ? route('master.gedung.update', $gedung) : route('master.gedung.store') }}"
    class="rounded-2xl bg-white border border-slate-200 overflow-hidden"
>

    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    {{-- Form Body --}}
    <div class="p-4 sm:p-6">

        {{-- Section Header --}}
        <div class="flex items-center gap-2 mb-4">
            <div class="w-8 h-8 rounded-lg bg-slate-900 flex items-center justify-center shrink-0">
                <i data-lucide="building-2" class="w-4 h-4 text-brand-300"></i>
            </div>
            <div>
                <h3 class="font-bold text-slate-900">Informasi Gedung</h3>
                <p class="text-xs text-slate-500">
                    {{ $isEdit ? 'Perbarui data gedung.' : 'Isi data gedung yang akan ditambahkan.' }}
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

            {{-- KODE GEDUNG --}}
            <div>
                <label for="kode_gedung" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Kode Gedung <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <i data-lucide="hash" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                    <input
                        type="text"
                        name="kode_gedung"
                        id="kode_gedung"
                        value="{{ old('kode_gedung', $gedung->kode_gedung ?? '') }}"
                        required
                        maxlength="30"
                        autocomplete="off"
                        placeholder="Contoh: GD-A"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                               focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition"
                    >
                </div>
                @error('kode_gedung')
                    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>


            {{-- NAMA GEDUNG --}}
            <div>
                <label for="nama_gedung" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Nama Gedung <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <i data-lucide="building" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                    <input
                        type="text"
                        name="nama_gedung"
                        id="nama_gedung"
                        value="{{ old('nama_gedung', $gedung->nama_gedung ?? '') }}"
                        required
                        maxlength="100"
                        autocomplete="off"
                        placeholder="Contoh: Gedung Produksi A"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                               focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition"
                    >
                </div>
                @error('nama_gedung')
                    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>


            {{-- LOKASI --}}
            <div class="md:col-span-2">
                <label for="lokasi" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Lokasi
                </label>
                <div class="relative">
                    <i data-lucide="map-pin" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                    <input
                        type="text"
                        name="lokasi"
                        id="lokasi"
                        value="{{ old('lokasi', $gedung->lokasi ?? '') }}"
                        maxlength="150"
                        autocomplete="off"
                        placeholder="Contoh: Batam, Kawasan Industri Blok C"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                               focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition"
                    >
                </div>
                <p class="text-xs text-slate-400 mt-1.5">Opsional. Isi jika gedung memiliki lokasi khusus.</p>
                @error('lokasi')
                    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

        </div>
    </div>

    {{-- Form Actions --}}
    <div class="px-4 sm:px-6 py-4 bg-slate-50 border-t border-slate-100
                flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2">

        <a href="{{ route('master.gedung.index') }}"
           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl
                  border border-slate-200 bg-white text-sm font-semibold text-slate-600
                  hover:bg-slate-100 transition">
            <i data-lucide="x" class="w-4 h-4"></i>
            <span>Batal</span>
        </a>

        <button type="submit"
                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl
                       bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition">
            <i data-lucide="save" class="w-4 h-4"></i>
            <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Gedung' }}</span>
        </button>

    </div>

</form>

@endsection