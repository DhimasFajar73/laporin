/* ============================================================ */
/* ANGKA BERGULIR: tiap digit berputar ke angka barunya. Hanya  */
/* transform yang bergerak, lalu isinya kembali jadi teks biasa.*/
/* ============================================================ */
const urut = (dari, ke) => Array.from({ length: ke - dari + 1 }, (_, i) => (dari + i) % 10);

/**
 * @param {HTMLElement} el
 * @param {string} teks angka yang sudah diformat
 * @param {string} lama angka sebelumnya; kosong berarti baru muncul
 */
export function gulirAngka(el, teks, lama = '', durasi = 1100) {
    el.gulir?.forEach((satu) => satu.cancel());
    el.gulir = null;
    if (matchMedia('(prefers-reduced-motion: reduce)').matches || document.hidden || teks === lama) {
        el.textContent = teks;
        return;
    }

    const kolom = [];
    const isi = [...teks].map((huruf, i) => {
        if (!/\d/.test(huruf)) return huruf;
        const ke = Number(huruf);
        const dulu = lama.at(i - teks.length);
        const dari = /\d/.test(dulu ?? '') && lama.length >= teks.length - i ? Number(dulu) : null;
        if (dari === ke) return huruf;

        // Muncul pertama kali: digit paling kiri naik langsung, sisanya berputar satu kali penuh.
        const deret = dari !== null ? urut(Math.min(dari, ke), Math.max(dari, ke)) : urut(0, i && ke < 5 ? ke + 10 : ke);
        if (deret.length < 2) return huruf;
        const digit = document.createElement('span');
        digit.className = 'g-digit';
        digit.innerHTML = `<span>${huruf}</span><i>${deret.join('\n')}</i>`;
        kolom.push([digit.lastChild, deret.length, dari !== null && dari > ke]);

        return digit;
    });
    if (!kolom.length) {
        el.textContent = teks;
        return;
    }

    const utuh = document.createElement('span');
    utuh.className = 'sr-only';
    utuh.textContent = teks;
    const tampak = document.createElement('span');
    tampak.setAttribute('aria-hidden', 'true');
    tampak.append(...isi);
    el.replaceChildren(utuh, tampak);

    el.gulir = kolom.map(([i, banyak, turun], n) => {
        const ujung = `translateY(${(-100 * (banyak - 1)) / banyak}%)`;
        return i.animate({ transform: turun ? [ujung, 'none'] : ['none', ujung] }, { duration: durasi + n * 90, easing: 'cubic-bezier(.16, 1, .3, 1)', fill: 'both' });
    });
    el.gulir.at(-1).onfinish = () => {
        el.gulir = null;
        el.textContent = teks;
    };
}
