/* ============================================================ */
/* JAM DUNIA: WIB tetap utama, satu kota pilihan tampil di      */
/* sebelahnya. Laporan dan shift selalu memakai WIB.            */
/* ============================================================ */
import { ambil, simpan } from './simpanan';

const KOTA = [
    ['Makassar', 'Indonesia, WITA', 'Asia/Makassar'],
    ['Jayapura', 'Indonesia, WIT', 'Asia/Jayapura'],
    ['Tokyo', 'Jepang', 'Asia/Tokyo'],
    ['Seoul', 'Korea Selatan', 'Asia/Seoul'],
    ['Shanghai', 'Tiongkok', 'Asia/Shanghai'],
    ['Hong Kong', 'Hong Kong', 'Asia/Hong_Kong'],
    ['Taipei', 'Taiwan', 'Asia/Taipei'],
    ['Singapura', 'Singapura', 'Asia/Singapore'],
    ['Kuala Lumpur', 'Malaysia', 'Asia/Kuala_Lumpur'],
    ['Bangkok', 'Thailand', 'Asia/Bangkok'],
    ['Ho Chi Minh', 'Vietnam', 'Asia/Ho_Chi_Minh'],
    ['Manila', 'Filipina', 'Asia/Manila'],
    ['New Delhi', 'India', 'Asia/Kolkata'],
    ['Dubai', 'Uni Emirat Arab', 'Asia/Dubai'],
    ['Riyadh', 'Arab Saudi', 'Asia/Riyadh'],
    ['Istanbul', 'Turki', 'Europe/Istanbul'],
    ['London', 'Inggris', 'Europe/London'],
    ['Paris', 'Prancis', 'Europe/Paris'],
    ['Berlin', 'Jerman', 'Europe/Berlin'],
    ['Amsterdam', 'Belanda', 'Europe/Amsterdam'],
    ['Roma', 'Italia', 'Europe/Rome'],
    ['Madrid', 'Spanyol', 'Europe/Madrid'],
    ['Kairo', 'Mesir', 'Africa/Cairo'],
    ['Johannesburg', 'Afrika Selatan', 'Africa/Johannesburg'],
    ['New York', 'Amerika Serikat', 'America/New_York'],
    ['Chicago', 'Amerika Serikat', 'America/Chicago'],
    ['Los Angeles', 'Amerika Serikat', 'America/Los_Angeles'],
    ['Toronto', 'Kanada', 'America/Toronto'],
    ['Meksiko', 'Meksiko', 'America/Mexico_City'],
    ['Sao Paulo', 'Brasil', 'America/Sao_Paulo'],
    ['Sydney', 'Australia', 'Australia/Sydney'],
    ['Perth', 'Australia', 'Australia/Perth'],
    ['Auckland', 'Selandia Baru', 'Pacific/Auckland'],
];

const format = {},
    bagian = (zona, kini) => {
        const f = (format[zona] ??= new Intl.DateTimeFormat('en-GB', {
            timeZone: zona,
            hourCycle: 'h23',
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
        }));
        return Object.fromEntries(f.formatToParts(kini).map((p) => [p.type, p.value]));
    };
const hitung = (p) => Date.UTC(p.year, p.month - 1, p.day, p.hour, p.minute),
    hari = (p) => Date.UTC(p.year, p.month - 1, p.day);
function lihat(zona) {
    const kini = new Date(),
        a = bagian(zona, kini),
        w = bagian('Asia/Jakarta', kini),
        beda = (hitung(a) - hitung(w)) / 6e4,
        h = Math.floor(Math.abs(beda) / 60),
        m = Math.abs(beda) % 60,
        lama = `${h ? h + ' jam' : ''}${m ? ' ' + m + ' menit' : ''}`.trim();
    return {
        jam: `${a.hour}:${a.minute}`,
        beda: beda ? `${lama} lebih ${beda > 0 ? 'cepat' : 'lambat'}` : 'Sama dengan WIB',
        singkat: beda ? `${beda > 0 ? '+' : '−'}${lama}` : 'sama',
        hari: { 1: 'besok', '-1': 'kemarin' }[(hari(a) - hari(w)) / 864e5] || '',
    };
}
let pilih = null,
    cari = '';

export function initJamDunia() {
    const tombol = document.querySelector('button.app-clock');
    if (!tombol || !('popover' in HTMLElement.prototype)) return;
    const lain = tombol.querySelector('.w-lain');
    pilih = KOTA.find((k) => k[2] === ambil('jam-dunia'));
    const kal = document.createElement('div');
    kal.className = 't-kal w-kal';
    kal.popover = 'auto';
    kal.setAttribute('role', 'dialog');
    kal.setAttribute('aria-label', 'Jam dunia');
    document.body.append(kal);
    function kepala() {
        lain.hidden = !pilih;
        tombol.title = 'Jam dunia';
        if (!pilih) return;
        const l = lihat(pilih[2]),
            isi = `<b>${l.jam}</b><small><span>${pilih[0]}</span><i>${l.hari ? `, ${l.hari}` : `, ${l.singkat}`}</i></small>`;
        if (lain.dataset.isi !== isi) {
            lain.dataset.isi = isi;
            lain.innerHTML = isi;
        }
    }
    function daftar() {
        const q = cari.trim().toLowerCase(),
            ada = KOTA.filter((k) => (k[0] + ' ' + k[1]).toLowerCase().includes(q));
        if (pilih && !q) ada.sort((a, b) => (b === pilih) - (a === pilih));
        kal.querySelector('ul').innerHTML =
            ada
                .map((k) => {
                    const l = lihat(k[2]);
                    return `<li><button type="button" data-zona="${k[2]}" aria-pressed="${k === pilih}"><span><b>${k[0]}</b><small>${k[1]}</small></span><span><b data-j>${l.jam}</b><small data-b>${l.beda}${l.hari ? ', ' + l.hari : ''}</small></span></button></li>`;
                })
                .join('') || '<li class="w-kosong">Kota tidak ditemukan. Coba nama negaranya.</li>';
    }
    function letak() {
        const r = tombol.getBoundingClientRect();
        kal.style.top = r.bottom + 10 + 'px';
        kal.style.left = Math.max(12, Math.min(r.right - 360, innerWidth - 372)) + 'px';
    }
    tombol.addEventListener('click', () => {
        if (kal.matches(':popover-open')) return kal.hidePopover();
        cari = '';
        kal.innerHTML = `<h3>Jam dunia</h3><p>Pilih satu kota untuk ditampilkan di sebelah WIB. Laporan dan shift tetap memakai WIB.</p><input type="search" placeholder="Cari kota atau negara" aria-label="Cari kota atau negara"><ul data-lenis-prevent></ul>${pilih ? '<div class="t-kaki"><button type="button" data-lepas>Tampilkan WIB saja</button></div>' : ''}`;
        daftar();
        kal.showPopover();
        letak();
        if (matchMedia('(hover: hover)').matches) kal.querySelector('input').focus({ preventScroll: true });
    });
    // Klik tombol saat popover terbuka: penutupan otomatis browser jangan langsung dibuka lagi.
    tombol.addEventListener('pointerdown', () => {
        if (kal.matches(':popover-open'))
            tombol.addEventListener(
                'click',
                (e) => {
                    e.stopImmediatePropagation();
                    kal.hidePopover();
                },
                { once: true, capture: true },
            );
    });
    kal.addEventListener('input', (e) => {
        cari = e.target.value;
        daftar();
    });
    kal.addEventListener('click', (e) => {
        const b = e.target.closest('button');
        if (!b) return;
        if ('lepas' in b.dataset) {
            pilih = null;
            simpan('jam-dunia', null);
        } else {
            pilih = KOTA.find((k) => k[2] === b.dataset.zona);
            simpan('jam-dunia', pilih[2]);
        }
        kepala();
        kal.hidePopover();
        tombol.focus();
    });
    addEventListener('resize', () => kal.matches(':popover-open') && letak());
    setInterval(() => {
        if (document.hidden) return;
        kepala();
        if (kal.matches(':popover-open'))
            kal.querySelectorAll('[data-zona]').forEach((b) => {
                const l = lihat(b.dataset.zona),
                    j = b.querySelector('[data-j]');
                if (j.textContent !== l.jam) j.textContent = l.jam;
            });
    }, 1000);
    kepala();
}
