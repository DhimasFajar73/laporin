/* ============================================================ */
/* GRAFIK tanpa pustaka: garis dan donat SVG, kolom dan         */
/* peringkat HTML. Data dibaca dari atribut data-*, gaya di     */
/* css/grafik.css.                                              */
/* ============================================================ */

const buat = (tag, kelas, isi) => {
    const e = document.createElement(tag);
    if (kelas) e.className = kelas;
    if (isi !== undefined) e.textContent = isi;
    return e;
};
const svg = (tag, atr) => {
    const e = document.createElementNS('http://www.w3.org/2000/svg', tag);
    for (const k in atr) e.setAttribute(k, atr[k]);
    return e;
};
const angka = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }),
    ringkas = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 }),
    persen = (a, b) => angka.format(b ? (a / b) * 100 : 0) + '%';
const bulat = (n) => {
    const p = 10 ** Math.floor(Math.log10(Math.max(n, 1)));
    return [1, 2, 3, 4, 5, 6, 8, 10, 12].map((x) => x * p).find((x) => x >= n && Number.isInteger(x / 2)) || Math.max(2, n + (n % 2));
};
const inggris = () => document.documentElement.lang === 'en',
    pendek = (v) => (inggris() ? ringkas.format(v).replace(/\s?rb/, 'k').replace(/\s?jt/, 'M') : ringkas.format(v));
const tenang = () => matchMedia('(prefers-reduced-motion: reduce)').matches,
    jumlah = (a) => a.reduce((t, v) => t + v, 0);

/* Satu balon keterangan dipakai bersama semua grafik. */
let kabar = null;
function tampil(x, y, judul, baris) {
    if (!kabar) {
        kabar = buat('div', 'g-kabar');
        kabar.setAttribute('role', 'status');
        document.body.append(kabar);
    }
    kabar.replaceChildren(
        buat('b', '', judul),
        ...baris.map(([w, l, v]) => {
            const p = buat('p');
            if (w) {
                const t = buat('i');
                t.style.background = w;
                p.append(t);
            }
            p.append(buat('span', '', l), buat('strong', '', v));
            return p;
        }),
    );
    const k = kabar.getBoundingClientRect(),
        kiri = Math.max(8, Math.min(innerWidth - k.width - 8, x - k.width / 2)),
        atas = y - k.height - 14 > 8 ? y - k.height - 14 : y + 18;
    kabar.style.transform = `translate(${kiri}px, ${atas}px)`;
    kabar.classList.add('ada');
}
const tutup = () => kabar?.classList.remove('ada');

/* Angka naik dari nol, sekali, hanya saat terlihat. */
export function hitungNaik(el, akhir, tulis = (v) => angka.format(v)) {
    cancelAnimationFrame(el.jalan);
    const awal = +el.dataset.kini || 0;
    el.dataset.kini = akhir;
    if (tenang() || document.hidden || awal === akhir) {
        el.textContent = tulis(akhir);
        return;
    }
    const mulai = performance.now(),
        utuh = Number.isInteger(akhir);
    el.jalan = requestAnimationFrame(function maju(t) {
        const p = Math.min(1, Math.max(0, t - mulai) / 900),
            v = awal + (akhir - awal) * (1 - (1 - p) ** 4);
        el.textContent = tulis(p < 1 && utuh ? Math.round(v) : p < 1 ? v : akhir);
        if (p < 1) el.jalan = requestAnimationFrame(maju);
    });
}
const pantau = new IntersectionObserver(
    (c) =>
        c.forEach((x) => {
            if (x.isIntersecting) {
                pantau.unobserve(x.target);
                x.target.classList.add('main');
                x.target.saatTampak?.();
            }
        }),
    { threshold: 0.15 },
);

function deret(wadah, { label, seri, kalimat, perJam }) {
    const n = label.length,
        W = seri.length > 1,
        hidup = seri.map(() => true),
        bagian = buat('div', 'g-graf'),
        atas = buat('div', 'g-kepala'),
        utama = buat('p', 'g-utama'),
        besar = buat('strong'),
        ket = buat('span'),
        bidang = buat('div', 'g-bidang'),
        kaki = buat('div', 'g-kaki');
    let pakai = n,
        titik = -1;
    utama.append(besar, ket);
    atas.append(utama);
    bagian.append(atas);
    const garis = !W && n > 12,
        nilai = (s, i) => (hidup[s] ? +seri[s].nilai[i] || 0 : 0);
    if (!perJam && n > 12) {
        const p = buat('div', 'g-pilih');
        p.setAttribute('role', 'group');
        p.setAttribute('aria-label', 'Rentang grafik');
        [...new Set([7, 14, n])].forEach((h) => {
            const b = buat('button', '', `${h} hari`);
            b.type = 'button';
            b.setAttribute('aria-pressed', h === n);
            b.onclick = () => {
                pakai = h;
                p.querySelectorAll('button').forEach((x) => x.setAttribute('aria-pressed', x === b));
                gambar();
            };
            p.append(b);
        });
        atas.append(p);
    }
    let chip = [];
    if (W) {
        const l = buat('div', 'g-chip');
        chip = seri.map((s, u) => {
            const b = buat('button'),
                t = buat('i'),
                v = buat('span');
            b.type = 'button';
            t.style.background = s.warna;
            b.append(t, s.nama, v);
            b.setAttribute('aria-pressed', true);
            b.title = 'Tampilkan atau sembunyikan';
            b.onclick = () => {
                hidup[u] = !hidup[u];
                if (!hidup.some(Boolean)) hidup.fill(true);
                chip.forEach(([c], i) => c.setAttribute('aria-pressed', hidup[i]));
                gambar();
            };
            l.append(b);
            return [b, v];
        });
        bagian.append(l);
    }
    bidang.tabIndex = 0;
    bidang.setAttribute('role', 'group');
    bidang.setAttribute('aria-label', 'Grafik, geser dengan tombol panah kiri dan kanan');
    bagian.append(bidang, kaki);
    let kini = [],
        maks = 2,
        L = 1;

    function gambar() {
        kini = label.map((_, i) => i).slice(n - pakai);
        const total = kini.map((i) => jumlah(seri.map((_, s) => nilai(s, i)))),
            semua = jumlah(total),
            isi = total.filter((v) => v > 0).length,
            rata = kini.length ? semua / kini.length : 0;
        const puncak = Math.max(...total, 1);
        maks = puncak < 5 ? puncak + 1 : bulat(puncak * 1.08);
        titik = -1;
        tutup();
        bidang.classList.toggle('padat', kini.length > 16);
        const penuh = seri.map((s) => jumlah(kini.map((i) => +s.nilai[i] || 0)));
        chip.forEach(([, v], s) => {
            v.textContent = pendek(penuh[s]);
        });
        besar.dataset.akhir = semua;
        if (bagian.classList.contains('main')) hitungNaik(besar, semua);
        else besar.textContent = angka.format(semua);
        const r = W ? persen(penuh[1], jumlah(penuh)) : '';
        ket.textContent = W && !hidup[0] ? `reject, ${r} dari produksi` : W && !hidup[1] ? 'hasil baik, tanpa reject' : kalimat(kini.length, r, isi);
        const isiBaru = (maks <= 5 ? [...Array(maks + 1).keys()].reverse() : [maks, maks / 2, 0]).map((v) => {
                const g = buat('span', 'g-garis', maks >= 10000 ? pendek(v) : angka.format(v));
                g.style.setProperty('--y', v / maks);
                return g;
            }),
            sumbu = buat('div', 'g-sumbu');
        if (garis) isiBaru.push(area(total, rata));
        else isiBaru.push(kolom(total));
        kini.forEach((i) => sumbu.append(buat('span', '', label[i])));
        isiBaru.push(sumbu);
        bidang.replaceChildren(...isiBaru);
        sumbu.classList.toggle('tepi', garis);
        kaki.replaceChildren();
        if (!W) {
            const a = buat('span'),
                t = buat('i', garis ? 'putus' : 'kini');
            const r = `Rata-rata ${angka.format(rata)} per hari`;
            a.append(t, garis ? r : 'Hari ini');
            kaki.append(a);
            if (!garis) kaki.append(buat('span', '', r));
        }
        jarangkan();
    }
    function kolom(total) {
        const ol = buat('div', 'g-kol');
        kini.forEach((i, u) => {
            const k = buat('div'),
                t = buat('div', 'g-tumpuk');
            k.style.setProperty('--u', Math.min(u, 16));
            t.style.height = (total[u] / maks) * 100 + '%';
            [...seri.keys()].reverse().forEach((s) => {
                const v = nilai(s, i);
                if (v) {
                    const x = buat('i');
                    x.style.flex = `${v} 0 0`;
                    if (W) x.style.background = seri[s].warna;
                    t.append(x);
                }
            });
            if (!W && u === kini.length - 1) k.className = 'kini';
            k.append(t);
            if (kini.length <= 14) {
                const a = buat('b', '', total[u] >= 10000 ? pendek(total[u]) : angka.format(total[u]));
                a.style.bottom = (total[u] / maks) * 100 + '%';
                k.append(a);
            }
            ol.append(k);
        });
        return ol;
    }
    function area(total, rata) {
        const x = (i) => (total.length < 2 ? 50 : (i / (total.length - 1)) * 100),
            y = (v) => 100 - (v / maks) * 100,
            s = svg('svg', { class: 'g-area', viewBox: '0 0 100 100', preserveAspectRatio: 'none', 'aria-hidden': 'true' });
        /* Lengkung monoton: tidak pernah melewati nilai aslinya. */
        const m = total.map((v, i) => {
                const a = i ? v - total[i - 1] : 0,
                    b = i < total.length - 1 ? total[i + 1] - v : 0;
                return a * b <= 0 ? 0 : (2 * a * b) / (a + b);
            }),
            d = x(1) - x(0);
        let j = `M${x(0)} ${y(total[0])}`;
        for (let i = 1; i < total.length; i++)
            j += `C${x(i - 1) + d / 3} ${y(total[i - 1] + m[i - 1] / 3)} ${x(i) - d / 3} ${y(total[i] - m[i] / 3)} ${x(i)} ${y(total[i])}`;
        const id = 'g' + Math.random().toString(36).slice(2, 8),
            g = svg('linearGradient', { id, x1: 0, y1: 0, x2: 0, y2: 1 });
        g.append(svg('stop', { offset: 0, class: 'a' }), svg('stop', { offset: 1, class: 'b' }));
        const f = svg('defs');
        f.append(g);
        s.append(
            f,
            svg('path', { d: `${j}L100 100L0 100Z`, fill: `url(#${id})` }),
            svg('path', { d: `M0 ${y(rata)}H100`, class: 'rata' }),
            svg('path', { d: j, class: 'jalur' }),
        );
        const b = buat('div', 'g-lapis');
        b.append(s, buat('u'), buat('b'));
        return b;
    }
    function jarangkan() {
        const s = [...bidang.querySelectorAll('.g-sumbu > span')];
        L = Math.max(1, Math.ceil((s.length * 54) / Math.max(1, bidang.clientWidth - 44)));
        s.forEach((x, i) => x.classList.toggle('tanpa', (s.length - 1 - i) % L !== 0));
    }
    function tunjuk(u) {
        if (u < 0 || u >= kini.length) return;
        titik = u;
        const i = kini[u],
            r = bidang.querySelector('.g-kol, .g-lapis').getBoundingClientRect(),
            tot = jumlah(seri.map((_, s) => nilai(s, i))),
            px = garis ? u / Math.max(1, kini.length - 1) : (u + 0.5) / kini.length,
            py = tot / maks;
        bidang.querySelectorAll('.g-kol > div').forEach((k, a) => k.classList.toggle('sorot', a === u));
        bidang.classList.add('tunjuk');
        const l = bidang.querySelector('.g-lapis');
        if (l) {
            l.style.setProperty('--x', px * r.width + 'px');
            l.style.setProperty('--h', (1 - py) * r.height + 'px');
        }
        tampil(r.left + px * r.width, r.top + (1 - py) * r.height, label[i], [
            ...seri.map((s, a) => [W ? s.warna : '', s.nama, angka.format(+s.nilai[i] || 0)]),
            ...(W ? [['', 'Reject rate', persen(+seri[1].nilai[i] || 0, jumlah(seri.map((s) => +s.nilai[i] || 0)))]] : []),
        ]);
    }
    const lepas = () => {
        titik = -1;
        bidang.classList.remove('tunjuk');
        bidang.querySelector('.sorot')?.classList.remove('sorot');
        tutup();
    };
    const cari = (e) => {
        const r = bidang.querySelector('.g-kol, .g-lapis').getBoundingClientRect(),
            p = (e.clientX - r.left) / r.width,
            u = garis ? Math.round(p * (kini.length - 1)) : Math.floor(p * kini.length),
            t = Math.max(0, Math.min(kini.length - 1, u));
        if (t !== titik) tunjuk(t);
    };
    bidang.addEventListener('pointermove', cari, { passive: true });
    bidang.addEventListener('pointerdown', cari, { passive: true });
    bidang.addEventListener('pointerleave', lepas);
    bidang.addEventListener('blur', lepas);
    addEventListener('scroll', () => titik >= 0 && lepas(), { passive: true, capture: true });
    bidang.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
            e.preventDefault();
            tunjuk(titik < 0 ? kini.length - 1 : Math.max(0, Math.min(kini.length - 1, titik + (e.key === 'ArrowRight' ? 1 : -1))));
        } else if (e.key === 'Escape') lepas();
    });

    /* Angka yang sama tersedia sebagai tabel untuk pembaca layar. */
    const tabel = buat('table', 'sr-only'),
        kep = buat('tr');
    ['Tanggal', ...seri.map((s) => s.nama)].forEach((t) => kep.append(buat('th', '', t)));
    tabel.append(kep);
    label.forEach((l, i) => {
        const tr = buat('tr');
        tr.append(buat('td', '', l), ...seri.map((s) => buat('td', '', angka.format(+s.nilai[i] || 0))));
        tabel.append(tr);
    });
    const bungkus = buat('div', 'sr-only');
    bungkus.append(tabel);
    bagian.append(bungkus);
    wadah.replaceChildren(bagian);
    gambar();
    bagian.saatTampak = () => {
        besar.dataset.kini = 0;
        hitungNaik(besar, +besar.dataset.akhir);
    };
    pantau.observe(bagian);
    new ResizeObserver(jarangkan).observe(bidang);
}

function peringkat(wadah, d) {
    const baris = d.labels
            .map((l, i) => ({ nama: [].concat(l)[0], kode: [].concat(l)[1] || '', baik: +d.baik[i] || 0, reject: +d.reject[i] || 0 }))
            .sort((a, b) => b.baik + b.reject - a.baik - a.reject),
        maks = Math.max(1, ...baris.map((b) => b.baik + b.reject));
    const ol = buat('ol', 'g-rank');
    baris.forEach((b, u) => {
        const t = b.baik + b.reject,
            li = buat('li'),
            a = buat('div', 'g-nm'),
            n = buat('span'),
            pita = buat('div', 'g-pita'),
            dalam = buat('div'),
            k = buat('div', 'g-ket');
        li.style.setProperty('--u', Math.min(u, 14));
        n.append(buat('b', '', b.nama), buat('small', '', b.kode));
        a.append(n, buat('strong', '', angka.format(t)));
        dalam.style.width = (t / maks) * 100 + '%';
        [
            [b.baik, '#3b82f6'],
            [b.reject, '#ef4444'],
        ].forEach(([v, w]) => {
            if (v) {
                const x = buat('i');
                x.style.cssText = `flex:${v} 0 0;background:${w}`;
                dalam.append(x);
            }
        });
        pita.append(dalam);
        [
            ['#3b82f6', 'Hasil baik', angka.format(b.baik)],
            ['#ef4444', 'Reject', `${angka.format(b.reject)} (${persen(b.reject, t)})`],
        ].forEach(([w, l, v]) => {
            const s = buat('span'),
                i = buat('i');
            i.style.background = w;
            s.append(i, buat('span', '', l), buat('b', '', v));
            k.append(s);
        });
        li.append(a, pita, k);
        ol.append(li);
    });
    wadah.replaceChildren(ol);
    pantau.observe(ol);
}

function donat(c) {
    const kotak = c.parentElement,
        nilai = JSON.parse(c.dataset.values).map(Number),
        warna = JSON.parse(c.dataset.colors),
        nama = JSON.parse(c.dataset.labels),
        total = jumlah(nilai),
        kartu = kotak.closest('.d-card'),
        pusat = c.nextElementSibling,
        b = pusat.querySelector('b'),
        k = pusat.querySelector('span'),
        asli = k.textContent;
    const s = svg('svg', { class: 'g-donat', viewBox: '0 0 120 120', role: 'img', 'aria-label': c.getAttribute('aria-label') });
    s.append(svg('circle', { cx: 60, cy: 60, r: 50, class: 'dasar' }));
    /* Irisan sangat kecil tetap diberi lebar minimum supaya terlihat; sisanya dibagi menurut porsinya. */
    const isi = nilai.map((v, i) => i).filter((i) => nilai[i] > 0),
        sela = isi.length > 1 ? 1.1 : 0,
        dasar = isi.map((i) => Math.max(1.6, (nilai[i] / total) * 100)),
        skala = (100 - sela * isi.length) / jumlah(dasar);
    let geser = 0;
    const baris = [...kartu.querySelectorAll('.d-legend > li, .d-share > li')],
        irisan = [];
    isi.forEach((i, u) => {
        const p = dasar[u] * skala,
            x = svg('circle', {
                cx: 60,
                cy: 60,
                r: 50,
                pathLength: 100,
                class: 'iris',
                stroke: warna[i],
                'stroke-dasharray': `${p} 200`,
                'stroke-dashoffset': -geser,
                transform: 'rotate(-90 60 60)',
            });
        geser += p + sela;
        irisan[i] = x;
        s.append(x);
    });
    const sorot = (i) => {
        const ada = i >= 0 && irisan[i];
        s.classList.toggle('redup', !!ada);
        irisan.forEach((x, a) => x.classList.toggle('sorot', a === i));
        baris.forEach((x, a) => x.classList.toggle('sorot', a === i));
        cancelAnimationFrame(b.jalan);
        b.textContent = angka.format(ada ? nilai[i] : total);
        k.textContent = ada ? nama[i] : asli;
    };
    irisan.forEach((x, i) => {
        x.addEventListener('pointerenter', () => sorot(i));
        x.addEventListener('pointerleave', () => sorot(-1));
    });
    baris.forEach((x, i) => {
        x.addEventListener('pointerenter', () => sorot(i));
        x.addEventListener('pointerleave', () => sorot(-1));
    });
    c.replaceWith(s);
    kotak.saatTampak = () => hitungNaik(b, total);
    pantau.observe(kotak);
}

/* Kalimat di samping angka besar, misalnya "laporan masuk dalam 7 hari". */
function garis(c) {
    const { labels, values, label, kata } = c.dataset;
    deret(c, { label: JSON.parse(labels), seri: [{ nama: label, nilai: JSON.parse(values) }], kalimat: (hari) => `${kata} dalam ${hari} hari` });
}
function produksi(c) {
    const d = JSON.parse(c.dataset.grafik);
    if (c.hasAttribute('data-mendatar')) return peringkat(c, d);
    const perJam = c.hasAttribute('data-per-jam');
    deret(c, {
        perJam,
        label: d.labels.map((l) => [].concat(l).join(' ')),
        kalimat: (n, r, isi) => `produksi, reject ${r}. Terisi ${isi} dari ${n} ${perJam ? 'jam' : 'hari'}`,
        seri: [
            { nama: 'Hasil baik', nilai: d.baik, warna: '#3b82f6' },
            { nama: 'Reject', nilai: d.reject, warna: '#ef4444' },
        ],
    });
}
export function initGrafik() {
    document.querySelectorAll('[data-chart=donut]').forEach(donat);
    document.querySelectorAll('[data-chart=line]').forEach(garis);
    document.querySelectorAll('[data-grafik]').forEach(produksi);
    // Angka ringkasan naik dari nol, kecuali sisa waktu shift dan yang bukan bilangan utuh.
    document.querySelectorAll('.d-stat strong:not([data-shift-end])').forEach((el) => {
        const teks = el.textContent.trim();
        if (/^\d{1,3}(\.\d{3})*$|^\d+$/.test(teks)) {
            el.dataset.kini = 0;
            hitungNaik(el, Number(teks.replaceAll('.', '')));
        }
    });
}
