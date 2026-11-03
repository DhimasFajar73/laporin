@extends('layouts.app')

@php
    $isEdit = isset($line);
@endphp

@section('title', $isEdit ? 'Edit Line' : 'Tambah Line')
@section('heading', $isEdit ? 'Edit Line' : 'Tambah Line')

@section('content')

{{-- ============================================ --}}
{{-- PAGE HEADER                                   --}}
{{-- ============================================ --}}
<div class="mb-5 sm:mb-6">

    {{-- Breadcrumb --}}
    <div class="flex items-center gap-2 mb-2">
        <a href="{{ route('master.line.index') }}"
           class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-slate-200 bg-white
                  text-slate-500 hover:bg-slate-50 hover:text-slate-900 transition">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
        </a>
        <span class="text-xs font-medium text-slate-400">Kembali ke daftar line</span>
    </div>

    <h2 class="text-xl sm:text-2xl font-bold text-slate-900">
        {{ $isEdit ? 'Edit Line Produksi' : 'Tambah Line Produksi' }}
    </h2>
    <p class="text-sm text-slate-500 mt-1">
        {{ $isEdit ? 'Perbarui data line produksi.' : 'Tambahkan data line produksi baru.' }}
    </p>
</div>

{{-- Catatan: Alert errors sudah ditangani global di layouts/app.blade.php --}}


{{-- ============================================ --}}
{{-- FORM CARD                                     --}}
{{-- ============================================ --}}
<form
    method="POST"
    action="{{ $isEdit ? route('master.line.update', $line) : route('master.line.store') }}"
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
                <i data-lucide="git-branch" class="w-4 h-4 text-brand-300"></i>
            </div>
            <div>
                <h3 class="font-bold text-slate-900">Informasi Line</h3>
                <p class="text-xs text-slate-500">
                    {{ $isEdit ? 'Perbarui data line produksi.' : 'Isi data line yang akan ditambahkan.' }}
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

            {{-- GEDUNG --}}
            <div class="md:col-span-2">
                <label for="id_gedung" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Gedung <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <i data-lucide="building-2" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none z-10"></i>
                    <select
                        name="id_gedung"
                        id="id_gedung"
                        required
                        class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                               focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition appearance-none"
                    >
                        <option value="">-- Pilih Gedung --</option>
                        @foreach($gedung as $g)
                            <option value="{{ $g->id_gedung }}"
                                    @selected((string) old('id_gedung', $line->id_gedung ?? '') === (string) $g->id_gedung)>
                                {{ $g->kode_gedung }} - {{ $g->nama_gedung }}
                            </option>
                        @endforeach
                    </select>
                    <i data-lucide="chevron-down" class="absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                </div>
                @error('id_gedung')
                    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>


            {{-- KODE LINE --}}
            <div>
                <label for="kode_line" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Kode Line <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <i data-lucide="hash" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                    <input
                        type="text"
                        name="kode_line"
                        id="kode_line"
                        value="{{ old('kode_line', $line->kode_line ?? '') }}"
                        required
                        maxlength="30"
                        autocomplete="off"
                        placeholder="Contoh: LN-A1"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                               focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition"
                    >
                </div>
                @error('kode_line')
                    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>


            {{-- NAMA LINE --}}
            <div>
                <label for="nama_line_produksi" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Nama Line <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <i data-lucide="git-branch" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                    <input
                        type="text"
                        name="nama_line_produksi"
                        id="nama_line_produksi"
                        value="{{ old('nama_line_produksi', $line->nama_line_produksi ?? '') }}"
                        required
                        maxlength="100"
                        autocomplete="off"
                        placeholder="Contoh: Line Produksi A1"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                               focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition"
                    >
                </div>
                @error('nama_line_produksi')
                    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>


            {{-- DESKRIPSI --}}
            <div class="md:col-span-2">
                <label for="deskripsi" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Deskripsi
                </label>
                <div class="relative">
                    <i data-lucide="file-text" class="absolute left-3.5 top-3.5 w-4 h-4 text-slate-400 pointer-events-none"></i>
                    <textarea
                        name="deskripsi"
                        id="deskripsi"
                        rows="3"
                        maxlength="255"
                        placeholder="Deskripsi singkat tentang line produksi ini (opsional)."
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                               focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition
                               resize-none"
                    >{{ old('deskripsi', $line->deskripsi ?? '') }}</textarea>
                </div>
                <p class="text-xs text-slate-400 mt-1.5">Opsional. Isi jika line memiliki catatan khusus.</p>
                @error('deskripsi')
                    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

        </div>
    </div>

    {{-- Form Actions --}}
    <div class="px-4 sm:px-6 py-4 bg-slate-50 border-t border-slate-100
                flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2">

        <a href="{{ route('master.line.index') }}"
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
            <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Line' }}</span>
        </button>

    </div>

</form>

@endsection