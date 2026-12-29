/* Gerak halaman depan: tema dan bahasa, tahap laporan, dan Tanya Lapo. */
import { ambil, simpan } from './simpanan';

const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const akar = document.documentElement;
const tenang = matchMedia('(prefers-reduced-motion: reduce)').matches;
// Dua inti prosesor atau memori 2 GB ke bawah dianggap perangkat lemah.
if ((navigator.deviceMemory ?? 8) <= 2 || (navigator.hardwareConcurrency ?? 8) <= 2) akar.classList.add('hemat');
const mouse = matchMedia('(hover: hover) and (pointer: fine)').matches;

/* ---------- Tema dan bahasa: pilihannya sama dengan panel Tampilan di aplikasi ---------- */
const gelap = () => akar.dataset.tema === 'gelap';
const tandaiTema = () => {
    $$('[data-tema-ke]').forEach((b) => b.setAttribute('aria-pressed', b.dataset.temaKe === akar.dataset.tema));
    $$('[data-tema-ganti]').forEach((b) => { b.setAttribute('aria-pressed', gelap()); b.title = gelap() ? 'Ganti ke mode terang' : 'Ganti ke mode gelap'; });
};
const gantiTema = (ke) => {
    if (ke === akar.dataset.tema) return;
    const jalan = () => { akar.dataset.tema = ke; simpan('tema', ke); tandaiTema(); window.pasangGambar?.(); };
    if (document.startViewTransition && !tenang) document.startViewTransition(jalan); else jalan();
};
tandaiTema();
$$('[data-tema-ganti]').forEach((b) => b.addEventListener('click', () => gantiTema(gelap() ? 'terang' : 'gelap')));
$$('[data-tema-ke]').forEach((b) => b.addEventListener('click', () => gantiTema(b.dataset.temaKe)));
const bahasa = ambil('bahasa', 'id'), inggris = bahasa === 'en';
$$('[data-bahasa]').forEach((b) => {
    b.setAttribute('aria-pressed', b.dataset.bahasa === bahasa);
    b.addEventListener('click', () => { if (b.dataset.bahasa === bahasa) return; simpan('bahasa', b.dataset.bahasa); location.reload(); });
});
// Penulisan jam dan angka ikut bahasanya: 08.12 menjadi 08:12, 4,3 menjadi 4.3.
if (inggris) {
    const jam = (t) => t.replace(/^(\s*\d\d)\.(\d\d\s*)$/, '$1:$2');
    $$('.d-teks time, [data-kartu] time').forEach((e) => { const n = e.firstChild; n.data = jam(n.data); });
    $$('[data-jam]').forEach((e) => { e.dataset.jam = jam(e.dataset.jam); });
    $$('.d-jam .titik').forEach((e) => { e.textContent = ':'; });
    $$('.h-angka dd').forEach((e) => { e.textContent = e.textContent.replace(/[.,]/g, (x) => (x === '.' ? ',' : '.')); });
}

/* ---------- Angka hasil berhitung naik sekali saat terlihat ---------- */
if (!tenang) {
    const lihat = new IntersectionObserver((ada) => ada.forEach(({ target: b, isIntersecting: ya }) => {
        if (!ya) return;
        lihat.unobserve(b);
        const akhir = b.textContent, m = akhir.match(/^(\d+)([.,]\d)?(%?)$/);
        if (!m) return;
        const n = parseFloat(m[1] + (m[2] ?? '').replace(',', '.')), pisah = m[2]?.[0], t0 = performance.now();
        const naik = (t) => { const p = Math.min(1, Math.max(0, (t - t0) / 1100)), x = n * (1 - (1 - p) ** 3); b.textContent = p === 1 ? akhir : (pisah ? x.toFixed(1).replace('.', pisah) : Math.round(x)) + m[3]; if (p < 1) requestAnimationFrame(naik); };
        requestAnimationFrame(naik);
    }), { threshold: 0.6 });
    $$('.h-angka dt + dd').forEach((b) => lihat.observe(b));
}

/* ---------- Yang di luar layar tidak bergerak ---------- */
const tampak = new Set(), kabari = new Map();
const mata = new IntersectionObserver((ada) => ada.forEach(({ target, isIntersecting: ya }) => {
    target.classList.toggle('diam', !ya); tampak[ya ? 'add' : 'delete'](target); kabari.get(target)?.(ya);
}), { rootMargin: '60px' });
$$('[data-adegan]').forEach((a) => { a.classList.add('diam'); mata.observe(a); });
/** Satu putaran gambar per adegan; tidur saat tidak terlihat atau saat `langkah` mengembalikan false. */
const putaran = (adegan, langkah) => {
    let jalan = false, lalu = 0;
    const putar = (t) => { const d = Math.min(50, t - lalu); lalu = t; jalan = tampak.has(adegan) && langkah(d) !== false; if (jalan) requestAnimationFrame(putar); };
    const bangun = () => { if (!jalan) { jalan = true; lalu = performance.now(); requestAnimationFrame(putar); } };
    return bangun;
};

/* ---------- Lapo: menoleh ke kursor, melompat saat diketuk ---------- */
const robot = $$('.q-lapo .rb3');
if (!tenang) {
    robot.forEach((r) => {
        r.addEventListener('click', () => r.classList.add('lompat'));
        r.addEventListener('animationend', (e) => e.animationName === 'er-lompat' && r.classList.remove('lompat'));
        if (!mouse) return;
        const adegan = r.closest('[data-adegan]'), badan = r.firstElementChild;
        let x = 0, y = 0, tx = 0, ty = 0;
        const bangun = putaran(adegan, () => {
            x += (tx - x) * 0.09; y += (ty - y) * 0.09;
            badan.style.transform = `rotateX(${y.toFixed(2)}deg) rotateY(${x.toFixed(2)}deg)`;
            return Math.abs(tx - x) + Math.abs(ty - y) > 0.05;
        });
        addEventListener('pointermove', (e) => { if (!tampak.has(adegan)) return; tx = (e.clientX / innerWidth - 0.5) * 30; ty = (0.5 - e.clientY / innerHeight) * 14; bangun(); }, { passive: true });
    });
}

/* ---------- Tahap laporan: maju dan mundur mengikuti guliran ---------- */
if ($('.d-lintas')) {
    const bagian = $('#alur'), lintas = $('.d-lintas'), layar = $('.d-layar'), wadah = $('.d-dua'), langkah = $$('.d-langkah button'), isi = $$('.d-langkah i'), jam = $$('.d-jam span');
    const menit = langkah.map((b) => { const [j, m] = b.dataset.jam.split(/[.:]/); return j * 60 + Number(m); });
    const jepit = (n) => Math.min(1, Math.max(0, n)), landai = (n) => n * n * (3 - 2 * n);
    let akhir = -1, kini = -1, jalankan = false, lebar = 0;
    const tandai = (no) => { kini = no; wadah.dataset.tahap = no; langkah.forEach((b, i) => { if (i === no) b.setAttribute('aria-current', 'step'); else b.removeAttribute('aria-current'); }); };
    const pasang = () => {
        if (!jalankan) return;
        const jalan = lintas.offsetHeight - layar.offsetHeight, r = jepit(-lintas.getBoundingClientRect().top / jalan) * langkah.length;
        if (r === akhir) return;
        akhir = r;
        // Tiap tahap diam dulu supaya sempat dibaca, baru berganti di sekitar batas langkahnya.
        let q = 0;
        for (let k = 1; k < langkah.length; k++) q += landai(jepit((r - k + 0.3) / 0.6));
        isi.forEach((e, i) => e.style.setProperty('--x', jepit(r - i)));
        const no = Math.round(q);
        if (no !== kini) {
            tandai(no);
        }
        const dari = Math.min(menit.length - 2, Math.floor(q)), m = Math.round(menit[dari] + (menit[dari + 1] - menit[dari]) * (q - dari));
        [...`${String(Math.floor(m / 60)).padStart(2, '0')}${inggris ? ':' : '.'}${String(m % 60).padStart(2, '0')}`].forEach((h, i) => {
            if (jam[i].textContent === h) return;
            jam[i].textContent = h;
            // Angka satuan berganti terlalu cepat untuk digulirkan.
            if (i < 4) jam[i].animate([{ lineHeight: 3, opacity: 0.2 }, { lineHeight: 1, opacity: 1 }], { duration: 420, easing: 'cubic-bezier(.3, 1.45, .5, 1)' });
        });
    };
    const atur = () => {
        // Di HP tingginya berubah saat keyboard atau bilah alamat muncul; yang dihitung hanya perubahan lebar.
        if (!mouse && innerWidth === lebar) return;
        lebar = innerWidth;
        const alat = document.createElement('div'); alat.style.cssText = 'position:fixed;visibility:hidden;height:100svh'; document.body.append(alat);
        const tinggi = alat.offsetHeight || innerHeight; alat.remove();
        jalankan = !tenang && tinggi >= 520;
        bagian.classList.toggle('jalan', jalankan); bagian.classList.toggle('pendek', tinggi < 620); bagian.style.setProperty('--t', `${tinggi}px`);
        akhir = kini = -1;
        if (jalankan) pasang(); else tandai(0);
    };
    atur();
    addEventListener('scroll', () => { if (tampak.has(wadah)) pasang(); }, { passive: true });
    kabari.set(wadah, pasang);
    addEventListener('resize', atur);
    langkah.forEach((b, i) => b.addEventListener('click', () => (jalankan ? window.gulirKe(scrollY + lintas.getBoundingClientRect().top + ((lintas.offsetHeight - layar.offsetHeight) * (i + 0.5)) / langkah.length) : (tandai(i), isi.forEach((e, n) => e.style.setProperty('--x', n <= i ? 1 : 0))))));
}

/* ---------- Ringkasan dipecah per kata, setelah diterjemahkan ---------- */
if ($('.s-ikrar')) {
    const p = $('.s-ikrar p'), kata = p.textContent.trim().split(/\s+/);
    p.setAttribute('data-asli', ''); p.classList.add('kata');
    p.replaceChildren(...kata.flatMap((k, i) => { const s = document.createElement('span'); s.style.setProperty('--i', i); s.textContent = k; return i ? [' ', s] : [s]; }));
}

/* ---------- Menu menandai bagian yang sedang dibaca ---------- */
{
    const nav = $('.s-nav nav'), tautan = $$('a', nav);
    const tandai = (id) => {
        const a = tautan.find((t) => t.hash === `#${id}`);
        tautan.forEach((t) => { if (t === a) t.setAttribute('aria-current', 'true'); else t.removeAttribute('aria-current'); });
        nav.style.setProperty('--no', a ? 1 : 0);
        if (a) { nav.style.setProperty('--nx', `${a.offsetLeft}px`); nav.style.setProperty('--nl', `${a.offsetWidth}px`); }
    };
    const baca = new IntersectionObserver((ada) => ada.forEach((a) => a.isIntersecting && tandai(a.target.id)), { rootMargin: '-45% 0px -54% 0px' });
    $$('main > section').forEach((s) => baca.observe(s));
}

/* ---------- Hak akses: role berganti mengikuti guliran sampai pengunjung memilih sendiri ---------- */
{
    const wadah = $('.a-akses'), tombol = $$('.a-peran button'), izin = $$('.a-izin li');
    let kini = 0, sendiri = false;
    const pilih = (i) => {
        if (i === kini) return;
        kini = i;
        tombol.forEach((b, n) => b.setAttribute('aria-pressed', n === i));
        izin.forEach((l) => l.classList.toggle('bisa', l.dataset.siapa.split(' ').includes(tombol[i].dataset.peran)));
        const baris = tombol[i].parentElement; // Di HP barisnya ikut bergeser ke role yang aktif.
        if (baris.scrollWidth > baris.clientWidth) baris.scrollTo({ left: tombol[i].offsetLeft - baris.offsetLeft - 16, behavior: tenang ? 'auto' : 'smooth' });
    };
    tombol.forEach((b, i) => b.addEventListener('click', () => { sendiri = true; pilih(i); }));
    if (!tenang) {
        let terlihat = false;
        new IntersectionObserver(([a]) => { terlihat = a.isIntersecting; }).observe(wadah);
        addEventListener('scroll', () => {
            if (!terlihat || sendiri) return;
            const k = wadah.getBoundingClientRect(), p = (innerHeight * 0.72 - k.top) / (innerHeight * 0.72 + k.height * 0.25);
            pilih(Math.min(tombol.length - 1, Math.max(0, Math.floor(p * tombol.length))));
        }, { passive: true });
    }
}

/* ---------- Tanya Lapo ---------- */
{
    const kotak = $('.q-obrolan');
    let antre = null;
    const tambah = (kelas, isi) => { const p = document.createElement('p'); p.className = kelas; if (isi) p.textContent = isi; kotak.append(p); kotak.scrollTo({ top: kotak.scrollHeight, behavior: tenang ? 'auto' : 'smooth' }); return p; };
    $$('.q-pilih button').forEach((b) => b.addEventListener('click', () => {
        antre?.(); // Jawaban sebelumnya diselesaikan dulu.
        b.classList.add('sudah'); tambah('q-tanya', b.textContent);
        const ketik = tambah('q-jawab q-ketik'); ketik.innerHTML = '<i></i><i></i><i></i>'; ketik.setAttribute('aria-hidden', 'true');
        const jawab = () => { clearTimeout(waktu); antre = null; ketik.remove(); tambah('q-jawab', b.dataset.jawab);  };
        const waktu = setTimeout(jawab, tenang ? 0 : 750);
        antre = jawab;
    }));
}

/* ---------- Denah pembuka: laporan CNC Milling 3 berjalan sendiri sampai pengunjung memilih mesin ---------- */
if ($('[data-denah]')) {
    const atas = $('[data-denah]'), kartu = $('[data-kartu]'), pin = $$('.k-pin', atas), tahap = [...$('template', atas).content.children].map((e) => e.dataset);
    const nama = $('h2', kartu), jam = $('time', kartu), status = $('b', kartu), isi = $('p', kartu);
    let kini = 0, waktu, cerita = true;
    const tulis = (...teks) => {
        [nama, jam, status, isi].forEach((e, i) => { e.textContent = teks[i]; });
        if (!tenang) [status, isi].forEach((e) => e.animate([{ opacity: 0, transform: 'translateY(6px)' }, { opacity: 1, transform: 'none' }], { duration: 380, easing: 'cubic-bezier(.22, 1, .36, 1)' }));
    };
    const ke = (n) => { kini = n; atas.dataset.tahap = n; const t = tahap[n]; kartu.style.removeProperty('--w'); tulis(kartu.dataset.nama, inggris ? t.jam.replace('.', ':') : t.jam, t.status, t.isi); };
    const lanjut = () => { clearTimeout(waktu); if (!tenang && cerita && tampak.has(atas)) waktu = setTimeout(() => { ke((kini + 1) % tahap.length); lanjut(); }, kini === 3 ? 5200 : 3600); };
    kabari.set(atas, lanjut);
    pin.forEach((b, i) => b.addEventListener('click', () => {
        pin.forEach((p) => p.setAttribute('aria-pressed', p === b));
        if (!i) ke(cerita ? (kini + 1) % tahap.length : kini);
        else { kartu.style.setProperty('--w', b.classList.contains('baik') ? 'var(--w-baik)' : 'var(--w-ringan)'); tulis(b.getAttribute('aria-label'), '', b.dataset.kondisi, b.dataset.isi); }
        cerita = !i; lanjut();
    }));
}

/* ---------- Ilustrasi kecil dipasang satu per satu saat kartunya terlihat, sekali saja ---------- */
if (!tenang) {
    const datang = new IntersectionObserver((ada) => ada.forEach(({ target: k, isIntersecting: ya }) => { if (ya) { datang.unobserve(k); k.classList.replace('nanti', 'tiba'); } }), { threshold: 0.35 });
    $$('[data-pasang] > li').forEach((k) => { k.classList.add('nanti'); datang.observe(k); });
}
