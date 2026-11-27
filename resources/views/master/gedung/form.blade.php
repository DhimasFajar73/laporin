@php
    $isEdit = isset($gedung);
@endphp

{{-- ============================================ --}}
{{-- SECTION HEADER                                --}}
{{-- ============================================ --}}
<div class="mb-8 flex items-center gap-3">
    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900">
        <i data-lucide="building-2" class="h-5 w-5 text-brand-300"></i>
    </div>
    <div>
        <h3 class="text-lg font-bold text-slate-900">Informasi Gedung</h3>
        <p class="text-sm text-slate-500">
            {{ $isEdit ? 'Perbarui data gedung.' : 'Isi data gedung yang akan ditambahkan.' }}
        </p>
    </div>
</div>

<div class="grid grid-cols-1 gap-6 md:grid-cols-2">
    {{-- KODE GEDUNG --}}
    <div>
        <label for="kode_gedung" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">
            Kode Gedung <span class="text-red-500">*</span>
        </label>
        <div class="relative">
            <i data-lucide="hash" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
            <input type="text" name="kode_gedung" id="kode_gedung" 
                   value="{{ old('kode_gedung', $gedung->kode_gedung ?? '') }}"
                   required maxlength="30" autocomplete="off" placeholder="Contoh: GD-A"
                   class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm font-semibold uppercase text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
        </div>
        @error('kode_gedung')
            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- NAMA GEDUNG --}}
    <div>
        <label for="nama_gedung" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">
            Nama Gedung <span class="text-red-500">*</span>
        </label>
        <div class="relative">
            <i data-lucide="building" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
            <input type="text" name="nama_gedung" id="nama_gedung" 
                   value="{{ old('nama_gedung', $gedung->nama_gedung ?? '') }}"
                   required maxlength="100" autocomplete="off" placeholder="Contoh: Gedung Produksi A"
                   class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
        </div>
        @error('nama_gedung')
            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- LOKASI --}}
    <div class="md:col-span-2">
        <label for="lokasi" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">
            Lokasi
        </label>
        <div class="relative">
            <i data-lucide="map-pin" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
            <input type="text" name="lokasi" id="lokasi" 
                   value="{{ old('lokasi', $gedung->lokasi ?? '') }}"
                   maxlength="150" autocomplete="off" placeholder="Contoh: Batam, Kawasan Industri Blok C"
                   class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
        </div>
        <p class="mt-2 text-xs text-slate-400">Opsional. Isi jika gedung memiliki lokasi khusus.</p>
        @error('lokasi')
            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
    </div>
</div>