/* Halaman depan: penghitung pengunjung, kartu fitur, gambar diperbesar, pilihan role, form kontak, dan masukan. */
import Lenis from 'lenis';
import './situs-gerak';

const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const tenang = matchMedia('(prefers-reduced-motion: reduce)').matches;
const token = $('meta[name=csrf-token]').content;
const kirim = (alamat, isi) => fetch(alamat, { method: 'POST', body: isi, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token } });

/* ---------- Gulir halus: hanya untuk mouse, dan hanya berputar selama bergulir ---------- */
let lenis = null;
if (!tenang && matchMedia('(hover: hover) and (pointer: fine)').matches) {
    lenis = new Lenis({ duration: 1.15 });
    // Sama dengan js/gerak.js: putarannya tidur saat halaman diam.
    const gulirKe = lenis.scrollTo.bind(lenis);
    let bangun = false;
    const putar = (t) => { lenis.raf(t); bangun = lenis.isScrolling === 'smooth'; if (bangun) requestAnimationFrame(putar); };
    lenis.scrollTo = (...isi) => { gulirKe(...isi); if (!bangun) { bangun = true; lenis.time = 0; requestAnimationFrame(putar); } };
}
window.gulirKe = (atas) => (lenis ? lenis.scrollTo(atas) : scrollTo({ top: atas, behavior: tenang ? 'auto' : 'smooth' }));
document.addEventListener('click', (e) => {
    const tautan = e.target.closest('a[href^="#"]'), tujuan = tautan && tautan.hash.length > 1 && $(tautan.hash);
    if (!tujuan) return;
    e.preventDefault();
    $('#menu').hidePopover?.();
    if (tujuan.matches('dialog')) { tujuan.showModal(); return; }
    history.pushState(null, '', tautan.hash);
    if (lenis) lenis.scrollTo(tujuan, { offset: { atas: -999, alur: tujuan.classList.contains('jalan') ? 0 : -67, fitur: tujuan.classList.contains('jalan') ? 0 : -67 }[tujuan.id] ?? -67 });
    else tujuan.scrollIntoView({ behavior: tenang ? 'auto' : 'smooth' });
    if (tautan.classList.contains('s-lewati')) { tujuan.tabIndex = -1; tujuan.focus({ preventScroll: true }); }
});

/* ---------- Penghitung pengunjung ---------- */
kirim('/mampir').then((r) => (r.ok ? r.json() : Promise.reject())).then(({ total, hariIni, hari }) => {
    const id = new Intl.NumberFormat(document.documentElement.lang === 'en' ? 'en-US' : 'id-ID'), puncak = Math.max(1, ...hari.map((h) => h.n));
    $$('[data-mampir]').forEach((el) => { el.textContent = id.format(total); });
    $('[data-mampir-kini]').textContent = id.format(hariIni);
    $('.s-mampir-graf').innerHTML = hari.map((h) => `<div title="${h.n} orang"><i style="--n:${h.n / puncak}"></i>${h.hari}</div>`).join('');
}).catch(() => { $('#mampir').hidden = true; });

/* ---------- Kartu fitur ---------- */
const rel = $('.z-rel'), kartu = $$('.z-kartu'), titik = $$('.z-titik i'), geser = $$('[data-geser]');
const semua = [...kartu, ...$$('.z-mini')]; // Strip dan fitur lainnya, dipakai gambar besar.
let kini = 0;
const strip = matchMedia('(min-width: 1024px)'); // Laptop: strip yang melebar. HP dan tablet: digeser.
const pilih = (i) => {
    kini = i;
    kartu.forEach((k, n) => k.classList.toggle('tengah', n === i));
    titik.forEach((t, n) => t.classList.toggle('kini', n === i));
    geser[0].disabled = i === 0; geser[1].disabled = i === kartu.length - 1;
};
const fitur = $('#fitur'), lintas = $('.z-lintas');
const jarak = () => lintas.offsetHeight - innerHeight;
let langkah = -1;
const ikuti = () => {
    if (!fitur.classList.contains('jalan')) return;
    const r = -lintas.getBoundingClientRect().top / jarak();
    if (r < -0.4 || r > 1.4) return;
    const i = Math.min(kartu.length - 1, Math.max(0, Math.floor(r * kartu.length)));
    if (i !== langkah) { langkah = i; pilih(i); }
};
const aturFitur = () => { fitur.classList.toggle('jalan', strip.matches && !tenang && innerHeight >= 620); langkah = -1; ikuti(); };
addEventListener('scroll', ikuti, { passive: true });
const keKartu = (i) => (fitur.classList.contains('jalan') ? (pilih(i), window.gulirKe(scrollY + lintas.getBoundingClientRect().top + (jarak() * (i + 0.5)) / kartu.length)) : strip.matches ? pilih(i) : rel.scrollTo({ left: kartu[i].offsetLeft - rel.offsetLeft - (rel.clientWidth - kartu[i].offsetWidth) / 2, behavior: tenang ? 'auto' : 'smooth' }));
const mata = new IntersectionObserver((ada) => ada.forEach((a) => a.isIntersecting && !strip.matches && pilih(Number(a.target.dataset.i))), { root: rel, rootMargin: '0px -49.5% 0px -49.5%' });
kartu.forEach((k) => mata.observe(k));
pilih(0);
aturFitur();
strip.addEventListener('change', () => { rel.scrollLeft = 0; pilih(0); });
addEventListener('resize', aturFitur);
// Kursor harus berhenti sebentar, supaya strip tidak berkedip saat hanya dilewati.
let tunda = 0;
kartu.forEach((k, i) => {
    k.addEventListener('pointerenter', (e) => { if (e.pointerType !== 'mouse' || !strip.matches) return; clearTimeout(tunda); tunda = setTimeout(() => pilih(i), 110); });
    k.addEventListener('pointerleave', () => clearTimeout(tunda));
});
geser.forEach((b) => b.addEventListener('click', () => keKartu(Math.min(kartu.length - 1, Math.max(0, kini + Number(b.dataset.geser))))));
// Mouse bisa menarik seperti jari; layar sentuh memakai geseran bawaannya.
let tarik = null;
rel.addEventListener('pointerdown', (e) => { if (e.pointerType === 'mouse' && e.button === 0 && !strip.matches) tarik = { x: e.clientX, kiri: rel.scrollLeft, gerak: false }; });
addEventListener('pointermove', (e) => {
    if (!tarik) return;
    const d = e.clientX - tarik.x;
    if (!tarik.gerak && Math.abs(d) < 6) return;
    tarik.gerak = true; rel.classList.add('ditarik'); rel.scrollLeft = tarik.kiri - d * 1.3; tarik.arah = Math.abs(d) > 60 ? -Math.sign(d) : 0;
});
addEventListener('pointerup', () => {
    if (tarik?.gerak) {
        // Dari kartu asalnya, minimal pindah satu kartu bila tarikannya cukup jauh.
        const awal = kartu.reduce((a, k, n) => (Math.abs(k.offsetLeft - kartu[0].offsetLeft - tarik.kiri) < Math.abs(kartu[a].offsetLeft - kartu[0].offsetLeft - tarik.kiri) ? n : a), 0);
        const tuju = kini === awal ? awal + tarik.arah : kini;
        keKartu(Math.min(kartu.length - 1, Math.max(0, tuju)));
        setTimeout(() => rel.classList.remove('ditarik'), tenang ? 0 : 450);
    }
    tarik = null;
});
rel.addEventListener('keydown', (e) => {
    const arah = { ArrowLeft: -1, ArrowRight: 1 }[e.key];
    if (arah && kartu[kini + arah]) { e.preventDefault(); keKartu(kini + arah); }
});

/* ---------- Fitur lainnya ---------- */
$('.z-sisa .s-btn').addEventListener('click', ({ currentTarget: b }) => {
    const buka = b.getAttribute('aria-expanded') !== 'true', lain = $('#fitur-lain');
    b.setAttribute('aria-expanded', buka); b.textContent = buka ? 'Tutup fitur lainnya' : 'Lihat 4 fitur lainnya'; lain.hidden = !buka;
    if (buka && !tenang) $$('.z-mini', lain).forEach((k, i) => k.animate([{ opacity: 0, transform: 'translateY(-36px)' }, { opacity: 1, transform: 'none' }], { duration: 600, delay: i * 80, easing: 'cubic-bezier(.3, 1.45, .5, 1)', fill: 'backwards' }));
});

/* ---------- Gambar diperbesar: tombol, roda mouse, cubit, ketuk dua kali, geser ---------- */
const v = $('#besar'), bidang = $('.v-bidang'), foto = $('img', bidang), MAKS = 4;
let skala = 1, x = 0, y = 0, ke = 0;
const jari = new Map();
const pasang = (halus) => {
    const b = bidang.getBoundingClientRect(), rasio = foto.naturalWidth / foto.naturalHeight || 1.6; // Ukuran aslinya, supaya geserannya berhenti di tepi gambar.
    const lebar = Math.min(b.width, b.height * rasio), tinggi = lebar / rasio;
    const bx = Math.max(0, (lebar * skala - b.width) / 2), by = Math.max(0, (tinggi * skala - b.height) / 2);
    x = Math.min(bx, Math.max(-bx, x)); y = Math.min(by, Math.max(-by, y));
    bidang.classList.toggle('halus', Boolean(halus));
    foto.style.transform = `translate3d(${x}px, ${y}px, 0) scale(${skala})`;
    $('output', v).textContent = `${Math.round(skala * 100)}%`;
    $('[data-zoom="-1"]').disabled = skala <= 1; $('[data-zoom="1"]').disabled = skala >= MAKS;
};
const zoom = (baru, cx, cy, halus) => {
    const b = bidang.getBoundingClientRect(), s = Math.min(MAKS, Math.max(1, baru));
    const px = (cx ?? b.left + b.width / 2) - b.left - b.width / 2, py = (cy ?? b.top + b.height / 2) - b.top - b.height / 2;
    x = px - ((px - x) * s) / skala; y = py - ((py - y) * s) / skala; skala = s;
    pasang(halus);
};
const tampil = (i) => {
    ke = i; skala = 1; x = y = 0;
    const k = semua[i];
    foto.src = $('img', k).currentSrc || $('img', k).src; foto.alt = $('img', k).alt;
    $('h2', v).textContent = $('h3', k).textContent; $('footer p', v).textContent = $('figcaption p', k).textContent;
    $('[data-ganti="-1"]').disabled = i === 0; $('[data-ganti="1"]').disabled = i === semua.length - 1;
    pasang();
};
$$('[data-besar]').forEach((b) => b.addEventListener('click', () => {
    const i = Number(b.dataset.besar);
    // Kartu di samping digeser ke tengah dulu; yang di tengah dibuka.
    if (i < kartu.length && i !== kini) { keKartu(i); return; }
    v.showModal(); lenis?.stop(); tampil(i);
}));
v.addEventListener('close', () => { lenis?.start(); if (ke < kartu.length) keKartu(ke); });
v.addEventListener('click', (e) => {
    const b = e.target.closest('button');
    if (!b) return;
    if ('tutup' in b.dataset) v.close();
    if (b.dataset.zoom) zoom(skala * (b.dataset.zoom > 0 ? 1.5 : 1 / 1.5), undefined, undefined, true);
    if (b.dataset.ganti) tampil(ke + Number(b.dataset.ganti));
});
v.addEventListener('keydown', (e) => {
    if (e.key === '+' || e.key === '=') zoom(skala * 1.5, undefined, undefined, true);
    if (e.key === '-') zoom(skala / 1.5, undefined, undefined, true);
    const arah = { ArrowLeft: -1, ArrowRight: 1 }[e.key];
    if (arah && semua[ke + arah]) tampil(ke + arah);
});
bidang.addEventListener('wheel', (e) => { e.preventDefault(); zoom(skala * Math.exp(-e.deltaY / 400), e.clientX, e.clientY); }, { passive: false });
bidang.addEventListener('dblclick', (e) => zoom(skala > 1 ? 1 : 2.5, e.clientX, e.clientY, true));
bidang.addEventListener('pointerdown', (e) => { bidang.setPointerCapture(e.pointerId); jari.set(e.pointerId, e); });
bidang.addEventListener('pointermove', (e) => {
    const lama = jari.get(e.pointerId);
    if (!lama) return;
    if (jari.size === 1) { x += e.clientX - lama.clientX; y += e.clientY - lama.clientY; jari.set(e.pointerId, e); pasang(); return; }
    const jarak = () => { const [a, b] = jari.values(); return Math.hypot(a.clientX - b.clientX, a.clientY - b.clientY); };
    const dulu = jarak(); jari.set(e.pointerId, e);
    const [a, b] = jari.values();
    zoom((skala * jarak()) / dulu, (a.clientX + b.clientX) / 2, (a.clientY + b.clientY) / 2);
});
['pointerup', 'pointercancel'].forEach((n) => bidang.addEventListener(n, (e) => jari.delete(e.pointerId)));
addEventListener('resize', () => v.open && pasang());

/* ---------- Pilihan role: selalu satu yang terbuka di laptop, bisa ditutup di HP ---------- */
const nama = $$('.r-nama');
nama.forEach((b) => b.addEventListener('click', () => {
    const lebar = matchMedia('(min-width: 1024px)').matches, tutup = !lebar && b.getAttribute('aria-expanded') === 'true', atas = b.getBoundingClientRect().top;
    nama.forEach((n) => { const buka = n === b && !tutup; n.setAttribute('aria-expanded', buka); document.getElementById(n.getAttribute('aria-controls')).hidden = !buka; });
    // Panel di atasnya menutup, jadi tombol yang diketuk dijaga tetap di tempat.
    if (!lebar) scrollBy({ top: b.getBoundingClientRect().top - atas, behavior: 'instant' });
}));
addEventListener('resize', () => { if (matchMedia('(min-width: 1024px)').matches && nama.length && !nama.some((n) => n.getAttribute('aria-expanded') === 'true')) nama[0].click(); });

/* ---------- Form kontak dan masukan ---------- */
const bersih = (kotak) => { kotak.classList.remove('salah'); $('.m-salah', kotak)?.remove(); };
$$('[data-form]').forEach((form) => {
    const tombol = $('button[type=submit]', form), galat = $('.m-galat', form), beres = $('.m-beres', form);
    form.addEventListener('input', (e) => { const k = e.target.closest('[data-isian]'); if (k) bersih(k); });
    $$('[data-petunjuk]', form).forEach((r) => r.addEventListener('change', () => { form.pesan.placeholder = r.dataset.petunjuk; }));
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (tombol.getAttribute('aria-busy') === 'true') return;
        $$('[data-isian]', form).forEach(bersih); galat.hidden = true;
        tombol.setAttribute('aria-busy', 'true'); tombol.textContent = 'Mengirim';
        try {
            const r = await kirim(form.action, new FormData(form));
            if (r.status === 422) {
                const { errors } = await r.json();
                for (const [k, [pesan]] of Object.entries(errors)) {
                    const kotak = $(`[data-isian="${k}"]`, form);
                    kotak.classList.add('salah');
                    kotak.append(Object.assign(document.createElement('p'), { className: 'm-salah', textContent: pesan }));
                }
                $('.salah :is(input, textarea)', form)?.focus();
            } else if (r.ok) { form.reset(); beres.hidden = false; beres.closest('dialog')?.scrollTo(0, 0); beres.focus({ preventScroll: true }); beres.scrollIntoView({ block: 'nearest' }); }
            else throw r.status;
        } catch (s) {
            galat.textContent = s === 429 ? 'Terlalu banyak kiriman. Coba lagi sebentar.' : s === 419 ? 'Halaman ini sudah lama terbuka. Salin dulu tulisan Anda, lalu muat ulang.' : 'Belum terkirim. Periksa koneksi Anda, lalu coba lagi.';
            galat.hidden = false;
        }
        tombol.removeAttribute('aria-busy'); tombol.textContent = form.dataset.form;
    });
});
const masukan = $('#masukan');
$$('[data-tutup-dialog]').forEach((b) => b.addEventListener('click', () => masukan.close()));
masukan?.addEventListener('click', (e) => { if (e.target === masukan) masukan.close(); });
masukan?.addEventListener('close', () => { lenis?.start(); $('.m-beres', masukan).hidden = true; });
if (masukan) new MutationObserver(() => masukan.open && lenis?.stop()).observe(masukan, { attributeFilter: ['open'] });
// Setelah keluar dari demo, form masukannya langsung terbuka.
if (location.hash === '#masukan') masukan?.showModal();
