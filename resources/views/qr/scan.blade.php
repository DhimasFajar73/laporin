@extends('layouts.qr')

@section('title', 'Scan QR Mesin')
@section('heading', 'Scan QR Mesin')

@section('content')

<div class="max-w-2xl mx-auto">

    {{-- HEADER --}}
    <div class="mb-5">
        <h2 class="text-xl sm:text-2xl font-bold text-slate-900">
            Scan QR Mesin
        </h2>

        <p class="text-sm text-slate-500 mt-1">
            Arahkan kamera ke QR Code pada mesin untuk membuka informasi
            mesin di LaporIN.
        </p>
    </div>

    {{-- CARD SCANNER --}}
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">

        <div class="px-5 sm:px-6 py-5 border-b border-slate-100">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-slate-900 flex items-center justify-center shrink-0">
                    <i data-lucide="scan-line" class="w-5 h-5 text-white"></i>
                </div>

                <div>
                    <h3 class="font-bold text-slate-900">
                        Pemindai QR Code
                    </h3>

                    <p class="text-xs text-slate-500 mt-0.5">
                        Izinkan akses kamera ketika browser memintanya.
                    </p>
                </div>
            </div>
        </div>

        {{-- AREA KAMERA --}}
        <div class="p-4 sm:p-6">

            <div
                id="reader"
                class="w-full rounded-xl overflow-hidden bg-slate-50 border border-slate-200"
            ></div>

            {{-- STATUS SCANNER --}}
            <div
                id="scan-status"
                role="status"
                aria-live="polite"
                class="mt-4 p-3 rounded-xl text-sm hidden"
            >
                <span id="scan-status-text"></span>
            </div>

            <button
                type="button"
                id="retry-scan"
                class="hidden mt-3 w-full items-center justify-center gap-2
                       px-4 py-2.5 rounded-xl border border-slate-200
                       bg-white text-slate-700 text-sm font-semibold
                       hover:bg-slate-50 transition"
            >
                <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                Coba Scan Lagi
            </button>

        </div>

        {{-- INPUT MANUAL --}}
        <div class="px-5 sm:px-6 py-5 border-t border-slate-100 bg-slate-50">

            <div class="mb-3">
                <h3 class="text-sm font-bold text-slate-800">
                    Cari Mesin Secara Manual
                </h3>

                <p class="text-xs text-slate-500 mt-1">
                    Jika kamera tidak dapat digunakan, masukkan kode mesin.
                </p>
            </div>

            @if ($errors->has('kode_mesin'))
                <div class="mb-3 p-3 rounded-xl bg-red-50 border border-red-100
                            text-sm text-red-700">
                    {{ $errors->first('kode_mesin') }}
                </div>
            @endif

            <form
                action="{{ route('qr.handle.manual') }}"
                method="POST"
                class="flex flex-col sm:flex-row gap-2"
            >
                @csrf

                <input
                    type="text"
                    name="kode_mesin"
                    value="{{ old('kode_mesin') }}"
                    maxlength="30"
                    autocomplete="off"
                    placeholder="Contoh: CNC-01"
                    required
                    class="min-w-0 flex-1 px-3.5 py-2.5 border border-slate-200
                           rounded-xl text-sm bg-white
                           focus:outline-none focus:ring-2 focus:ring-slate-900
                           focus:border-transparent"
                >

                <button
                    type="submit"
                    class="inline-flex items-center justify-center gap-2
                           px-5 py-2.5 bg-slate-900 text-white rounded-xl
                           text-sm font-semibold hover:bg-slate-800 transition"
                >
                    <i data-lucide="search" class="w-4 h-4"></i>
                    Cari Mesin
                </button>
            </form>

        </div>
    </div>

    <p class="text-center text-xs text-slate-400 mt-5">
        LaporIN — Sistem Monitoring dan Pelaporan Kerusakan Infrastruktur Industri
    </p>

</div>

@endsection

@push('scripts')
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const readerElement = document.getElementById('reader');
    const statusElement = document.getElementById('scan-status');
    const statusTextElement = document.getElementById('scan-status-text');
    const retryButton = document.getElementById('retry-scan');

    if (!readerElement || !statusElement || !statusTextElement) {
        return;
    }

    let scanner = null;
    let processingScan = false;

    function showStatus(message, type = 'info') {
        const styles = {
            info: 'bg-blue-50 border border-blue-100 text-blue-700',
            success: 'bg-green-50 border border-green-100 text-green-700',
            error: 'bg-red-50 border border-red-100 text-red-700',
            warning: 'bg-amber-50 border border-amber-100 text-amber-800',
        };

        statusElement.className =
            'mt-4 p-3 rounded-xl text-sm ' +
            (styles[type] || styles.info);

        statusTextElement.textContent = message;
        statusElement.classList.remove('hidden');
    }

    function showRetryButton(show) {
        if (show) {
            retryButton.classList.remove('hidden');
            retryButton.classList.add('flex');
        } else {
            retryButton.classList.add('hidden');
            retryButton.classList.remove('flex');
        }

        if (window.lucide) {
            window.lucide.createIcons();
        }
    }

    /*
     * QR harus memuat URL dengan pola /qr/{token}.
     *
     * Demi keamanan, host dari isi QR tidak digunakan untuk navigasi.
     * Kita hanya menggunakan pathname yang sudah divalidasi, lalu
     * membuka pathname tersebut pada origin aplikasi saat ini.
     *
     * Contoh:
     * https://domain-lama/qr/UUID
     * akan diarahkan ke:
     * origin-aplikasi-saat-ini/qr/UUID
     */
    function getLocalQrUrl(decodedText) {
        try {
            const parsedUrl = new URL(
                decodedText.trim(),
                window.location.href
            );

            const validPath = /^\/qr\/[A-Za-z0-9-]+\/?$/.test(
                parsedUrl.pathname
            );

            if (!validPath) {
                return null;
            }

            return window.location.origin + parsedUrl.pathname;
        } catch (error) {
            return null;
        }
    }

    async function stopScanner() {
        if (!scanner) {
            return;
        }

        try {
            await scanner.clear();
        } catch (error) {
            // Scanner mungkin sudah berhenti atau belum aktif.
        }
    }

    async function handleScanSuccess(decodedText) {
        if (processingScan) {
            return;
        }

        const localQrUrl = getLocalQrUrl(decodedText);

        if (!localQrUrl) {
            showStatus(
                'QR tidak dikenali. Pindai QR Code resmi mesin LaporIN.',
                'warning'
            );

            return;
        }

        processingScan = true;
        showRetryButton(false);

        showStatus(
            'QR berhasil dibaca. Membuka informasi mesin...',
            'success'
        );

        await stopScanner();

        window.location.assign(localQrUrl);
    }

    async function startScanner() {
        processingScan = false;
        showRetryButton(false);

        if (!window.isSecureContext) {
            showStatus(
                'Kamera memerlukan HTTPS atau localhost. Buka LaporIN melalui koneksi yang aman, atau gunakan pencarian manual.',
                'warning'
            );

            showRetryButton(true);
            return;
        }

        if (!navigator.mediaDevices ||
            !navigator.mediaDevices.getUserMedia) {
            showStatus(
                'Browser tidak menyediakan akses kamera. Gunakan pencarian manual.',
                'warning'
            );

            showRetryButton(true);
            return;
        }

        if (typeof Html5QrcodeScanner === 'undefined') {
            showStatus(
                'Library scanner gagal dimuat. Periksa koneksi internet atau gunakan pencarian manual.',
                'error'
            );

            showRetryButton(true);
            return;
        }

        if (scanner) {
            await stopScanner();
        }

        readerElement.innerHTML = '';
        scanner = new Html5QrcodeScanner(
            'reader',
            {
                fps: 10,
                qrbox: {
                    width: 230,
                    height: 230
                },
                aspectRatio: 1.0,
                rememberLastUsedCamera: true,
            },
            false
        );

        scanner.render(
            handleScanSuccess,
            function onScanError() {
                // Kegagalan membaca satu frame adalah hal normal.
                // Tidak perlu menampilkan error setiap frame.
            }
        );

        showStatus(
            'Arahkan kamera ke QR Code mesin. Jika diminta, izinkan akses kamera.',
            'info'
        );
    }

    retryButton.addEventListener('click', function () {
        startScanner();
    });

    startScanner();

    window.addEventListener('pagehide', function () {
        if (scanner) {
            scanner.clear().catch(function () {});
        }
    });
});
</script>
@endpush
