/* ============================================================ */
/* HASIL PRODUKSI: tab tingkat reject, operator per mesin, dan   */
/* garis reject rate. Gayanya di css/produksi.css.              */
/* ============================================================ */
import { geser } from './gerak';
import { $, $$, esc } from './laporan';

/** Kartu mesin yang tampil sebelum "Tampilkan semua" ditekan. */
const BATAS = 8;
const TANGGA = [1, 2, 3, 4, 5, 6, 8, 10, 15, 20, 30, 50, 100];
const angka = (nilai) => nilai.toLocaleString('id-ID', { maximumFractionDigits: 2 });

function initMesin(halaman) {
    const kartu = $$('.kc-mesin', halaman);
    const tab = $$('.kc-tab button', halaman);
    const lagi = $('.kc-lagi', halaman);
    let tingkat = '';
    let semua = false;

    const susun = () => {
        const cocok = kartu.filter((satu) => !tingkat || satu.dataset.tingkat === tingkat);
        const tampil = new Set(semua ? cocok : cocok.slice(0, BATAS));
        kartu.forEach((satu) => { satu.hidden = !tampil.has(satu); });
        lagi.hidden = cocok.length <= BATAS;
        lagi.textContent = semua ? 'Tampilkan lebih sedikit' : `Tampilkan semua ${cocok.length} mesin`;
    };
    const tata = () => geser(() => kartu.filter((satu) => !satu.hidden).map((satu) => [satu, satu]), susun);

    tab.forEach((tombol) => tombol.addEventListener('click', () => {
        tingkat = tombol.dataset.tingkat;
        tab.forEach((satu) => satu.setAttribute('aria-pressed', satu === tombol));
        tata();
    }));
    lagi.addEventListener('click', () => {
        semua = !semua;
        tata();
    });
    susun();
}

function initOperator(halaman) {
    const daftar = $('.kc-daftar', halaman);
    const lepas = $('.kc-lepas', daftar);
    const saring = (id, nama = '') => {
        $$('[data-mesin]', daftar).forEach((baris) => { baris.hidden = Boolean(id) && baris.dataset.mesin !== id; });
        lepas.hidden = !id;
        lepas.textContent = id ? `${nama}, tampilkan semua` : '';
        daftar.focus({ preventScroll: true });
    };

    $$('.kc-buka', halaman).forEach((tombol) => tombol.addEventListener('click', () => {
        saring(tombol.dataset.mesin, tombol.dataset.nama);
        const diam = window.matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.dataset.gerak === 'kurang';
        daftar.scrollIntoView({ behavior: diam ? 'auto' : 'smooth', block: 'start' });
    }));
    lepas.addEventListener('click', () => saring(''));
}

function initGaris(wadah) {
    const titik = JSON.parse(wadah.dataset.titik);
    const akhir = titik.length - 1;
    const tertinggi = Math.max(...titik.map(({ v }) => v), 1);
    const atas = TANGGA.find((batas) => batas >= tertinggi * 1.1) ?? 100;
    const x = (i) => (akhir ? (i / akhir) * 100 : 50);
    const y = (nilai) => 100 - (nilai / atas) * 100;

    const jalur = titik.reduce((jejak, { v }, i) => {
        if (!i) return `M${x(0)} ${y(v)}`;
        const tengah = (x(i) - x(i - 1)) / 2;

        return `${jejak}C${x(i - 1) + tengah} ${y(titik[i - 1].v)} ${x(i) - tengah} ${y(v)} ${x(i)} ${y(v)}`;
    }, '');

    wadah.innerHTML = `
        <p class="kc-baca" aria-live="polite"><strong></strong><span></span></p>
        <div class="kc-bidang" tabindex="0" role="group" aria-label="Grafik reject rate, geser dengan tombol panah kiri dan kanan">
            ${[atas, atas / 2, 0].map((nilai) => `<span style="top:${y(nilai)}%">${angka(nilai)}%</span>`).join('')}
            <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                <defs><linearGradient id="kcg" x1="0" y1="0" x2="0" y2="1"><stop offset="0"/><stop offset="1"/></linearGradient></defs>
                ${akhir ? `<path class="luas" d="${jalur}L100 100L0 100Z"/><path class="jalur" d="${jalur}"/>` : ''}
            </svg><i></i>
        </div>
        <div class="kc-sumbu"><span>${esc(titik[0].l)}</span>${akhir ? `<span>${esc(titik[akhir].l)}</span>` : ''}</div>`;

    const bidang = $('.kc-bidang', wadah);
    const bulat = $('i', bidang);
    const batasi = (i) => Math.max(0, Math.min(akhir, i));
    let kini = -1;

    const tunjuk = (i) => {
        if (i === kini) return;
        kini = i;
        const { l, v, r, p } = titik[i];
        bulat.style.left = `${x(i)}%`;
        bulat.style.top = `${y(v)}%`;
        $('.kc-baca strong', wadah).textContent = `${angka(v)}%`;
        $('.kc-baca span', wadah).textContent = `${l}, ${angka(r)} reject dari ${angka(p)}`;
    };
    const cari = ({ clientX }) => {
        const { left, width } = bidang.getBoundingClientRect();
        tunjuk(batasi(Math.round(((clientX - left) / width) * akhir)));
    };

    bidang.addEventListener('pointermove', cari, { passive: true });
    bidang.addEventListener('pointerdown', cari, { passive: true });
    bidang.addEventListener('pointerleave', () => tunjuk(akhir));
    bidang.addEventListener('keydown', (event) => {
        const arah = { ArrowLeft: -1, ArrowRight: 1 }[event.key];
        if (!arah) return;
        event.preventDefault();
        tunjuk(batasi(kini + arah));
    });
    tunjuk(akhir);
}

export function initProduksi() {
    const halaman = $('.lap.kc');
    if (!halaman || !$('.kc-daftar', halaman)) return;

    initMesin(halaman);
    initOperator(halaman);
    const garis = $('.kc-garis', halaman);
    if (garis) initGaris(garis);
}
