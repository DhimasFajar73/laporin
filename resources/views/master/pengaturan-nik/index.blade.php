@extends('layouts.app')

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

    $contohNik1 = $previewPrefix . str_pad(
        '1',
        $digitValue,
        '0',
        STR_PAD_LEFT
    );

    $contohNik2 = $previewPrefix . str_pad(
        '2',
        $digitValue,
        '0',
        STR_PAD_LEFT
    );

    $contohNik3 = $previewPrefix . str_pad(
        '3',
        $digitValue,
        '0',
        STR_PAD_LEFT
    );
@endphp


{{-- ============================================ --}}
{{-- HEADER HALAMAN                               --}}
{{-- ============================================ --}}

<div class="mb-6">

    <div class="flex items-center gap-3 mb-3">

        <div class="w-10 h-10 rounded-xl bg-slate-900 flex items-center justify-center shrink-0">
            <i data-lucide="settings-2" class="w-5 h-5 text-brand-300"></i>
        </div>

        <div>
            <h2 class="text-lg sm:text-xl font-bold text-slate-900">
                Pengaturan NIK
            </h2>

            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Konfigurasi format nomor identitas pengguna.
            </p>
        </div>

    </div>

    <p class="text-sm text-slate-600 leading-relaxed">
        Atur prefix dan jumlah digit yang digunakan ketika menambahkan user
        atau mengimpor data pengguna melalui Excel.
    </p>

</div>


{{-- ============================================ --}}
{{-- FORM PENGATURAN                              --}}
{{-- ============================================ --}}

<form
    action="{{ route('master.pengaturan-nik.update') }}"
    method="POST"
    class="space-y-0"
>
    @csrf
    @method('PUT')


    {{-- ============================================ --}}
    {{-- SECTION: FORMAT NIK                          --}}
    {{-- ============================================ --}}

    <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-6 shadow-sm">

        {{-- HEADER SECTION --}}
        <div class="flex items-center gap-2 mb-5">

            <div class="w-8 h-8 rounded-lg bg-slate-900 flex items-center justify-center shrink-0">
                <i data-lucide="id-card" class="w-4 h-4 text-brand-300"></i>
            </div>

            <div>
                <h3 class="font-bold text-slate-900">
                    Format NIK Otomatis
                </h3>

                <p class="text-xs text-slate-500">
                    Tentukan kode awalan dan panjang nomor identitas.
                </p>
            </div>

        </div>


        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">


            {{-- PREFIX NIK --}}
            <div>

                <label
                    for="prefix"
                    class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2"
                >
                    Prefix NIK <span class="text-red-500">*</span>
                </label>

                <div class="relative">

                    <i
                        data-lucide="text-cursor-input"
                        class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"
                    ></i>

                    <input
                        type="text"
                        name="prefix"
                        id="prefix"
                        value="{{ old('prefix', $pengaturan->prefix) }}"
                        maxlength="10"
                        pattern="[A-Za-z0-9]{1,10}"
                        autocomplete="off"
                        autocapitalize="characters"
                        placeholder="Contoh: KRY"
                        required
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border bg-white text-sm text-slate-900 uppercase
                               focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition
                               {{ $errors->has('prefix')
                                    ? 'border-red-400'
                                    : 'border-slate-200' }}"
                    >

                </div>

                <p class="text-xs text-slate-400 mt-1.5 leading-relaxed">
                    Masukkan 1–10 karakter berupa huruf atau angka.
                    Prefix akan disimpan dalam huruf kapital.
                </p>

                @error('prefix')
                    <p class="text-xs text-red-600 mt-1.5">
                        {{ $message }}
                    </p>
                @enderror

            </div>


            {{-- JUMLAH DIGIT --}}
            <div>

                <label
                    for="jumlah_digit"
                    class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2"
                >
                    Jumlah Digit Nomor <span class="text-red-500">*</span>
                </label>

                <div class="relative">

                    <i
                        data-lucide="hash"
                        class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"
                    ></i>

                    <input
                        type="number"
                        name="jumlah_digit"
                        id="jumlah_digit"
                        value="{{ $digitValue }}"
                        min="1"
                        max="{{ $maxDigits }}"
                        step="1"
                        required
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border bg-white text-sm text-slate-900
                               focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition
                               {{ $errors->has('jumlah_digit')
                                    ? 'border-red-400'
                                    : 'border-slate-200' }}"
                    >

                </div>

                <p class="text-xs text-slate-400 mt-1.5 leading-relaxed">
                    Menentukan jumlah angka setelah prefix.
                    Panjang keseluruhan NIK maksimal 20 karakter.
                </p>

                @error('jumlah_digit')
                    <p class="text-xs text-red-600 mt-1.5">
                        {{ $message }}
                    </p>
                @enderror

            </div>

        </div>


        {{-- ============================================ --}}
        {{-- LIVE PREVIEW NIK                            --}}
        {{-- ============================================ --}}

        <div class="mt-6 p-4 rounded-xl border border-slate-200 bg-slate-50">

            <div class="flex items-start gap-3">

                <div class="w-9 h-9 rounded-lg bg-white border border-slate-200 flex items-center justify-center shrink-0">
                    <i data-lucide="scan-text" class="w-4 h-4 text-slate-600"></i>
                </div>

                <div class="flex-1 min-w-0">

                    <h4 class="text-sm font-bold text-slate-800">
                        Pratinjau Format NIK
                    </h4>

                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                        Contoh format akan menyesuaikan nilai pada formulir.
                    </p>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 mt-4">

                        <div class="rounded-xl border border-slate-200 bg-white px-3 py-3">
                            <p class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider mb-1">
                                Nomor 1
                            </p>

                            <span
                                id="preview-nik-1"
                                class="block font-mono text-sm font-bold text-slate-800 break-all"
                            >{{ $contohNik1 }}</span>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-white px-3 py-3">
                            <p class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider mb-1">
                                Nomor 2
                            </p>

                            <span
                                id="preview-nik-2"
                                class="block font-mono text-sm font-bold text-slate-800 break-all"
                            >{{ $contohNik2 }}</span>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-white px-3 py-3">
                            <p class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider mb-1">
                                Nomor 3
                            </p>

                            <span
                                id="preview-nik-3"
                                class="block font-mono text-sm font-bold text-slate-800 break-all"
                            >{{ $contohNik3 }}</span>
                        </div>

                    </div>

                    <p class="text-[11px] text-slate-400 mt-3 leading-relaxed">
                        Ini hanya contoh format. Nomor aktual yang dibuat
                        sistem mengikuti NIK yang sudah ada di database.
                    </p>

                </div>

            </div>

        </div>

    </div>


    {{-- ============================================ --}}
    {{-- SECTION: INFORMASI PENTING                   --}}
    {{-- ============================================ --}}

    <div class="h-5" aria-hidden="true"></div>
            <div class="mt-6 mb-4 rounded-2xl border border-amber-200 bg-amber-50 p-4 sm:p-5">

        <div class="flex items-start gap-3">

            <div class="w-9 h-9 rounded-lg bg-white/80 border border-amber-200 flex items-center justify-center shrink-0">
                <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600"></i>
            </div>

            <div class="min-w-0">

                <h3 class="text-sm font-bold text-amber-900">
                    Informasi Penting
                </h3>

                <ul class="mt-2 space-y-2 text-xs sm:text-sm text-amber-900/90 leading-relaxed">

                    <li class="flex items-start gap-2">
                        <i data-lucide="check" class="w-4 h-4 shrink-0 mt-0.5"></i>
                        <span>
                            Pengaturan berlaku untuk pembuatan NIK otomatis
                            berikutnya melalui tambah user dan import Excel.
                        </span>
                    </li>

                    <li class="flex items-start gap-2">
                        <i data-lucide="check" class="w-4 h-4 shrink-0 mt-0.5"></i>
                        <span>
                            NIK user yang sudah tersimpan tidak otomatis berubah
                            ketika prefix diganti.
                        </span>
                    </li>

                    <li class="flex items-start gap-2">
                        <i data-lucide="check" class="w-4 h-4 shrink-0 mt-0.5"></i>
                        <span>
                            Prefix baru yang sudah pernah digunakan akan
                            mengikuti nomor terbesar yang dikenali oleh generator.
                        </span>
                    </li>

                </ul>

            </div>

        </div>

    </div>


    {{-- ============================================ --}}
    {{-- ACTION BUTTONS                               --}}
    {{-- ============================================ --}}

    <div class="mt-4 mb-2 flex flex-col-reverse sm:flex-row sm:items-center gap-3">

        <a
            href="{{ route('master.users.index') }}"
            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white
                   text-sm font-semibold text-slate-700 hover:bg-slate-50 hover:border-slate-300 transition"
        >
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            Kembali ke Data User
        </a>

        <button
            type="submit"
            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-slate-900
                   text-sm font-semibold text-white shadow-sm hover:bg-slate-800
                   focus:outline-none focus:ring-2 focus:ring-slate-900 focus:ring-offset-2 transition"
        >
            <i data-lucide="save" class="w-4 h-4 text-brand-300"></i>
            Simpan Pengaturan
        </button>

    </div>

</form>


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

        if (!prefixInput || !digitInput) {
            return;
        }

        function updateNikPreview() {
            const prefix = prefixInput.value
                .toUpperCase()
                .replace(/[^A-Z0-9]/g, '')
                .slice(0, 10);

            const maxDigits = Math.max(
                1,
                Math.min(19, 20 - prefix.length)
            );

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
                return previewPrefix + String(number).padStart(
                    digits,
                    '0'
                );
            }

            if (preview1) {
                preview1.textContent = formatNik(1);
            }

            if (preview2) {
                preview2.textContent = formatNik(2);
            }

            if (preview3) {
                preview3.textContent = formatNik(3);
            }
        }

        // Prefix selalu menggunakan huruf kapital.
        prefixInput.addEventListener('input', function () {
            const cursorPosition = this.selectionStart;

            this.value = this.value
                .toUpperCase()
                .replace(/[^A-Z0-9]/g, '')
                .slice(0, 10);

            if (cursorPosition !== null) {
                this.setSelectionRange(
                    cursorPosition,
                    cursorPosition
                );
            }

            updateNikPreview();
        });

        digitInput.addEventListener('input', updateNikPreview);
        digitInput.addEventListener('change', updateNikPreview);

        updateNikPreview();
    });
</script>

@endsection
