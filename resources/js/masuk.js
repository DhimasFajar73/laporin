/* ============================================================ */
/* MASUK: login dan lupa password. Pengiriman form memakai      */
/* js/laporan.js, tombol lihat password dari js/users.js.       */
/* ============================================================ */
import { $, RULES, text } from './laporan';

const nikKosong = (form) => ['nik', text(form, 'nik') ? '' : 'Isi NIK Anda.'];

Object.assign(RULES, {
    login: (form) => [nikKosong(form), ['password', form.elements.password.value ? '' : 'Isi password Anda.']],
    'lupa-sandi': (form) => [nikKosong(form)],
});

/** Hitung mundur setelah terlalu banyak percobaan, lalu form dibuka lagi. */
function initKunci(form) {
    const lama = Number(form.dataset.kunci);
    if (!lama) return;

    const kabar = $('[data-kabar-kunci]');
    const bar = $('.mk-sisa i', kabar);
    const tombol = $('button[type="submit"]', form);
    // Memakai jam, karena peramban memperlambat interval di tab yang tidak dilihat.
    const selesai = Date.now() + lama * 1000;
    const jalan = setInterval(() => {
        const sisa = Math.ceil((selesai - Date.now()) / 1000);
        if (sisa > 0) {
            tombol.textContent = `Coba lagi dalam ${sisa} detik`;
            bar.style.transform = `scaleX(${sisa / lama})`;

            return;
        }
        clearInterval(jalan);
        kabar.remove();
        [...form.elements].forEach((el) => { el.disabled = false; });
        tombol.textContent = 'Masuk';
        form.elements[form.elements.nik.value ? 'password' : 'nik'].focus();
    }, 1000);
}

function initCaps(form) {
    const sandi = form.elements.password;
    const tanda = $('[data-caps]', form);
    const periksa = (event) => { tanda.hidden = !event.getModifierState?.('CapsLock'); };
    sandi.addEventListener('keydown', periksa);
    sandi.addEventListener('keyup', periksa);
    sandi.addEventListener('blur', () => { tanda.hidden = true; });
}

export function initMasuk() {
    const nik = $('.mk-nik input');
    if (!nik) return;

    nik.addEventListener('input', () => {
        const rapi = nik.value.toUpperCase().replace(/\s/g, '');
        if (rapi === nik.value) return;
        const posisi = nik.selectionStart - (nik.value.length - rapi.length);
        nik.value = rapi;
        nik.setSelectionRange(posisi, posisi);
    });

    const login = $('form[data-periksa="login"]');
    if (!login) return;
    initKunci(login);
    initCaps(login);
}
