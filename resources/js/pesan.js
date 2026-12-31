/* ============================================================ */
/* PESAN: daftar chat, isi percakapan, lampiran, dan grup.      */
/* Badge dan toast di halaman lain ada di js/chat.js.           */
/* Gaya ada di css/akun.css bagian Pesan.                       */
/* ============================================================ */
import { $, $$, confirmDialog, esc, openPanel, toast } from './laporan';

const MAKS_BERKAS = 5;
const MAKS_UKURAN = 5 * 1024 * 1024;
const JENIS_BERKAS = /\.(jpe?g|png|gif|webp|pdf|docx?|xlsx?|pptx?|txt|csv)$/i;
const TIKET = /LPN-\d{14}-[A-Z0-9]{3}/g;
const TEKAN_LAMA = 480;
const DEKAT_BAWAH = 160;
const LAYAR = window.matchMedia('(max-width: 767px)');
const root = document.documentElement;

let app = null;
let saya = 0;
let dasar = '';
let chats = [];
let termuat = false;
let aktif = null;
let tab = '';
let cari = '';
let cocok = new Map();
let putus = false;
const utas = new Map();
const mengetik = new Map(); // id percakapan => Map(id orang => { nama, habis })

const ikon = (nama, tebal = 'regular') => $('#ikon-pesan').content.querySelector(`[data-ikon="${nama}:${tebal}"]`)?.outerHTML ?? '';
const ubin = (nama, nada) => `<span class="d-ic ${nada}">${ikon(nama, 'duotone')}</span>`;
const kosong = (judul, isi) => `<div class="l-empty"><b>${judul}</b>${isi}</div>`;
const chat = (id) => chats.find((satu) => satu.id === id);
const berhasil = (judul, isi) => toast(judul, isi, 'success');

/* ---------- Server ---------- */
async function api(path, { method = 'GET', body, json } = {}) {
    let jawaban;
    try {
        jawaban = await fetch(dasar + path, {
            method,
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').content,
                ...(json ? { 'Content-Type': 'application/json' } : {}),
            },
            body: json ? JSON.stringify(json) : body,
        });
    } catch {
        aturPutus(true);
        throw new Error('Periksa koneksi, lalu coba lagi.');
    }

    return periksa(jawaban.status, await jawaban.json().catch(() => ({})));
}

function periksa(status, isi) {
    aturPutus(false);
    if (status >= 200 && status < 300) return isi;

    const pesan = {
        401: 'Sesi Anda berakhir. Muat ulang halaman lalu masuk kembali.',
        413: 'Berkasnya terlalu besar untuk server.',
        419: 'Sesi Anda berakhir. Muat ulang halaman lalu masuk kembali.',
        429: 'Terlalu banyak permintaan. Tunggu sebentar lalu coba lagi.',
    }[status] ?? Object.values(isi.errors ?? {})[0]?.[0] ?? (status < 500 && isi.message) ?? '';
    throw Object.assign(new Error(pesan || 'Server sedang bermasalah. Coba lagi sebentar lagi.'), { status });
}

/** Kirim berkas dengan kabar kemajuan (0 sampai 1). fetch() belum bisa melaporkannya. */
const unggah = (path, body, maju) => new Promise((selesai, gagal) => {
    const kirimBerkas = new XMLHttpRequest();
    kirimBerkas.open('POST', dasar + path);
    kirimBerkas.setRequestHeader('Accept', 'application/json');
    kirimBerkas.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    kirimBerkas.setRequestHeader('X-CSRF-TOKEN', $('meta[name="csrf-token"]').content);
    kirimBerkas.upload.addEventListener('progress', (event) => { if (event.lengthComputable) maju(event.loaded / event.total); });
    kirimBerkas.addEventListener('error', () => {
        aturPutus(true);
        gagal(new Error('Periksa koneksi, lalu coba lagi.'));
    });
    kirimBerkas.addEventListener('load', () => {
        let isi = {};
        try { isi = JSON.parse(kirimBerkas.responseText); } catch { /* Bukan JSON: pesannya diambil dari status. */ }
        try { selesai(periksa(kirimBerkas.status, isi)); } catch (galat) { gagal(galat); }
    });
    kirimBerkas.send(body);
});

function aturPutus(nilai) {
    if (putus === nilai) return;
    putus = nilai;
    const bilah = $('.c-putus', app);
    if (bilah) bilah.hidden = !putus;
}

/* ---------- Waktu: selalu WIB, sama dengan server ---------- */
const ZONA = { timeZone: 'Asia/Jakarta' };
const tanggalIso = new Intl.DateTimeFormat('en-CA', ZONA);
const kunciHari = (waktu) => tanggalIso.format(new Date(waktu));
const jam = (waktu) => new Date(waktu).toLocaleTimeString('en-GB', { ...ZONA, hour: '2-digit', minute: '2-digit' });

function namaHari(waktu, panjang = true) {
    const kunci = kunciHari(waktu);
    if (kunci === kunciHari(Date.now())) return 'Hari ini';
    if (kunci === kunciHari(Date.now() - 86400000)) return 'Kemarin';
    const lama = kunci.slice(0, 4) !== kunciHari(Date.now()).slice(0, 4);

    return new Date(waktu).toLocaleDateString('id-ID', { ...ZONA, day: 'numeric', month: panjang ? 'long' : 'short', ...(panjang ? { weekday: 'long' } : {}), ...(lama ? { year: 'numeric' } : {}) });
}
const singkat = (waktu) => (namaHari(waktu) === 'Hari ini' ? jam(waktu) : namaHari(waktu, false));
const ukuran = (byte) => (byte >= 1048576 ? `${(byte / 1048576).toFixed(1).replace('.', ',')} MB` : `${Math.max(1, Math.round(byte / 1024))} KB`);

/* ---------- Avatar ---------- */
const avatar = (orang, kelas = '') => (orang.type === 'group'
    ? `<span class="c-av ${kelas} gelap">${ikon('users-three', 'fill')}</span>`
    : `<span class="c-av ${kelas} ${esc(orang.warna)}">${orang.foto ? `<img src="${esc(orang.foto)}" alt="" data-inisial="${esc(orang.inisial)}" onerror="this.replaceWith(this.dataset.inisial)">` : esc(orang.inisial)}</span>`);

/* ---------- Menu kecil: satu saja yang terbuka ---------- */
let pembuka = null;

function tutupMenu(kembalikanFokus = false) {
    $('.c-menu')?.remove();
    pembuka?.removeAttribute('aria-expanded');
    if (kembalikanFokus) pembuka?.focus({ preventScroll: true });
    pembuka = null;
}

/** Tampilkan menu di dekat tombol atau titik {x, y}. `pilih` menerima nilai data-k. */
function bukaMenu({ isi, tombol = null, titik = null, kanan = false, kelas = '', pilih }) {
    const sudah = tombol?.hasAttribute('aria-expanded');
    tutupMenu();
    if (sudah) return;
    pembuka = tombol;
    tombol?.setAttribute('aria-expanded', 'true');

    const menu = document.createElement('div');
    menu.className = `c-menu ${kelas}`;
    menu.setAttribute('role', 'menu');
    menu.innerHTML = isi;
    document.body.append(menu);

    const kotak = tombol?.getBoundingClientRect() ?? { left: titik.x, right: titik.x, top: titik.y, bottom: titik.y };
    const keAtas = kotak.bottom + menu.offsetHeight + 12 > innerHeight;
    menu.style.left = `${Math.max(12, Math.min(innerWidth - menu.offsetWidth - 12, kanan ? kotak.right - menu.offsetWidth : kotak.left))}px`;
    menu.style.top = `${Math.max(12, keAtas ? kotak.top - menu.offsetHeight - 6 : kotak.bottom + 6)}px`;
    menu.style.transformOrigin = `${kanan ? 'right' : 'left'} ${keAtas ? 'bottom' : 'top'}`;
    $('button', menu)?.focus({ preventScroll: true });

    menu.addEventListener('click', ({ target }) => {
        const nilai = target.closest('[data-k]')?.dataset.k;
        if (!nilai) return;
        tutupMenu();
        pilih(nilai);
    });
    menu.addEventListener('keydown', (event) => {
        const arah = { ArrowDown: 1, ArrowUp: -1 }[event.key];
        if (!arah) return;
        event.preventDefault();
        const semua = $$('button', menu);
        semua[(semua.indexOf(document.activeElement) + arah + semua.length) % semua.length].focus();
    });
}

const butir = (nilai, gambar, kata, merah = false) => `<button type="button" role="menuitem" data-k="${nilai}" ${merah ? 'class="merah"' : ''}>${ikon(gambar)}${kata}</button>`;

/* ---------- Daftar chat ---------- */
const TAB = [['', 'Semua', () => true], ['baru', 'Belum dibaca', (c) => c.unread || c.id === aktif], ['grup', 'Grup', (c) => c.type === 'group']];
const namaCocok = (c) => c.nama.toLowerCase().includes(cari);

function ringkasan(c) {
    const teks = utas.get(c.id)?.draf;
    if (teks && c.id !== aktif) return `<i class="draf">Draf:</i> ${esc(teks)}`;

    const antre = utas.get(c.id)?.antre.findLast((p) => p.gagal);
    if (antre) return `<i class="gagal">Gagal terkirim:</i> ${esc(antre.isi || antre.berkas[0].nama)}`;

    const hasil = cari && !namaCocok(c) ? cocok.get(c.id) : null;
    const pesan = hasil ?? c.last;
    if (!pesan) return 'Belum ada pesan';
    const siapa = pesan.sender_id === saya ? 'Anda: ' : c.type === 'group' && pesan.sender ? `${pesan.sender.split(' ')[0]}: ` : '';

    return esc(siapa + pesan.preview);
}

function gambarDaftar() {
    const jumlahBaru = chats.filter((c) => c.unread).length;
    $('.c-tab', app).innerHTML = TAB.map(([nilai, kata]) => `<button type="button" data-tab="${nilai}" aria-pressed="${tab === nilai}">${kata}${nilai === 'baru' && jumlahBaru ? `<small>${jumlahBaru}</small>` : ''}</button>`).join('');
    if (!termuat) return;

    const tampil = chats
        .filter((c) => (cari ? namaCocok(c) || cocok.has(c.id) : !c.tersembunyi || c.id === aktif && utas.get(c.id)?.antre.length))
        .filter(TAB.find(([nilai]) => nilai === tab)[2]);

    let isi = tampil.map((c) => {
        const waktu = (cari && !namaCocok(c) ? cocok.get(c.id) : c.last)?.waktu;

        return `<li><button type="button" data-c="${c.id}" class="${c.unread ? 'baru' : ''}" ${c.id === aktif ? 'aria-current="true"' : ''}>${avatar(c)}<span><span><b>${esc(c.nama)}</b><time>${waktu ? singkat(waktu) : ''}</time></span><span><small>${ringkasan(c)}</small>${c.dibisukan ? `<i class="c-pin" title="Dibisukan">${ikon('bell-slash')}</i>` : ''}${c.disematkan ? `<i class="c-pin" title="Disematkan">${ikon('push-pin', 'fill')}</i>` : ''}${c.unread ? `<em>${c.unread > 99 ? '99+' : c.unread}</em>` : ''}</span></span></button><button type="button" class="c-titik" data-menu="${c.id}" aria-label="Pilihan chat ${esc(c.nama)}" aria-haspopup="menu">${ikon('dots-three-vertical')}</button></li>`;
    }).join('');

    if (!tampil.length) {
        if (cari) isi = kosong('Tidak ada yang cocok', 'Coba nama atau kata lain.');
        else if (tab === 'baru') isi = kosong('Semua sudah dibaca', 'Tidak ada pesan yang menunggu.');
        else if (tab === 'grup') isi = kosong('Belum ada grup', 'Buat dari tombol Baru di atas.');
        else isi = kosong('Belum ada pesan', 'Mulai dari tombol Baru di atas.');
        isi = `<li>${isi}</li>`;
    }

    // Ditulis hanya bila berubah, supaya fokus dan tekan lama tidak terputus oleh penyegaran berkala.
    const daftar = $('.c-daftar', app);
    if (daftar.isiTerakhir === isi) return;
    const fokus = daftar.contains(document.activeElement) && document.activeElement.dataset.c;
    daftar.isiTerakhir = isi;
    daftar.innerHTML = isi;
    if (fokus) $(`[data-c="${fokus}"]`, daftar)?.focus({ preventScroll: true });
}

async function muatDaftar() {
    const { data } = await api('/percakapan');
    chats = data;
    termuat = true;
    gambarDaftar();
    gambarKepala();
}

let jedaCari = null;
function saring(teks) {
    cari = teks.trim().toLowerCase();
    cocok = new Map();
    gambarDaftar();
    clearTimeout(jedaCari);
    if (cari.length < 2) return;

    const kata = cari;
    jedaCari = setTimeout(async () => {
        const { data } = await api(`/cari?q=${encodeURIComponent(kata)}`).catch(() => ({ data: [] }));
        if (kata !== cari) return;
        cocok = new Map(data.map((satu) => [satu.conversation_id, satu]));
        gambarDaftar();
    }, 350);
}

function menuChat(id, posisi) {
    const c = chat(id);
    if (!c) return;

    bukaMenu({
        ...posisi,
        isi: butir('pin', c.disematkan ? 'push-pin-slash' : 'push-pin', c.disematkan ? 'Lepas sematan' : 'Sematkan chat') + butir('bisu', c.dibisukan ? 'bell' : 'bell-slash', c.dibisukan ? 'Bunyikan chat' : 'Bisukan chat') + butir('hapus', 'trash', 'Hapus chat', true),
        pilih: (nilai) => ({ pin: sematkan, bisu: bisukan, hapus: hapusChat })[nilai](c),
    });
}

async function sematkan(c) {
    const pasang = !c.disematkan;
    try {
        await api(`/percakapan/${c.id}/sematan`, { method: 'PUT', json: { sematkan: pasang } });
        await muatDaftar();
        berhasil(pasang ? 'Chat disematkan' : 'Sematan dilepas', pasang ? `${c.nama} selalu di urutan atas.` : `${c.nama} kembali ke urutan waktu.`);
    } catch (galat) {
        toast(pasang ? 'Belum disematkan' : 'Belum dilepas', galat.message);
    }
}

async function bisukan(c) {
    const diam = !c.dibisukan;
    try {
        await api(`/percakapan/${c.id}/bisu`, { method: 'PUT', json: { bisukan: diam } });
        await muatDaftar();
        window.dispatchEvent(new CustomEvent('chat:badge'));
        berhasil(diam ? 'Chat dibisukan' : 'Chat dibunyikan', diam ? 'Notifikasinya berhenti. Angka belum dibaca tetap bertambah.' : `Notifikasi dari ${c.nama} muncul lagi.`);
    } catch (galat) {
        toast(diam ? 'Belum dibisukan' : 'Belum dibunyikan', galat.message);
    }
}

async function hapusChat(c) {
    const yakin = await confirmDialog({
        title: `Hapus chat ${c.nama}?`,
        body: c.type === 'group'
            ? 'Semua pesan hilang dari daftar Anda saja. Anda tetap anggota, dan grup muncul lagi saat ada pesan baru.'
            : `Semua pesan hilang dari daftar Anda saja. ${c.nama} masih bisa melihatnya.`,
        button: 'Hapus chat',
        danger: true,
    });
    if (!yakin) return;

    try {
        await api(`/percakapan/${c.id}`, { method: 'DELETE' });
        if (aktif === c.id) tutup();
        utas.delete(c.id);
        await muatDaftar();
        window.dispatchEvent(new CustomEvent('chat:badge'));
        berhasil('Chat dihapus', 'Hanya dari daftar Anda.');
    } catch (galat) {
        toast('Belum dihapus', galat.message);
    }
}

/** Klik kanan di komputer, tekan lama di HP. Jari yang bergeser berarti menggulir. */
function initTekanLama(daftar) {
    let jeda = null;
    let mulai = null;
    let tertahan = false;
    const batal = () => clearTimeout(jeda);

    daftar.addEventListener('pointerdown', (event) => {
        tertahan = false;
        const baris = event.target.closest('[data-c]');
        if (!baris || event.pointerType === 'mouse') return;
        mulai = { x: event.clientX, y: event.clientY };
        batal();
        jeda = setTimeout(() => {
            tertahan = true;
            navigator.vibrate?.(12);
            menuChat(Number(baris.dataset.c), { titik: mulai });
        }, TEKAN_LAMA);
    });
    daftar.addEventListener('pointermove', (event) => {
        if (mulai && Math.hypot(event.clientX - mulai.x, event.clientY - mulai.y) > 10) batal();
    });
    ['pointerup', 'pointercancel', 'pointerleave'].forEach((jenis) => daftar.addEventListener(jenis, batal));
    daftar.addEventListener('contextmenu', (event) => {
        const baris = event.target.closest('[data-c]');
        if (!baris) return;
        event.preventDefault();
        if (event.pointerType !== 'touch') menuChat(Number(baris.dataset.c), { titik: { x: event.clientX, y: event.clientY } });
    });
    daftar.addEventListener('click', (event) => {
        // Klik yang mengikuti tekan lama tidak boleh membuka chat atau menutup menunya.
        if (tertahan) {
            tertahan = false;
            event.stopPropagation();

            return;
        }
        const baris = event.target.closest('[data-c]');
        if (baris) buka(Number(baris.dataset.c));
    });
}

/* ---------- Membuka dan menutup percakapan ---------- */
const utasBaru = () => ({ pesan: [], antre: [], berkas: [], draf: '', ubah: null, adaLama: false, dibacaSampai: 0, ditandai: 0, sinkron: 0, termuat: false, baruDari: null, jumlahBaru: 0, rantai: Promise.resolve() });
const utasAktif = () => utas.get(aktif);

function simpanDraf() {
    const t = utasAktif();
    const isian = $('#tulis');
    if (t && isian && !t.ubah) t.draf = isian.value.trim();
}

async function buka(id, catat = true) {
    if (!chat(id) || aktif === id) return;
    simpanDraf();
    if (utasAktif()?.ubah) utasAktif().ubah = null;

    const dariDaftar = aktif === null;
    aktif = id;
    const t = { ...utasBaru(), ...(utas.get(id) ?? {}), pesan: [], termuat: false, ditandai: 0, baruDari: null, jumlahBaru: chat(id).unread };
    utas.set(id, t);
    root.classList.add('c-buka');
    const alamat = `${dasar}?c=${id}`;
    // Di HP percakapan menutupi layar, jadi tombol kembali peramban harus kembali ke daftar.
    if (catat && LAYAR.matches && dariDaftar) history.pushState({ pesan: true }, '', alamat);
    else history.replaceState(history.state, '', alamat);

    gambarKanan();
    gambarDaftar();
    await muatAwal(id);
}

async function muatAwal(id) {
    const t = utas.get(id);
    try {
        const jawaban = await api(`/percakapan/${id}/pesan`);
        if (aktif !== id) return;
        gabung(t, jawaban.data);
        Object.assign(t, { adaLama: jawaban.has_more, dibacaSampai: jawaban.read_up_to, sinkron: jawaban.server_time, termuat: true });

        const orangLain = t.pesan.filter((m) => m.sender_id !== saya && !m.dihapus);
        if (t.jumlahBaru) t.baruDari = orangLain.at(-Math.min(t.jumlahBaru, orangLain.length))?.id ?? null;

        gambarPesan();
        const kotak = $('.c-isi', app);
        const pisah = $('.c-pisah.baru', kotak);
        kotak.scrollTop = pisah ? pisah.offsetTop - 60 : kotak.scrollHeight;
        tandaiBaca();
    } catch (galat) {
        if (aktif !== id) return;
        $('.c-isi', app).innerHTML = `<div class="c-hampa"><b>Pesan belum bisa dimuat</b><p>${esc(galat.message)}</p><button type="button" class="l-btn dark" data-muat-ulang>Coba lagi</button></div>`;
    }
}

function tutup() {
    simpanDraf();
    if (utasAktif()?.ubah) utasAktif().ubah = null;
    aktif = null;
    tutupMenu();
    root.classList.remove('c-buka');
    if (history.state?.pesan) history.back();
    else history.replaceState(null, '', dasar);
    gambarKanan();
    gambarDaftar();
}

/* ---------- Panel kanan ---------- */
function gambarKanan() {
    const kanan = $('.c-kanan', app);
    const c = chat(aktif);

    if (!c) {
        kanan.innerHTML = `<div class="c-hampa">${ubin('chat-circle-dots', 'green')}<b>${chats.length ? 'Pilih pesan di sebelah kiri' : 'Mulai obrolan pertama'}</b><p>${chats.length ? 'Atau tulis ke orang lain.' : 'Kirim pesan ke rekan kerja, atau buat grup untuk satu line.'}</p><button type="button" class="l-btn dark" data-pesan-baru>${ikon('plus')}Pesan baru</button></div>`;

        return;
    }

    const t = utasAktif();
    kanan.innerHTML = `<header class="c-kepala"></header>
        <div class="c-putus" role="status" ${putus ? '' : 'hidden'}>${ikon('wifi-slash')}<span>Koneksi terputus. Pesan yang belum terkirim tetap tersimpan di sini.</span><button type="button" data-sambung>Coba lagi</button></div>
        <div class="c-isi" data-lenis-prevent tabindex="0" aria-label="Isi pesan"><div class="c-dalam"><div class="c-rangka" role="status" aria-label="Memuat pesan"><span class="sk" style="width:34%"></span><span class="sk aku" style="width:26%"></span><span class="sk aku" style="width:40%"></span><span class="sk" style="width:44%"></span></div></div></div>
        <button type="button" class="c-turun" hidden aria-label="Ke pesan terbaru">${ikon('arrow-down')}</button>
        <footer class="c-kaki">
            <div class="c-edit" hidden>${ikon('pencil-simple')}<span>Mengubah pesan</span><button type="button" data-batal-ubah-pesan>Batal</button></div>
            <ul class="c-lampir"></ul>
            <p class="l-err" id="galat-kirim" role="alert"></p>
            <div class="c-tulis">
                <button type="button" class="c-bundar" id="klip" aria-label="Lampirkan" aria-haspopup="menu">${ikon('plus')}</button>
                <input type="file" data-berkas="foto" multiple hidden accept="image/jpeg,image/png,image/gif,image/webp">
                <input type="file" data-berkas="kamera" hidden accept="image/*" capture="environment">
                <input type="file" data-berkas="file" multiple hidden accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv">
                <textarea id="tulis" rows="1" maxlength="4000" placeholder="Tulis pesan" aria-label="Tulis pesan" data-lenis-prevent></textarea>
                <button type="button" class="c-bundar" id="emoji" aria-label="Emoji" aria-expanded="false" aria-controls="panel-emoji">${ikon('smiley')}</button>
                <button type="button" class="c-bundar kirim" id="kirim" aria-label="Kirim">${ikon('paper-plane-right', 'fill')}</button>
            </div>
            <div class="c-emoji" id="panel-emoji" role="group" aria-label="Emoji" hidden></div>
        </footer>`;
    gambarKepala();
    gambarLampiran();

    const tulis = $('#tulis');
    tulis.value = t.draf;
    ukurIsian();

    const kotak = $('.c-isi', kanan);
    kotak.addEventListener('scroll', () => {
        $('.c-turun', kanan).hidden = jarakBawah(kotak) < DEKAT_BAWAH;
        if (kotak.scrollTop < 120) muatLama();
    }, { passive: true });
    tulis.addEventListener('input', ukurIsian);
    // Di HP panel emoji menempati tempat keyboard, jadi keduanya bergantian.
    tulis.addEventListener('focus', () => { if (LAYAR.matches) tutupEmoji(); });
    tulis.addEventListener('input', kabariMengetik);
    tulis.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && utasAktif()?.ubah) batalUbah();
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing && !LAYAR.matches) {
            event.preventDefault();
            kirim();
        }
    });
    tulis.addEventListener('paste', (event) => {
        const berkas = [...event.clipboardData.files];
        if (!berkas.length) return;
        event.preventDefault();
        tambahBerkas(berkas);
    });
    $$('[data-berkas]', kanan).forEach((input) => input.addEventListener('change', () => {
        tambahBerkas([...input.files]);
        input.value = '';
    }));
    if (!LAYAR.matches) tulis.focus({ preventScroll: true });
}

function gambarKepala() {
    const c = chat(aktif);
    const kepala = $('.c-kepala', app);
    if (!c || !kepala) return;

    const isi = `<button type="button" class="l-x c-balik" data-balik aria-label="Kembali ke daftar pesan">${ikon('arrow-left')}</button>${avatar(c)}<div><h2>${esc(c.nama)}</h2><p>${c.type === 'group' ? `${c.anggota} anggota` : esc(c.keterangan ?? '')}</p></div>${c.type === 'group' ? `<button type="button" class="l-btn sm" data-anggota>${ikon('users-three')}<span>Anggota</span></button>` : ''}<button type="button" class="l-x c-titik-k" data-menu="${c.id}" aria-label="Pilihan chat" aria-haspopup="menu">${ikon('dots-three-vertical')}</button>`;
    if (kepala.isiTerakhir === isi) return;
    kepala.isiTerakhir = isi;
    kepala.innerHTML = isi;
}

const jarakBawah = (kotak) => kotak.scrollHeight - kotak.scrollTop - kotak.clientHeight;

function keBawah(halus = false) {
    const kotak = $('.c-isi', app);
    kotak?.scrollTo({ top: kotak.scrollHeight, behavior: halus && !window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'smooth' : 'auto' });
}

function ukurIsian() {
    const tulis = $('#tulis');
    tulis.style.height = 'auto';
    tulis.style.height = `${Math.min(tulis.scrollHeight, 140)}px`;
    const t = utasAktif();
    $('#kirim').disabled = !tulis.value.trim() && (Boolean(t.ubah) || !t.berkas.length);
}

/* ---------- Emoji ---------- */
const emojiTerbuka = () => Boolean($('#panel-emoji:not([hidden])'));

function tutupEmoji(kembalikanFokus = false) {
    if (!emojiTerbuka()) return;
    $('#panel-emoji').hidden = true;
    $('#emoji').setAttribute('aria-expanded', 'false');
    if (kembalikanFokus) $('#tulis').focus({ preventScroll: true });
}

async function bukaEmoji() {
    const panel = $('#panel-emoji');
    let pasangEmoji;
    try {
        ({ pasangEmoji } = await import('./emoji'));
    } catch {
        return toast('Emoji belum bisa dimuat', 'Periksa koneksi, lalu coba lagi.');
    }
    // Percakapannya bisa sudah berganti selama emoji dimuat.
    if (!panel.isConnected) return;

    const kotak = $('.c-isi', app);
    const diBawah = jarakBawah(kotak) < DEKAT_BAWAH;
    $('#tulis').blur();
    pasangEmoji(panel, { ikonCari: ikon('magnifying-glass'), pilih: sisipkan });
    panel.hidden = false;
    $('#emoji').setAttribute('aria-expanded', 'true');
    if (LAYAR.matches) {
        if (diBawah) kotak.scrollTop = kotak.scrollHeight;
    } else $('input', panel).focus({ preventScroll: true });
}

/** Emoji masuk di posisi kursor, menggantikan teks yang sedang dipilih. */
function sisipkan(emoji) {
    const tulis = $('#tulis');
    const { selectionStart: awal, selectionEnd: akhir } = tulis;
    if (tulis.value.length - (akhir - awal) + emoji.length > tulis.maxLength) return;
    tulis.setRangeText(emoji, awal, akhir, 'end');
    tulis.dispatchEvent(new Event('input', { bubbles: true }));
}

const galatKirim = (pesan) => { $('#galat-kirim').textContent = pesan; };

/* ---------- Gelembung ---------- */
// Pesan yang isinya hanya satu sampai tiga emoji ditampilkan besar.
const HANYA_EMOJI = /^(?:\p{Extended_Pictographic}(?:\uFE0F|\p{Emoji_Modifier}|\u200D\p{Extended_Pictographic})*\s*){1,3}$/u;
const bertautan = (teks) => esc(teks).replace(TIKET, (tiket) => `<a href="${dasar}/tiket/${tiket}" target="_blank" rel="noopener">${tiket}</a>`);

function gambarBerkas(berkas, kunci, urutan) {
    if (berkas.gambar) return `<button type="button" class="c-foto" data-foto="${kunci}:${urutan}" aria-label="Lihat ${esc(berkas.nama)}"><img src="${esc(berkas.url)}" alt=""></button>`;
    const jenis = /pdf$/i.test(berkas.nama) ? 'file-pdf' : /(xlsx?|csv)$/i.test(berkas.nama) ? 'file-xls' : 'file-text';
    const isi = `${ikon(jenis, 'duotone')}<span><b>${esc(berkas.nama)}</b><small>${ukuran(berkas.ukuran)}</small></span>`;

    return berkas.url ? `<a class="c-dok" href="${esc(berkas.url)}" download>${isi}</a>` : `<div class="c-dok">${isi}</div>`;
}

function tandaKirim(m, t) {
    if (m.dihapus || m.sender_id !== saya || m.gagal) return '';
    if (m.mengirim) return `<span title="Mengirim">${ikon('clock')}</span>`;

    return m.id <= t.dibacaSampai ? `<span class="dibaca" title="Dibaca">${ikon('checks')}</span>` : `<span title="Terkirim">${ikon('check')}</span>`;
}

function gelembung(m, i, semua, t, grup, baru) {
    const dekat = (a, b) => a && b && a.sender_id === b.sender_id && kunciHari(a.waktu) === kunciHari(b.waktu) && Math.abs(new Date(a.waktu) - new Date(b.waktu)) < 300000;
    const pembatas = m.id === t.baruDari;
    const hariBaru = !semua[i - 1] || kunciHari(semua[i - 1].waktu) !== kunciHari(m.waktu);
    const awal = hariBaru || pembatas || !dekat(semua[i - 1], m);
    const ujung = !dekat(m, semua[i + 1]) || semua[i + 1].id === t.baruDari;
    const aku = m.sender_id === saya;
    const foto = m.lampiran.filter((b) => b.gambar).length;
    const kunci = m.kunci ?? m.id;

    const isi = m.dihapus ? '<p>Pesan dihapus</p>' : [
        foto ? `<div class="c-fotos n${Math.min(foto, 2)}">${m.lampiran.map((b, j) => (b.gambar ? gambarBerkas(b, kunci, j) : '')).join('')}</div>` : '',
        m.lampiran.map((b, j) => (b.gambar ? '' : gambarBerkas(b, kunci, j))).join(''),
        m.isi ? `<p ${HANYA_EMOJI.test(m.isi) ? 'class="c-besar"' : ''}>${bertautan(m.isi)}</p>` : '',
    ].join('');

    return [
        hariBaru ? `<p class="c-pisah"><span>${namaHari(m.waktu)}</span></p>` : '',
        pembatas ? `<p class="c-pisah baru"><span>${t.jumlahBaru} pesan baru</span></p>` : '',
        `<div class="c-baris ${aku ? 'aku' : ''} ${awal ? 'awal' : ''} ${ujung ? 'ujung' : ''} ${baru.has(kunci) ? 'masuk' : ''}">`,
        grup && !aku ? (ujung ? avatar(m, 'mini') : '<span class="c-av mini"></span>') : '',
        `<div class="c-gel ${m.dihapus ? 'hapus' : ''} ${foto && foto === m.lampiran.length && !m.isi ? 'polos' : ''}">`,
        grup && !aku && awal ? `<b class="c-siapa">${esc(m.sender)}</b>` : '',
        isi,
        m.mengirim && m.berkas?.length ? `<div class="c-unggah" data-unggah="${m.kunci}" role="progressbar" aria-label="Mengunggah" aria-valuemin="0" aria-valuemax="100" aria-valuenow="${Math.round((m.maju ?? 0) * 100)}"><i style="transform:scaleX(${m.maju ?? 0})"></i></div>` : '',
        ujung || m.diedit || m.mengirim || m.gagal ? `<small>${m.diedit ? 'Diedit, ' : ''}${jam(m.waktu)}${tandaKirim(m, t)}</small>` : '',
        '</div>',
        !m.dihapus && !m.kunci ? `<button type="button" class="c-opsi" data-opsi="${m.id}" aria-label="Pilihan pesan" aria-haspopup="menu">${ikon('dots-three-vertical')}</button>` : '',
        '</div>',
        m.gagal ? `<p class="c-gagal">${ikon('warning')}Belum terkirim. ${esc(m.gagal)} <button type="button" data-ulang="${m.kunci}">Kirim lagi</button><button type="button" data-buang="${m.kunci}">Hapus</button></p>` : '',
    ].join('');
}

function gambarPesan(baru = new Set()) {
    const t = utasAktif();
    const c = chat(aktif);
    const kotak = $('.c-isi', app);
    if (!t?.termuat || !c || !kotak) return;

    const semua = [...t.pesan, ...t.antre];
    const lama = t.adaLama ? '<div class="c-lama"><i class="p-putar"></i></div>' : '';
    const isi = semua.length
        ? lama + semua.map((m, i) => gelembung(m, i, semua, t, c.type === 'group', baru)).join('')
        : `<div class="c-hampa">${avatar(c, 'besar')}<b>${esc(c.nama)}</b><p>Belum ada pesan. Tulis yang pertama di bawah.</p></div>`;

    // Animasi masuk tidak ikut dibandingkan, supaya tidak diputar ulang oleh penyegaran berkala.
    const inti = isi.replaceAll(' masuk">', ' ">');
    if (kotak.isiTerakhir === inti) return;
    kotak.isiTerakhir = inti;
    kotak.innerHTML = `<div class="c-dalam">${isi}</div>`;
    gambarMengetik();
}

/* ---------- Sedang mengetik ---------- */
let kabarTerakhir = 0;

/** Paling sering sekali tiap 4 detik, dan hanya bila realtime tersambung. */
function kabariMengetik() {
    const t = utasAktif();
    if (!$('#tulis').value.trim() || t?.ubah || Date.now() - kabarTerakhir < 4000) return;
    if (window.Echo?.connector?.pusher?.connection?.state !== 'connected') return;
    kabarTerakhir = Date.now();
    // Hanya hiasan: bila gagal, percakapan tetap berjalan seperti biasa.
    api(`/percakapan/${aktif}/mengetik`, { method: 'POST' }).catch(() => {});
}

function catatMengetik({ conversation_id: id, actor_id: siapa, actor_name: nama }) {
    if (siapa === saya) return;
    if (!mengetik.has(id)) mengetik.set(id, new Map());
    mengetik.get(id).set(siapa, { nama, habis: Date.now() + 6000 });
    if (id !== aktif) return;
    gambarMengetik(true);
    setTimeout(gambarMengetik, 6100);
}

function gambarMengetik(ikutTurun = false) {
    const kotak = $('.c-isi', app);
    const dalam = $('.c-dalam', kotak ?? app);
    const c = chat(aktif);
    if (!dalam || !c) return;
    const orang = [...(mengetik.get(aktif)?.values() ?? [])].filter((o) => o.habis > Date.now());
    let balon = $('.c-sedang', dalam);
    if (!orang.length) return balon?.remove();

    const nama = orang.map((o) => o.nama).join(', ');
    if (balon?.dataset.siapa === nama) return;
    const turun = jarakBawah(kotak) < DEKAT_BAWAH;
    if (!balon) {
        balon = document.createElement('div');
        balon.className = 'c-baris awal ujung c-sedang';
        dalam.append(balon);
    }
    balon.dataset.siapa = nama;
    balon.innerHTML = `${c.type === 'group' ? '<span class="c-av mini"></span>' : ''}<div class="c-gel">${c.type === 'group' ? `<b class="c-siapa">${esc(nama)}</b>` : ''}<div class="c-ketik" role="img" aria-label="Sedang mengetik"><i></i><i></i><i></i></div></div>`;
    if (ikutTurun && turun) keBawah(true);
}

/** Gambar ulang tanpa menggeser yang sedang dibaca; ikut turun bila memang di bawah. */
function segarkanPesan(baru, paksaTurun = false) {
    const kotak = $('.c-isi', app);
    if (!kotak) return;
    const turun = paksaTurun || jarakBawah(kotak) < DEKAT_BAWAH;
    const posisi = kotak.scrollTop;
    gambarPesan(baru);
    if (turun) keBawah(baru?.size > 0);
    else kotak.scrollTop = posisi;
}

function gabung(t, daftar) {
    const kenal = new Set(t.pesan.map((m) => m.id));
    const baru = daftar.filter((m) => !kenal.has(m.id));
    if (baru.length) t.pesan = [...t.pesan, ...baru].sort((a, b) => a.id - b.id);

    return baru;
}

function terapkanPerubahan(t, daftar) {
    if (!daftar.length) return;
    const menurutId = new Map(daftar.map((m) => [m.id, m]));
    t.pesan = t.pesan.map((m) => menurutId.get(m.id) ?? m);
    if (t.ubah && menurutId.get(t.ubah)?.dihapus) batalUbah();
}

async function muatBaru() {
    const id = aktif;
    const t = utasAktif();
    if (!t?.termuat) return;

    // Mundur sedikit agar pesan yang tersimpan hampir bersamaan tidak terlewat.
    let sesudah = Math.max(0, (t.pesan.at(-1)?.id ?? 0) - 10);
    if (t.adaLama) sesudah = Math.max(sesudah, t.pesan[0].id);

    try {
        let jawaban;
        const baru = new Set();
        do {
            jawaban = await api(`/percakapan/${id}/pesan?after=${sesudah}&since=${t.sinkron}`);
            if (aktif !== id || utasAktif() !== t) return;
            // Pesan sendiri yang masih dikirim ditambahkan oleh kirimkan(), bukan dari sini.
            const mengirim = t.antre.some((p) => p.mengirim);
            gabung(t, jawaban.data.filter((m) => !(mengirim && m.sender_id === saya))).forEach((m) => baru.add(m.id));
            terapkanPerubahan(t, jawaban.changed);
            sesudah = jawaban.data.at(-1)?.id ?? sesudah;
        } while (jawaban.has_more);
        t.dibacaSampai = jawaban.read_up_to;
        t.sinkron = jawaban.server_time;
        segarkanPesan(baru);
        tandaiBaca();
    } catch (galat) {
        // Dikeluarkan dari grup. Galat lain dicoba lagi pada sinkronisasi berikutnya.
        if (galat.status === 403 && aktif === id) {
            tutup();
            utas.delete(id);
            toast('Percakapan ditutup', 'Anda bukan lagi anggota grup ini.');
        }
    }
}

let memuatLama = false;
async function muatLama() {
    const id = aktif;
    const t = utasAktif();
    if (!t?.termuat || !t.adaLama || memuatLama) return;

    memuatLama = true;
    try {
        const jawaban = await api(`/percakapan/${id}/pesan?before=${t.pesan[0].id}`);
        if (aktif !== id || utasAktif() !== t) return;
        const kotak = $('.c-isi', app);
        const tinggi = kotak.scrollHeight;
        const posisi = kotak.scrollTop;
        gabung(t, jawaban.data);
        t.adaLama = jawaban.has_more;
        gambarPesan();
        kotak.scrollTop = posisi + kotak.scrollHeight - tinggi;
    } catch { /* dicoba lagi saat digulir */ } finally {
        memuatLama = false;
    }
}

/** Notifikasi browser untuk chat yang sudah dibaca tidak perlu tertinggal di layar. */
async function tutupNotifikasi(id) {
    const pendaftaran = await navigator.serviceWorker?.getRegistration('/');
    const daftar = await pendaftaran?.getNotifications({ tag: `laporin-chat-${id}` });
    daftar?.forEach((satu) => satu.close());
}

async function tandaiBaca() {
    const id = aktif;
    const t = utasAktif();
    const terakhir = t?.pesan.findLast((m) => m.sender_id !== saya)?.id ?? 0;
    if (!id || document.hidden || terakhir <= t.ditandai) return;

    t.ditandai = terakhir;
    try {
        await api(`/percakapan/${id}/baca`, { method: 'POST', json: { up_to: terakhir } });
        const c = chat(id);
        if (c) c.unread = 0;
        tutupNotifikasi(id).catch(() => {});
        gambarDaftar();
        window.dispatchEvent(new CustomEvent('chat:badge'));
    } catch {
        t.ditandai = 0;
    }
}

/* ---------- Lampiran ---------- */
const bacaGambar = (berkas) => new Promise((selesai) => {
    // CSP hanya mengizinkan gambar dari situs sendiri dan data:, bukan blob:.
    const pembaca = new FileReader();
    pembaca.addEventListener('load', () => selesai(pembaca.result));
    pembaca.addEventListener('error', () => selesai(''));
    pembaca.readAsDataURL(berkas);
});

async function tambahBerkas(daftar) {
    const t = utasAktif();
    if (!daftar.length || !t || t.ubah) return;
    galatKirim('');
    const salahJenis = daftar.find((f) => !JENIS_BERKAS.test(f.name));
    const terlaluBesar = daftar.find((f) => f.size > MAKS_UKURAN);
    if (salahJenis) return galatKirim(`${salahJenis.name} tidak bisa dikirim. Pakai foto, PDF, Office, TXT, atau CSV.`);
    if (terlaluBesar) return galatKirim(`${terlaluBesar.name} lebih dari 5 MB. Kecilkan dulu, lalu pilih lagi.`);
    if (t.berkas.length + daftar.length > MAKS_BERKAS) return galatKirim(`Paling banyak ${MAKS_BERKAS} berkas dalam satu pesan.`);

    const siap = daftar.map((asli) => ({ asli, nama: asli.name, ukuran: asli.size, gambar: asli.type.startsWith('image/'), url: '' }));
    t.berkas.push(...siap);
    await Promise.all(siap.filter((f) => f.gambar).map(async (f) => { f.url = await bacaGambar(f.asli); }));
    if (utasAktif() === t) gambarLampiran();
}

function gambarLampiran() {
    $('.c-lampir', app).innerHTML = utasAktif().berkas.map((f, i) => `<li>${f.url ? `<img src="${f.url}" alt="">` : ikon('file-text', 'duotone')}<span>${esc(f.nama)}</span><button type="button" data-lepas-berkas="${i}" aria-label="Batal lampirkan ${esc(f.nama)}">${ikon('x')}</button></li>`).join('');
    ukurIsian();
}

// Di komputer input kamera sama saja dengan memilih berkas, jadi hanya tampil di perangkat sentuh.
const LAMPIRAN = [['foto', 'image', 'green', 'Foto', 'Dari galeri atau folder'], ['kamera', 'camera', 'sky', 'Kamera', 'Ambil foto sekarang'], ['file', 'file-text', 'violet', 'Dokumen', 'PDF, Word, atau Excel'], ['laporan', 'clipboard-text', 'amber', 'Laporan', 'Kirim tautan nomor tiket']];

function menuLampiran(tombol) {
    const sentuh = window.matchMedia('(pointer: coarse)').matches;
    bukaMenu({
        tombol,
        kelas: 'c-pilih',
        isi: LAMPIRAN.filter(([nilai]) => nilai !== 'kamera' || sentuh).map(([nilai, gambar, nada, kata, ket]) => `<button type="button" role="menuitem" data-k="${nilai}">${ubin(gambar, nada)}<span><b>${kata}</b><small>${ket}</small></span></button>`).join(''),
        pilih: (nilai) => (nilai === 'laporan' ? pilihLaporan() : $(`[data-berkas="${nilai}"]`, app).click()),
    });
}

const kotakCari = (contoh, label) => `<div class="c-cari"><div class="l-search">${ikon('magnifying-glass')}<input class="l-in" type="search" data-cari placeholder="${contoh}" aria-label="${label}" autocomplete="off"></div></div>`;

/** Isi panel yang dicari ke server; jawaban lama yang datang terlambat diabaikan. */
function pencarian(panel, ambil, gambar) {
    const input = $('[data-cari]', panel);
    const hasil = $('[data-hasil]', panel);
    let jeda = null;
    let urutan = 0;
    const muat = async () => {
        const nomor = ++urutan;
        try {
            const { data } = await ambil(input.value.trim());
            if (nomor === urutan) gambar(data, hasil);
        } catch (galat) {
            if (nomor === urutan) hasil.innerHTML = kosong('Belum bisa dimuat', esc(galat.message));
        }
    };
    input.addEventListener('input', () => {
        clearTimeout(jeda);
        jeda = setTimeout(muat, 300);
    });
    muat();
}

const RANGKA_ORANG = '<div class="c-rangka-orang" aria-hidden="true"><span class="sk"></span><div><span class="sk" style="width:60%;height:14px"></span><span class="sk" style="width:85%;height:12px;margin-top:8px"></span></div></div>';
const MEMUAT = `<span class="sr-only" role="status">Memuat</span>${RANGKA_ORANG.repeat(5)}`;

function pilihLaporan() {
    const panel = openPanel('Pilih laporan', `${kotakCari('Cari nomor tiket atau mesin', 'Cari laporan')}<div data-hasil>${MEMUAT}</div>`, '', true);
    pencarian(panel, (q) => api(`/laporan?q=${encodeURIComponent(q)}`), (data, hasil) => {
        hasil.innerHTML = data.length
            ? `<ul class="c-orang c-lap">${data.map((l) => `<li><button type="button" data-tiket="${esc(l.tiket)}">${ubin('clipboard-text', 'netral')}<span><b>${esc(l.mesin)}</b><small>${esc(l.tiket)}</small><span class="status-tag ${esc(l.badge.class)}"><i class="${esc(l.badge.dot)}"></i>${esc(l.badge.label)}</span></span></button></li>`).join('')}</ul>`
            : $('[data-cari]', panel).value ? kosong('Tidak ditemukan', 'Coba nomor tiket atau nama mesin lain.') : kosong('Belum ada laporan', 'Hanya laporan yang boleh Anda buka yang tampil di sini.');
    });
    $('[data-hasil]', panel).addEventListener('click', ({ target }) => {
        const tiket = target.closest('[data-tiket]')?.dataset.tiket;
        const tulis = $('#tulis');
        if (!tiket || !tulis) return;
        panel.close();
        tulis.value = `${tulis.value.trim() ? `${tulis.value.trimEnd()} ` : ''}${tiket} `.slice(0, tulis.maxLength);
        ukurIsian();
        tulis.focus();
    });
}

/* ---------- Kirim, ubah, hapus ---------- */
let nomorAntre = 0;

function kirim() {
    const t = utasAktif();
    const tulis = $('#tulis');
    const isi = tulis.value.trim();
    if (t.ubah) return simpanUbah(isi);
    if (!t.termuat || (!isi && !t.berkas.length)) return;
    // Foto yang masih dibaca belum punya pratinjau, tetapi berkasnya sudah siap dikirim.
    const pesan = {
        kunci: `k${++nomorAntre}`,
        sender_id: saya,
        isi,
        waktu: new Date().toISOString(),
        berkas: t.berkas,
        lampiran: t.berkas,
        setelah: t.pesan.at(-1)?.id ?? 0,
        mengirim: true,
    };
    t.antre.push(pesan);
    Object.assign(t, { berkas: [], draf: '', baruDari: null });
    tulis.value = '';
    galatKirim('');
    gambarLampiran();
    segarkanPesan(new Set([pesan.kunci]), true);
    if (!LAYAR.matches || !emojiTerbuka()) tulis.focus();
    antrekan(aktif, t, pesan);
}

// Dikirim satu per satu supaya urutannya sama dengan urutan menulis.
const antrekan = (id, t, pesan) => { t.rantai = t.rantai.then(() => kirimkan(id, t, pesan)); };

async function kirimkan(id, t, pesan) {
    const body = new FormData();
    if (pesan.isi) body.append('isi', pesan.isi);
    pesan.berkas.forEach((f) => body.append('files[]', f.asli));

    try {
        const alamat = `/percakapan/${id}/pesan`;
        const { data } = pesan.berkas.length
            ? await unggah(alamat, body, (maju) => {
                pesan.maju = maju;
                const bar = $(`[data-unggah="${pesan.kunci}"]`, app);
                bar?.setAttribute('aria-valuenow', Math.round(maju * 100));
                bar?.firstElementChild.style.setProperty('transform', `scaleX(${maju})`);
            })
            : await api(alamat, { method: 'POST', body });
        t.antre = t.antre.filter((p) => p !== pesan);
        gabung(t, [data]);
    } catch (galat) {
        Object.assign(pesan, { mengirim: false, gagal: galat.message });
    }
    if (utasAktif() === t) segarkanPesan();
    if (pesan.gagal) gambarDaftar();
    else muatDaftar().catch(() => {});
}

async function kirimUlang(pesan) {
    const id = aktif;
    const t = utasAktif();
    Object.assign(pesan, { gagal: '', mengirim: true, maju: 0 });
    segarkanPesan();

    // Jawaban server bisa hilang walau pesannya sudah tersimpan; jangan sampai terkirim dua kali.
    try {
        const { data } = await api(`/percakapan/${id}/pesan?after=${pesan.setelah}`);
        const kenal = new Set(t.pesan.map((m) => m.id));
        const sudah = data.find((m) => m.sender_id === saya && !kenal.has(m.id) && (m.isi ?? '') === pesan.isi && m.lampiran.length === pesan.berkas.length);
        if (sudah) {
            t.antre = t.antre.filter((p) => p !== pesan);
            gabung(t, [sudah]);
            if (utasAktif() === t) segarkanPesan();
            muatDaftar().catch(() => {});

            return;
        }
    } catch (galat) {
        Object.assign(pesan, { mengirim: false, gagal: galat.message });
        if (utasAktif() === t) segarkanPesan();

        return;
    }
    antrekan(id, t, pesan);
}

async function sambungkan() {
    await sinkron();
    if (putus) return toast('Belum tersambung', 'Periksa Wi-Fi atau data seluler Anda.');
    const t = utasAktif();
    for (const pesan of t?.antre.filter((p) => p.gagal) ?? []) await kirimUlang(pesan);
}

function mulaiUbah(m) {
    const t = utasAktif();
    if (!t.ubah) t.draf = $('#tulis').value.trim();
    t.ubah = m.id;
    $('.c-edit', app).hidden = false;
    $('#klip').hidden = true;
    $('#tulis').value = m.isi;
    ukurIsian();
    $('#tulis').focus();
}

function batalUbah() {
    const t = utasAktif();
    t.ubah = null;
    $('.c-edit', app).hidden = true;
    $('#klip').hidden = false;
    $('#tulis').value = t.draf;
    galatKirim('');
    ukurIsian();
}

async function simpanUbah(isi) {
    const t = utasAktif();
    const id = t.ubah;
    const tombol = $('#kirim');
    if (!isi || tombol.disabled) return;

    tombol.disabled = true;
    try {
        const { data } = await api(`/pesan/${id}`, { method: 'PUT', json: { isi } });
        terapkanPerubahan(t, [data]);
        if (utasAktif() === t) {
            if (t.ubah === id) batalUbah();
            segarkanPesan();
        }
        muatDaftar().catch(() => {});
    } catch (galat) {
        if (utasAktif() !== t) return;
        galatKirim(galat.message);
        ukurIsian();
    }
}

async function hapusPesan(m) {
    const t = utasAktif();
    if (!await confirmDialog({ title: 'Hapus pesan ini untuk semua orang?', body: 'Isi dan lampirannya tidak bisa dikembalikan.', button: 'Hapus pesan', danger: true })) return;
    try {
        const { data } = await api(`/pesan/${m.id}`, { method: 'DELETE' });
        terapkanPerubahan(t, [data]);
        if (utasAktif() === t) segarkanPesan();
        muatDaftar().catch(() => {});
    } catch (galat) {
        toast('Belum dihapus', galat.message);
    }
}

async function salin(teks) {
    try {
        await navigator.clipboard.writeText(teks);
    } catch {
        // Clipboard API hanya ada di HTTPS dan localhost.
        const bantu = Object.assign(document.createElement('textarea'), { value: teks });
        document.body.append(bantu);
        bantu.select();
        document.execCommand('copy');
        bantu.remove();
    }
    berhasil('Teks disalin', teks.slice(0, 60));
}

function menuPesan(tombol) {
    const m = utasAktif().pesan.find((satu) => satu.id === Number(tombol.dataset.opsi));
    if (!m) return;
    const aku = m.sender_id === saya;
    bukaMenu({
        tombol,
        kanan: aku,
        isi: [
            m.isi ? butir('salin', 'copy', 'Salin teks') : '',
            aku && m.isi ? butir('ubah', 'pencil-simple', 'Ubah') : '',
            aku ? butir('hapus', 'trash', 'Hapus untuk semua', true) : '',
            !m.isi && !aku ? butir('buka', 'download-simple', 'Unduh lampiran') : '',
        ].join(''),
        pilih: (nilai) => ({ salin: () => salin(m.isi), ubah: () => mulaiUbah(m), hapus: () => hapusPesan(m), buka: () => m.lampiran.forEach(unduh) })[nilai](),
    });
}

function unduh(berkas) {
    const tautan = Object.assign(document.createElement('a'), { href: berkas.url, download: berkas.nama });
    document.body.append(tautan);
    tautan.click();
    tautan.remove();
}

function lihatFoto(kunci, urutan) {
    const t = utasAktif();
    const f = [...t.pesan, ...t.antre].find((m) => String(m.kunci ?? m.id) === kunci)?.lampiran[urutan];
    if (f) openPanel(f.nama, `<img class="c-penuh" src="${esc(f.url)}" alt="${esc(f.nama)}">`, `<a class="l-btn dark" href="${esc(f.url)}" download="${esc(f.nama)}">${ikon('download-simple')}Unduh</a>`);
}

/* ---------- Orang dan grup ---------- */
const barisOrang = (o, dipilih) => `<li><button type="button" data-orang="${o.id}" ${dipilih ? `aria-pressed="${dipilih.has(o.id)}"` : ''}>${avatar(o)}<span><b>${esc(o.nama)}</b><small>${esc(o.role ?? '')}</small></span>${dipilih ? `<em>${ikon('check')}</em>` : ''}</button></li>`;

/** `grup` membuat grup baru, `tambahKe` menambah orang ke grup {id, nama, anggota}. */
function pilihOrang({ grup = false, tambahKe = null } = {}) {
    const banyak = grup || Boolean(tambahKe);
    const dipilih = new Set();
    let tampil = [];
    const nama = grup ? `<div class="l-field"><label class="l-label" for="nama-grup">Nama grup</label><div class="u-ik">${ikon('users-three')}<input class="l-in" id="nama-grup" maxlength="150" placeholder="Contoh: Tim Line Welding" autocomplete="off"></div><p class="l-err" data-galat-nama role="alert"></p></div>` : '';
    const buatGrup = banyak ? '' : `<button type="button" class="c-buat" data-buat-grup>${ubin('users-three', 'green')}<span><b>Buat grup</b><small>Untuk satu line atau satu shift</small></span>${ikon('caret-right')}</button>`;
    const kaki = banyak ? `<button type="button" class="l-btn" ${tambahKe ? 'data-ke-anggota' : 'data-tutup'}>Batal</button><button type="button" class="l-btn dark" data-selesai disabled></button>` : '';
    const panel = openPanel(tambahKe ? 'Tambah anggota' : grup ? 'Grup baru' : 'Pesan baru', `${nama}${kotakCari('Cari nama, NIK, atau role', 'Cari orang')}${buatGrup}<p class="l-err" data-galat-orang role="alert"></p><div data-hasil>${MEMUAT}</div>`, kaki, true);
    const hasil = $('[data-hasil]', panel);
    const selesai = $('[data-selesai]', panel);

    const gambarTombol = () => {
        if (!selesai) return;
        selesai.disabled = !dipilih.size;
        if (tambahKe) selesai.textContent = dipilih.size ? `Tambah ${dipilih.size} orang` : 'Pilih orangnya';
        else selesai.textContent = dipilih.size ? `Buat grup, ${dipilih.size + 1} anggota` : 'Pilih anggotanya';
    };
    const jalankan = async (tugas) => {
        if (panel.sibuk) return;
        panel.sibuk = true;
        $('[data-galat-orang]', panel).textContent = '';
        try {
            await tugas();
        } catch (galat) {
            $('[data-galat-orang]', panel).textContent = galat.message;
        } finally {
            panel.sibuk = false;
        }
    };
    const mulai = (json) => jalankan(async () => {
        const { data } = await api('/percakapan', { method: 'POST', json });
        if (!chat(data.id)) chats.unshift(data);
        panel.close();
        buka(data.id);
        muatDaftar().catch(() => {});
    });

    pencarian(panel, (q) => api(`/kontak?q=${encodeURIComponent(q)}`), (data) => {
        tampil = data.filter((o) => !tambahKe?.anggota.includes(o.id));
        hasil.innerHTML = tampil.length ? `<ul class="c-orang">${tampil.map((o) => barisOrang(o, banyak ? dipilih : null)).join('')}</ul>` : kosong('Tidak ditemukan', 'Coba nama, NIK, atau role lain.');
    });
    gambarTombol();

    hasil.addEventListener('click', ({ target }) => {
        const tombol = target.closest('[data-orang]');
        if (!tombol) return;
        const id = Number(tombol.dataset.orang);
        if (!banyak) return mulai({ type: 'personal', user_ids: [id] });
        if (!dipilih.delete(id)) dipilih.add(id);
        tombol.setAttribute('aria-pressed', dipilih.has(id));
        gambarTombol();
    });
    $('[data-buat-grup]', panel)?.addEventListener('click', () => pilihOrang({ grup: true }));
    $('[data-ke-anggota]', panel)?.addEventListener('click', lihatAnggota);
    selesai?.addEventListener('click', () => {
        if (tambahKe) {
            return jalankan(async () => {
                await api(`/percakapan/${tambahKe.id}/anggota`, { method: 'POST', json: { user_ids: [...dipilih] } });
                muatDaftar().catch(() => {});
                berhasil('Anggota ditambah', `${dipilih.size} orang masuk ke ${tambahKe.nama}.`);
                lihatAnggota();
            });
        }
        const isian = $('#nama-grup');
        const judul = isian.value.trim();
        $('[data-galat-nama]', panel).textContent = judul ? '' : 'Beri nama grupnya.';
        if (!judul) return isian.focus();
        mulai({ type: 'group', name: judul, user_ids: [...dipilih] });
    });
}

async function lihatAnggota() {
    const c = chat(aktif);
    if (c?.type !== 'group') return;

    let jawaban;
    try {
        jawaban = await api(`/percakapan/${c.id}/anggota`);
    } catch (galat) {
        return toast('Anggota belum bisa dimuat', galat.message);
    }
    const { data, is_admin: admin } = jawaban;
    const baris = (o) => `<li>${avatar(o)}<span><b>${o.id === saya ? 'Anda' : esc(o.nama)}</b><small>${esc(o.role ?? '')}</small></span>${o.admin ? '<i>Admin</i>' : admin && o.id !== saya ? `<button type="button" class="l-btn sm" data-keluarkan="${o.id}">Keluarkan</button>` : ''}</li>`;
    const panel = openPanel(c.nama, `<p class="c-ket">${data.length} anggota${admin ? '' : '. Hanya admin yang bisa menambah atau mengeluarkan orang'}</p>${admin ? `<button type="button" class="c-buat" data-tambah>${ubin('user-plus', 'green')}<span><b>Tambah anggota</b><small>Mereka hanya melihat pesan setelah bergabung</small></span>${ikon('caret-right')}</button>` : ''}<ul class="c-anggota">${data.map(baris).join('')}</ul>`, `<button type="button" class="l-btn p-merah p-penuh" data-keluar>${ikon('sign-out')}Keluar dari grup</button>`, true);

    $('[data-tambah]', panel)?.addEventListener('click', () => pilihOrang({ tambahKe: { id: c.id, nama: c.nama, anggota: data.map((o) => o.id) } }));
    $('.c-anggota', panel).addEventListener('click', async ({ target }) => {
        const id = Number(target.closest('[data-keluarkan]')?.dataset.keluarkan);
        const orang = data.find((o) => o.id === id);
        if (!orang || !await confirmDialog({ title: `Keluarkan ${orang.nama}?`, body: 'Orang ini tidak lagi menerima pesan dari grup.', button: 'Keluarkan', danger: true })) return;
        try {
            await api(`/percakapan/${c.id}/anggota/${id}`, { method: 'DELETE' });
            muatDaftar().catch(() => {});
            lihatAnggota();
        } catch (galat) {
            toast('Belum dikeluarkan', galat.message);
        }
    });
    $('[data-keluar]', panel).addEventListener('click', async () => {
        if (!await confirmDialog({ title: 'Keluar dari grup ini?', body: `${admin ? 'Bila tidak ada admin lain, anggota terlama menjadi admin. ' : ''}Anda harus ditambahkan lagi untuk kembali.`, button: 'Keluar', danger: true })) return;
        try {
            await api(`/percakapan/${c.id}/anggota/${saya}`, { method: 'DELETE' });
            panel.close();
            if (aktif === c.id) tutup();
            utas.delete(c.id);
            await muatDaftar();
            berhasil('Anda keluar', `Pesan dari ${c.nama} tidak lagi diterima.`);
        } catch (galat) {
            toast('Belum keluar', galat.message);
        }
    });
}

/* ---------- Penyegaran ---------- */
const sinkron = () => Promise.all([muatDaftar().catch(() => {}), muatBaru()]);

// Cadangan bila WebSocket mati: sering. Bila tersambung: jarang.
function jadwalkan() {
    const tersambung = window.Echo?.connector?.pusher?.connection?.state === 'connected';
    setTimeout(async () => {
        if (!document.hidden) await sinkron();
        jadwalkan();
    }, tersambung && !putus ? 30000 : 4000);
}

/* ---------- Mulai ---------- */
function initKlik() {
    document.addEventListener('click', ({ target }) => {
        const cari1 = (pemilih) => target.closest(pemilih);
        const opsi = cari1('[data-opsi]');
        const titik = cari1('[data-menu]');
        if (opsi) return menuPesan(opsi);
        if (titik) return menuChat(Number(titik.dataset.menu), { tombol: titik, kanan: true });
        if (cari1('#klip')) return menuLampiran(cari1('#klip'));
        if (cari1('#emoji')) return emojiTerbuka() ? tutupEmoji(true) : bukaEmoji();
        if (!cari1('.c-kaki')) tutupEmoji();
        if (!cari1('.c-menu')) tutupMenu();
        if (!app.contains(target)) return;

        const t = utasAktif();
        const antre = (kunci) => t.antre.find((p) => p.kunci === kunci);
        if (cari1('[data-tab]')) {
            tab = cari1('[data-tab]').dataset.tab;
            gambarDaftar();
        } else if (cari1('[data-pesan-baru]')) pilihOrang();
        else if (cari1('[data-balik]')) tutup();
        else if (cari1('[data-anggota]')) lihatAnggota();
        else if (cari1('[data-sambung]')) sambungkan();
        else if (cari1('[data-muat-ulang]')) muatAwal(aktif);
        else if (cari1('[data-batal-ubah-pesan]')) batalUbah();
        else if (cari1('#kirim')) kirim();
        else if (cari1('.c-turun')) keBawah(true);
        else if (cari1('[data-foto]')) {
            const [kunci, urutan] = cari1('[data-foto]').dataset.foto.split(':');
            lihatFoto(kunci, Number(urutan));
        } else if (cari1('[data-lepas-berkas]')) {
            t.berkas.splice(Number(cari1('[data-lepas-berkas]').dataset.lepasBerkas), 1);
            gambarLampiran();
        } else if (cari1('[data-ulang]')) kirimUlang(antre(cari1('[data-ulang]').dataset.ulang));
        else if (cari1('[data-buang]')) {
            const buang = antre(cari1('[data-buang]').dataset.buang);
            t.antre = t.antre.filter((p) => p !== buang);
            segarkanPesan();
            gambarDaftar();
        }
    });
    document.addEventListener('keydown', ({ key }) => {
        if (key === 'Escape' && $('.c-menu')) tutupMenu(true);
        else if (key === 'Escape') tutupEmoji(true);
    });
    document.addEventListener('scroll', ({ target }) => {
        if (target === document || target.matches?.('.c-isi, .c-daftar')) tutupMenu();
    }, true);
}

function initSeret(kanan) {
    const adaBerkas = (event) => aktif && [...event.dataTransfer.types].includes('Files');
    kanan.addEventListener('dragover', (event) => {
        if (!adaBerkas(event)) return;
        event.preventDefault();
        kanan.classList.add('seret');
    });
    kanan.addEventListener('dragleave', (event) => {
        if (!kanan.contains(event.relatedTarget)) kanan.classList.remove('seret');
    });
    kanan.addEventListener('drop', (event) => {
        if (!adaBerkas(event)) return;
        event.preventDefault();
        kanan.classList.remove('seret');
        tambahBerkas([...event.dataTransfer.files]);
    });
}

/**
 * Keyboard HP. Chrome Android mengecilkan halaman sendiri (interactive-widget di layouts/app.blade.php).
 * Safari iPhone hanya menutupi halaman, jadi tingginya mengikuti bagian yang masih terlihat.
 */
function initKeyboard(kanan) {
    const layar = window.visualViewport;
    let dekat = true;
    // Dicatat saat digulir: setelah halaman mengecil, posisi sebelumnya tidak bisa dihitung lagi.
    kanan.addEventListener('scroll', ({ target }) => {
        if (target.matches('.c-isi')) dekat = jarakBawah(target) < DEKAT_BAWAH;
    }, true);
    const atur = () => {
        // Selisih kecil berasal dari bilah browser, bukan keyboard.
        const tertutup = layar && layar.scale < 1.05 && window.innerHeight - layar.height > 120;
        if (tertutup) {
            kanan.style.setProperty('--atas', `${layar.offsetTop}px`);
            kanan.style.setProperty('--layar', `${layar.height}px`);
        } else {
            kanan.style.removeProperty('--atas');
            kanan.style.removeProperty('--layar');
        }
        if (dekat && $('.c-isi', kanan)) keBawah();
    };
    window.addEventListener('resize', atur);
    layar?.addEventListener('resize', atur);
    layar?.addEventListener('scroll', atur);
}

export async function initPesan() {
    app = $('[data-pesan-app]');
    if (!app) return;
    saya = Number(app.dataset.pesanApp);
    dasar = app.dataset.dasar;
    const alamatAwal = Number(new URLSearchParams(location.search).get('c'));

    initKlik();
    initTekanLama($('.c-daftar', app));
    initSeret($('.c-kanan', app));
    initKeyboard($('.c-kanan', app));
    $('.c-atas input', app).addEventListener('input', ({ target }) => saring(target.value));
    window.addEventListener('chat:updated', ({ detail }) => {
        if (detail?.aksi === 'typing') return catatMengetik(detail);
        // Pesannya sudah datang, jadi titik mengetiknya dihapus.
        mengetik.get(detail?.conversation_id)?.delete(detail.actor_id);
        gambarMengetik();
        sinkron();
    });
    window.addEventListener('online', sinkron);
    // Notifikasi browser diklik saat halaman ini sudah terbuka (lihat public/sw.js).
    navigator.serviceWorker?.addEventListener('message', async ({ data }) => {
        if (!data?.bukaChat) return;
        if (!chat(data.bukaChat)) await muatDaftar().catch(() => {});
        buka(data.bukaChat);
    });
    document.addEventListener('visibilitychange', () => { if (!document.hidden) sinkron(); });
    window.addEventListener('popstate', () => {
        const id = Number(new URLSearchParams(location.search).get('c'));
        if (id) buka(id, false);
        else if (aktif) tutup();
    });
    // Pesan yang belum terkirim hanya ada di halaman ini.
    window.addEventListener('beforeunload', (event) => {
        if ([...utas.values()].some((t) => t.antre.length || t.berkas.length)) event.preventDefault();
    });

    gambarDaftar();
    try {
        await muatDaftar();
        gambarKanan();
        if (chat(alamatAwal)) buka(alamatAwal, false);
    } catch (galat) {
        $('.c-daftar', app).innerHTML = `<li>${kosong('Daftar belum bisa dimuat', esc(galat.message))}</li>`;
    }
    jadwalkan();
}
