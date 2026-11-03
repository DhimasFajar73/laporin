@extends('layouts.app')

@section('title', 'Edit Shift')
@section('heading', 'Edit Shift')

@section('content')

{{-- ============================================ --}}
{{-- PAGE HEADER                                   --}}
{{-- ============================================ --}}
<div class="mb-5 sm:mb-6">

    {{-- Breadcrumb --}}
    <div class="flex items-center gap-2 mb-2">
        <a href="{{ route('master.shifts.index') }}"
           class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-slate-200 bg-white
                  text-slate-500 hover:bg-slate-50 hover:text-slate-900 transition">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
        </a>
        <span class="text-xs font-medium text-slate-400">Kembali ke daftar shift</span>
    </div>

    <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Edit Shift</h2>
    <p class="text-sm text-slate-500 mt-1">
        Perbarui data shift kerja produksi.
    </p>
</div>

{{-- Catatan: Alert errors sudah ditangani global di layouts/app.blade.php --}}


{{-- ============================================ --}}
{{-- FORM CARD                                     --}}
{{-- ============================================ --}}
<form
    method="POST"
    action="{{ route('master.shifts.update', $shift) }}"
    class="rounded-2xl bg-white border border-slate-200 overflow-hidden"
>

    @csrf
    @method('PUT')

    {{-- Form Body --}}
    <div class="p-4 sm:p-6">

        {{-- Section Header --}}
        <div class="flex items-center gap-2 mb-4">
            <div class="w-8 h-8 rounded-lg bg-slate-900 flex items-center justify-center shrink-0">
                <i data-lucide="clock" class="w-4 h-4 text-brand-300"></i>
            </div>
            <div>
                <h3 class="font-bold text-slate-900">Informasi Shift</h3>
                <p class="text-xs text-slate-500">Perbarui data shift.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

            {{-- NAMA SHIFT --}}
            <div class="md:col-span-2">
                <label for="nama_shift" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Nama Shift <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <i data-lucide="clock" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                    <input
                        type="text"
                        name="nama_shift"
                        id="nama_shift"
                        value="{{ old('nama_shift', $shift->nama_shift) }}"
                        required
                        maxlength="50"
                        autocomplete="off"
                        placeholder="Contoh: Shift Pagi, Shift Siang, Shift Malam"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                               focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition"
                    >
                </div>
                @error('nama_shift')
                    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>


            {{-- JAM MULAI --}}
            <div>
                <label for="jam_mulai" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Jam Mulai <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <i data-lucide="timer" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                    <input
                        type="time"
                        name="jam_mulai"
                        id="jam_mulai"
                        value="{{ old('jam_mulai', substr($shift->jam_mulai, 0, 5)) }}"
                        required
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                               focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition"
                    >
                </div>
                @error('jam_mulai')
                    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>


            {{-- JAM SELESAI --}}
            <div>
                <label for="jam_selesai" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Jam Selesai <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <i data-lucide="timer" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                    <input
                        type="time"
                        name="jam_selesai"
                        id="jam_selesai"
                        value="{{ old('jam_selesai', substr($shift->jam_selesai, 0, 5)) }}"
                        required
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                               focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition"
                    >
                </div>
                @error('jam_selesai')
                    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>


            {{-- WARNA (COLOR PICKER + PREVIEW) --}}
            <div class="md:col-span-2">
                <label for="warna" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Warna Identitas Shift
                </label>

                @php
                    $currentColor = old('warna', $shift->warna ?: '#10b981');
                @endphp

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">

                    {{-- Color swatch preview --}}
                    <div class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 bg-slate-50 shrink-0">
                        <div id="color-preview"
                             class="w-10 h-10 rounded-lg border-2 border-white shadow-sm ring-1 ring-slate-200"
                             style="background-color: {{ $currentColor }};"></div>

                        <div class="flex flex-col">
                            <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                                Preview
                            </span>
                            <code id="color-value" class="text-xs font-mono font-semibold text-slate-700">
                                {{ strtoupper($currentColor) }}
                            </code>
                        </div>
                    </div>

                    {{-- Color input --}}
                    <div class="relative flex-1">
                        <i data-lucide="palette" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                        <input
                            type="color"
                            name="warna"
                            id="warna"
                            value="{{ $currentColor }}"
                            class="w-full h-12 pl-10 pr-4 rounded-xl border border-slate-200 bg-white
                                   cursor-pointer
                                   focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition"
                        >
                    </div>

                </div>
                <p class="text-xs text-slate-400 mt-1.5">
                    Warna ini dipakai sebagai identitas visual shift di seluruh sistem.
                </p>
                @error('warna')
                    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>


            {{-- STATUS AKTIF --}}
            <div class="md:col-span-2">
                <label class="flex items-start gap-3 p-4 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer hover:bg-slate-100 transition">
                    <input type="hidden" name="status_aktif" value="0">
                    <input
                        type="checkbox"
                        name="status_aktif"
                        id="status_aktif"
                        value="1"
                        {{ old('status_aktif', $shift->status_aktif) ? 'checked' : '' }}
                        class="mt-0.5 w-4 h-4 rounded border-slate-300 text-slate-900
                               focus:ring-slate-900 focus:ring-offset-0 cursor-pointer"
                    >
                    <div>
                        <div class="text-sm font-semibold text-slate-700">Aktifkan shift ini</div>
                        <div class="text-xs text-slate-500 mt-0.5">
                            Shift yang aktif akan muncul di pilihan saat pembuatan laporan.
                        </div>
                    </div>
                </label>
            </div>

        </div>
    </div>

    {{-- Form Actions --}}
    <div class="px-4 sm:px-6 py-4 bg-slate-50 border-t border-slate-100
                flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2">

        <a href="{{ route('master.shifts.index') }}"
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
            <span>Simpan Perubahan</span>
        </button>

    </div>

</form>


{{-- ============================================ --}}
{{-- SCRIPT: Color Picker Preview                  --}}
{{-- ============================================ --}}
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const colorInput   = document.getElementById('warna');
        const colorPreview = document.getElementById('color-preview');
        const colorValue   = document.getElementById('color-value');

        if (!colorInput || !colorPreview || !colorValue) return;

        function updatePreview() {
            const val = colorInput.value;
            colorPreview.style.backgroundColor = val;
            colorValue.textContent = val.toUpperCase();
        }

        colorInput.addEventListener('input', updatePreview);
        updatePreview();
    });
</script>

@endsection