@php
    $isEdit = isset($line);
@endphp

{{-- ============================================ --}}
{{-- SECTION HEADER                                --}}
{{-- ============================================ --}}
<div class="mb-8 flex items-center gap-3">
    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900">
        <i data-lucide="git-branch" class="h-5 w-5 text-brand-300"></i>
    </div>
    <div>
        <h3 class="text-lg font-bold text-slate-900">Informasi Line</h3>
        <p class="text-sm text-slate-500">
            {{ $isEdit ? 'Perbarui data line produksi.' : 'Isi data line yang akan ditambahkan.' }}
        </p>
    </div>
</div>

<div class="grid grid-cols-1 gap-6 md:grid-cols-2">
    {{-- GEDUNG --}}
    <div class="md:col-span-2">
        <label for="id_gedung" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">
            Gedung <span class="text-red-500">*</span>
        </label>
        <div class="relative">
            <i data-lucide="building-2" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400 z-10"></i>
            <select name="id_gedung" id="id_gedung" required
                    class="w-full appearance-none rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-10 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                <option value="">-- Pilih Gedung --</option>
                @foreach($gedung as $g)
                    <option value="{{ $g->id_gedung }}" @selected((string) old('id_gedung', $line->id_gedung ?? '') === (string) $g->id_gedung)>
                        {{ $g->kode_gedung }} - {{ $g->nama_gedung }}
                    </option>
                @endforeach
            </select>
            <i data-lucide="chevron-down" class="pointer-events-none absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
        </div>
        @error('id_gedung')
            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- KODE LINE --}}
    <div>
        <label for="kode_line" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">
            Kode Line <span class="text-red-500">*</span>
        </label>
        <div class="relative">
            <i data-lucide="hash" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
            <input type="text" name="kode_line" id="kode_line" 
                   value="{{ old('kode_line', $line->kode_line ?? '') }}"
                   required maxlength="30" autocomplete="off" placeholder="Contoh: LN-A1"
                   class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm font-semibold uppercase text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
        </div>
        @error('kode_line')
            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- NAMA LINE --}}
    <div>
        <label for="nama_line_produksi" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">
            Nama Line <span class="text-red-500">*</span>
        </label>
        <div class="relative">
            <i data-lucide="git-branch" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
            <input type="text" name="nama_line_produksi" id="nama_line_produksi" 
                   value="{{ old('nama_line_produksi', $line->nama_line_produksi ?? '') }}"
                   required maxlength="100" autocomplete="off" placeholder="Contoh: Line Produksi A1"
                   class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
        </div>
        @error('nama_line_produksi')
            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- DESKRIPSI --}}
    <div class="md:col-span-2">
        <label for="deskripsi" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">
            Deskripsi
        </label>
        <div class="relative">
            <i data-lucide="file-text" class="pointer-events-none absolute left-4 top-3.5 h-4 w-4 text-slate-400"></i>
            <textarea name="deskripsi" id="deskripsi" rows="3" maxlength="255"
                      placeholder="Deskripsi singkat tentang line produksi ini (opsional)."
                      class="w-full resize-none rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">{{ old('deskripsi', $line->deskripsi ?? '') }}</textarea>
        </div>
        <p class="mt-2 text-xs text-slate-400">Opsional. Isi jika line memiliki catatan khusus.</p>
        @error('deskripsi')
            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
    </div>
</div>