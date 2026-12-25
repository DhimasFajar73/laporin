/* ============================================================ */
/* KONFIRMASI PASSWORD untuk tindakan berisiko. Markup popup di  */
/* components/konfirmasi-sandi, gaya di css/sandi.css. Server    */
/* tetap memeriksa lewat middleware password.confirm.            */
/* ============================================================ */
import { $, confirmDialog } from './laporan';
import { setelahKeluar } from './gerak';

/**
 * Jenis form yang meminta password. Fungsinya mengembalikan isi popup (boleh {}
 * bila sudah ada di CONFIRMATIONS), atau null bila isian ini tidak berisiko.
 */
export const BERISIKO = {};

const UMUM = { title: 'Simpan perubahan ini?', body: 'Isi password Anda untuk melanjutkan.', button: 'Simpan' };
// Dianggap habis sedikit lebih awal, supaya tidak lewat di tengah pengiriman.
const JEDA = 5000;

const wadah = document.getElementById('konfirmasi-sandi');
let berlakuSampai = Date.now() + Number(wadah?.dataset.sisa ?? 0) * 1000 - JEDA;
let kunciSampai = 0;
const masihBerlaku = () => Date.now() < berlakuSampai;

async function periksa(password) {
    try {
        const jawaban = await fetch(wadah.dataset.url, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').content },
            body: JSON.stringify({ password }),
            signal: AbortSignal.timeout(15000),
        });
        if (jawaban.status === 401 || jawaban.status === 419) return { pesan: 'Sesi Anda berakhir. Muat ulang halaman, lalu login lagi.' };

        const isi = await jawaban.json().catch(() => ({}));
        if (jawaban.ok && isi.berlaku) return { berlaku: isi.berlaku };

        return { pesan: jawaban.status < 500 && isi.message ? isi.message : 'Password belum bisa diperiksa. Coba lagi.', tunggu: isi.tunggu };
    } catch {
        return { pesan: 'Tidak terhubung ke server. Coba lagi.' };
    }
}

function mintaSandi({ title, body, button, danger = false }) {
    return new Promise((resolve) => {
        const dialog = wadah.content.firstElementChild.cloneNode(true);
        const isian = $('input', dialog);
        const galat = $('.l-err', dialog);
        const kirim = $('[type="submit"]', dialog);
        let jam = null;

        $('h2', dialog).textContent = title;
        $('[data-akibat]', dialog).textContent = body;
        kirim.textContent = button;
        kirim.classList.add(danger ? 'red' : 'dark');

        const tandai = (pesan) => {
            galat.textContent = pesan;
            if (pesan) isian.setAttribute('aria-invalid', 'true');
            else isian.removeAttribute('aria-invalid');
        };

        const hitungMundur = () => {
            const sisa = Math.ceil((kunciSampai - Date.now()) / 1000);
            isian.disabled = sisa > 0;
            kirim.disabled = sisa > 0;
            if (sisa > 0) {
                kirim.textContent = `Tunggu ${sisa} detik`;

                return;
            }
            clearInterval(jam);
            tandai('');
            kirim.textContent = button;
            isian.focus();
        };
        const kunci = (pesan) => {
            tandai(pesan);
            clearInterval(jam);
            jam = setInterval(hitungMundur, 1000);
            hitungMundur();
        };

        $('[data-batal]', dialog).addEventListener('click', () => dialog.close());
        isian.addEventListener('input', () => tandai(''));
        $('form', dialog).addEventListener('submit', async (event) => {
            event.preventDefault();
            event.stopPropagation();
            if (kirim.hasAttribute('aria-busy')) return;
            if (!isian.value) {
                tandai('Isi password Anda.');
                isian.focus();

                return;
            }

            kirim.setAttribute('aria-busy', 'true');
            kirim.textContent = 'Memeriksa';
            const { berlaku, pesan, tunggu } = await periksa(isian.value);
            kirim.removeAttribute('aria-busy');
            kirim.textContent = button;

            if (berlaku) berlakuSampai = Date.now() + berlaku * 1000 - JEDA;
            if (tunggu) kunciSampai = Date.now() + tunggu * 1000;
            // Popup ditutup saat memeriksa berarti batal, walau password-nya benar.
            if (!dialog.open) return;
            if (berlaku) {
                dialog.close('ya');

                return;
            }

            isian.value = '';
            if (tunggu) kunci(pesan);
            else {
                tandai(pesan);
                isian.focus();
            }
        });
        dialog.addEventListener('close', () => {
            clearInterval(jam);
            isian.value = '';
            setelahKeluar(() => dialog.remove());
            resolve(dialog.returnValue === 'ya');
        });

        document.body.append(dialog);
        dialog.showModal();
        isian.focus();
        if (kunciSampai > Date.now()) kunci('Terlalu banyak percobaan.');
    });
}

/** Tampilkan konfirmasi yang diperlukan form ini; true bila boleh dikirim. */
export async function setujui(kind, form, konfirmasi) {
    let berisiko = wadah && BERISIKO[kind] ? BERISIKO[kind](form) : null;
    // Server baru saja menolak karena belum dikonfirmasi.
    if (!berisiko && wadah && BERISIKO[kind] && 'wajib' in wadah.dataset) berisiko = {};

    if (!berisiko || masihBerlaku()) {
        if (konfirmasi && !(await confirmDialog(konfirmasi))) return false;
        // Bisa habis selama dialog dibiarkan terbuka.
        if (!berisiko || masihBerlaku()) return true;
    }

    return mintaSandi({ ...UMUM, ...konfirmasi, ...berisiko });
}
