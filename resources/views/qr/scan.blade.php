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
                        Kamera belakang digunakan sebagai kamera utama.
                    </p>
                </div>
            </div>
        </div>

        {{-- AREA KAMERA --}}
        <div class="p-4 sm:p-6">

            <div class="relative overflow-hidden rounded-xl border border-slate-200 bg-slate-900">
                <div id="scan-reader" class="w-full min-h-[240px]"></div>

                <div id="scan-placeholder"
                     class="absolute inset-0 flex flex-col items-center justify-center gap-2 bg-slate-900 px-6 text-center text-slate-300">
                    <i data-lucide="camera" class="h-9 w-9 text-slate-400"></i>
                    <p class="text-sm font-semibold text-white">Kamera belum aktif</p>
                    <p class="text-xs text-slate-400">Tekan Mulai Scan untuk mengaktifkan kamera.</p>
                </div>
            </div>

            {{-- STATUS KAMERA --}}
            <div class="mt-4 flex items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3"
                 role="status" aria-live="polite">
                <span id="scan-status-dot" class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-slate-400"></span>
                <p id="scan-status-text" class="text-xs leading-relaxed text-slate-600">
                    Kamera belum aktif. Tekan Mulai Scan, lalu izinkan akses kamera bila diminta.
                </p>
            </div>

            {{-- PESAN ERROR --}}
            <div id="scan-error" class="mt-3 hidden rounded-xl border border-rose-100 bg-rose-50 px-3.5 py-3 text-xs leading-relaxed text-rose-700"></div>

            {{-- TOMBOL KAMERA --}}
            <div class="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-2">
                <button type="button" id="start-scan"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-50">
                    <i data-lucide="camera" class="h-4 w-4"></i>
                    <span>Mulai Scan</span>
                </button>

                <button type="button" id="stop-scan" disabled
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">
                    <i data-lucide="camera-off" class="h-4 w-4"></i>
                    <span>Berhenti</span>
                </button>
            </div>

            <p class="mt-3 text-center text-[11px] text-slate-400">
                Posisikan QR Code di dalam kotak pandu. Kamera memerlukan HTTPS atau localhost.
            </p>
        </div>

        {{-- INPUT MANUAL --}}
        <div class="px-5 sm:px-6 py-5 border-t border-slate-100 bg-slate-50">

            <div class="mb-3">
                <h3 class="text-sm font-bold text-slate-800">
                    Cari Mesin Secara Manual
                </h3>

                <p class="text-xs text-slate-500 mt-1">
                    Jika kamera tidak tersedia atau izin ditolak, masukkan kode mesin.
                </p>
            </div>

            @if ($errors->has('kode_mesin'))
                <div class="mb-3 p-3 rounded-xl bg-red-50 border border-red-100
                            text-sm text-red-700">
                    {{ $errors->first('kode_mesin') }}
                </div>
            @endif

            <form action="{{ route('qr.handle.manual') }}" method="POST"
                  class="flex flex-col sm:flex-row gap-2">
                @csrf

                @if ($context === 'checkin')
                    <input type="hidden" name="context" value="checkin">
                @endif

                <input type="text" name="kode_mesin" value="{{ old('kode_mesin') }}"
                       maxlength="30" autocomplete="off" placeholder="Contoh: CNC-01" required
                       class="min-w-0 flex-1 px-3.5 py-2.5 border border-slate-200
                              rounded-xl text-sm bg-white
                              focus:outline-none focus:ring-2 focus:ring-slate-900
                              focus:border-transparent">

                <button type="submit"
                        class="inline-flex items-center justify-center gap-2
                               px-5 py-2.5 bg-slate-900 text-white rounded-xl
                               text-sm font-semibold hover:bg-slate-800 transition">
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
    const readerElement = document.getElementById('scan-reader');
    const placeholder = document.getElementById('scan-placeholder');
    const statusDot = document.getElementById('scan-status-dot');
    const statusText = document.getElementById('scan-status-text');
    const errorBox = document.getElementById('scan-error');
    const startButton = document.getElementById('start-scan');
    const stopButton = document.getElementById('stop-scan');

    if (!readerElement || !statusText || !startButton || !stopButton) return;

    const scanContext = @json($context);
    const checkinUrl = @json(route('operator.checkin.index'));
    const qrBaseUrl = @json(url('/qr'));

    let scanner = null;
    let running = false;
    let processing = false;

    function setStatus(message, tone) {
        const tones = {
            idle: 'bg-slate-400',
            info: 'bg-blue-500',
            success: 'bg-emerald-500',
            error: 'bg-rose-500',
        };

        if (statusDot) {
            statusDot.className = 'mt-1.5 h-2 w-2 shrink-0 rounded-full ' + (tones[tone] || tones.idle);
        }

        statusText.textContent = message;
    }

    function showError(message) {
        if (!errorBox) return;
        errorBox.textContent = message;
        errorBox.classList.remove('hidden');
    }

    function clearError() {
        if (!errorBox) return;
        errorBox.textContent = '';
        errorBox.classList.add('hidden');
    }

    function extractToken(value) {
        const raw = String(value || '').trim();
        const uuidPattern = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;

        if (uuidPattern.test(raw)) return raw;

        try {
            const url = new URL(raw, window.location.href);
            const match = url.pathname.match(/^\/qr\/([A-Za-z0-9-]{1,64})\/?$/);
            if (match) return match[1];
        } catch (error) {
            return null;
        }

        return null;
    }

    function cameraErrorMessage(error) {
        const name = error && error.name ? error.name : '';

        if (name === 'NotAllowedError' || name === 'SecurityError') {
            return 'Izin kamera ditolak. Buka pengaturan browser/situs, izinkan akses kamera, lalu tekan Mulai Scan kembali. Anda juga dapat memakai pencarian manual.';
        }

        if (name === 'NotFoundError' || name === 'OverconstrainedError') {
            return 'Kamera tidak ditemukan pada perangkat ini. Gunakan pencarian manual atau perangkat lain.';
        }

        if (name === 'NotReadableError' || name === 'AbortError') {
            return 'Kamera tidak dapat dibuka karena sedang digunakan aplikasi lain. Tutup aplikasi tersebut lalu coba lagi.';
        }

        return 'Kamera tidak dapat digunakan. Pastikan situs diakses melalui HTTPS/localhost dan gunakan pencarian manual bila perlu.';
    }

    async function handleScanSuccess(decodedText) {
        if (processing) return;

        const token = extractToken(decodedText);

        if (!token) {
            clearError();
            setStatus('QR tidak dikenali. Pindai QR Code resmi mesin LaporIN.', 'error');
            return;
        }

        processing = true;
        clearError();
        setStatus('QR berhasil dibaca. Membuka informasi mesin...', 'success');

        await stopScanner();

        const target = scanContext === 'checkin'
            ? checkinUrl + '?qr_token=' + encodeURIComponent(token)
            : qrBaseUrl + '/' + encodeURIComponent(token);

        window.location.assign(target);
    }

    async function stopScanner() {
        if (!scanner) {
            running = false;
            startButton.disabled = false;
            stopButton.disabled = true;
            return;
        }

        try {
            await scanner.stop();
        } catch (error) {
            // Scanner mungkin sudah berhenti.
        }

        try {
            scanner.clear();
        } catch (error) {
            // Tidak ada elemen yang perlu dibersihkan.
        }

        scanner = null;
        running = false;
        startButton.disabled = false;
        stopButton.disabled = true;

        if (placeholder) {
            placeholder.classList.remove('hidden');
        }
    }

    async function startScanner() {
        if (running) return;

        clearError();
        processing = false;

        if (!window.isSecureContext) {
            setStatus('Kamera memerlukan HTTPS atau localhost.', 'error');
            showError('Buka LaporIN melalui koneksi aman (HTTPS/localhost), atau gunakan pencarian manual.');
            return;
        }

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            setStatus('Browser tidak menyediakan akses kamera.', 'error');
            showError('Gunakan browser modern atau masukkan kode mesin secara manual.');
            return;
        }

        if (typeof Html5Qrcode === 'undefined') {
            setStatus('Library scanner gagal dimuat.', 'error');
            showError('Periksa koneksi internet lalu muat ulang halaman, atau gunakan pencarian manual.');
            return;
        }

        if (scanner) {
            await stopScanner();
        }

        startButton.disabled = true;
        stopButton.disabled = true;
        placeholder.classList.add('hidden');
        setStatus('Meminta izin kamera...', 'info');

        scanner = new Html5Qrcode('scan-reader', { verbose: false });

        const config = {
            fps: 10,
            qrbox: { width: 240, height: 240 },
            aspectRatio: 1.0,
        };

        const onFrameError = function () {
            // Gagal membaca satu frame adalah hal normal.
        };

        try {
            await scanner.start(
                { facingMode: { exact: 'environment' } },
                config,
                handleScanSuccess,
                onFrameError
            );
        } catch (error) {
            try {
                await scanner.start(
                    { facingMode: 'environment' },
                    config,
                    handleScanSuccess,
                    onFrameError
                );
            } catch (error2) {
                try {
                    await scanner.start(
                        {},
                        config,
                        handleScanSuccess,
                        onFrameError
                    );
                } catch (error3) {
                    setStatus('Kamera gagal diaktifkan.', 'error');
                    showError(cameraErrorMessage(error3));
                    await stopScanner();
                    return;
                }
            }
        }

        running = true;
        startButton.disabled = true;
        stopButton.disabled = false;
        setStatus('Kamera aktif. Arahkan kamera ke QR Code mesin.', 'success');
    }

    startButton.addEventListener('click', function () {
        startScanner();
    });

    stopButton.addEventListener('click', function () {
        stopScanner();
        setStatus('Kamera dihentikan. Tekan Mulai Scan untuk memindai lagi.', 'idle');
    });

    window.addEventListener('pagehide', function () {
        if (scanner) {
            scanner.stop().catch(function () {});
        }
    });
});
</script>
@endpush
