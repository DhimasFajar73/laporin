@extends('layouts.app')

@section('title', 'Pengaturan NIK')
@section('heading', 'Pengaturan NIK')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')

@php
    /*
    |--------------------------------------------------------------------------
    | Nilai Form
    |--------------------------------------------------------------------------
    */

    $prefixValue = strtoupper(
        trim((string) old('prefix', $pengaturan->prefix))
    );

    $maxDigits = max(
        1,
        min(19, 20 - strlen($prefixValue))
    );

    $digitValue = (int) old(
        'jumlah_digit',
        $pengaturan->jumlah_digit
    );

    $digitValue = max(1, min($digitValue, $maxDigits));

    /*
    |--------------------------------------------------------------------------
    | Preview Awal
    |--------------------------------------------------------------------------
    */

    $previewPrefix = $prefixValue !== ''
        ? $prefixValue
        : 'PREFIX';

    $contohNik1 = $previewPrefix . str_pad('1', $digitValue, '0', STR_PAD_LEFT);
    $contohNik2 = $previewPrefix . str_pad('2', $digitValue, '0', STR_PAD_LEFT);
    $contohNik3 = $previewPrefix . str_pad('3', $digitValue, '0', STR_PAD_LEFT);
@endphp

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- ============================================ --}}
    {{-- HERO                                          --}}
    {{-- ============================================ --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-blue-50/60 p-5 shadow-sm sm:p-8 lg:p-10">
        <div class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 rounded-full bg-blue-200/50 blur-3xl sm:h-72 sm:w-72"></div>
        <div class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-emerald-200/40 blur-3xl sm:h-72 sm:w-72"></div>
        <div class="pointer-events-none absolute left-10 top-10 h-32 w-32 rounded-full bg-purple-200/40 blur-2xl"></div>

        <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <div class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 px-3 py-1.5 text-xs font-medium text-slate-600 backdrop-blur-md">
                    <i data-lucide="settings-2" class="h-3.5 w-3.5"></i>
                    Master Data
                </div>

                <h2 class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    Pengaturan NIK
                </h2>
                <p class="mt-3 text-sm text-slate-500 sm:text-base">
                    Konfigurasi format nomor identitas pengguna secara otomatis.
                </p>
            </div>

            <a href="{{ route('master.users.index') }}"
               class="inline-flex shrink-0 items-center justify-center gap-2 self-start rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 shadow-sm transition hover:-translate-y-0.5 hover:bg-slate-50 lg:self-auto">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                <span>Kembali</span>
            </a>
        </div>
    </section>

    {{-- ============================================ --}}
    {{-- FORM PENGATURAN                              --}}
    {{-- ============================================ --}}
    <form action="{{ route('master.pengaturan-nik.update') }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        {{-- ============================================ --}}
        {{-- SECTION: FORMAT NIK                          --}}
        {{-- ============================================ --}}
        <div class="rounded-3xl border border-slate-200/70 bg-white p-4 shadow-sm sm:p-6 lg:p-8">

            {{-- HEADER SECTION --}}
            <div class="mb-6 flex items-center gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900">
                    <i data-lucide="id-card" class="h-5 w-5 text-brand-300"></i>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Format NIK Otomatis</h3>
                    <p class="text-sm text-slate-500">Tentukan kode awalan dan panjang nomor identitas.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                {{-- PREFIX NIK --}}
                <div>
                    <label for="prefix" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">
                        Prefix NIK <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <i data-lucide="text-cursor-input" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input type="text" name="prefix" id="prefix" value="{{ old('prefix', $pengaturan->prefix) }}"
                               maxlength="10" pattern="[A-Za-z0-9]{1,10}" autocomplete="off" autocapitalize="characters"
                               placeholder="Contoh: KRY" required
                               class="w-full rounded-xl border bg-white py-3 pl-11 pr-4 text-sm font-semibold uppercase text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900
                                      {{ $errors->has('prefix') ? 'border-red-400' : 'border-slate-200' }}">
                    </div>
                    <p class="mt-2 text-xs leading-relaxed text-slate-400">
                        Masukkan 1–10 karakter berupa huruf atau angka. Prefix akan disimpan dalam huruf kapital.
                    </p>
                    @error('prefix')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- JUMLAH DIGIT --}}
                <div>
                    <label for="jumlah_digit" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">
                        Jumlah Digit Nomor <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <i data-lucide="hash" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input type="number" name="jumlah_digit" id="jumlah_digit" value="{{ $digitValue }}"
                               min="1" max="{{ $maxDigits }}" step="1" required
                               class="w-full rounded-xl border bg-white py-3 pl-11 pr-4 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900
                                      {{ $errors->has('jumlah_digit') ? 'border-red-400' : 'border-slate-200' }}">
                    </div>
                    <p class="mt-2 text-xs leading-relaxed text-slate-400">
                        Menentukan jumlah angka setelah prefix. Panjang keseluruhan NIK maksimal 20 karakter.
                    </p>
                    @error('jumlah_digit')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- ============================================ --}}
            {{-- LIVE PREVIEW NIK                            --}}
            {{-- ============================================ --}}
            <div class="mt-8 rounded-2xl border border-slate-200 bg-slate-50 p-5">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white shadow-sm">
                        <i data-lucide="scan-text" class="h-5 w-5 text-slate-600"></i>
                    </div>
                    <div class="flex-1">
                        <h4 class="text-sm font-bold text-slate-800">Pratinjau Format NIK</h4>
                        <p class="mt-1 text-xs text-slate-500 leading-relaxed">
                            Contoh format akan menyesuaikan nilai pada formulir secara *real-time*.
                        </p>
                        
                        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                                <p class="mb-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Nomor 1</p>
                                <span id="preview-nik-1" class="block break-all font-mono text-lg font-bold text-slate-900">{{ $contohNik1 }}</span>
                            </div>
                            <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                                <p class="mb-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Nomor 2</p>
                                <span id="preview-nik-2" class="block break-all font-mono text-lg font-bold text-slate-900">{{ $contohNik2 }}</span>
                            </div>
                            <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                                <p class="mb-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Nomor 3</p>
                                <span id="preview-nik-3" class="block break-all font-mono text-lg font-bold text-slate-900">{{ $contohNik3 }}</span>
                            </div>
                        </div>
                        <p class="mt-3 text-[11px] leading-relaxed text-slate-400">
                            Ini hanya contoh format. Nomor aktual yang dibuat sistem mengikuti NIK yang sudah ada di database.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- ============================================ --}}
        {{-- SECTION: INFORMASI PENTING                   --}}
        {{-- ============================================ --}}
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5">
            <div class="flex items-start gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-amber-200 bg-white/80">
                    <i data-lucide="alert-triangle" class="h-4 w-4 text-amber-600"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="text-sm font-bold text-amber-900">Informasi Penting</h3>
                    <ul class="mt-2 space-y-2 text-xs leading-relaxed text-amber-900/90 sm:text-sm">
                        <li class="flex items-start gap-2">
                            <i data-lucide="check" class="mt-0.5 h-4 w-4 shrink-0 text-amber-600"></i>
                            <span>Pengaturan berlaku untuk pembuatan NIK otomatis berikutnya melalui tambah user dan import Excel.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i data-lucide="check" class="mt-0.5 h-4 w-4 shrink-0 text-amber-600"></i>
                            <span>NIK user yang sudah tersimpan tidak otomatis berubah ketika prefix diganti.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i data-lucide="check" class="mt-0.5 h-4 w-4 shrink-0 text-amber-600"></i>
                            <span>Prefix baru yang sudah pernah digunakan akan mengikuti nomor terbesar yang dikenali oleh generator.</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        {{-- ============================================ --}}
        {{-- ACTION BUTTONS                               --}}
        {{-- ============================================ --}}
        <div class="flex flex-col-reverse items-stretch gap-3 sm:flex-row sm:items-center sm:justify-end">
            <a href="{{ route('master.users.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 hover:text-slate-900">
                <i data-lucide="x" class="h-4 w-4"></i>
                <span>Batal</span>
            </a>

            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-slate-900/15 transition hover:-translate-y-0.5 hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:ring-offset-2">
                <i data-lucide="save" class="h-4 w-4 text-brand-300"></i>
                <span>Simpan Pengaturan</span>
            </button>
        </div>

    </form>

</div>
@endsection


@push('scripts')
    {{-- ============================================ --}}
    {{-- SCRIPT: LIVE PREVIEW                          --}}
    {{-- ============================================ --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const prefixInput = document.getElementById('prefix');
            const digitInput = document.getElementById('jumlah_digit');

            const preview1 = document.getElementById('preview-nik-1');
            const preview2 = document.getElementById('preview-nik-2');
            const preview3 = document.getElementById('preview-nik-3');

            if (!prefixInput || !digitInput) return;

            function updateNikPreview() {
                // Sanitasi prefix: Hanya huruf & angka, jadikan uppercase
                const prefix = prefixInput.value
                    .toUpperCase()
                    .replace(/[^A-Z0-9]/g, '')
                    .slice(0, 10);

                // Hitung max digit dinamis (total max 20 karakter)
                const maxDigits = Math.max(1, Math.min(19, 20 - prefix.length));

                // Sesuaikan batas input jika panjang prefix berubah.
                digitInput.max = String(maxDigits);

                let digits = parseInt(digitInput.value, 10);

                if (Number.isNaN(digits) || digits < 1) {
                    digits = 1;
                }

                if (digits > maxDigits) {
                    digits = maxDigits;
                    digitInput.value = String(digits);
                }

                const previewPrefix = prefix || 'PREFIX';

                function formatNik(number) {
                    return previewPrefix + String(number).padStart(digits, '0');
                }

                if (preview1) preview1.textContent = formatNik(1);
                if (preview2) preview2.textContent = formatNik(2);
                if (preview3) preview3.textContent = formatNik(3);
            }

            // Event saat mengetik di input prefix
            prefixInput.addEventListener('input', function () {
                const cursorPosition = this.selectionStart;
                this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 10);

                if (cursorPosition !== null) {
                    this.setSelectionRange(cursorPosition, cursorPosition);
                }
                updateNikPreview();
            });

            // Event saat mengubah angka digit
            digitInput.addEventListener('input', updateNikPreview);
            digitInput.addEventListener('change', updateNikPreview);

            // Jalankan saat halaman pertama dimuat
            updateNikPreview();
        });
    </script>
@endpush