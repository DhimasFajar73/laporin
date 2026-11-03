@extends('layouts.app')

@php
    $isEdit = isset($mesin);
@endphp

@section('title', $isEdit ? 'Edit Mesin' : 'Tambah Mesin')
@section('heading', $isEdit ? 'Edit Mesin' : 'Tambah Mesin')

@section('content')

{{-- ============================================ --}}
{{-- PAGE HEADER                                   --}}
{{-- ============================================ --}}
<div class="mb-5 sm:mb-6">

    {{-- Breadcrumb --}}
    <div class="flex items-center gap-2 mb-2">
        <a href="{{ route('mesin.index') }}"
           class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-slate-200 bg-white
                  text-slate-500 hover:bg-slate-50 hover:text-slate-900 transition">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
        </a>
        <span class="text-xs font-medium text-slate-400">Kembali ke daftar mesin</span>
    </div>

    <h2 class="text-xl sm:text-2xl font-bold text-slate-900">
        {{ $isEdit ? 'Edit Mesin' : 'Tambah Mesin Baru' }}
    </h2>
    <p class="text-sm text-slate-500 mt-1">
        {{ $isEdit ? 'Perbarui data mesin.' : 'Tambahkan data mesin baru ke sistem.' }}
    </p>
</div>


{{-- ============================================ --}}
{{-- ERROR ALERT                                   --}}
{{-- ============================================ --}}
@if($errors->any())
    <div class="mb-5 p-4 rounded-xl bg-red-50 border border-red-100 text-sm text-red-700 flex items-start gap-3">
        <i data-lucide="alert-circle" class="w-5 h-5 shrink-0 mt-0.5"></i>
        <div>
            <strong class="block mb-1">Terjadi kesalahan.</strong>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif


{{-- ============================================ --}}
{{-- FORM CARD                                     --}}
{{-- ============================================ --}}
<form
    method="POST"
    action="{{ $isEdit ? route('mesin.update', $mesin) : route('mesin.store') }}"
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
                <i data-lucide="cpu" class="w-4 h-4 text-brand-300"></i>
            </div>
            <div>
                <h3 class="font-bold text-slate-900">Informasi Mesin</h3>
                <p class="text-xs text-slate-500">
                    {{ $isEdit ? 'Perbarui data mesin.' : 'Isi data mesin yang akan ditambahkan.' }}
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

            {{-- LINE PRODUKSI --}}
            <div class="md:col-span-2">
                <label for="id_line_produksi" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Line Produksi <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <i data-lucide="git-branch" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none z-10"></i>
                    <select
                        name="id_line_produksi"
                        id="id_line_produksi"
                        required
                        class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                               focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition appearance-none"
                    >
                        <option value="">-- Pilih Line Produksi --</option>
                        @foreach($lines as $line)
                            <option value="{{ $line->id_line_produksi }}"
                                    @selected((string) old('id_line_produksi', $mesin->id_line_produksi ?? '') === (string) $line->id_line_produksi)>
                                {{ $line->gedung?->kode_gedung }} · {{ $line->kode_line }} · {{ $line->nama_line_produksi }}
                            </option>
                        @endforeach
                    </select>
                    <i data-lucide="chevron-down" class="absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                </div>
                @error('id_line_produksi')
                    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>


            {{-- KODE MESIN --}}
            <div>
                <label for="kode_mesin" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Kode Mesin <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <i data-lucide="hash" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                    <input
                        type="text"
                        name="kode_mesin"
                        id="kode_mesin"
                        value="{{ old('kode_mesin', $mesin->kode_mesin ?? '') }}"
                        required
                        maxlength="30"
                        autocomplete="off"
                        placeholder="Contoh: ASM-01"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                               focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition"
                    >
                </div>
                @error('kode_mesin')
                    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>


            {{-- NAMA MESIN --}}
            <div>
                <label for="nama_mesin" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Nama Mesin <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <i data-lucide="cpu" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                    <input
                        type="text"
                        name="nama_mesin"
                        id="nama_mesin"
                        value="{{ old('nama_mesin', $mesin->nama_mesin ?? '') }}"
                        required
                        maxlength="100"
                        autocomplete="off"
                        placeholder="Contoh: Mesin Assembly 01"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                               focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition"
                    >
                </div>
                @error('nama_mesin')
                    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>


            {{-- KONDISI (SINKRON DENGAN CONFIG) --}}
            <div>
                <label for="kondisi_mesin" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Kondisi Mesin <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <i data-lucide="activity" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none z-10"></i>
                    <select
                        name="kondisi_mesin"
                        id="kondisi_mesin"
                        required
                        class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                               focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition appearance-none"
                    >
                        <option value="">-- Pilih Kondisi --</option>
                        @foreach(config('laporin.machine_conditions') as $key => $label)
                            <option value="{{ $key }}"
                                    @selected((string) old('kondisi_mesin', $mesin->kondisi_mesin ?? '') === (string) $key)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    <i data-lucide="chevron-down" class="absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                </div>
                @error('kondisi_mesin')
                    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>


            {{-- TANGGAL INSTALASI --}}
            <div>
                <label for="tanggal_instalasi" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Tanggal Instalasi
                </label>
                <div class="relative">
                    <i data-lucide="calendar" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                    <input
                        type="date"
                        name="tanggal_instalasi"
                        id="tanggal_instalasi"
                        value="{{ old('tanggal_instalasi', isset($mesin) && $mesin->tanggal_instalasi ? $mesin->tanggal_instalasi->format('Y-m-d') : '') }}"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                               focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition"
                    >
                </div>
                <p class="text-xs text-slate-400 mt-1.5">Opsional. Kosongkan jika belum diketahui.</p>
                @error('tanggal_instalasi')
                    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

        </div>
    </div>

    {{-- Form Actions --}}
    <div class="px-4 sm:px-6 py-4 bg-slate-50 border-t border-slate-100
                flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2">

        <a href="{{ route('mesin.index') }}"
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
            <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Mesin' }}</span>
        </button>

    </div>

</form>

@endsection