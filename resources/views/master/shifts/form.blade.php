@php
    $isEdit = isset($shift);
    $currentColor = old('warna', $shift->warna ?? '#10b981');
    $jamMulaiValue = old('jam_mulai', isset($shift) ? substr($shift->jam_mulai, 0, 5) : '');
    $jamSelesaiValue = old('jam_selesai', isset($shift) ? substr($shift->jam_selesai, 0, 5) : '');
@endphp

{{-- ============================================ --}}
{{-- SECTION HEADER                                --}}
{{-- ============================================ --}}
<div class="mb-8 flex items-center gap-3">
    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900">
        <i data-lucide="clock" class="h-5 w-5 text-brand-300"></i>
    </div>
    <div>
        <h3 class="text-lg font-bold text-slate-900">Informasi Shift</h3>
        <p class="text-sm text-slate-500">
            {{ $isEdit ? 'Perbarui data shift.' : 'Isi data shift yang akan ditambahkan.' }}
        </p>
    </div>
</div>

<div class="grid grid-cols-1 gap-6 md:grid-cols-2">
    {{-- NAMA SHIFT --}}
    <div class="md:col-span-2">
        <label for="nama_shift" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">
            Nama Shift <span class="text-red-500">*</span>
        </label>
        <div class="relative">
            <i data-lucide="clock" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
            <input type="text" name="nama_shift" id="nama_shift" 
                   value="{{ old('nama_shift', $shift->nama_shift ?? '') }}"
                   required maxlength="50" autocomplete="off" placeholder="Contoh: Shift Pagi, Shift Siang, Shift Malam"
                   class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
        </div>
        @error('nama_shift')
            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- JAM MULAI --}}
    <div>
        <label for="jam_mulai" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">
            Jam Mulai <span class="text-red-500">*</span>
        </label>
        <div class="relative">
            <i data-lucide="timer" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
            <input type="time" name="jam_mulai" id="jam_mulai" 
                   value="{{ $jamMulaiValue }}" required
                   class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
        </div>
        @error('jam_mulai')
            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- JAM SELESAI --}}
    <div>
        <label for="jam_selesai" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">
            Jam Selesai <span class="text-red-500">*</span>
        </label>
        <div class="relative">
            <i data-lucide="timer" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
            <input type="time" name="jam_selesai" id="jam_selesai" 
                   value="{{ $jamSelesaiValue }}" required
                   class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
        </div>
        @error('jam_selesai')
            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- WARNA (COLOR PICKER + PREVIEW) --}}
    <div class="md:col-span-2">
        <label for="warna" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">
            Warna Identitas Shift
        </label>

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
            {{-- Color swatch preview --}}
            <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3 shrink-0">
                <div id="color-preview" class="h-10 w-10 rounded-lg border-2 border-white shadow-sm ring-1 ring-slate-200" style="background-color: {{ $currentColor }};"></div>
                <div class="flex flex-col">
                    <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Preview</span>
                    <code id="color-value" class="text-xs font-mono font-semibold text-slate-700">{{ strtoupper($currentColor) }}</code>
                </div>
            </div>

            {{-- Color input --}}
            <div class="relative flex-1">
                <i data-lucide="palette" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400 z-10"></i>
                <input type="color" name="warna" id="warna" value="{{ $currentColor }}"
                       class="h-12 w-full cursor-pointer rounded-xl border border-slate-200 bg-white pl-11 pr-4 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
            </div>
        </div>
        <p class="mt-2 text-xs text-slate-400">Warna ini dipakai sebagai identitas visual shift di seluruh sistem.</p>
        @error('warna')
            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- STATUS AKTIF --}}
    <div class="md:col-span-2">
        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 transition hover:bg-slate-100">
            <input type="hidden" name="status_aktif" value="0">
            <input type="checkbox" name="status_aktif" id="status_aktif" value="1" 
                   {{ old('status_aktif', $shift->status_aktif ?? true) ? 'checked' : '' }}
                   class="mt-0.5 h-4 w-4 cursor-pointer rounded border-slate-300 text-slate-900 focus:ring-slate-900 focus:ring-offset-0">
            <div>
                <div class="text-sm font-semibold text-slate-700">Aktifkan shift ini</div>
                <div class="mt-0.5 text-xs text-slate-500">Shift yang aktif akan muncul di pilihan saat pembuatan laporan.</div>
            </div>
        </label>
    </div>
</div>