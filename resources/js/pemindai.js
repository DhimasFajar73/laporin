/* ============================================================ */
/* PEMINDAI QR: kamera dan pembacaan token, dipakai halaman     */
/* Check In (js/kerja.js) dan Scan QR (js/mesin.js).            */
/* ============================================================ */
const TOKEN = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;

/** QR mesin berisi alamat /qr/{token}; token saja juga diterima. */
export function readToken(value) {
    const raw = String(value ?? '').trim();
    if (TOKEN.test(raw)) return raw;

    try {
        return new URL(raw, location.href).pathname.match(/^\/qr\/([A-Za-z0-9-]{1,64})\/?$/)?.[1] ?? null;
    } catch {
        return null;
    }
}

// html5-qrcode kadang menolak dengan teks, bukan objek Error.
const errorName = (error) => error?.name ?? String(error).match(/\b(\w+Error)\b/)?.[1];
const sentence = (text) => `${text[0].toUpperCase()}${text.slice(1)}.`;

function cameraMessage(error, fallback) {
    switch (errorName(error)) {
        case 'NotAllowedError':
        case 'SecurityError':
            return `Izin kamera ditolak. Izinkan kamera di pengaturan browser, atau ${fallback}.`;
        case 'NotFoundError':
        case 'OverconstrainedError':
            return `Kamera tidak ditemukan di perangkat ini. ${sentence(fallback)}`;
        case 'NotReadableError':
        case 'AbortError':
            return 'Kamera sedang dipakai aplikasi lain. Tutup aplikasi itu, lalu coba lagi.';
        default:
            return `Kamera tidak bisa dibuka. Coba lagi, atau ${fallback}.`;
    }
}

/**
 * Nyalakan kamera di elemen `elementId`. `fallback` adalah cara lain bila
 * kamera gagal, misalnya "pilih mesin dari daftar".
 * Hasil: { stop } bila menyala, atau { message, retry } bila gagal.
 */
export async function startCamera(elementId, onScan, fallback, stillOpen = () => true) {
    if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
        return { message: `Kamera hanya bisa dipakai lewat alamat HTTPS atau localhost. ${sentence(fallback)}`, retry: false };
    }
    if (typeof window.Html5Qrcode === 'undefined') {
        return { message: 'Pemindai gagal dimuat. Periksa koneksi, lalu muat ulang halaman.', retry: false };
    }

    const config = { fps: 10, qrbox: { width: 220, height: 220 }, aspectRatio: 1 };
    const reader = new window.Html5Qrcode(elementId, { verbose: false });
    let failure = null;

    for (const camera of [{ facingMode: { exact: 'environment' } }, { facingMode: 'environment' }, { facingMode: 'user' }]) {
        try {
            await reader.start(camera, config, onScan, () => {});
            failure = null;
            break;
        } catch (error) {
            failure = error;
            if (errorName(error) === 'NotAllowedError' || !stillOpen()) break;
        }
    }

    if (failure) return { message: cameraMessage(failure, fallback), retry: true };

    return {
        stop: async () => {
            try { await reader.stop(); } catch { /* sudah berhenti */ }
            try { reader.clear(); } catch { /* elemen sudah dilepas */ }
        },
    };
}
