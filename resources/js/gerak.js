/* ============================================================ */
/* GERAK: kartu, baris, batang, dan angka yang muncul, tab yang */
/* bergeser, serta scroll halus. Gaya dan kecepatannya ada di   */
/* css/gerak.css.                                               */
/* ============================================================ */
import Lenis from 'lenis';

const root = document.documentElement;
const kurang = window.matchMedia('(prefers-reduced-motion: reduce)');
const kali = () => Number(getComputedStyle(root).getPropertyValue('--k')) || 1;
// Pengali yang lebih ringan, sama dengan --kj.
const kaliJeda = () => 0.5 + 0.5 * kali();
const HALUS = 'cubic-bezier(.22, .8, .24, 1)';

/** Jalankan setelah animasi keluar panel atau dialog selesai. */
export function setelahKeluar(selesai) {
    if (kurang.matches) selesai();
    else setTimeout(selesai, 240 * kali());
}

export function lepasToast(el) {
    if (kurang.matches) return el.remove();
    el.classList.add('g-pergi');
    setTimeout(() => el.remove(), 200 * kali());
}

/* ---------- Muncul saat dibuka dan saat digulir ---------- */
const BARIS = '.l-table tbody tr, .a-hari li, .g-ged li, .j-baris, .l-tl li, .u-jejak li, .d-rows li, .r-daftar li';
const BATANG = '.d-bars li i, .d-share div i, .j-pita i, .j-siklus';
// Kotak ini tampil sebagai satu kesatuan walau tidak berlatar.
const UTUH = 'table, svg, p, .l-search, .l-head, .d-head, .l-hero, .u-pw, .l-tabs, .l-field, dl, h2, header, nav, .l-filter, .g-atas, .l-bar, .j-atas, .l-foot, a, button';

const sekali = (el, kelas) => {
    el.classList.add(kelas);
    const lepas = (event) => {
        if (event.target !== el) return;
        el.classList.remove(kelas);
        el.removeEventListener('animationend', lepas);
    };
    el.addEventListener('animationend', lepas);
};

/** Pembungkus tanpa latar dibuka terus sampai ketemu kartu yang sebenarnya. */
function blok(el, hasil = [], dalam = 0) {
    [...el.children].forEach((anak) => {
        const gaya = getComputedStyle(anak);
        const semu = gaya.display === 'contents';
        if (!semu && (gaya.display === 'none' || gaya.position === 'fixed' || !anak.getClientRects().length)) return;

        const polos = gaya.backgroundColor === 'rgba(0, 0, 0, 0)' && gaya.backgroundImage === 'none' && gaya.boxShadow === 'none';
        if (dalam < 5 && anak.children.length && (semu || polos) && !anak.matches(UTUH)) blok(anak, hasil, dalam + 1);
        else hasil.push(anak);
    });

    return hasil;
}

function hitungNaik(kartu) {
    kartu.querySelectorAll('strong, .d-donut b').forEach((el) => {
        const akhir = el.textContent.trim();
        const jumlah = Number(akhir.replaceAll('.', ''));
        if (el.children.length || !/^\d{1,3}(\.\d{3})*$/.test(akhir) || jumlah < 2) return;

        const lama = 700 * kaliJeda();
        const mulai = performance.now();
        let tampil = akhir;
        const langkah = (kini) => {
            // Berhenti bila isinya sudah diperbarui dari tempat lain.
            if (!el.isConnected || el.textContent !== tampil) return;
            const maju = Math.min(1, Math.max(0, (kini - mulai) / lama));
            tampil = maju === 1 ? akhir : Math.round(jumlah * (1 - (1 - maju) ** 4)).toLocaleString('id-ID');
            el.textContent = tampil;
            if (maju < 1) requestAnimationFrame(langkah);
        };
        langkah(mulai);
    });
}

function mainkan(el, urutan) {
    el.classList.remove('g-tunggu');
    el.style.setProperty('--i', urutan);
    sekali(el, 'g-naik');

    [...el.querySelectorAll(BARIS)].filter((baris) => baris.getBoundingClientRect().top < innerHeight + 40).slice(0, 14).forEach((baris, i) => {
        baris.style.setProperty('--i', urutan * 1.5 + i + 2);
        sekali(baris, 'g-baris');
    });
    [...el.querySelectorAll(BATANG)].slice(0, 24).forEach((batang, i) => {
        batang.style.setProperty('--i', i);
        sekali(batang, 'g-bar');
    });
    if (el.matches('.d-stat, .d-card')) hitungNaik(el);
}

function masuk(halaman) {
    let antre = 0;
    let jeda = null;
    const pengamat = new IntersectionObserver((entri) => {
        entri.filter((satu) => satu.isIntersecting)
            .sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top || a.boundingClientRect.left - b.boundingClientRect.left)
            .forEach(({ target }) => {
                pengamat.unobserve(target);
                mainkan(target, Math.min(antre++, 7));
            });
        clearTimeout(jeda);
        jeda = setTimeout(() => { antre = 0; }, 60);
    }, { rootMargin: '0px 0px -5% 0px' });

    blok(halaman).filter((el) => el.getBoundingClientRect().bottom > 0).forEach((el) => {
        el.classList.add('g-tunggu');
        pengamat.observe(el);
    });

    // Bagian paling bawah halaman tidak boleh tertahan oleh batas 5%.
    window.addEventListener('scroll', () => {
        if (innerHeight + scrollY < root.scrollHeight - 60) return;
        halaman.querySelectorAll('.g-tunggu').forEach((el, i) => {
            pengamat.unobserve(el);
            mainkan(el, Math.min(i, 5));
        });
    }, { passive: true });
}

/* ---------- Isi daftar berganti: tab, filter, pencarian ---------- */
function initDaftar() {
    const tabAktif = () => document.querySelector('.l-daftar .l-tabs a[aria-current]');
    let lama = null;

    // Posisi tab dicatat sebelum live-search mengganti isinya.
    ['click', 'change'].forEach((jenis) => document.addEventListener(jenis, () => {
        const tab = tabAktif();
        lama = tab && { nilai: tab.dataset.nilai, kiri: tab.offsetLeft, lebar: tab.offsetWidth };
    }, true));

    document.addEventListener('live-search:updated', ({ target }) => {
        if (kurang.matches) return;

        target.querySelectorAll('.l-table tbody, .l-cards, .a-hari, .g-kisi, .l-empty, .l-foot').forEach((el) => sekali(el, 'g-segar'));

        const tab = tabAktif();
        if (!tab || !lama || tab.dataset.nilai === lama.nilai || !tab.offsetWidth || !lama.lebar) return;
        const atur = { duration: 300 * kaliJeda(), easing: HALUS };
        tab.animate([{ transform: `translateX(${lama.kiri - tab.offsetLeft}px) scaleX(${lama.lebar / tab.offsetWidth})` }, { transform: 'none' }], { ...atur, pseudoElement: '::before' });
        tab.animate([{ color: '#475569' }, { color: '#fff' }], atur);
        lama = null;
    });

    document.addEventListener('change', ({ target }) => {
        if (!kurang.matches && target.matches('.l-chips input, .r-pil input')) sekali(target.nextElementSibling, 'g-denyut');
    });
}

/* ---------- Scroll halus ---------- */
const bergulirSendiri = (el) => el !== document.body && el !== root && el.scrollHeight > el.clientHeight + 1
    && /auto|scroll/.test(getComputedStyle(el).overflowY);

function initScroll() {
    if (window.lenis || kurang.matches) return;

    // Panel, dialog, dan kotak yang punya scroll sendiri tetap memakai scroll bawaan.
    window.lenis = new Lenis({
        duration: 1.15,
        smoothWheel: true,
        prevent: (el) => bergulirSendiri(el) || Boolean(document.querySelector('dialog[open]')),
    });

    // Putarannya tidur saat halaman diam. Bila terus berjalan, setiap frame dihitung ulang walau tidak ada yang bergerak.
    const gulirKe = window.lenis.scrollTo.bind(window.lenis);
    let bangun = false;
    const putar = (waktu) => {
        window.lenis.raf(waktu);
        bangun = window.lenis.isScrolling === 'smooth';
        if (bangun) requestAnimationFrame(putar);
    };
    // Roda mouse juga lewat scrollTo, jadi di sinilah satu-satunya tempat membangunkannya.
    window.lenis.scrollTo = (...isi) => {
        gulirKe(...isi);
        if (bangun) return;
        bangun = true;
        window.lenis.time = 0;
        requestAnimationFrame(putar);
    };
}

export function initGerak() {
    // Landing memakai partials/motion.blade.php sendiri.
    if (!document.querySelector('.app-shell')) return;

    const halaman = document.querySelector('.app-main :is(.lap, .dash)');
    if (halaman && !kurang.matches) masuk(halaman);
    root.classList.remove('gerak-siap');
    initDaftar();
    initScroll();
}
