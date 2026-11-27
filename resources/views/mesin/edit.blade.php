@extends('layouts.app')

@section('title', 'Edit Mesin')
@section('heading', 'Edit Mesin')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')

@php
    $qrUrl = filled($mesin->qr_token) ? $mesin->qr_url : null;
@endphp

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- ============ HERO ============ --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-blue-50/60 p-5 shadow-sm sm:p-8 lg:p-10">
        <div data-parallax="-40" class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 rounded-full bg-blue-200/50 blur-3xl sm:h-72 sm:w-72"></div>
        <div data-parallax="30" class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-emerald-200/40 blur-3xl sm:h-72 sm:w-72"></div>

        <div class="relative z-10">
            <a href="{{ route('mesin.index') }}" data-reveal
               class="glass-chip inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 py-1.5 pl-1.5 pr-4 text-xs font-medium text-slate-600 transition hover:bg-white hover:text-slate-900">
                <span class="flex h-7 w-7 items-center justify-center rounded-full bg-slate-900"><i data-lucide="arrow-left" class="h-3.5 w-3.5 text-white"></i></span>
                Kembali ke daftar mesin
            </a>

            <h2 data-split class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                Edit Mesin
            </h2>
            <p data-reveal class="mt-3 max-w-2xl text-sm text-slate-500 sm:text-base">
                Perbarui data mesin dan kelola QR Code-nya.
            </p>
        </div>
    </section>

    {{-- ============ PANEL QR CODE ============ --}}
    <div data-reveal class="overflow-hidden rounded-3xl border border-slate-200/70 bg-white shadow-sm">
        <div class="border-b border-slate-100 p-4 sm:p-6 lg:p-8">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-slate-900">
                    <i data-lucide="qr-code" class="h-5 w-5 text-white"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-900">QR Code Mesin</h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Gunakan QR ini agar pengguna dapat membuka informasi mesin.
                    </p>
                </div>
            </div>
        </div>

        <div class="p-4 sm:p-6 lg:p-8">
            <div class="grid grid-cols-1 md:grid-cols-[280px_minmax(0,1fr)] gap-6 items-center">

                {{-- QR IMAGE --}}
                <div class="flex flex-col items-center">
                    <div class="w-full max-w-[280px] min-h-[280px] p-3 rounded-2xl border border-slate-200 bg-white flex items-center justify-center">
                        <div id="qr-code-container" class="flex items-center justify-center" aria-label="QR Code mesin">
                            <div class="text-center text-slate-400 p-4">
                                <i data-lucide="loader-circle" class="w-8 h-8 mx-auto mb-2"></i>
                                <p class="text-xs">Menyiapkan QR Code...</p>
                            </div>
                        </div>
                    </div>

                    <p id="qr-status" role="status" aria-live="polite" class="text-xs text-slate-500 mt-3 text-center">
                        Memuat QR Code...
                    </p>
                </div>

                {{-- QR INFO --}}
                <div class="min-w-0">
                    <div class="mb-4">
                        <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">Kode Mesin</p>
                        <p class="text-lg font-bold font-mono text-slate-900">{{ $mesin->kode_mesin }}</p>
                        <p class="text-sm text-slate-500 mt-1">{{ $mesin->nama_mesin }}</p>
                    </div>

                    <div class="mb-5">
                        <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-2">Alamat QR</p>
                        @if ($qrUrl)
                            <a href="{{ $qrUrl }}" target="_blank" rel="noopener noreferrer" class="block break-all text-sm text-blue-700 hover:underline">
                                {{ $qrUrl }}
                            </a>
                        @else
                            <p class="text-sm text-amber-700">Token QR belum tersedia untuk mesin ini.</p>
                        @endif
                    </div>

                    @if ($qrUrl)
                        <div class="flex flex-col sm:flex-row gap-2">
                            <button type="button" id="download-qr" disabled
                                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition disabled:opacity-50 disabled:cursor-not-allowed">
                                <i data-lucide="download" class="w-4 h-4"></i>
                                <span>Unduh PNG</span>
                            </button>

                            <button type="button" id="print-qr" disabled
                                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-slate-700 text-sm font-semibold hover:bg-slate-50 transition disabled:opacity-50 disabled:cursor-not-allowed">
                                <i data-lucide="printer" class="w-4 h-4"></i>
                                <span>Cetak QR</span>
                            </button>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('mesin.qr.regenerate', $mesin) }}" class="mt-3"
                          onsubmit="return confirm('Regenerasi QR Code akan membuat QR lama tidak berlaku. Pastikan kamu mencetak dan mengganti QR pada mesin setelah proses selesai. Lanjutkan?');">
                        @csrf
                        <button type="submit" class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-4 py-2.5 rounded-xl border border-amber-200 bg-amber-50 text-amber-800 text-sm font-semibold hover:bg-amber-100 transition">
                            <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                            <span>Regenerasi QR Code</span>
                        </button>
                    </form>

                    <div class="mt-5 p-3 rounded-xl bg-blue-50 border border-blue-100">
                        <div class="flex items-start gap-2">
                            <i data-lucide="info" class="w-4 h-4 text-blue-600 shrink-0 mt-0.5"></i>
                            <p class="text-xs text-blue-800 leading-relaxed">
                                Cetak QR dan tempelkan pada mesin yang sesuai. Jangan menukar QR antarmesin. QR Code merupakan akses menuju informasi mesin, bukan pengganti autentikasi atau pemeriksaan hak akses.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ============ FORM EDIT MESIN ============ --}}
    <form method="POST" action="{{ route('mesin.update', $mesin) }}" data-reveal
          class="overflow-hidden rounded-3xl border border-slate-200/70 bg-white shadow-sm">
        @csrf
        @method('PUT')

        <div class="p-4 sm:p-8">
            @include('mesin._form-fields', ['lines' => $lines, 'mesin' => $mesin])
        </div>

        <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50 px-4 py-4 sm:flex-row sm:items-center sm:justify-end sm:px-8">
            <a href="{{ route('mesin.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-100">
                <i data-lucide="x" class="h-4 w-4"></i>
                <span>Kembali</span>
            </a>

            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-2xl bg-slate-900 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-slate-900/10 transition hover:-translate-y-0.5 hover:bg-slate-800">
                <i data-lucide="save" class="h-4 w-4"></i>
                <span>Simpan Perubahan</span>
            </button>
        </div>
    </form>

</div>

@endsection

@push('scripts')
@if ($qrUrl)
    <script defer src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
@endif

@include('partials.motion')

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Logika QR Code tetap sama seperti sebelumnya...
    if (typeof refreshIcons === 'function') refreshIcons();

    const qrUrl = @json($qrUrl);
    const machineCode = @json($mesin->kode_mesin);
    const machineName = @json($mesin->nama_mesin);

    const container = document.getElementById('qr-code-container');
    const status = document.getElementById('qr-status');
    const downloadButton = document.getElementById('download-qr');
    const printButton = document.getElementById('print-qr');

    if (!container || !status) return;

    function setStatus(message, isError = false) {
        status.textContent = message;
        status.className = isError ? 'text-xs text-red-600 mt-3 text-center' : 'text-xs text-slate-500 mt-3 text-center';
    }

    function setButtonsEnabled(enabled) {
        if (downloadButton) downloadButton.disabled = !enabled;
        if (printButton) printButton.disabled = !enabled;
    }

    if (!qrUrl) {
        container.innerHTML = '';
        setStatus('Token QR belum tersedia. QR belum dapat dibuat untuk mesin ini.', true);
        return;
    }

    function initQr() {
        if (typeof window.QRCode === 'undefined') {
            setTimeout(function () {
                if (typeof window.QRCode === 'undefined') {
                    container.innerHTML = '';
                    setStatus('Library QR tidak berhasil dimuat. Periksa koneksi internet lalu muat ulang halaman.', true);
                    return;
                }
                buildQr();
            }, 200);
            return;
        }
        buildQr();
    }

    function buildQr() {
        try {
            container.innerHTML = '';
            new QRCode(container, {
                text: qrUrl, width: 256, height: 256,
                colorDark: '#0f172a', colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.H
            });

            window.setTimeout(function () {
                const canvas = container.querySelector('canvas');
                const image = container.querySelector('img');
                if (canvas || (image && image.src)) {
                    setStatus('QR Code siap. Kamu dapat mengunduh atau mencetaknya.');
                    setButtonsEnabled(true);
                } else {
                    setStatus('QR Code gagal dibuat. Coba muat ulang halaman.', true);
                    setButtonsEnabled(false);
                }
            }, 300);
        } catch (error) {
            container.innerHTML = '';
            setStatus('Terjadi kesalahan saat membuat QR Code.', true);
            setButtonsEnabled(false);
        }
    }

    initQr();

    function getQrDataUrl() {
        const canvas = container.querySelector('canvas');
        if (canvas && canvas.width > 0 && canvas.height > 0) return canvas.toDataURL('image/png');
        const image = container.querySelector('img');
        if (image && image.src && image.src.startsWith('data:image/')) return image.src;
        return null;
    }

    if (downloadButton) {
        downloadButton.addEventListener('click', function () {
            const dataUrl = getQrDataUrl();
            if (!dataUrl) { setStatus('Gambar QR belum siap diunduh.', true); return; }
            const safeCode = String(machineCode).replace(/[^a-zA-Z0-9_-]/g, '_');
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
            if (!dataUrl) { setStatus('Gambar QR belum siap dicetak.', true); return; }

            const printWindow = window.open('', '_blank', 'width=700,height=700');
            if (!printWindow) { setStatus('Jendela cetak diblokir browser. Izinkan pop-up lalu coba kembali.', true); return; }

            function escapeHtml(value) {
                return String(value).replace(/[&<>"']/g, function (char) {
                    const entities = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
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
                    <title>QR Mesin ${codeHtml}</title>
                    <style>
                        * { box-sizing: border-box; }
                        body { margin: 0; padding: 32px; font-family: Arial, sans-serif; color: #0f172a; text-align: center; }
                        .label { max-width: 420px; margin: 0 auto; border: 2px solid #0f172a; border-radius: 16px; padding: 24px; }
                        h1 { font-size: 24px; margin: 0 0 8px; }
                        h2 { font-size: 18px; margin: 0 0 18px; }
                        img { width: 256px; height: 256px; max-width: 100%; }
                        .url { margin-top: 16px; font-size: 10px; overflow-wrap: anywhere; }
                        .brand { margin-top: 18px; font-weight: bold; letter-spacing: 1px; }
                        @media print { body { padding: 0; } .label { border: 1px solid #333; } }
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
                        window.onload = function () { window.focus(); window.print(); };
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