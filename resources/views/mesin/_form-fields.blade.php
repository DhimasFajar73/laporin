{{--
    Partial: field form mesin.
    Variabel yang dibutuhkan:
    - $lines  (collection LineProduksi)
    - $mesin  (opsional, untuk mode edit)
--}}

@php
    $isEdit = isset($mesin);

    $input = 'w-full rounded-xl border border-slate-200 bg-white py-2.5 text-sm text-slate-900 transition
              focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900
              disabled:bg-slate-50 disabled:text-slate-400';
    $ico   = 'pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400 z-10';
    $lbl   = 'block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-2';
    $err   = 'mt-1.5 text-xs text-red-600 flex items-center gap-1';

    $gedungs = $lines->pluck('gedung')->filter()->unique('id_gedung')->sortBy('nama_gedung');
@endphp

<div class="mb-5 flex items-center gap-3">
    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-slate-900">
        <i data-lucide="cpu" class="h-5 w-5 text-brand-300"></i>
    </div>
    <div class="min-w-0">
        <h3 class="font-bold text-slate-900">Informasi Mesin</h3>
        <p class="text-xs text-slate-500">
            {{ $isEdit ? 'Perbarui data mesin.' : 'Isi data mesin yang akan ditambahkan.' }}
        </p>
    </div>
</div>

<div class="grid grid-cols-1 gap-4 md:grid-cols-2">

    {{-- GEDUNG: hanya menyaring pilihan line, gedung mesin mengikuti line-nya --}}
    <div>
        <label for="filter_gedung" class="{{ $lbl }}">Gedung</label>
        <div class="relative">
            <i data-lucide="building-2" class="{{ $ico }}"></i>
            <select id="filter_gedung" class="{{ $input }} appearance-none pl-10 pr-10">
                <option value="">-- Semua Gedung --</option>
                @foreach($gedungs as $gedung)
                    <option value="{{ $gedung->id_gedung }}">{{ $gedung->nama_gedung }}</option>
                @endforeach
            </select>
            <i data-lucide="chevron-down" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
        </div>
    </div>

    {{-- LINE PRODUKSI --}}
    <div>
        <label for="id_line_produksi" class="{{ $lbl }}">
            Line Produksi <span class="text-red-500">*</span>
        </label>
        <div class="relative">
            <i data-lucide="git-branch" class="{{ $ico }}"></i>
            <select
                name="id_line_produksi"
                id="id_line_produksi"
                required
                class="{{ $input }} appearance-none pl-10 pr-10"
            >
                <option value="">-- Pilih Line Produksi --</option>
                @foreach($lines as $line)
                    <option value="{{ $line->id_line_produksi }}"
                            data-gedung-id="{{ $line->id_gedung }}"
                            @selected((string) old('id_line_produksi', $mesin->id_line_produksi ?? '') === (string) $line->id_line_produksi)>
                        {{ $line->gedung?->kode_gedung ?? '-' }} · {{ $line->kode_line }} · {{ $line->nama_line_produksi }}
                    </option>
                @endforeach
            </select>
            <i data-lucide="chevron-down" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
        </div>
        @error('id_line_produksi')
            <p class="{{ $err }}"><i data-lucide="alert-circle" class="h-3.5 w-3.5"></i>{{ $message }}</p>
        @enderror
    </div>

    {{-- KODE MESIN --}}
    <div>
        <label for="kode_mesin" class="{{ $lbl }}">
            Kode Mesin <span class="text-red-500">*</span>
        </label>
        <div class="relative">
            <i data-lucide="hash" class="{{ $ico }}"></i>
            <input
                type="text"
                name="kode_mesin"
                id="kode_mesin"
                value="{{ old('kode_mesin', $mesin->kode_mesin ?? '') }}"
                required
                maxlength="30"
                autocomplete="off"
                placeholder="Contoh: ASM-01"
                class="{{ $input }} pl-10 pr-4"
            >
        </div>
        @error('kode_mesin')
            <p class="{{ $err }}"><i data-lucide="alert-circle" class="h-3.5 w-3.5"></i>{{ $message }}</p>
        @enderror
    </div>

    {{-- NAMA MESIN --}}
    <div>
        <label for="nama_mesin" class="{{ $lbl }}">
            Nama Mesin <span class="text-red-500">*</span>
        </label>
        <div class="relative">
            <i data-lucide="cpu" class="{{ $ico }}"></i>
            <input
                type="text"
                name="nama_mesin"
                id="nama_mesin"
                value="{{ old('nama_mesin', $mesin->nama_mesin ?? '') }}"
                required
                maxlength="100"
                autocomplete="off"
                placeholder="Contoh: Mesin Assembly 01"
                class="{{ $input }} pl-10 pr-4"
            >
        </div>
        @error('nama_mesin')
            <p class="{{ $err }}"><i data-lucide="alert-circle" class="h-3.5 w-3.5"></i>{{ $message }}</p>
        @enderror
    </div>

    {{-- KONDISI --}}
    <div>
        <label for="kondisi_mesin" class="{{ $lbl }}">
            {{ $isEdit ? 'Kondisi Saat Ini' : 'Kondisi Awal' }} <span class="text-red-500">*</span>
        </label>
        <div class="relative">
            <i data-lucide="activity" class="{{ $ico }}"></i>
            <select
                name="kondisi_mesin"
                id="kondisi_mesin"
                required
                class="{{ $input }} appearance-none pl-10 pr-10"
            >
                <option value="">-- Pilih Kondisi --</option>
                @foreach(config('laporin.machine_conditions', []) as $key => $label)
                    <option value="{{ $key }}"
                            @selected((string) old('kondisi_mesin', $mesin->kondisi_mesin ?? '') === (string) $key)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            <i data-lucide="chevron-down" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
        </div>
        @error('kondisi_mesin')
            <p class="{{ $err }}"><i data-lucide="alert-circle" class="h-3.5 w-3.5"></i>{{ $message }}</p>
        @enderror
    </div>

    {{-- TANGGAL INSTALASI --}}
    <div>
        <label for="tanggal_instalasi" class="{{ $lbl }}">
            Tanggal Instalasi
        </label>
        <div class="relative">
            <i data-lucide="calendar" class="{{ $ico }}"></i>
            <input
                type="date"
                name="tanggal_instalasi"
                id="tanggal_instalasi"
                value="{{ old('tanggal_instalasi', isset($mesin) && $mesin->tanggal_instalasi ? $mesin->tanggal_instalasi->format('Y-m-d') : '') }}"
                class="{{ $input }} pl-10 pr-4"
            >
        </div>
        <p class="mt-1.5 text-xs text-slate-400">Opsional. Kosongkan jika belum diketahui.</p>
        @error('tanggal_instalasi')
            <p class="{{ $err }}"><i data-lucide="alert-circle" class="h-3.5 w-3.5"></i>{{ $message }}</p>
        @enderror
    </div>

</div>
@once
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const gedung = document.getElementById('filter_gedung');
        const line = document.getElementById('id_line_produksi');
        if (!gedung || !line) return;

        const semuaLine = Array.from(line.options);

        const samakanGedung = function () {
            const dipilih = line.selectedOptions[0];
            if (dipilih && dipilih.dataset.gedungId) gedung.value = dipilih.dataset.gedungId;
        };

        // Option dilepas (bukan disembunyikan) karena Safari mengabaikan option hidden.
        const saringLine = function () {
            const nilai = line.value;
            line.replaceChildren(...semuaLine.filter(function (o) {
                return !o.value || !gedung.value || o.dataset.gedungId === gedung.value;
            }));
            line.value = nilai;
            if (line.selectedIndex < 0) line.value = '';
        };

        gedung.addEventListener('change', saringLine);
        line.addEventListener('change', function () {
            samakanGedung();
            saringLine();
        });

        samakanGedung();
        saringLine();
    });
</script>
@endpush
@endonce
