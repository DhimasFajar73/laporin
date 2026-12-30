/* ============================================================ */
/* BAHASA INGGRIS. Hanya dimuat bila dipilih di panel Tampilan. */
/* Kamusnya kamus-en.json: {} mewakili angka atau nama.         */
/* Teks yang diketik pengguna (DATA) dibiarkan apa adanya.      */
/* Dimuat sebagai skrip biasa oleh partials/tampilan supaya     */
/* halaman tidak sempat tampil dalam bahasa Indonesia.          */
/* ============================================================ */
import KAMUS from './kamus-en.json';

(function (K) {
  const DATA = '[data-asli], .c-teks, .c-gel p, .l-desc, .l-kutip, script, style, textarea, code, .t-asli';
  const BULAN = { Januari: 'January', Februari: 'February', Maret: 'March', April: 'April', Mei: 'May', Juni: 'June', Juli: 'July', Agustus: 'August', September: 'September', Oktober: 'October', November: 'November', Desember: 'December', Agu: 'Aug', Agt: 'Aug', Okt: 'Oct', Des: 'Dec', Jan: 'Jan', Feb: 'Feb', Mar: 'Mar', Apr: 'Apr', Jun: 'Jun', Jul: 'Jul', Sep: 'Sep', Nov: 'Nov' };
  const HARI = { Senin: 'Monday', Selasa: 'Tuesday', Rabu: 'Wednesday', Kamis: 'Thursday', Jumat: 'Friday', Sabtu: 'Saturday', Minggu: 'Sunday', Sen: 'Mon', Sel: 'Tue', Rab: 'Wed', Kam: 'Thu', Jum: 'Fri', Sab: 'Sat', Min: 'Sun' };
  const SATUAN = { detik: 'second', menit: 'minute', jam: 'hour', hari: 'day', minggu: 'week', bulan: 'month', tahun: 'year' };
  const b = Object.keys(BULAN).join('|'), h = Object.keys(HARI).join('|');
  const RE_BULAN = new RegExp(`(\\d\\s|^|,\\s|\\s)(${b})(?=\\s\\d|$|,|\\s)`, 'g'), RE_HARI = new RegExp(`(^|[\\s(])(${h})(?=,?\\s\\d|,|$)`, 'g'), RE_TGL = new RegExp(`(^|[^\\p{L}])(${b}|${h})([^\\p{L}]|$)`, 'u');
  const kecil = {}, pola = [], frasa = [];
  const lepas = (s) => s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
  for (const [a, e] of Object.entries(K)) {
    if (a.includes('{}')) { const isi = a.replace(/\{\}/g, '').replace(/[^\p{L}]/gu, ''); if (isi.length > 2) pola.push([isi.length, new RegExp('^' + a.split('{}').map(lepas).join('(.*?)') + '$', 's'), e]); }
    else { kecil[a.toLowerCase()] ??= e; if (/\s/.test(a.trim()) && a.length > 7) frasa.push(a); }
  }
  pola.sort((x, y) => y[0] - x[0]); frasa.sort((x, y) => y.length - x.length);
  const RE_FRASA = new RegExp(`(?<![\\p{L}\\d])(${frasa.map(lepas).join('|')})(?![\\p{L}\\d])`, 'gu');
  const tunggal = (s) => s.replace(/(^|[^\d.,])1 (other lines|users|reports|machines|lines|buildings|days|rows|groups|roles|members|people|hours|minutes|seconds|weeks|months|years|files|shifts|times|sections|permissions|sessions|messages|operators|notifications|rejects|stickers|digits|requirements|attempts left)\b/g, (_, a, n) => `${a}1 ${n === 'people' ? 'person' : n === 'attempts left' ? 'attempt left' : n.slice(0, -1)}`);
  const besar = (a, e) => (/^\p{Lu}/u.test(a) ? e.charAt(0).toUpperCase() + e.slice(1) : /^\p{Ll}/u.test(a) && !/^(LaporIN|QR|CEO|Excel|I\b)/.test(e) ? e.charAt(0).toLowerCase() + e.slice(1) : e);
  const waktu = (s) => s.replace(/\bbeberapa detik yang lalu\b/g, 'a few seconds ago').replace(/\bbaru saja\b/gi, 'just now').replace(/\byang lalu\b/g, 'ago').replace(/\blagi dalam\b/g, 'again in').replace(/(\d+(?:[.,]\d+)?) (detik|menit|jam|hari|minggu|bulan|tahun)(?!\p{L})/gu, (_, n, u) => `${n} ${SATUAN[u]}${n === '1' ? '' : 's'}`).replace(/\bpukul (?=\d)/g, 'at ').replace(/(\d) sampai (?=\d)/g, '$1 to ');
  const tanggal = (s) => (RE_TGL.test(s) ? s.replace(RE_HARI, (_, a, n) => a + HARI[n]).replace(RE_BULAN, (_, a, n) => a + BULAN[n]) : s);
  const simpan = new Map();
  function inti(t, dalam = 0) {
    if (Object.hasOwn(K, t)) return K[t];
    const k = kecil[t.toLowerCase()]; if (k && Object.hasOwn(kecil, t.toLowerCase())) return besar(t, k);
    const w = tanggal(waktu(t)); if (w !== t && !/\p{L}{3,}/u.test(w.replace(/\b(second|minute|hour|day|week|month|year)s?\b|\bago\b|\bto\b|\bat\b|WIB/g, '').replace(new RegExp(Object.values(BULAN).concat(Object.values(HARI)).join('|'), 'g'), ''))) return w;
    if (dalam > 3) return w;
    const kalimat = t.split(/(?<=[.?!]) (?=\p{Lu})/u), cocok = (min, maks) => { for (const [n, re, e] of pola) { if (n < min || n >= maks) continue; const m = t.match(re); if (m && m.slice(1).every((x) => x.length < 160)) { let i = 1; return e.replace(/\{\}/g, () => { const x = m[i++] ?? ''; return x ? isi(x, dalam + 1) : ''; }); } } return null; };
    let c = cocok(12, 1e9); if (c !== null) return c;
    if (kalimat.length > 1) { const y = kalimat.map((x) => isi(x, dalam + 1)); if (y.some((x, i) => x !== kalimat[i])) return y.join(' '); }
    c = cocok(0, 12); if (c !== null) return c;
    const p = t.match(/^(.+?)(, |: | · | — | \| )(.+)$/s); if (p) { const x = isi(p[1], dalam + 1), y = isi(p[3], dalam + 1); if (x !== p[1] || y !== p[3]) return x + p[2] + y; }
    const kurung = t.match(/^(.+?) \((.+)\)$/s); if (kurung) return `${isi(kurung[1], dalam + 1)} (${isi(kurung[2], dalam + 1)})`;
    const angka = t.match(/^([\d.,%+\-/ ]+)(\p{L}.*)$/su); if (angka) { const y = isi(angka[2], dalam + 1); if (y !== angka[2]) return angka[1] + y.charAt(0).toLowerCase() + y.slice(1); }
    const akhir = t.match(/^(.+?)([.:,?!…*]+)$/s); if (akhir) { const y = isi(akhir[1], dalam + 1); if (y !== akhir[1]) return y + akhir[2]; }
    return tanggal(waktu(t.replace(RE_FRASA, (x) => K[x])));
  }
  const isi = (s, dalam) => { const m = s.match(/^(\s*)([\s\S]*?)(\s*)$/); return m[2] ? m[1] + inti(m[2].replace(/\s+/g, ' '), dalam) + m[3] : s; };
  const hasil = new Set();
  function terjemah(s) {
    if (/^\s*(Durasi )?\d+j( \d+m)?\s*$/.test(s)) return s.replace(/(\d)j/, '$1h').replace('Durasi', 'Duration');
    if (!/\p{L}{2}/u.test(s) || s.length > 1500 || hasil.has(s)) return s; let e = simpan.get(s);
    if (e === undefined) { e = tunggal(isi(s)); if (simpan.size > 4000) simpan.clear(); simpan.set(s, e); if (e !== s) hasil.add(e); } return e;
  }
  window.terjemah = terjemah;
  const ATR = ['placeholder', 'aria-label', 'title', 'alt', 'data-judul', 'data-satuan', 'data-l', 'label'];
  const teks = (n) => { if (n.parentElement?.closest(DATA)) return; if (n.parentElement?.matches('.c-daftar small')) { const u = n.data.match(/^(\s*Anda: )?([\s\S]*)$/), c = (u[1] ? 'You: ' : '') + (K[u[2].trim()] ?? u[2]); if (c !== n.data) n.data = c; return; } let e = terjemah(n.data); if (e !== n.data) { if (/^\s/.test(e) && n.previousElementSibling?.textContent.trim() === '1') { e = tunggal('1' + e).slice(1); hasil.add(e); } if (e !== n.data) n.data = e; } };
  const atribut = (el) => { for (const a of ATR) { const v = el.getAttribute(a); if (v) { const e = terjemah(v); if (e !== v) el.setAttribute(a, e); } } };
  function pohon(akar) {
    if (akar.nodeType === 3) return teks(akar); if (akar.nodeType !== 1 && akar.nodeType !== 11) return;
    if (akar.nodeType === 1) atribut(akar);
    const w = document.createTreeWalker(akar, NodeFilter.SHOW_TEXT | NodeFilter.SHOW_ELEMENT); while (w.nextNode()) { const n = w.currentNode; if (n.nodeType === 3) teks(n); else atribut(n); }
  }
  document.documentElement.lang = 'en';
  pohon(document.documentElement); // Judul halaman sudah ada sebelum skrip ini.
  new MutationObserver((c) => { for (const m of c) { if (m.type === 'characterData') teks(m.target); else if (m.type === 'attributes') atribut(m.target); else m.addedNodes.forEach(pohon); } }).observe(document.documentElement, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ATR });
  const N = window.Notification; if (N) { window.Notification = new Proxy(N, { construct: (T, [j, o]) => new T(terjemah(j), { ...o, body: o?.body && terjemah(o.body) }) }); }
})(KAMUS);
