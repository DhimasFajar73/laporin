/* ============================================================ */
/* PEMILIH TANGGAL DAN JAM: pengganti pemilih bawaan browser    */
/* untuk isian date, datetime-local, dan time. Isian aslinya    */
/* tetap ada dan yang dikirim ke server. Gaya di css/pemilih.css.*/
/* ============================================================ */

const $ = (s, w = document) => w.querySelector(s),
    svg = (d) =>
        `<svg viewBox="0 0 256 256" fill="none" stroke="currentColor" stroke-width="20" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${d}"/></svg>`;
const BULAN = 'Januari Februari Maret April Mei Juni Juli Agustus September Oktober November Desember'.split(' ');
const PASANGAN = [
    ['start_date', 'end_date'],
    ['dari', 'sampai'],
    ['tanggal_join', 'tanggal_berakhir_join'],
    ['tanggal_bergabung', 'tanggal_berakhir'],
    ['tanggal_mulai', 'tanggal_selesai'],
];
const dua = (n) => String(n).padStart(2, '0'),
    iso = (d) => `${d.getFullYear()}-${dua(d.getMonth() + 1)}-${dua(d.getDate())}`,
    baca = (s) => {
        const [y, m, d] = s.slice(0, 10).split('-').map(Number);
        return new Date(y, m - 1, d);
    };
const tulis = (v) => {
    if (v.length < 6) return v;
    const d = baca(v);
    return `${d.getDate()} ${BULAN[d.getMonth()].slice(0, 3)} ${d.getFullYear()}` + (v.length > 10 ? `, ${v.slice(11, 16)}` : '');
};
// Tanggal dan jam hari ini menurut WIB, sama dengan server.
const kini = () => new Date(new Date().toLocaleString('en-US', { timeZone: 'Asia/Jakarta' }));
let kal,
    isian,
    tombol,
    lihat,
    fokus,
    tahunan = false,
    jam = '',
    mode = 'tgl';

const pasangan = () => {
    for (const [a, b] of PASANGAN) {
        const k = isian.name === a ? b : isian.name === b ? a : null;
        if (!k) continue;
        const w = isian.closest('form, dialog') || document,
            p = $(`[name="${k}"]`, w) || $(`[data-panel="${k}"]`, w);
        if (p) return { el: p, awal: isian.name === a };
    }
    return null;
};
const segar = (el) => {
    const t = el.nextElementSibling;
    if (!t?.classList.contains('t-isian')) return;
    t.firstChild.textContent = el.value ? tulis(el.value) : el.type === 'time' ? 'Pilih jam' : 'Pilih tanggal';
    t.classList.toggle('kosong', !el.value);
};

function pasang(el) {
    el.dataset.tgl = 1;
    const t = document.createElement('button');
    t.type = 'button';
    t.className = el.className + ' t-isian';
    t.setAttribute('aria-haspopup', 'dialog');
    t.setAttribute('aria-expanded', 'false');
    t.innerHTML = '<span></span>' + svg(el.type === 'time' ? 'M128 32a96 96 0 1 0 .1 0M128 76v52l36 22' : 'M48 56h160v152H48zM48 104h160M88 32v40M168 32v40');
    const label = el.getAttribute('aria-label') || el.labels?.[0]?.innerText.trim() || 'Tanggal';
    t.setAttribute('aria-label', label);
    if (el.disabled) t.disabled = true;
    el.classList.add('t-asli');
    el.tabIndex = -1;
    el.after(t);
    segar(el);
    el.addEventListener('change', () => segar(el));
    // Label membungkus isian: klik label tidak boleh membuka pemilih bawaan.
    t.onclick = (e) => {
        e.preventDefault();
        tombol === t && kal?.matches(':popover-open') ? kal.hidePopover() : buka(el, t);
    };
    el.addEventListener('focus', () => t.focus());
}
function buka(el, t) {
    kal?.remove();
    isian = el;
    tombol = t;
    tahunan = false;
    const hanyaJam = el.type === 'time';
    mode = hanyaJam ? 'jam' : 'tgl';
    jam = hanyaJam ? el.value.slice(0, 5) : el.value.slice(11, 16);
    fokus = el.value && !hanyaJam ? baca(el.value) : kini();
    lihat = new Date(fokus.getFullYear(), fokus.getMonth(), 1);
    kal = document.createElement('div');
    kal.className = 't-kal';
    kal.popover = 'auto';
    kal.setAttribute('role', 'dialog');
    kal.setAttribute('aria-label', t.getAttribute('aria-label'));
    (t.closest('dialog') || document.body).append(kal);
    kal.addEventListener('click', klik);
    kal.addEventListener('keydown', tekan);
    kal.addEventListener('change', (e) => e.stopPropagation());
    kal.addEventListener('input', ketik);
    kal.addEventListener('focusout', (e) => {
        if (e.target.matches('.t-ang input')) tandai();
    });
    const ini = kal,
        iniT = t;
    kal.addEventListener('toggle', (e) => {
        iniT.setAttribute('aria-expanded', e.newState === 'open');
        if (e.newState === 'closed') setTimeout(() => ini.remove(), 400);
    });
    gambar();
    kal.showPopover();
    letak();
    if (mode === 'tgl') $('.t-sel[tabindex="0"]', kal)?.focus({ preventScroll: true });
    else masukJam();
}
function letak() {
    const r = tombol.getBoundingClientRect(),
        t = kal.offsetHeight,
        l = kal.offsetWidth;
    const bawah = r.bottom + 8 + t <= innerHeight - 8;
    kal.style.top = Math.max(8, bawah ? r.bottom + 8 : r.top - 8 - t >= 8 ? r.top - 8 - t : innerHeight - t - 8) + 'px';
    kal.style.left = Math.max(8, Math.min(r.left, innerWidth - l - 8)) + 'px';
}
const tab = () =>
    isian.type !== 'datetime-local'
        ? ''
        : `<div class="t-tab"><button type="button" data-mode="tgl" aria-pressed="${mode === 'tgl'}">${isian.value ? tulis(isian.value.slice(0, 10)) : 'Tanggal'}</button><button type="button" data-mode="jam" aria-pressed="${mode === 'jam'}">${jam || 'Jam'}</button></div>`;
// Di perangkat sentuh isian angka tidak difokuskan, supaya keyboard tidak menutupi pilihannya.
const masukJam = () => {
    const a = matchMedia('(hover: hover)').matches ? $('.t-ang input', kal) : $('.t-jm [aria-pressed=true], .t-jm button', kal);
    a?.focus({ preventScroll: true });
    a?.select?.();
};
function gambarJam() {
    const kotak = (n, langkah, jenis) =>
        Array.from({ length: n }, (_, i) => `<button type="button" data-${jenis}="${dua(i * langkah)}">${dua(i * langkah)}</button>`).join('');
    kal.innerHTML =
        tab() +
        `<div class="t-ang"><input inputmode="numeric" maxlength="2" data-ang="j" aria-label="Jam" placeholder="--"><b>:</b><input inputmode="numeric" maxlength="2" data-ang="m" aria-label="Menit" placeholder="--"></div>
      <h4>Jam</h4><div class="t-jm">${kotak(24, 1, 'jj')}</div><h4>Menit</h4><div class="t-jm">${kotak(12, 5, 'mm')}</div>
      <div class="t-kaki">${isian.required ? '' : '<button type="button" data-hapus>Kosongkan</button>'}${isian.type === 'time' ? '' : '<button type="button" data-sekarang>Sekarang</button>'}<button type="button" class="gelap" data-selesai>Selesai</button></div>`;
    tandai();
}
function tandai(kecuali) {
    const [h = '', m = ''] = jam.split(':');
    for (const [k, v] of [
        ['j', h],
        ['m', m],
    ]) {
        const a = $(`[data-ang="${k}"]`, kal);
        if (a && a !== kecuali) a.value = v;
    }
    kal.querySelectorAll('[data-jj]').forEach((b) => b.setAttribute('aria-pressed', b.dataset.jj === h));
    kal.querySelectorAll('[data-mm]').forEach((b) => b.setAttribute('aria-pressed', b.dataset.mm === m));
    const t = $('[data-mode=jam]', kal);
    if (t) t.textContent = jam || 'Jam';
}
function setJam(h, m, kecuali) {
    jam = `${h || '00'}:${m || '00'}`;
    isi(isian.type === 'time' ? jam : isian.value.slice(0, 10) || iso(kini()));
    tandai(kecuali);
}
function ketik(e) {
    e.stopPropagation();
    const a = e.target,
        j = a.dataset.ang === 'j';
    a.value = a.value.replace(/\D/g, '');
    if (!a.value) return;
    const n = Math.min(+a.value, j ? 23 : 59),
        [h, m] = jam.split(':'),
        penuh = a.value.length === 2 || n > (j ? 2 : 5);
    if (penuh) a.value = dua(n);
    setJam(j ? dua(n) : h, j ? m : dua(n), a);
    if (penuh && j) {
        const k = $('[data-ang="m"]', kal);
        k.focus();
        k.select();
    }
}
function gambar(arah = 0) {
    if (mode === 'jam') return gambarJam();
    const y = lihat.getFullYear(),
        b = lihat.getMonth(),
        hari = iso(kini()),
        pilih = isian.value.slice(0, 10),
        p = pasangan(),
        lain = p?.el.value.slice(0, 10) || '';
    const [d1, d2] = pilih && lain ? (p.awal ? [pilih, lain] : [lain, pilih]) : ['', ''],
        rentang = d1 && d1 < d2,
        waktu = isian.type === 'datetime-local';
    let s =
        tab() +
        `<div class="t-atas"><button type="button" class="judul" data-tahunan aria-expanded="${tahunan}">${BULAN[b]} ${y} ${svg('M48 96l80 80 80-80')}</button>${tahunan ? '' : `<button type="button" class="t-geser" data-geser="-1" aria-label="Bulan sebelumnya">${svg('M160 48 80 128l80 80')}</button><button type="button" class="t-geser" data-geser="1" aria-label="Bulan berikutnya">${svg('M96 48l80 80-80 80')}</button>`}</div>`;
    if (tahunan) {
        const tahunIni = kini().getFullYear();
        s += '<div class="t-pilih"><div class="t-thn" data-lenis-prevent>';
        for (let t = tahunIni + 5; t >= 1950; t--) s += `<button type="button" data-tahun="${t}" aria-pressed="${t === y}">${t}</button>`;
        s +=
            '</div><div class="t-tahun">' +
            BULAN.map((n, i) => `<button type="button" data-bulan="${i}" aria-pressed="${i === b}">${n}</button>`).join('') +
            '</div></div>';
    } else {
        s +=
            `<div class="t-kisi" style="${arah ? `--arah:${arah * 22}px` : 'animation:none'}">` +
            ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'].map((n) => `<small>${n}</small>`).join('');
        const awal = new Date(y, b, 1 - ((new Date(y, b, 1).getDay() + 6) % 7)),
            min = isian.min.slice(0, 10),
            max = isian.max.slice(0, 10);
        const f = fokus.getFullYear() === y && fokus.getMonth() === b ? iso(fokus) : iso(new Date(y, b, 1));
        for (let i = 0; i < 42; i++) {
            const d = new Date(awal.getFullYear(), awal.getMonth(), awal.getDate() + i),
                v = iso(d);
            const k = [
                't-sel',
                d.getMonth() !== b && 'luar',
                d.getDay() === 0 && d.getMonth() === b && 'minggu',
                v === hari && 'ini',
                v === pilih && 'pilih',
                v === lain && v !== pilih && 'pasangan',
                rentang && v > d1 && v < d2 && 'antara',
                rentang && v === d1 && 'mulai',
                rentang && v === d2 && 'akhir',
            ]
                .filter(Boolean)
                .join(' ');
            s += `<button type="button" class="${k}" data-hari="${v}" tabindex="${v === f ? 0 : -1}" aria-label="${d.getDate()} ${BULAN[d.getMonth()]} ${d.getFullYear()}" ${v === pilih ? 'aria-pressed="true"' : ''} ${(min && v < min) || (max && v > max) ? 'disabled' : ''}>${d.getDate()}</button>`;
        }
        s += '</div>';
        s += `<div class="t-kaki">${isian.required ? '' : '<button type="button" data-hapus>Kosongkan</button>'}<button type="button" data-hariini>Hari ini</button>${waktu ? '<button type="button" class="gelap" data-selesai>Selesai</button>' : ''}</div>`;
    }
    kal.innerHTML = s;
    $('.t-thn [aria-pressed=true]', kal)?.scrollIntoView({ block: 'center' });
}
function isi(v) {
    isian.value = v && isian.type === 'datetime-local' ? `${v}T${jam || '00:00'}` : v;
    isian.dispatchEvent(new Event('input', { bubbles: true }));
    isian.dispatchEvent(new Event('change', { bubbles: true }));
    segar(isian);
}
function pilihHari(v) {
    isi(v);
    fokus = baca(v);
    if (isian.type === 'datetime-local') {
        if (!jam) {
            const k = kini();
            jam = dua(k.getHours()) + ':' + dua(k.getMinutes());
            isi(v);
        }
        mode = 'jam';
        gambar();
        letak();
        masukJam();
        return;
    }
    const t = tombol;
    kal.hidePopover();
    t.focus();
}
function klik(e) {
    const t = e.target.closest('button');
    if (!t) return;
    const d = t.dataset;
    const [h, m] = jam.split(':');
    if (d.jj) return setJam(d.jj, m);
    if (d.mm) return setJam(h, d.mm);
    if (d.mode) {
        mode = d.mode;
        tahunan = false;
        if (isian.value) lihat = new Date(baca(isian.value).setDate(1));
        gambar();
        letak();
        return mode === 'jam' ? masukJam() : $('.t-sel.pilih, .t-sel[tabindex="0"]', kal)?.focus();
    }
    if ('sekarang' in d) {
        const k = kini();
        isi(iso(k));
        setJam(dua(k.getHours()), dua(k.getMinutes()));
        return gambar();
    }
    if (d.hari) pilihHari(d.hari);
    else if ('hariini' in d) {
        const h = iso(kini());
        if ((!isian.min || h >= isian.min.slice(0, 10)) && (!isian.max || h <= isian.max.slice(0, 10))) pilihHari(h);
    } else if ('hapus' in d) {
        isi('');
        kal.hidePopover();
        tombol.focus();
    } else if ('selesai' in d) {
        kal.hidePopover();
        tombol.focus();
    } else if (d.geser) {
        lihat.setMonth(lihat.getMonth() + +d.geser);
        gambar(+d.geser);
        $(`[data-geser="${d.geser}"]`, kal).focus();
    } else if ('tahunan' in d) {
        tahunan = !tahunan;
        gambar();
        letak();
    } else if (d.tahun) {
        lihat.setFullYear(+d.tahun);
        gambar();
    } else if (d.bulan) {
        lihat.setMonth(+d.bulan);
        tahunan = false;
        gambar();
        letak();
    }
}
function tekan(e) {
    const a = e.target.dataset.ang;
    if (a) {
        const l = { ArrowUp: 1, ArrowDown: -1 }[e.key];
        if (e.key === 'Enter') {
            e.preventDefault();
            kal.hidePopover();
            tombol.focus();
        }
        if (!l) return;
        e.preventDefault();
        const [h, m] = jam.split(':'),
            n = a === 'j' ? 24 : 60,
            v = dua(((+(a === 'j' ? h : m) || 0) + l + n) % n);
        setJam(a === 'j' ? v : h, a === 'j' ? m : v);
        return e.target.select();
    }
    if (!e.target.dataset.hari) return;
    const n = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[e.key],
        bln = { PageUp: -1, PageDown: 1 }[e.key];
    if (!n && !bln) return;
    e.preventDefault();
    const d = baca(e.target.dataset.hari);
    if (n) d.setDate(d.getDate() + n);
    else d.setMonth(d.getMonth() + bln);
    const arah = Math.sign((d.getFullYear() - lihat.getFullYear()) * 12 + d.getMonth() - lihat.getMonth());
    fokus = d;
    lihat = new Date(d.getFullYear(), d.getMonth(), 1);
    gambar(arah);
    $(`[data-hari="${iso(d)}"]`, kal)?.focus();
}

export function initPemilih() {
    // Browser lama tanpa popover tetap memakai pemilih bawaannya.
    if (!('popover' in HTMLElement.prototype)) return;
    const cari = () => document.querySelectorAll('input:is([type=date], [type=datetime-local], [type=time]):not([hidden], [data-tgl])').forEach(pasang);
    cari();
    new MutationObserver(cari).observe(document.body, { childList: true, subtree: true });
}
