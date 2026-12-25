/*
 * Mode gelap dibuat otomatis saat build: setiap aturan warna di CSS disalin dengan
 * warna versi gelapnya dan hanya berlaku saat <html data-tema="gelap">.
 *
 * - Cukup menulis warna terang seperti biasa; salinan gelapnya ikut sendiri.
 * - Yang perlu diatur tangan ditulis dengan pemilih [data-tema=gelap], dan tidak disalin lagi.
 * - Awalannya memakai :where(), jadi urutan menang-kalah antaraturan tetap sama dengan versi terang.
 * - Semuanya di dalam @media screen, jadi hasil cetak selalu terang.
 */
const PENANDA = ':where(:root[data-tema=gelap])';
const WARNA = /#[0-9a-f]{3,8}\b|(?:rgba?|hsla?|oklch|oklab)\([^()]*\)|\b(?:white|black)\b/gi;
const LEWATI = new Set(['keyframes', '-webkit-keyframes', 'font-face', 'property', 'import', 'charset']);

/* ---------- Membaca warna menjadi [merah, hijau, biru, alfa] ---------- */
const jepit = (n) => Math.min(255, Math.max(0, Math.round(n)));
const bagian = (isi) => isi.replace(/[,/]/g, ' ').trim().split(/\s+/);
const angka = (teks, penuh = 1) => (teks === undefined ? penuh : teks.endsWith('%') ? (parseFloat(teks) / 100) * penuh : parseFloat(teks) || 0);
const alfa = (teks) => (teks === undefined ? 1 : +angka(teks).toFixed(3));

function dariHsl(h, s, l) {
    const f = (n) => {
        const k = (n + h / 30) % 12;
        return l - s * Math.min(l, 1 - l) * Math.max(-1, Math.min(k - 3, 9 - k, 1));
    };
    return [f(0), f(8), f(4)].map((n) => jepit(n * 255));
}

function dariOklab(L, a, b) {
    const l = (L + 0.3963377774 * a + 0.2158037573 * b) ** 3;
    const m = (L - 0.1055613458 * a - 0.0638541728 * b) ** 3;
    const s = (L - 0.0894841775 * a - 1.291485548 * b) ** 3;
    return [
        4.0767416621 * l - 3.3077115913 * m + 0.2309699292 * s,
        -1.2684380046 * l + 2.6097574011 * m - 0.3413193965 * s,
        -0.0041960863 * l - 0.7034186147 * m + 1.707614701 * s,
    ].map((n) => jepit(255 * (n <= 0.0031308 ? 12.92 * n : 1.055 * n ** (1 / 2.4) - 0.055)));
}

export function baca(teks) {
    const t = teks.toLowerCase();
    if (t === 'white') return [255, 255, 255, 1];
    if (t === 'black') return [0, 0, 0, 1];
    if (t[0] === '#') {
        const h = t.length < 6 ? [...t.slice(1)].map((x) => x + x).join('') : t.slice(1);
        const [r, g, b, a = 255] = h.match(/../g).map((x) => parseInt(x, 16));
        return [r, g, b, +(a / 255).toFixed(3)];
    }
    const [, jenis, isi] = t.match(/^(\w+)\((.*)\)$/s);
    const [x, y, z, a] = bagian(isi);
    if (jenis.startsWith('rgb')) return [jepit(angka(x, 255)), jepit(angka(y, 255)), jepit(angka(z, 255)), alfa(a)];
    if (jenis.startsWith('hsl')) return [...dariHsl(parseFloat(x), angka(y), angka(z)), alfa(a)];
    if (jenis === 'oklab') return [...dariOklab(angka(x), angka(y, 0.4), angka(z, 0.4)), alfa(a)];
    const sudut = ((parseFloat(z) || 0) * Math.PI) / 180;
    const kroma = angka(y, 0.4);
    return [...dariOklab(angka(x), kroma * Math.cos(sudut), kroma * Math.sin(sudut)), alfa(a)];
}

/** Rona (0-360), selisih warna, dan terang-gelap. */
function rona([r, g, b]) {
    const [x, n] = [Math.max(r, g, b) / 255, Math.min(r, g, b) / 255];
    const d = x - n;
    const [R, G, B] = [r / 255, g / 255, b / 255];
    const h = !d ? 0 : x === R ? ((G - B) / d + 6) % 6 : x === G ? (B - R) / d + 2 : (R - G) / d + 4;
    return [h * 60, d, (x + n) / 2];
}

/* ---------- Warna terang ke gelap ---------- */
// Tangga [batas terang, warna]: yang pertama lebih besar dari batasnya dipakai.
const naik = (l, tangga) => tangga.find(([batas]) => l > batas)?.[1];
const GARIS = [[0.97, '#162036'], [0.9, '#26334b'], [0.8, '#33425f'], [0.5, '#4a5b7a'], [0.16, '#4a5b7a'], [-1, '#a9b8cf']];
const LATAR = [[0.985, '#162036'], [0.97, '#1b2741'], [0.94, '#212e49'], [0.88, '#2c3b59'], [0.8, '#3a4a69']];
const TEKS = [[0.56, '#a3b1c6'], [0.4, '#98a7be'], [0.3, '#b3c0d4'], [0.16, '#d3dceb'], [-1, '#e8eef7']];

/** `tetap`: teksnya duduk di atas warna pekat yang tidak ikut digelapkan. */
export function peta(jenis, teks, tetap = false) {
    const w = baca(teks);
    const a = w[3];
    if (!a) return teks;
    const [h, d, l] = rona(w);
    const netral = d < 0.02 || (h > 205 && h < 235 && d < 0.19);
    const ekor = a < 1 ? ` / ${a}` : '';
    const abu = (hex) => (a < 1 ? `rgb(${baca(hex).slice(0, 3).join(' ')}${ekor})` : hex);

    if (jenis === 'teks') {
        if (tetap || l > 0.74) return teks;
        if (netral) return abu(naik(l, TEKS));
        return l < 0.56 ? `hsl(${h | 0} 78% 78%${ekor})` : teks;
    }
    if (jenis === 'garis') {
        if (netral) return a < 0.5 && l > 0.5 ? teks : abu(naik(l, GARIS));
        return l > 0.84 ? `hsl(${h | 0} 40% 28%)` : teks;
    }
    if (jenis === 'bayang') return netral && l > 0.9 && a === 1 ? '#162036' : teks;

    if (netral) {
        if (l > 0.8) return a < 0.75 ? teks : abu(naik(l, LATAR));
        if (a < 1 || l >= 0.2) return teks;
        return l < 0.13 ? '#2a3a5a' : '#354769';
    }
    if (h > 74 && h < 95 && l < 0.84) return teks; // Hijau limau khas LaporIN tetap menyala.
    if (l > 0.84) return `hsl(${h | 0} 42% ${h > 235 && h < 330 ? 24 : h < 20 || h > 330 ? 21 : 17}%${ekor})`;
    return l > 0.74 ? `hsl(${h | 0} 45% 25%${ekor})` : teks;
}

/* ---------- Menyalin aturan ---------- */
function jenisSifat(sifat) {
    if (/^(color|fill|stroke|caret-color|-webkit-text-fill-color)$/.test(sifat)) return 'teks';
    if (/^(border|outline)/.test(sifat)) return 'garis';
    if (/shadow$/.test(sifat)) return 'bayang';
    if (/^background(-color|-image)?$/.test(sifat) || /^--(?!tw|color|shell|font)/.test(sifat)) return 'latar';
    return '';
}

/** Pisahkan pada koma terluar saja; koma di dalam :is(...) dibiarkan. */
function pecah(pemilih) {
    const hasil = [''];
    let dalam = 0;
    for (const x of pemilih) {
        if ('(['.includes(x)) dalam++;
        if (')]'.includes(x)) dalam--;
        if (x === ',' && !dalam) hasil.push('');
        else hasil[hasil.length - 1] += x;
    }
    return hasil.map((x) => x.trim());
}

// Pemilih yang menunjuk <html> sendiri diberi penanda di tempat, bukan sebagai induk.
const awalan = (pemilih) => pecah(pemilih).map((x) => {
    const html = x.match(/^(?::root|html)(?![-\w])|^(?:\[data-(?:sb|teks|gerak|latar|lihat)[^\]]*\]|\.gerak-siap|\.papan-ketik)/);
    return html ? html[0] + PENANDA + x.slice(html[0].length) : `${PENANDA} ${x}`;
}).join(',');

function salinSifat(aturan, token) {
    const asli = aturan.nodes.filter((n) => n.type === 'decl').map((n) => {
        const nilai = n.value.replace(/var\((--color-[\w-]+)\)/g, (utuh, nama) => token.get(nama) ?? utuh);
        return { n, nilai, warna: nilai.match(WARNA) };
    });
    const latar = asli.find(({ n, warna }) => /^background(-color)?$/.test(n.prop) && warna)?.warna[0];
    let tetap = false;
    let limau = false;
    if (latar) {
        const [, d, l] = rona(baca(latar));
        tetap = baca(latar)[3] > 0.5 && peta('latar', latar) === latar && l > 0.42 && d > 0.2;
        limau = tetap && l > 0.6;
    }

    const hasil = [];
    for (const { n, nilai, warna } of asli) {
        const jenis = jenisSifat(n.prop);
        // Yang tanpa warna tetapi menimpa warna (none, transparent) ikut disalin supaya tetap menang.
        if (!jenis || !(warna || /^(transparent|none|inherit|currentcolor|0(px)? 0)/i.test(nilai) || nilai.includes('var('))) continue;
        hasil.push(n.clone({ value: nilai.replace(WARNA, (w) => peta(jenis, w, tetap)) }));
    }
    if (limau && !asli.some(({ n }) => n.prop === 'color')) hasil.push(aturan.nodes.find((n) => n.type === 'decl').clone({ prop: 'color', value: '#0f172a', important: false }));
    return hasil;
}

function salin(wadah, token, bersarang = false) {
    const hasil = [];
    wadah.each((n) => {
        if (n.type === 'atrule') {
            if (!n.nodes || LEWATI.has(n.name)) return;
            const sifat = bersarang ? salinSifat(n, token) : [];
            const isi = [...sifat, ...salin(n, token, bersarang)];
            if (isi.length) hasil.push(n.clone({ nodes: [] }).append(isi));
        } else if (n.type === 'rule' && !/data-tema|tp-mini/.test(n.selector)) {
            const isi = [...salinSifat(n, token), ...salin(n, token, true)];
            if (isi.length) hasil.push(n.clone({ selector: bersarang ? n.selector : awalan(n.selector), nodes: [] }).append(isi));
        }
    });
    return hasil;
}

export default function gelap() {
    return {
        postcssPlugin: 'laporin-gelap',
        OnceExit(akar, { AtRule }) {
            const token = new Map();
            akar.walkDecls(/^--color-/, (n) => { token.set(n.prop, n.value); });
            const isi = salin(akar, token);
            if (isi.length) akar.append(new AtRule({ name: 'media', params: 'screen' }).append(isi));
        },
    };
}
