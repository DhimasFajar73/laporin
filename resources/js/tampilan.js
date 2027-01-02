/* ============================================================ */
/* PANEL TAMPILAN: tema, ukuran teks, latar, animasi, bahasa.   */
/* Pilihan disimpan di perangkat ini. Gaya di css/tampilan.css. */
/* ============================================================ */
import { ambil, simpan } from './simpanan';

const akar = document.documentElement;
const BAWAAN = { tema: 'terang', teks: 'normal', latar: 'gradasi', gerak: 'nyala', bahasa: 'id' };
const nilai = (kunci) => ambil(kunci, BAWAAN[kunci]);
const sistem = matchMedia('(prefers-color-scheme: dark)');
const ikon = (d) =>
    `<svg class="ph" viewBox="0 0 256 256" fill="none" stroke="currentColor" stroke-width="16" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${d}"/></svg>`;
let panel = null;

/** Sama dengan skrip di views/partials/tampilan, yang memasangnya sebelum halaman digambar. */
function pasang() {
    akar.dataset.tema = nilai('tema') === 'gelap' || (nilai('tema') === 'sistem' && sistem.matches) ? 'gelap' : 'terang';
    akar.dataset.teks = nilai('teks');
    akar.dataset.latar = nilai('latar');
}

const grup = (judul, kunci, pilihan, kini, ket = '') =>
    `<fieldset><legend>${judul}</legend><div class="tp-pilih">${pilihan.map(([n, l]) => `<button type="button" data-k="${kunci}" data-n="${n}" aria-pressed="${n === kini}">${l}</button>`).join('')}</div>${ket ? `<p>${ket}</p>` : ''}</fieldset>`;
const mini = (t) => `<i class="tp-mini ${t}"><u></u><s></s><s></s></i>`;

function gambar() {
    panel.innerHTML = `<header><h2>Tampilan</h2><button type="button" data-tutup aria-label="Tutup">${ikon('M200 56 56 200M200 200 56 56')}</button></header><div class="tp-isi" data-lenis-prevent>
      ${grup(
          'Tema',
          'tema',
          [
              ['terang', mini('t') + 'Terang'],
              ['gelap', mini('g') + 'Gelap'],
              ['sistem', mini('t g2') + 'Ikuti perangkat'],
          ],
          nilai('tema'),
      ).replace('tp-pilih', 'tp-pilih tp-tema')}
      ${grup(
          'Ukuran teks',
          'teks',
          [
              ['normal', 'Normal'],
              ['besar', '<span style="font-size:16px">Besar</span>'],
              ['jumbo', '<span style="font-size:18px">Terbesar</span>'],
          ],
          nilai('teks'),
      )}
      ${grup(
          'Latar halaman',
          'latar',
          [
              ['gradasi', 'Gradasi'],
              ['arsir', 'Arsir'],
              ['polos', 'Polos'],
          ],
          nilai('latar'),
      )}
      ${grup(
          'Animasi',
          'gerak',
          [
              ['nyala', 'Nyala'],
              ['kurang', 'Kurangi'],
          ],
          nilai('gerak'),
          'Kurangi kalau perangkat terasa berat atau mata cepat lelah.',
      )}
      ${grup(
          'Bahasa',
          'bahasa',
          [
              ['id', 'Indonesia'],
              ['en', 'English'],
          ],
          nilai('bahasa'),
          'Nama, catatan, dan pesan yang diketik orang tidak ikut diterjemahkan.',
      )}
      <button type="button" class="tp-baris" data-jam><span><b>Jam dunia</b>Tampilkan jam kota lain di sebelah WIB</span>${ikon('M96 48l80 80-80 80')}</button></div>
      <footer><button type="button" data-awal>Kembalikan ke awal</button></footer>`;
}

function ganti(ubah, fokus) {
    const jalan = () => {
        ubah();
        pasang();
        const gulir = panel.querySelector('.tp-isi')?.scrollTop ?? 0;
        gambar();
        panel.querySelector('.tp-isi').scrollTop = gulir;
        if (fokus) panel.querySelector(fokus).focus({ preventScroll: true });
    };
    if (document.startViewTransition && !matchMedia('(prefers-reduced-motion: reduce)').matches) document.startViewTransition(jalan);
    else jalan();
}

// Bahasa dan animasi dipasang saat halaman dimuat. Panelnya sudah terbuka lagi, di gulir dan tombol yang sama,
// sebelum halaman baru digambar (lihat views/partials/tampilan), jadi tidak naik dua kali.
function muatUlang(fokus) {
    try {
        sessionStorage.setItem('tampilan-buka', JSON.stringify({ fokus, gulir: panel.querySelector('.tp-isi').scrollTop }));
    } catch {
        /* Panel cukup dibuka lagi sendiri. */
    }
    location.reload();
}

function pilih(event) {
    const tombol = event.target.closest('button');
    if (!tombol) return;
    const { k, n } = tombol.dataset;
    if ('tutup' in tombol.dataset) return panel.hidePopover();
    if ('jam' in tombol.dataset) {
        panel.hidePopover();
        return document.querySelector('button.app-clock')?.click();
    }
    if ('awal' in tombol.dataset) {
        Object.keys(BAWAAN).forEach((kunci) => simpan(kunci, null));
        return muatUlang('[data-awal]');
    }
    if (!k || nilai(k) === n) return;
    if (k === 'bahasa' || k === 'gerak') {
        simpan(k, n);
        return muatUlang(`[data-k="${k}"][data-n="${n}"]`);
    }
    ganti(() => simpan(k, n), `[data-k="${k}"][data-n="${n}"]`);
}

/** Pilihan Tabel atau Kartu di atas daftar. Tombolnya digambar ulang setiap daftar disaring. */
function initLihat() {
    const tandai = () => document.querySelectorAll('.l-lihat button').forEach((b) => b.setAttribute('aria-pressed', b.dataset.lihat === akar.dataset.lihat));
    document.addEventListener('click', ({ target }) => {
        const baru = target.closest('.l-lihat button')?.dataset.lihat;
        if (!baru || baru === akar.dataset.lihat) return;
        const jalan = () => {
            akar.dataset.lihat = baru;
            simpan('lihat', baru);
            tandai();
        };
        if (document.startViewTransition && !matchMedia('(prefers-reduced-motion: reduce)').matches) document.startViewTransition(jalan);
        else jalan();
    });
    document.addEventListener('live-search:updated', tandai);
    tandai();
}

export function initTampilan() {
    initLihat();
    sistem.addEventListener('change', () => (panel ? ganti(() => {}) : pasang()));
    // Pilihan yang diubah di tab lain ikut berlaku di sini.
    window.addEventListener('storage', ({ key }) => {
        if (key === 'laporin:tema' || key === 'laporin:teks' || key === 'laporin:latar') pasang();
    });
    panel = document.getElementById('tampilan');
    if (!panel) return;
    if (!('popover' in HTMLElement.prototype)) {
        document.querySelectorAll('.tp-tab, .tp-menu, #tampilan').forEach((el) => el.remove());
        panel = null;
        return;
    }
    panel.addEventListener('beforetoggle', (event) => {
        // Selama panel terbuka, navbar tidak ikut transisi sendiri: ia akan tampil menembus panel.
        akar.classList.toggle('tp-buka', event.newState === 'open');
        if (event.newState === 'open') gambar();
        else akar.classList.remove('tp-langsung');
    });
    panel.addEventListener('click', pilih);
    document.querySelector('.tp-menu')?.addEventListener('click', () => {
        // Di HP, sb-toggle adalah tombol tutup menu.
        if (akar.classList.contains('sb-open')) document.getElementById('sb-toggle').click();
        setTimeout(() => panel.showPopover(), 60);
    });
    try {
        const buka = sessionStorage.getItem('tampilan-buka');
        if (buka) {
            sessionStorage.removeItem('tampilan-buka');
            panel.showPopover();
            const { fokus, gulir } = JSON.parse(buka);
            panel.querySelector('.tp-isi').scrollTop = gulir;
            panel.querySelector(fokus)?.focus({ preventScroll: true });
        }
    } catch {
        /* Tanpa penyimpanan, panel tetap bisa dibuka lewat tombolnya. */
    }
}
