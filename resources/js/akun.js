/* ============================================================ */
/* AKUN: Profil, ganti password, dan Notifikasi. Pengiriman     */
/* form memakai js/laporan.js. Gaya ada di css/akun.css.        */
/* ============================================================ */
import { $, $$, CONFIRMATIONS, RULES, text, toast } from './laporan';
import { passwordChecks, phoneMessage, validEmail } from './users';

const MAKS_FOTO = 2 * 1024 * 1024;
const token = () => $('meta[name="csrf-token"]')?.content ?? '';
const kirim = (url, method = 'POST') => fetch(url, { method, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token(), 'X-Requested-With': 'XMLHttpRequest' } })
    .then(async (jawaban) => {
        const isi = await jawaban.json().catch(() => ({}));
        if (!jawaban.ok) throw new Error(isi.message);

        return isi;
    });

function galatFoto(berkas) {
    if (!berkas) return 'Pilih foto dulu.';
    if (!/^image\/(jpeg|png|webp)$/.test(berkas.type)) return 'Berkas ini bukan foto. Pilih JPG, PNG, atau WebP.';

    return berkas.size > MAKS_FOTO ? `Foto ini ${(berkas.size / 1048576).toFixed(1).replace('.', ',')} MB. Pilih yang paling besar 2 MB.` : '';
}

Object.assign(RULES, {
    'ganti-sandi': (form) => {
        const lama = form.elements.password_lama.value;
        const [baru, ulang] = passwordChecks(form, 'password');
        if (!baru[1] && lama === form.elements.password.value) baru[1] = 'Password baru harus berbeda dari yang sekarang.';

        return [['password_lama', lama ? '' : 'Isi password yang sekarang.'], baru, ulang];
    },
    'data-diri': (form) => {
        const email = text(form, 'email');
        const lahir = form.elements.tanggal_lahir;

        return [
            ['email', email && !validEmail(email) ? 'Tulis email lengkap, misalnya nama@perusahaan.com.' : ''],
            ['nomor_telepon', phoneMessage(text(form, 'nomor_telepon'))],
            ['tanggal_lahir', lahir.value && lahir.value > lahir.max ? 'Tanggal lahir harus sebelum hari ini.' : ''],
        ];
    },
    foto: (form) => [['foto_profil', galatFoto(form.elements.foto_profil.files[0])]],
});

Object.assign(CONFIRMATIONS, {
    'hapus-foto': () => ({ title: 'Hapus foto profil?', body: 'Inisial nama Anda tampil sebagai gantinya.', button: 'Hapus foto', danger: true }),
    'putus-telegram': () => ({ title: 'Putuskan Telegram?', body: 'Kabar laporan tidak lagi dikirim ke Telegram. Di aplikasi tetap muncul.', button: 'Putuskan', danger: true }),
});

/* ---------- Popup yang isinya sudah ada di halaman ---------- */
function initPanel() {
    document.addEventListener('click', ({ target }) => {
        const pembuka = target.closest('[data-buka]');
        if (pembuka) document.getElementById(pembuka.dataset.buka)?.showModal();
        else if (target.matches('dialog.l-sheet[id]') || target.closest('dialog.l-sheet[id] [data-tutup]')) target.closest('dialog').close();
    });
    $('[data-buka-awal]')?.showModal();
}

/* ---------- Data diri: Simpan aktif hanya bila ada perubahan ---------- */
function initDataDiri() {
    const form = $('[data-periksa="data-diri"]');
    if (!form) return;

    const isian = $$('[data-asal]', form);
    const cek = () => {
        const berubah = isian.some((satu) => satu.value !== satu.dataset.asal);
        $('[data-simpan-ubah]', form).disabled = !berubah;
        $('[data-batal-ubah]', form).hidden = !berubah;
    };
    form.addEventListener('input', cek);
    $('[data-batal-ubah]', form).addEventListener('click', () => {
        isian.forEach((satu) => {
            satu.value = satu.dataset.asal;
            satu.dispatchEvent(new Event('input', { bubbles: true }));
        });
    });
    cek();
}

/* ---------- Foto: pratinjau sebelum disimpan ---------- */
function initFoto() {
    const form = document.getElementById('form-foto');
    if (!form) return;

    const input = form.elements.foto_profil;
    const pratinjau = $('[data-pratinjau-foto]', form);
    const asal = pratinjau.innerHTML;
    const simpan = $('[data-simpan-foto]');

    input.addEventListener('change', () => {
        const berkas = input.files[0];
        const galat = berkas ? galatFoto(berkas) : '';
        $('[data-galat="foto_profil"]', form).textContent = galat;
        simpan.disabled = !berkas || Boolean(galat);
        pratinjau.innerHTML = asal;
        if (simpan.disabled) return;

        const pembaca = new FileReader();
        pembaca.addEventListener('load', () => {
            if (input.files[0] === berkas) pratinjau.replaceChildren(Object.assign(new Image(), { src: pembaca.result, alt: 'Pratinjau foto baru' }));
        });
        pembaca.readAsDataURL(berkas);
    });
}

/* ---------- Telegram: tautan sekali pakai, lalu menunggu Start ditekan ---------- */
function initTelegram() {
    const panel = document.getElementById('panel-telegram');
    if (!panel) return;

    const tombol = $('[data-tautan-bot]', panel);
    const kata = $('[data-keterangan]', panel);
    const tunggu = (sedang) => {
        $('.p-putar', panel).hidden = !sedang;
        $('.u-kena svg', panel).toggleAttribute('hidden', sedang);
    };
    let pemeriksa = null;
    const berhenti = () => { clearInterval(pemeriksa); pemeriksa = null; };
    const matikan = (pesan) => {
        berhenti();
        tunggu(false);
        tombol.removeAttribute('href');
        tombol.setAttribute('aria-disabled', 'true');
        kata.textContent = pesan;
    };

    document.addEventListener('click', async ({ target }) => {
        if (!target.closest('[data-buka="panel-telegram"]')) return;

        matikan('Menyiapkan tautan');
        try {
            const { url, menit } = await kirim(panel.dataset.tautan);
            if (!panel.open) return;
            const batas = Date.now() + menit * 60000;
            tombol.href = url;
            tombol.removeAttribute('aria-disabled');
            kata.textContent = `Tautan ini hanya untuk Anda dan berlaku ${menit} menit.`;

            berhenti();
            pemeriksa = setInterval(async () => {
                if (Date.now() > batas) return matikan('Tautan sudah kedaluwarsa. Tutup panel ini, lalu hubungkan lagi.');
                if (document.hidden) return;
                const { terhubung } = await kirim(panel.dataset.status, 'GET').catch(() => ({}));
                if (terhubung && pemeriksa) {
                    berhenti();
                    location.reload();
                }
            }, 3000);
        } catch (galat) {
            matikan(galat.message || 'Tautan belum bisa dibuat. Periksa koneksi, lalu coba lagi.');
        }
    });
    tombol.addEventListener('click', () => {
        tunggu(true);
        kata.textContent = 'Menunggu Anda menekan Start di Telegram.';
    });
    panel.addEventListener('close', berhenti);
}

/* ---------- Notifikasi: tandai dibaca tanpa membukanya ---------- */
/** Isi lonceng digambar saat halaman dimuat, jadi disamakan setelah satu kabar ditandai. */
function samakanLonceng(id, belum) {
    $(`.n-pop a[href*="${id}"]`)?.classList.remove('baru');
    $('.app-bell').setAttribute('aria-label', belum ? `Notifikasi, ${belum} belum dibaca` : 'Notifikasi');
    const jumlah = $('.app-pop h2 em');
    if (belum) {
        if (jumlah) jumlah.textContent = `${belum} Baru`;
    } else {
        jumlah?.remove();
        $('.app-bell em')?.remove();
    }
}

function initNotifikasi() {
    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!form.matches('[data-tandai-baca]')) return;

        event.preventDefault();
        event.stopImmediatePropagation();
        const tombol = $('button', form);
        tombol.disabled = true;
        try {
            const { belum } = await kirim(form.action);
            samakanLonceng(form.action.split('/').at(-2), belum);
            // Jumlah di tab dan isi daftar diambil ulang lewat partials/live-search.
            $('.n-daftar select[name="filter"]').dispatchEvent(new Event('change', { bubbles: true }));
        } catch {
            tombol.disabled = false;
            toast('Belum tersimpan', 'Coba lagi setelah koneksi kembali.');
        }
    }, true);
}

export function initAkun() {
    initPanel();
    initDataDiri();
    initFoto();
    initTelegram();
    initNotifikasi();
}
