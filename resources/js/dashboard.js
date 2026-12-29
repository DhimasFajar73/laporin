/* ============================================================ */
/* DASHBOARD: rentang tanggal, sisa waktu shift, dan pembaruan. */
/* Grafiknya ada di js/grafik.js.                               */
/* ============================================================ */
import { initGrafik } from './grafik';

// Format sama dengan App\Support\Formatter::durasi().
function initShiftCountdown() {
    const el = document.querySelector('[data-shift-end]');
    if (!el) return;

    const end = new Date(el.dataset.shiftEnd).getTime();
    const update = () => {
        const left = Math.ceil((end - Date.now()) / 60000);

        // Shift selesai: muat ulang supaya kartu mengajak check out.
        if (left <= 0) {
            window.location.reload();
            return;
        }

        el.textContent = left >= 60 ? `${Math.floor(left / 60)}j ${left % 60}m` : `${left}m`;
        setTimeout(update, 15000);
    };

    // Jam perangkat yang jauh meleset tidak boleh memicu muat ulang berulang.
    if (end > Date.now()) update();
}

/* Isi tiap kartu persis seperti dari server, sebelum grafiknya digambar. */
const KARTU = '.d-stats > *, .d-card';
const asli = new WeakMap();
let jeda = null;

async function segarkan() {
    const jawaban = await fetch(location.href, { headers: { Accept: 'text/html' } });
    if (!jawaban.ok || jawaban.redirected) return;

    const baru = new DOMParser().parseFromString(await jawaban.text(), 'text/html').querySelectorAll(`.dash :is(${KARTU})`);
    const lama = document.querySelectorAll(`.dash :is(${KARTU})`);
    // Susunan kartunya sendiri berubah, misalnya hak akses baru saja diganti.
    if (baru.length !== lama.length) {
        location.reload();
        return;
    }

    lama.forEach((kartu, i) => {
        const isi = baru[i].innerHTML;
        // Hitung mundur shift berjalan sendiri.
        if (asli.get(kartu) === isi || kartu.querySelector('[data-shift-end]')) return;
        asli.set(kartu, isi);

        // Kartu dengan isian tanggal: kepalanya dibiarkan supaya pilihan yang belum diterapkan tidak hilang.
        const kepala = kartu.querySelector('form') && kartu.querySelector('.d-head');
        if (kepala) {
            kepala.querySelector('p').textContent = baru[i].querySelector('.d-head p').textContent;
            while (kepala.nextSibling) kepala.nextSibling.remove();
            baru[i].querySelector('.d-head').remove();
            kartu.append(...baru[i].childNodes);
        } else {
            kartu.innerHTML = isi;
        }
        initGrafik(kartu);
    });
}

/** Dipanggil saat ada kabar laporan. Kabar beruntun cukup sekali memuat. */
export function segarkanDashboard() {
    if (!document.querySelector('.dash')) return;
    clearTimeout(jeda);
    jeda = setTimeout(() => segarkan().catch(() => {}), 400);
}

export function initDashboard() {
    const dashboard = document.querySelector('.dash');
    if (!dashboard) return;
    dashboard.querySelectorAll(KARTU).forEach((kartu) => asli.set(kartu, kartu.innerHTML));

    // Tanggal awal dan akhir saling membatasi.
    const [from, to] = ['start_date', 'end_date'].map((name) => dashboard.querySelector(`input[name="${name}"]`));
    if (from && to) {
        const limit = () => {
            from.max = to.value;
            to.min = from.value;
        };
        from.addEventListener('change', limit);
        to.addEventListener('change', limit);
        limit();
    }

    initShiftCountdown();
}
