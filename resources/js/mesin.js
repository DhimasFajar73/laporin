/* ============================================================ */
/* MESIN & QR: gambar QR, panel stiker, unduh, cetak, pratinjau */
/* stiker mesin baru, dan halaman Scan QR. Pemeriksaan form dan */
/* dialog konfirmasi ada di js/laporan.js.                      */
/* ============================================================ */
import { $, $$, openPanel, toast } from './laporan';
import { readToken, startCamera } from './pemindai';

/* ---------- Gambar QR (qrcodejs) ---------- */
/** true bila semua QR di dalam `root` berhasil digambar. */
function drawQr(root = document) {
    const targets = $$('[data-qr]', root).filter((el) => !el.childElementCount);

    if (targets.length && typeof window.QRCode === 'undefined') {
        targets.forEach((el) => { el.textContent = 'QR gagal dimuat. Periksa koneksi internet, lalu muat ulang halaman.'; });

        return false;
    }

    targets.forEach((el) => {
        const size = el.closest('.m-lembar') ? 512 : 1024;
        new window.QRCode(el, { text: el.dataset.qr, width: size, height: size, colorDark: '#0f172a', colorLight: '#ffffff', correctLevel: window.QRCode.CorrectLevel.H });
        el.removeAttribute('title');
    });

    return true;
}

function downloadQr(button) {
    const canvas = $('.m-stiker canvas', button.closest('dialog, .m-hero'));
    if (!canvas) return toast('QR belum bisa diunduh', 'Periksa koneksi internet, lalu muat ulang halaman.');

    const link = document.createElement('a');
    link.href = canvas.toDataURL('image/png');
    link.download = `QR-${button.dataset.unduhQr.replace(/[^\w-]/g, '_')}.png`;
    link.click();
}

function initQr() {
    document.addEventListener('click', (event) => {
        const show = event.target.closest('[data-lihat-qr]');
        const download = event.target.closest('[data-unduh-qr]');

        if (show) {
            const content = document.getElementById(show.dataset.lihatQr).content;
            drawQr(openPanel('QR mesin', $('.m-prev', content).outerHTML, $('footer', content).innerHTML));
        } else if (download) {
            downloadQr(download);
        } else if (event.target.closest('[data-cetak]')) {
            window.print();
        }
    });

    // qrcodejs dimuat dengan defer, jadi baru pasti tersedia saat DOM siap.
    document.addEventListener('DOMContentLoaded', () => {
        const ready = drawQr();
        if (ready && $('[data-cetak-otomatis]')) window.addEventListener('load', () => setTimeout(() => window.print(), 350));
    });
}

/* ---------- Tambah mesin: stiker mengikuti isian ---------- */
function initPreview() {
    const sticker = $('[data-pratinjau]');
    if (!sticker) return;

    const { kode_mesin: code, nama_mesin: name, id_line_produksi: line } = $('form[data-periksa="mesin"]').elements;
    const update = () => {
        const option = line.value ? line.selectedOptions[0] : null;
        $('b', sticker).textContent = code.value.trim() || 'Kode mesin';
        $('span', sticker).textContent = name.value.trim() || 'Nama mesin';
        $('small', sticker).textContent = option ? `${option.text}, ${option.parentElement.label}` : 'Line, gedung';
    };

    code.form.addEventListener('input', update);
    update();
}

/* ---------- Halaman Scan QR ---------- */
function initScan() {
    const box = $('[data-pindai]');
    if (!box) return;

    const status = $('[role="status"]', box);
    const button = $('button', box);
    const label = $('span', button);
    let camera = null;
    let busy = false;

    const say = (message, failed = false) => {
        status.textContent = message;
        status.classList.toggle('salah', failed);
    };
    const stop = async () => {
        const active = camera;
        camera = null;
        label.textContent = 'Nyalakan kamera';
        await active?.stop();
    };

    const found = async (text) => {
        if (busy) return;
        const token = readToken(text);
        if (!token) return say('QR ini bukan milik mesin LaporIN. Arahkan ke QR yang menempel di mesin.', true);

        busy = true;
        say('Membuka mesin.');
        await stop();
        location.assign(box.dataset.pindai.replace('__TOKEN__', encodeURIComponent(token)));
    };

    button.addEventListener('click', async () => {
        if (camera) {
            await stop();

            return say('Kamera belum aktif.');
        }

        button.disabled = true;
        busy = false;
        say('Meminta izin kamera.');
        const result = await startCamera('pembaca-qr', found, 'ketik kode mesin di bawah');
        button.disabled = false;

        if (!result.stop) return say(result.message, true);
        camera = result;
        label.textContent = 'Matikan kamera';
        say('Arahkan kamera ke QR yang menempel di mesin.');
    });

    window.addEventListener('pagehide', stop);
    // Kembali lewat tombol peramban memulihkan halaman apa adanya.
    window.addEventListener('pageshow', (event) => { if (event.persisted) say('Kamera belum aktif.'); });
}

export function initMesin() {
    initQr();
    initPreview();
    initScan();
}
