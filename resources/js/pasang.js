/* ============================================================ */
/* PASANG APLIKASI: tombol di menu dan halaman login. Chrome    */
/* dan Edge memasang langsung; browser lain diberi langkahnya.  */
/* Tawaran browser ditangkap di views/partials/aplikasi.        */
/* ============================================================ */
import { $$, openPanel, toast } from './laporan';

// iPad mengaku sebagai Mac, bedanya punya layar sentuh.
const apel = /iPhone|iPad|iPod/.test(navigator.userAgent) || (/Mac/.test(navigator.userAgent) && navigator.maxTouchPoints > 1);
const terpasang = () => matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;

export const perluDipasangDulu = () => apel && !terpasang();

const LANGKAH = apel
    ? [
          ['Buka menu Bagikan', 'Ikon kotak dengan panah ke atas di Safari.'],
          ['Pilih Tambah ke Layar Utama', 'Geser daftarnya ke bawah bila belum terlihat.'],
          ['Tekan Tambah', 'Ikon LaporIN muncul di layar utama.'],
      ]
    : [
          ['Buka menu browser', 'Biasanya tanda titik tiga atau garis tiga di tepi layar.'],
          ['Pilih Tambahkan ke layar utama', 'Di sebagian HP tulisannya Instal aplikasi.'],
          ['Tekan Instal atau Tambahkan', 'Ikon LaporIN muncul di layar utama.'],
      ];

const tunjukkan = () =>
    openPanel(
        'Pasang LaporIN di HP',
        `<ol class="p-langkah">${LANGKAH.map(([judul, isi]) => `<li><b>${judul}</b>${isi}</li>`).join('')}</ol>
        <p class="p-catatan">Kalau halaman ini terbuka di dalam WhatsApp atau Telegram, buka dulu di ${apel ? 'Safari' : 'Chrome'}.</p>`,
        '<button type="button" class="l-btn dark" data-tutup>Mengerti</button>',
    );

async function pasang() {
    const tawaran = window.tawaranPasang;
    if (!tawaran) return tunjukkan();

    // Satu tawaran hanya bisa dipakai sekali; browser mengirim yang baru bila masih bisa dipasang.
    window.tawaranPasang = null;
    await tawaran.prompt();
    await tawaran.userChoice;
    segarkan();
}

// Di laptop tombolnya hanya tampil bila browsernya bisa memasang.
function segarkan() {
    const tampil = !terpasang() && (Boolean(window.tawaranPasang) || apel || matchMedia('(pointer: coarse)').matches);
    $$('[data-pasang]').forEach((el) => { el.hidden = !tampil; });
}

export function initPasang() {
    const tombol = $$('[data-pasang]');
    if (!tombol.length) return;

    tombol.forEach((el) => el.addEventListener('click', () => {
        // Di HP, sb-toggle adalah tombol tutup menu.
        if (document.documentElement.classList.contains('sb-open')) document.getElementById('sb-toggle').click();
        pasang().catch(tunjukkan);
    }));
    window.addEventListener('tawaran-pasang', segarkan);
    window.addEventListener('appinstalled', () => {
        window.tawaranPasang = null;
        $$('[data-pasang]').forEach((el) => { el.hidden = true; });
        toast('LaporIN terpasang', 'Buka dari ikonnya di layar utama.', 'success');
    });
    segarkan();
}
