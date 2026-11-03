@extends('layouts.app')

@section('title', 'Edit Mesin')
@section('heading', 'Edit Mesin')

@section('content')

@php
    // Mesin lama mungkin belum memiliki token QR.
    $qrUrl = filled($mesin->qr_token)
        ? $mesin->qr_url
        : null;
@endphp

{{-- PAGE HEADER --}}
<div class="mb-5 sm:mb-6">
    <div class="flex items-center gap-2 mb-2">
        <a href="{{ route('mesin.index') }}"
           class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-slate-200 bg-white text-slate-500 hover:bg-slate-50 hover:text-slate-900 transition">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
        </a>

        <span class="text-xs font-medium text-slate-400">
            Kembali ke daftar mesin
        </span>
    </div>

    <h2 class="text-xl sm:text-2xl font-bold text-slate-900">
        Edit Mesin
    </h2>

    <p class="text-sm text-slate-500 mt-1">
        Perbarui data mesin dan kelola QR Code-nya.
    </p>
</div>

{{-- ERROR ALERT --}}
@if ($errors->any())
    <div class="mb-5 p-4 rounded-xl bg-red-50 border border-red-100 text-sm text-red-700 flex items-start gap-3">
        <i data-lucide="alert-circle" class="w-5 h-5 shrink-0 mt-0.5"></i>

        <div>
            <strong class="block mb-1">Terjadi kesalahan.</strong>

            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

{{-- ================================================== --}}
{{-- PANEL QR CODE --}}
{{-- ================================================== --}}
<div class="mb-6 rounded-2xl bg-white border border-slate-200 overflow-hidden">

    <div class="p-4 sm:p-6 border-b border-slate-100">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-slate-900 flex items-center justify-center shrink-0">
                <i data-lucide="qr-code" class="w-5 h-5 text-white"></i>
            </div>

            <div>
                <h3 class="font-bold text-slate-900">
                    QR Code Mesin
                </h3>

                <p class="text-xs text-slate-500 mt-0.5">
                    Gunakan QR ini agar pengguna dapat membuka informasi mesin.
                </p>
            </div>
        </div>
    </div>

    <div class="p-4 sm:p-6">

        <div class="grid grid-cols-1 md:grid-cols-[280px_minmax(0,1fr)] gap-6 items-center">

            {{-- QR IMAGE --}}
            <div class="flex flex-col items-center">
                <div class="w-full max-w-[280px] min-h-[280px] p-3 rounded-2xl border border-slate-200 bg-white flex items-center justify-center">
                    <div
                        id="qr-code-container"
                        class="flex items-center justify-center"
                        aria-label="QR Code mesin"
                    >
                        <div class="text-center text-slate-400 p-4">
                            <i data-lucide="loader-circle" class="w-8 h-8 mx-auto mb-2"></i>
                            <p class="text-xs">Menyiapkan QR Code...</p>
                        </div>
                    </div>
                </div>

                <p
                    id="qr-status"
                    role="status"
                    aria-live="polite"
                    class="text-xs text-slate-500 mt-3 text-center"
                >
                    Memuat QR Code...
                </p>
            </div>

            {{-- QR INFORMATION --}}
            <div class="min-w-0">

                <div class="mb-4">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">
                        Kode Mesin
                    </p>

                    <p class="text-lg font-bold font-mono text-slate-900">
                        {{ $mesin->kode_mesin }}
                    </p>

                    <p class="text-sm text-slate-500 mt-1">
                        {{ $mesin->nama_mesin }}
                    </p>
                </div>

                <div class="mb-5">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                        Alamat QR
                    </p>

                    @if ($qrUrl)
                        <a
                            href="{{ $qrUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="block break-all text-sm text-blue-700 hover:underline"
                        >
                            {{ $qrUrl }}
                        </a>
                    @else
                        <p class="text-sm text-amber-700">
                            Token QR belum tersedia untuk mesin ini.
                        </p>
                    @endif
                </div>

                @if ($qrUrl)
                    <div class="flex flex-col sm:flex-row gap-2">

                        <button
                            type="button"
                            id="download-qr"
                            disabled
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <i data-lucide="download" class="w-4 h-4"></i>
                            <span>Unduh PNG</span>
                        </button>

                        <button
                            type="button"
                            id="print-qr"
                            disabled
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-slate-700 text-sm font-semibold hover:bg-slate-50 transition disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <i data-lucide="printer" class="w-4 h-4"></i>
                            <span>Cetak QR</span>
                        </button>

                    </div>
                @endif

                {{-- REGENERASI QR CODE --}}
                <form
                    method="POST"
                    action="{{ route('mesin.qr.regenerate', $mesin) }}"
                    class="mt-3"
                    onsubmit="return confirm(
                        'Regenerasi QR Code akan membuat QR lama tidak berlaku. Pastikan kamu mencetak dan mengganti QR pada mesin setelah proses selesai. Lanjutkan?'
                    )"
                >
                    @csrf

                    <button
                        type="submit"
                        class="inline-flex items-center justify-center gap-2 w-full sm:w-auto
                            px-4 py-2.5 rounded-xl
                            border border-amber-200 bg-amber-50 text-amber-800
                            text-sm font-semibold hover:bg-amber-100 transition"
                    >
                        <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                        <span>Regenerasi QR Code</span>
                    </button>
                </form>

                <div class="mt-5 p-3 rounded-xl bg-blue-50 border border-blue-100">
                    <div class="flex items-start gap-2">
                        <i data-lucide="info" class="w-4 h-4 text-blue-600 shrink-0 mt-0.5"></i>

                        <p class="text-xs text-blue-800 leading-relaxed">
                            Cetak QR dan tempelkan pada mesin yang sesuai.
                            Jangan menukar QR antarmesin. QR Code merupakan akses
                            menuju informasi mesin, bukan pengganti autentikasi
                            atau pemeriksaan hak akses.
                        </p>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

{{-- ================================================== --}}
{{-- FORM EDIT MESIN --}}
{{-- ================================================== --}}
<form
    method="POST"
    action="{{ route('mesin.update', $mesin) }}"
    class="rounded-2xl bg-white border border-slate-200 overflow-hidden"
>
    @csrf
    @method('PUT')

    <div class="p-4 sm:p-6">

        <div class="flex items-center gap-2 mb-4">
            <div class="w-8 h-8 rounded-lg bg-slate-900 flex items-center justify-center shrink-0">
                <i data-lucide="cpu" class="w-4 h-4 text-brand-300"></i>
            </div>

            <div>
                <h3 class="font-bold text-slate-900">
                    Informasi Mesin
                </h3>

                <p class="text-xs text-slate-500">
                    Perbarui informasi mesin di bawah ini.
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

            {{-- LINE PRODUKSI --}}
            <div class="md:col-span-2">
                <label for="id_line_produksi"
                       class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Line Produksi <span class="text-red-500">*</span>
                </label>

                <div class="relative">
                    <i data-lucide="git-branch"
                       class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none z-10"></i>

                    <select
                        name="id_line_produksi"
                        id="id_line_produksi"
                        required
                        class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition appearance-none"
                    >
                        <option value="">-- Pilih Line Produksi --</option>

                        @foreach ($lines as $line)
                            <option
                                value="{{ $line->id_line_produksi }}"
                                @selected((string) old('id_line_produksi', $mesin->id_line_produksi) === (string) $line->id_line_produksi)
                            >
                                {{ $line->gedung?->kode_gedung ?? '-' }}
                                · {{ $line->kode_line }}
                                · {{ $line->nama_line_produksi }}
                            </option>
                        @endforeach
                    </select>

                    <i data-lucide="chevron-down"
                       class="absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                </div>

                @error('id_line_produksi')
                    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            {{-- KODE MESIN --}}
            <div>
                <label for="kode_mesin"
                       class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Kode Mesin <span class="text-red-500">*</span>
                </label>

                <div class="relative">
                    <i data-lucide="hash"
                       class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>

                    <input
                        type="text"
                        name="kode_mesin"
                        id="kode_mesin"
                        value="{{ old('kode_mesin', $mesin->kode_mesin) }}"
                        required
                        maxlength="30"
                        autocomplete="off"
                        placeholder="Contoh: ASM-01"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition"
                    >
                </div>

                @error('kode_mesin')
                    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            {{-- NAMA MESIN --}}
            <div>
                <label for="nama_mesin"
                       class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Nama Mesin <span class="text-red-500">*</span>
                </label>

                <div class="relative">
                    <i data-lucide="cpu"
                       class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>

                    <input
                        type="text"
                        name="nama_mesin"
                        id="nama_mesin"
                        value="{{ old('nama_mesin', $mesin->nama_mesin) }}"
                        required
                        maxlength="100"
                        autocomplete="off"
                        placeholder="Contoh: Mesin Assembly 01"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition"
                    >
                </div>

                @error('nama_mesin')
                    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            {{-- KONDISI --}}
            <div>
                <label for="kondisi_mesin"
                       class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Kondisi Saat Ini <span class="text-red-500">*</span>
                </label>

                <div class="relative">
                    <i data-lucide="activity"
                       class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none z-10"></i>

                    <select
                        name="kondisi_mesin"
                        id="kondisi_mesin"
                        required
                        class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition appearance-none"
                    >
                        <option value="">-- Pilih Kondisi --</option>

                        @foreach (config('laporin.machine_conditions', []) as $key => $label)
                            <option
                                value="{{ $key }}"
                                @selected((string) old('kondisi_mesin', $mesin->kondisi_mesin) === (string) $key)
                            >
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>

                    <i data-lucide="chevron-down"
                       class="absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                </div>

                @error('kondisi_mesin')
                    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            {{-- TANGGAL INSTALASI --}}
            <div>
                <label for="tanggal_instalasi"
                       class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Tanggal Instalasi
                </label>

                <div class="relative">
                    <i data-lucide="calendar"
                       class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>

                    <input
                        type="date"
                        name="tanggal_instalasi"
                        id="tanggal_instalasi"
                        value="{{ old('tanggal_instalasi', $mesin->tanggal_instalasi?->format('Y-m-d')) }}"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition"
                    >
                </div>

                <p class="text-xs text-slate-400 mt-1.5">
                    Opsional. Kosongkan jika belum diketahui.
                </p>

                @error('tanggal_instalasi')
                    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

        </div>
    </div>

    {{-- FORM ACTIONS --}}
    <div class="px-4 sm:px-6 py-4 bg-slate-50 border-t border-slate-100 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2">

        <a href="{{ route('mesin.index') }}"
           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-semibold text-slate-600 hover:bg-slate-100 transition">
            <i data-lucide="x" class="w-4 h-4"></i>
            <span>Kembali</span>
        </a>

        <button
            type="submit"
            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition"
        >
            <i data-lucide="save" class="w-4 h-4"></i>
            <span>Simpan Perubahan</span>
        </button>

    </div>
</form>

@endsection

@push('scripts')
@if ($qrUrl)
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
@endif

<script>
document.addEventListener('DOMContentLoaded', function () {
    const qrUrl = @json($qrUrl);
    const machineCode = @json($mesin->kode_mesin);
    const machineName = @json($mesin->nama_mesin);

    const container = document.getElementById('qr-code-container');
    const status = document.getElementById('qr-status');
    const downloadButton = document.getElementById('download-qr');
    const printButton = document.getElementById('print-qr');

    if (!container || !status) {
        return;
    }

    function setStatus(message, isError = false) {
        status.textContent = message;
        status.className = isError
            ? 'text-xs text-red-600 mt-3 text-center'
            : 'text-xs text-slate-500 mt-3 text-center';
    }

    function setButtonsEnabled(enabled) {
        if (downloadButton) downloadButton.disabled = !enabled;
        if (printButton) printButton.disabled = !enabled;
    }

    if (!qrUrl) {
        container.innerHTML = '';
        setStatus(
            'Token QR belum tersedia. QR belum dapat dibuat untuk mesin ini.',
            true
        );
        return;
    }

    if (typeof window.QRCode === 'undefined') {
        container.innerHTML = '';
        setStatus(
            'Library QR tidak berhasil dimuat. Periksa koneksi internet lalu muat ulang halaman.',
            true
        );
        return;
    }

    try {
        container.innerHTML = '';

        new QRCode(container, {
            text: qrUrl,
            width: 256,
            height: 256,
            colorDark: '#0f172a',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.H
        });

        // QRCode.js membuat canvas dan/atau gambar.
        // Tunggu sebentar sampai hasilnya tersedia.
        window.setTimeout(function () {
            const canvas = container.querySelector('canvas');
            const image = container.querySelector('img');

            if (canvas || (image && image.src)) {
                setStatus(
                    'QR Code siap. Kamu dapat mengunduh atau mencetaknya.'
                );
                setButtonsEnabled(true);
            } else {
                setStatus(
                    'QR Code gagal dibuat. Coba muat ulang halaman.',
                    true
                );
                setButtonsEnabled(false);
            }
        }, 300);

    } catch (error) {
        container.innerHTML = '';
        setStatus(
            'Terjadi kesalahan saat membuat QR Code.',
            true
        );
        setButtonsEnabled(false);
    }

    function getQrDataUrl() {
        const canvas = container.querySelector('canvas');

        if (canvas && canvas.width > 0 && canvas.height > 0) {
            return canvas.toDataURL('image/png');
        }

        const image = container.querySelector('img');

        if (image && image.src && image.src.startsWith('data:image/')) {
            return image.src;
        }

        return null;
    }

    if (downloadButton) {
        downloadButton.addEventListener('click', function () {
            const dataUrl = getQrDataUrl();

            if (!dataUrl) {
                setStatus('Gambar QR belum siap diunduh.', true);
                return;
            }

            const safeCode = String(machineCode)
                .replace(/[^a-zA-Z0-9_-]/g, '_');

            const link = document.createElement('a');
            link.href = dataUrl;
            link.download = 'QR-Mesin-' + safeCode + '.png';

            document.body.appendChild(link);
            link.click();
            link.remove();
        });
    }

    if (printButton) {
        printButton.addEventListener('click', function () {
            const dataUrl = getQrDataUrl();

            if (!dataUrl) {
                setStatus('Gambar QR belum siap dicetak.', true);
                return;
            }

            const printWindow = window.open(
                '',
                '_blank',
                'width=700,height=700'
            );

            if (!printWindow) {
                setStatus(
                    'Jendela cetak diblokir browser. Izinkan pop-up lalu coba kembali.',
                    true
                );
                return;
            }

            // Escape text agar nilai mesin tidak diperlakukan sebagai HTML.
            function escapeHtml(value) {
                return String(value).replace(/[&<>"']/g, function (char) {
                    const entities = {
                        '&': '&amp;',
                        '<': '&lt;',
                        '>': '&gt;',
                        '"': '&quot;',
                        "'": '&#039;'
                    };

                    return entities[char];
                });
            }

            const codeHtml = escapeHtml(machineCode);
            const nameHtml = escapeHtml(machineName);
            const urlHtml = escapeHtml(qrUrl);

            printWindow.document.open();
            printWindow.document.write(`
                <!doctype html>
                <html lang="id">
                <head>
                    <meta charset="utf-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1">
                    <title>QR Mesin ${codeHtml}</title>
                    <style>
                        * { box-sizing: border-box; }
                        body {
                            margin: 0;
                            padding: 32px;
                            font-family: Arial, sans-serif;
                            color: #0f172a;
                            text-align: center;
                        }
                        .label {
                            max-width: 420px;
                            margin: 0 auto;
                            border: 2px solid #0f172a;
                            border-radius: 16px;
                            padding: 24px;
                        }
                        h1 { font-size: 24px; margin: 0 0 8px; }
                        h2 { font-size: 18px; margin: 0 0 18px; }
                        img { width: 256px; height: 256px; max-width: 100%; }
                        .url {
                            margin-top: 16px;
                            font-size: 10px;
                            overflow-wrap: anywhere;
                        }
                        .brand {
                            margin-top: 18px;
                            font-weight: bold;
                            letter-spacing: 1px;
                        }
                        @media print {
                            body { padding: 0; }
                            .label { border: 1px solid #333; }
                        }
                    </style>
                </head>
                <body>
                    <div class="label">
                        <h1>LaporIN</h1>
                        <h2>${codeHtml} — ${nameHtml}</h2>
                        <img src="${dataUrl}" alt="QR Code mesin">
                        <div class="url">${urlHtml}</div>
                        <div class="brand">SCAN UNTUK INFORMASI MESIN</div>
                    </div>
                    <script>
                        window.onload = function () {
                            window.focus();
                            window.print();
                        };
                    <\/script>
                </body>
                </html>
            `);
            printWindow.document.close();
        });
    }
});
</script>
@endpush
