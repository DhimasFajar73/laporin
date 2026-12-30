/* ============================================================ */
/* IMPORT mesin, user, dan hasil produksi: pilih file atau       */
/* tempel data, cocokkan kolom, periksa, lalu simpan. Aturannya  */
/* ada di server (App\Support\Impor*); di sini hanya mengurai,   */
/* mencocokkan kolom, dan mencari kunci yang sama.               */
/* ============================================================ */
import { geser, pudar } from './gerak';
import { $, $$, confirmDialog, esc, icon, toast } from './laporan';
import { BERISIKO, setujui } from './sandi';

const MAKS_BARIS = 2000;
const MAKS_FILE = 10 * 1024 * 1024;
const PER_PERIKSA = 250;

const rapi = (teks) => String(teks ?? '').toLowerCase().replace(/[\s_\-./()*:]+/g, ' ').trim();

/** Teks tempelan menjadi baris dan sel. Pemisahnya tab, titik koma, atau koma. */
export function urai(teks) {
    const isi = teks.replace(/\r\n?/g, '\n').replace(/\n+$/, '');
    const awal = isi.split('\n')[0];
    const pemisah = ['\t', ';'].find((tanda) => awal.includes(tanda)) ?? ',';
    const hasil = [[]];
    let sel = '';
    let kutip = false;

    for (let i = 0; i < isi.length; i++) {
        const huruf = isi[i];
        if (kutip) {
            if (huruf !== '"') sel += huruf;
            else if (isi[i + 1] === '"') { sel += '"'; i++; } else kutip = false;
        } else if (huruf === '"' && !sel) kutip = true;
        else if (huruf === pemisah || huruf === '\n') {
            hasil.at(-1).push(sel.trim());
            sel = '';
            if (huruf === '\n') hasil.push([]);
        } else sel += huruf;
    }
    hasil.at(-1).push(sel.trim());

    return hasil;
}

class Galat extends Error {
    constructor(status, pesan) {
        super(pesan);
        this.status = status;
    }
}

async function kirim(url, isi) {
    const berkas = isi instanceof FormData;
    let jawaban;
    try {
        jawaban = await fetch(url, {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').content, ...(berkas ? {} : { 'Content-Type': 'application/json' }) },
            body: berkas ? isi : JSON.stringify(isi),
        });
    } catch {
        throw new Galat(0, 'Tidak terhubung ke server. Coba lagi.');
    }
    const data = await jawaban.json().catch(() => ({}));
    if (jawaban.ok) return data;

    const pertama = Object.values(data.errors ?? {})[0]?.[0];
    if (jawaban.status === 401 || jawaban.status === 419) throw new Galat(jawaban.status, 'Sesi Anda berakhir. Muat ulang halaman, lalu login lagi.');
    if (jawaban.status === 413) throw new Galat(413, 'Ukuran file terlalu besar untuk server ini.');
    throw new Galat(jawaban.status, pertama ?? (jawaban.status < 500 && data.message) ?? 'Server belum bisa memproses. Coba lagi.');
}

/** Riwayat import produksi: satu kali import dibatalkan sekaligus. */
function initBatal() {
    $$('[data-batal-impor]').forEach((form) => form.addEventListener('submit', async (event) => {
        event.preventDefault();
        // Pencegah kirim ganda di layout akan mengunci tombolnya walau popup dibatalkan.
        event.stopPropagation();
        const { sumber, baris } = form.dataset;
        if (!await confirmDialog({ title: 'Batalkan import ini?', body: `${baris} baris dari ${sumber} dihapus dari Hasil Produksi. Data yang diisi operator tidak berubah.`, button: 'Batalkan import', danger: true })) return;
        $('button', form).disabled = true;
        form.submit();
    }));
}

export function initImpor() {
    initBatal();
    const root = $('#impor');
    if (!root) return;

    const C = JSON.parse(root.dataset.atur);
    const KUNCI = Object.keys(C.kolom);
    KUNCI.forEach((kunci) => {
        const kolom = C.kolom[kunci];
        kolom.kenal = [kolom.label, ...kolom.kenal].map(rapi);
        kolom.opsi?.forEach((opsi) => { opsi.kenal = [opsi.nilai, opsi.nama, ...(opsi.kenal ?? [])].map(rapi); });
    });
    const label = (kunci) => C.kolom[kunci].label;
    const wajib = (kunci) => C.wajib.includes(kunci);
    const lain = $$('[data-selain-impor]');
    // Hasil produksi unik menurut mesin, tanggal, dan shift; lainnya menurut satu kode.
    const rekap = C.jenis === 'produksi';
    const kunciUnik = ({ d, h }) => (rekap ? h?.hari && `${h.hari}|${d.shift.toLowerCase()}` : d[C.unik].toLowerCase());
    /** Buka Hasil Produksi di tanggal yang baru disimpan; paling banyak 92 hari, sama dengan batas halamannya. */
    const alamatHasil = () => {
        const tanggal = [...S.tersimpan.keys()].map((kunci) => kunci.split('|')[1]).sort();
        const sampai = tanggal.at(-1);
        const batas = new Date(Date.parse(sampai) - 91 * 864e5).toISOString().slice(0, 10);

        return `${C.url.daftar}?dari=${tanggal[0] > batas ? tanggal[0] : batas}&sampai=${sampai}`;
    };
    const satuan = rekap ? 'baris' : C.jenis;

    const S = { tahap: 'isi', cara: 'berkas', sumber: '', tabel: [], judul: -1, peta: [], baris: [], batas: 20, batasSiap: 10, dibuang: null, pesan: '', selesai: null, tersimpan: new Map(), impor: '', sibuk: '', maju: 0, disentuh: false };

    /* ---------- Mengenali kolom ---------- */
    const kenal = (sel) => KUNCI.find((kunci) => C.kolom[kunci].kenal.includes(rapi(sel)));
    const opsiCocok = (kunci, nilai) => {
        const dicari = rapi(nilai);

        return dicari ? (C.kolom[kunci].opsi ?? []).filter((opsi) => opsi.kenal.includes(dicari)) : [];
    };
    const POLA = {
        email: (nilai) => nilai.includes('@'),
        tel: (nilai) => /^(\+62|62|0)8\d{7,}$/.test(nilai.replace(/[\s-]/g, '')),
        date: (nilai) => /^(\d{4}[-/.]\d{1,2}[-/.]\d{1,2}|\d{1,2}[-/. ]([a-z]{3,}|\d{1,2})[-/. ]\d{4})$/i.test(nilai),
    };
    const mirip = (kunci, nilai) => (C.kolom[kunci].opsi ? opsiCocok(kunci, nilai).length > 0 : POLA[C.kolom[kunci].jenis]?.(nilai) ?? false);

    /** Tanpa judul: kenali dari isinya, sisanya menurut urutan. Pengguna memastikan di langkah berikutnya. */
    function tebak(isi, lebar) {
        const peta = Array(lebar).fill('');
        KUNCI.forEach((kunci) => {
            const kolom = peta.findIndex((terisi, i) => {
                const nilai = isi.slice(0, 20).map((baris) => baris[i]).filter(Boolean);

                return !terisi && nilai.length && nilai.filter((satu) => mirip(kunci, satu)).length >= nilai.length * 0.6;
            });
            if (kolom >= 0) peta[kolom] = kunci;
        });
        const sisa = C.wajib.filter((kunci) => !peta.includes(kunci));

        return peta.map((kunci) => kunci || sisa.shift() || '');
    }

    function salah(pesan) {
        S.pesan = pesan;
        S.tahap = 'isi';
        gambar();
    }

    function muat(mentah, sumber) {
        const tabel = mentah.map((sel, i) => ({ no: i + 1, sel })).filter(({ sel }) => sel.some(Boolean));
        const lebar = tabel.reduce((paling, { sel }) => Math.max(paling, sel.findLastIndex(Boolean) + 1), 0);

        if (!tabel.length) return salah('Tidak ada data yang terbaca.');
        if (lebar < 2) {
            return salah(S.cara === 'tempel'
                ? 'Baru satu kolom yang terbaca. Pilih semua kolomnya di Excel atau Google Sheets, lalu salin lagi. Salinan dari PDF biasanya tidak membawa kolomnya.'
                : 'File ini hanya berisi satu kolom. Pastikan tiap data ada di kolomnya sendiri.');
        }

        // Judul kolom boleh didahului beberapa baris lain, misalnya nama perusahaan.
        S.judul = tabel.slice(0, 6).findIndex(({ sel }) => sel.filter(kenal).length >= 2);
        S.tabel = tabel.map(({ no, sel }) => ({ no, sel: Array.from({ length: lebar }, (_, i) => sel[i] ?? '') }));
        S.sumber = sumber;
        S.pesan = '';

        const isi = S.tabel.slice(S.judul + 1);
        if (!isi.length) return salah('Hanya ada judul kolom, belum ada datanya.');
        if (isi.length > MAKS_BARIS) return salah('Maksimal 2.000 baris sekali import. Bagi datanya dulu.');

        if (S.judul < 0) S.peta = tebak(isi.map(({ sel }) => sel), lebar);
        else {
            const terpakai = new Set();
            S.peta = S.tabel[S.judul].sel.map((sel) => {
                const kunci = kenal(sel);
                if (!kunci || terpakai.has(kunci)) return '';
                terpakai.add(kunci);

                return kunci;
            });
            if (C.wajib.every((kunci) => S.peta.includes(kunci))) return susun();
        }
        S.tahap = 'cocok';
        gambar(true);
    }

    /* ---------- Pemeriksaan ---------- */
    async function susun() {
        const letak = Object.fromEntries(KUNCI.map((kunci) => [kunci, S.peta.indexOf(kunci)]));
        S.baris = S.tabel.slice(S.judul + 1).map(({ no, sel }) => ({
            no,
            d: Object.fromEntries(KUNCI.map((kunci) => [kunci, (letak[kunci] < 0 ? '' : sel[letak[kunci]]).slice(0, 500)])),
            h: null,
            tampil: new Set(),
            perlu: false,
        })).filter(({ d }) => Object.values(d).some(Boolean));
        Object.assign(S, { batas: 20, batasSiap: 10, dibuang: null, selesai: null, tersimpan: new Map(), impor: '', disentuh: false });
        if (!S.baris.length) return salah('Tidak ada data yang terbaca.');

        try {
            await periksa(S.baris, true);
            S.sibuk = '';
            S.tahap = 'periksa';
            gambar(true);
        } catch (galat) {
            S.sibuk = '';
            salah(galat.message);
        }
    }

    /** Kirim baris ke server untuk diperiksa. Jawaban untuk isian yang sudah berubah lagi diabaikan. */
    async function periksa(daftar, tampilkanMaju = false) {
        for (let i = 0; i < daftar.length; i += PER_PERIKSA) {
            const bagian = daftar.slice(i, i + PER_PERIKSA);
            if (tampilkanMaju) {
                S.sibuk = `Memeriksa ${i + bagian.length} dari ${daftar.length} baris`;
                S.tahap = 'sibuk';
                gambar();
            }
            const versi = bagian.map((baris) => { baris.versi = (baris.versi ?? 0) + 1; return baris.versi; });
            const { hasil } = await kirim(C.url.periksa, { baris: bagian.map((baris) => (C.jenis === 'user' ? { no: baris.no, data: baris.d } : baris.d)) });
            bagian.forEach((baris, n) => {
                if (baris.versi !== versi[n]) return;
                baris.h = hasil[n];
                Object.assign(baris.d, Object.fromEntries(Object.entries(hasil[n].tanggal).filter(([, nilai]) => nilai)));
            });
        }
        nilai();
    }

    /** Gabungkan hasil server dengan kunci yang sama di dalam kiriman ini. */
    function nilai() {
        const terlihat = new Map(S.tersimpan);
        const perHari = new Map();
        if (rekap) terlihat.forEach((no, kunci) => perHari.set(kunci.slice(0, kunci.lastIndexOf('|')), { no, shift: !kunci.endsWith('|') }));
        S.baris.forEach((baris) => {
            baris.galat = { ...baris.h?.galat };
            const kunci = kunciUnik(baris);
            if (kunci && !C.bebas.includes(kunci)) {
                if (terlihat.has(kunci)) {
                    if (rekap) baris.galat.tanggal ??= `Mesin, tanggal, dan shift sama dengan baris ${terlihat.get(kunci)}.`;
                    else baris.galat[C.unik] ??= `${label(C.unik)} sama dengan baris ${terlihat.get(kunci)}.`;
                } else terlihat.set(kunci, baris.no);
            }
            if (rekap && kunci) {
                // Jumlah sehari penuh dan jumlah per shift untuk hari yang sama akan terhitung dua kali.
                const lain = perHari.get(baris.h.hari);
                if (!lain) perHari.set(baris.h.hari, { no: baris.no, shift: Boolean(baris.d.shift) });
                else if (lain.shift !== Boolean(baris.d.shift)) baris.galat.shift ??= `Baris ${lain.no} ${lain.shift ? 'memakai shift' : 'tidak memakai shift'} di mesin dan tanggal yang sama. Samakan dulu.`;
            }
            baris.oke = Boolean(baris.h) && !Object.keys(baris.galat).length;
            baris.sama = baris.oke && baris.h.lama && !baris.h.beda.length;
            if (!baris.oke) {
                baris.perlu = true;
                Object.keys(baris.galat).forEach((k) => baris.tampil.add(k));
            }
        });
    }

    const hitung = () => ({
        baru: S.baris.filter((b) => b.oke && !b.h.lama).length,
        ubah: S.baris.filter((b) => b.oke && b.h.lama && !b.sama).length,
        sama: S.baris.filter((b) => b.sama).length,
        kurang: S.baris.filter((b) => !b.oke).length,
        tumpuk: S.baris.filter((b) => b.oke && b.h.tumpuk && !b.sama).length,
    });

    /* ---------- Tampilan ---------- */
    function tahapIsi() {
        const berkas = S.cara === 'berkas';
        const tab = (cara, ikon, nama) => `<button type="button" role="tab" aria-selected="${S.cara === cara}" data-cara="${cara}">${icon(ikon)}<span>${nama}</span></button>`;

        return `<div class="l-two l-atas"><section class="l-card">
            <div class="i-cara" role="tablist" aria-label="Cara memasukkan data">${tab('berkas', 'upload-simple', 'Pilih file')}${tab('tempel', 'copy', 'Tempel data')}</div>
            ${berkas ? `<label class="l-drop i-besar"><span class="d-ic green">${icon('file-xls')}</span><span><b data-nama-file>Pilih atau tarik file ke sini</b><small>.xlsx, .xls, atau .csv, maksimal 10 MB</small></span><input type="file" accept=".xlsx,.xls,.csv" aria-describedby="galat-isi"></label>`
                : `<label class="sr-only" for="tempel">Tempel data dari Excel atau Google Sheets</label><textarea class="i-tempel" id="tempel" spellcheck="false" autocomplete="off" aria-describedby="galat-isi" placeholder="Klik di sini, lalu tempel datanya (Ctrl+V)."></textarea>
                <ol class="i-langkah"><li>Buka Excel atau Google Sheets, lalu blok datanya beserta judul kolomnya.</li><li>Salin dengan Ctrl+C.</li><li>Tempel di kotak di atas. Datanya langsung diperiksa.</li></ol>
                <div class="l-actions" data-manual hidden><button type="button" class="l-btn dark" data-periksa-teks>Periksa data</button></div>`}
            <p class="l-err" id="galat-isi" role="alert">${esc(S.pesan)}</p>
        </section><section class="l-card">
            <div class="l-head"><div><h2>Kolom yang dibaca</h2><p>Urutannya bebas, dan nama yang mirip juga dikenali.</p></div></div>
            <a class="l-btn i-unduh" href="${esc(C.url.contoh)}" download>${icon('download-simple')}<span>Unduh contoh file</span></a>
            <table class="u-kolom"><tbody>${KUNCI.map((kunci) => `<tr><td>${esc(label(kunci))}${wajib(kunci) ? '<em>Wajib</em>' : ''}</td><td>${esc(C.kolom[kunci].ket)}</td></tr>`).join('')}</tbody></table>
        </section></div>`;
    }

    const tahapSibuk = () => `<section class="l-card l-empty" role="status"><b>${esc(S.sibuk)}</b>Belum ada yang disimpan.</section>`;

    function tahapCocok() {
        const isi = S.tabel.slice(S.judul + 1);
        const kurang = C.wajib.filter((kunci) => !S.peta.includes(kunci));

        return `<section class="l-card"><div class="l-head"><div><h2>Cocokkan kolom</h2><p>${S.judul < 0 ? 'Datanya tidak punya judul kolom, jadi ini perkiraan dari isinya. Periksa dulu.' : kurang.length ? 'Ada kolom wajib yang belum dikenali. Pilih isinya di sini.' : 'Pilih isi tiap kolom, lalu periksa datanya.'}</p></div></div>
            <ul class="i-peta">${S.peta.map((kunci, i) => `<li><span><b>${esc((S.judul >= 0 && S.tabel[S.judul].sel[i]) || `Kolom ${i + 1}`)}</b><small data-asli>${esc(isi.slice(0, 3).map(({ sel }) => sel[i]).filter(Boolean).join(', ')) || '-'}</small></span>
                <select class="l-in" data-peta="${i}" aria-label="Isi kolom ${i + 1}"><option value="">Tidak dipakai</option>${KUNCI.map((satu) => `<option value="${satu}" ${satu === kunci ? 'selected' : ''}>${esc(label(satu))}</option>`).join('')}</select></li>`).join('')}</ul>
            <p class="l-err" role="alert">${kurang.length ? `Belum dipilih: ${kurang.map(label).join(', ')}.` : ''}</p>
            <div class="l-actions"><button type="button" class="l-btn" data-ulang>Ganti data</button><button type="button" class="l-btn dark" data-susun ${kurang.length ? 'disabled' : ''}>Periksa ${isi.length} baris</button></div></section>`;
    }

    function opsiHtml(kunci, nilaiKini, kosong) {
        const cocok = opsiCocok(kunci, nilaiKini);
        const pilih = cocok.length === 1 ? cocok[0] : null;
        const satu = (opsi) => `<option value="${esc(opsi.nilai)}" ${opsi === pilih ? 'selected' : ''}>${esc(opsi.nama)}</option>`;
        const { opsi } = C.kolom[kunci];
        const grup = [...new Set(opsi.map((o) => o.grup).filter(Boolean))];

        // Nilai yang tidak dikenali tidak boleh terlihat seperti sudah dikosongkan.
        const salah = nilaiKini && !pilih ? '<option value="" selected disabled hidden>Pilih dulu</option>' : '';

        return `${salah}<option value="">${kosong}</option>${grup.length ? grup.map((nama) => `<optgroup label="${esc(nama)}">${opsi.filter((o) => o.grup === nama).map(satu).join('')}</optgroup>`).join('') + opsi.filter((o) => !o.grup).map(satu).join('') : opsi.map(satu).join('')}`;
    }

    function isian(baris, kunci) {
        const { jenis = 'text', opsi } = C.kolom[kunci];
        const galat = baris.galat[kunci] ?? '';
        const id = `b${baris.no}-${kunci}`;
        const atribut = `class="l-in" id="${id}" data-baris="${baris.no}" data-k="${kunci}" aria-describedby="galat-${id}" ${galat ? 'aria-invalid="true"' : ''}`;
        // Tanggal yang tidak dikenali dan password tidak bisa ditampilkan kembali di kotaknya.
        const isi = (jenis === 'date' && !/^\d{4}-\d{2}-\d{2}$/.test(baris.d[kunci])) || kunci === 'password' ? '' : baris.d[kunci];

        return `<div class="l-field"><label class="l-label" for="${id}">${esc(label(kunci))}${wajib(kunci) ? '' : ' <span>(boleh kosong)</span>'}</label>${opsi
            ? `<select ${atribut}>${opsiHtml(kunci, baris.d[kunci], wajib(kunci) ? 'Pilih dulu' : 'Kosongkan')}</select>`
            : `<input ${atribut} type="${jenis}" autocomplete="off" value="${esc(isi)}">`}<p class="l-err" id="galat-${id}">${esc(galat)}</p></div>`;
    }

    /** Nilai salah yang sama di beberapa baris cukup diperbaiki sekali. */
    function massal(perlu) {
        const kunci = C.kelompok;
        const jumlah = new Map();
        perlu.filter((baris) => baris.galat[kunci]).forEach(({ d }) => jumlah.set(d[kunci], (jumlah.get(d[kunci]) ?? 0) + 1));
        const isi = [...jumlah].filter(([, n]) => n > 1);
        if (!isi.length) return '';

        return `<div class="i-massal">${isi.map(([nilaiSalah, n], i) => `<div><label for="massal-${i}"><span>${nilaiSalah ? `${esc(label(kunci))} "${esc(nilaiSalah)}" belum dikenali` : `${esc(label(kunci))} kosong`}</span><small>Pilih sekali untuk ${n} baris</small></label><select class="l-in" id="massal-${i}" data-massal="${esc(nilaiSalah)}">${opsiHtml(kunci, '', 'Pilih dulu')}</select></div>`).join('')}</div>`;
    }

    const nama = ({ d, h }) => (rekap && h?.sel?.[0][0]) || d[C.inti.find((kunci) => kunci.startsWith('nama'))] || d[C.unik] || 'Tanpa nama';
    const keterangan = ({ h }) => h.beda.map(([apa, dari, ke]) => {
        // Nama tidak boleh ikut diterjemahkan.
        const asli = apa.startsWith('Nama') ? 'data-asli' : '';

        return `<div><span>${esc(apa)}:</span> ${dari ? `<s ${asli}>${esc(dari)}</s> <span>menjadi</span> ` : ''}<span ${asli}>${esc(ke)}</span></div>`;
    }).join('') + (h.catatan ? `<div>${esc(h.catatan)}</div>` : '');

    const kartuBaris = (baris) => `<li data-li="${baris.no}" class="${baris.oke ? 'siap' : ''}"><header><span><b data-asli>${esc(nama(baris))}</b><small>Baris ${baris.no}${baris.h?.lama ? ', memperbarui yang sudah ada' : ''}</small></span><em>${icon('check')}<span>Siap disimpan</span></em><button type="button" class="l-x" data-buang-baris="${baris.no}" aria-label="Buang baris ${baris.no}" title="Buang baris ini">${icon('trash')}</button></header>
        <div class="l-fields">${KUNCI.filter((kunci) => C.inti.includes(kunci) || baris.tampil.has(kunci)).map((kunci) => isian(baris, kunci)).join('')}</div></li>`;

    function barisTabel(baris) {
        const { h, sama } = baris;
        const tanda = h.tumpuk && !sama ? ['tetap', 'Tidak dihitung'] : !h.lama ? ['baru', 'Baru'] : sama ? ['tetap', rekap ? 'Sudah ada' : 'Tidak berubah'] : ['ubah', 'Diperbarui'];
        const rinci = keterangan(baris);

        return `<tr>${h.sel.map(([utama, kecil], i) => `<td ${i ? `data-l="${esc(C.judul[i])}"` : ''}>${i ? `<span>${esc(utama)}</span>` : `<b data-asli>${esc(utama)}</b>`}${kecil ? `<small>${esc(kecil)}</small>` : ''}</td>`).join('')}<td class="st"><span class="i-tag ${tanda[0]}">${tanda[1]}</span></td></tr>${rinci ? `<tr class="i-rinci"><td colspan="${C.judul.length + 1}"><div class="i-beda">${rinci}</div></td></tr>` : ''}`;
    }

    function ringkasan(n) {
        if (S.selesai) {
            const { baru, ubah } = S.selesai;

            return `<div class="i-jadi"><span class="d-ic green g-letup">${icon('check-circle')}</span><div><h2>${baru + ubah} ${satuan} tersimpan</h2><p><span>${rekap ? 'Sudah masuk ke Hasil Produksi.' : `${baru} baru, ${ubah} diperbarui.`}</span>${n.kurang ? ` <span>${n.kurang} baris lagi masih perlu dilengkapi.</span>` : ''}</p></div></div>
                <div class="i-tombol">${baru && C.url.cetak ? `<a class="l-btn dark" href="${esc(C.url.cetak)}">${icon('printer')}<span>Cetak QR ${baru} mesin baru</span></a>` : ''}<a class="l-btn" href="${esc(rekap ? alamatHasil() : C.url.daftar)}">${rekap ? 'Lihat Hasil Produksi' : `Lihat daftar ${C.jenis}`}</a><button type="button" class="l-btn" data-ulang>Import lagi</button></div>`;
        }
        const kotak = (kunci, teks, kelas = '') => `<div class="${kelas}"><b data-n="${kunci}">${n[kunci]}</b><small>${teks}</small></div>`;

        return `<div class="i-sumber"><p><b ${S.cara === 'berkas' ? 'data-asli' : ''}>${esc(S.sumber)}</b> <span>${S.baris.length} baris. Belum ada yang disimpan.</span></p><button type="button" class="l-btn sm" data-cocok>Atur kolom</button><button type="button" class="l-btn sm" data-ulang>Ganti data</button></div>
            <div class="i-angka">${kotak('baru', { user: 'User baru', mesin: 'Mesin baru', produksi: 'Siap disimpan' }[C.jenis], 'baru')}${rekap ? kotak('tumpuk', 'Tidak dihitung') : kotak('ubah', 'Diperbarui')}${kotak('sama', rekap ? 'Sudah ada' : 'Tidak berubah')}${kotak('kurang', 'Perlu dilengkapi', n.kurang ? 'kurang' : '')}</div>`;
    }

    function tahapPeriksa() {
        const n = hitung();
        const perlu = S.baris.filter((baris) => baris.perlu);
        const siap = S.baris.filter((baris) => !baris.perlu);
        const lagi = (kunci, langkah, sisa) => (sisa > 0 ? `<button type="button" class="l-btn i-lagi" data-lagi="${kunci}">Tampilkan ${Math.min(langkah, sisa)} baris lagi</button>` : '');

        return `<div class="u-col"><section class="l-card" aria-live="polite">${ringkasan(n)}</section>
            ${perlu.length || S.dibuang ? `<section class="l-card"><div class="l-head"><div><h2>Perlu dilengkapi</h2><p>Perbaiki di sini, tidak perlu mengubah filenya.</p></div></div>
                ${S.dibuang ? `<div class="i-buang"><span>Baris ${S.dibuang.baris.no} dibuang.</span><button type="button" class="l-btn sm" data-urung>${icon('arrow-counter-clockwise')}<span>Urungkan</span></button></div>` : ''}${massal(perlu)}
                <ul class="u-lkp">${perlu.slice(0, S.batas).map(kartuBaris).join('')}</ul>${lagi('batas', 20, perlu.length - S.batas)}</section>` : ''}
            ${siap.length ? `<section class="l-card"><div class="l-head"><div><h2>Siap disimpan</h2><p>${siap.length} baris sudah lengkap.</p></div></div>
                <table class="l-table i-tbl"><thead><tr>${C.judul.map((judul) => `<th scope="col">${esc(judul)}</th>`).join('')}<th scope="col" class="st">Hasil</th></tr></thead><tbody>${siap.slice(0, S.batasSiap).map(barisTabel).join('')}</tbody></table>${lagi('batasSiap', 50, siap.length - S.batasSiap)}</section>` : ''}
            ${S.baris.length ? '<div class="i-kaki"><div style="flex:1;min-width:0"><p data-kaki role="status"></p><div class="i-maju" hidden><i></i></div></div><button type="button" class="l-btn lime" data-simpan></button></div>' : ''}</div>`;
    }

    function kaki() {
        const n = hitung();
        const jadi = n.baru + n.ubah;
        $$('[data-n]', root).forEach((el) => {
            el.textContent = n[el.dataset.n];
            if (el.dataset.n === 'kurang') el.parentElement.classList.toggle('kurang', n.kurang > 0);
        });
        const tombol = $('[data-simpan]', root);
        if (!tombol) return;

        const sibuk = Boolean(S.sibuk);
        root.setAttribute('aria-busy', sibuk);
        tombol.disabled = sibuk || !jadi;
        tombol.textContent = sibuk ? 'Menyimpan' : jadi ? `Simpan ${jadi} ${satuan}` : 'Belum ada yang siap';
        $('.i-maju', root).hidden = !sibuk;
        $('.i-maju i', root).style.transform = `scaleX(${S.maju})`;
        $('[data-kaki]', root).textContent = sibuk ? S.sibuk
            : n.kurang ? (C.jenis === 'user' ? `${n.kurang} baris belum lengkap dan bisa dilengkapi nanti.` : `${n.kurang} baris belum lengkap dan tetap ada di halaman ini.`)
                : jadi ? 'Semua baris sudah siap.' : 'Tidak ada perubahan untuk disimpan.';
    }

    function gambar(keAtas = false) {
        root.innerHTML = { isi: tahapIsi, sibuk: tahapSibuk, cocok: tahapCocok, periksa: tahapPeriksa }[S.tahap]();
        lain.forEach((el) => { el.hidden = S.tahap !== 'isi'; });
        if (S.tahap === 'periksa') kaki();
        if (keAtas) window.scrollTo({ top: 0 });
    }

    /* ---------- Membaca file ---------- */
    async function baca(file) {
        if (!file) return;
        const akhiran = file.name.split('.').pop().toLowerCase();
        if (akhiran === 'pdf') return salah('PDF tidak bisa di-import karena susunan kolomnya sering salah terbaca. Pakai file Excel atau CSV aslinya.');
        if (!['xlsx', 'xls', 'csv'].includes(akhiran)) return salah('File harus berformat .xlsx, .xls, atau .csv.');
        if (file.size > MAKS_FILE) return salah('Ukuran file maksimal 10 MB.');

        $('[data-nama-file]', root).textContent = `Membaca ${file.name}`;
        $('.i-besar', root).classList.add('sibuk');
        const isi = new FormData();
        isi.append('file', file);
        try {
            muat((await kirim(C.url.baca, isi)).baris, file.name);
        } catch (galat) {
            salah(galat.message);
        }
    }

    function tempel(teks) {
        const waktu = new Date().toLocaleString('id-ID', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
        muat(urai(teks), `Data tempelan ${waktu}`);
    }

    /* ---------- Menyimpan ---------- */
    async function simpan() {
        const siap = S.baris.filter((baris) => baris.oke && !baris.sama);
        if (S.sibuk || !siap.length) return;
        if (C.jenis === 'user' && !(await setujui('impor-user', { jumlah: siap.length }))) return;

        const user = C.jenis === 'user';
        // Baris user yang belum lengkap ikut dititipkan di server supaya bisa diteruskan kapan saja.
        const daftar = user ? [...siap, ...S.baris.filter((baris) => !baris.oke)] : siap;
        const jumlah = { baru: 0, ubah: 0 };
        const beres = new Set();

        try {
            for (let i = 0; i < daftar.length; i += C.perSimpan) {
                const bagian = daftar.slice(i, i + C.perSimpan);
                S.sibuk = `Menyimpan ${i + bagian.length} dari ${daftar.length} baris`;
                S.maju = i / daftar.length;
                kaki();

                const { hasil, impor } = await kirim(C.url.simpan, {
                    awal: i === 0,
                    impor: S.impor || null,
                    sumber: S.sumber.slice(0, 180),
                    baris: bagian.map(({ no, d, h, oke }) => (user ? { no, data: d, lama: Boolean(h?.lama), tunda: !oke } : { ...d, lama: h.lama })),
                });
                S.impor = impor ?? '';
                bagian.forEach((baris, n) => {
                    const satu = hasil?.[n];
                    if (satu && !satu.status) {
                        baris.h = { ...baris.h, galat: satu.galat };

                        return;
                    }
                    beres.add(baris);
                    S.tersimpan.set(kunciUnik(baris), baris.no);
                    if (baris.oke) jumlah[baris.h.lama ? 'ubah' : 'baru'] += 1;
                });
            }
        } catch (galat) {
            toast('Belum semuanya tersimpan', galat.status === 423 ? 'Tekan Simpan sekali lagi, lalu isi password Anda.' : galat.message);
        }

        S.sibuk = '';
        S.maju = 0;
        const tuntas = beres.size === daftar.length;
        if (user && tuntas) {
            // Hasil dan baris yang belum lengkap ditampilkan oleh server.
            S.disentuh = false;
            S.baris = [];
            location.assign(C.url.halaman);

            return;
        }
        S.baris = S.baris.filter((baris) => !beres.has(baris) && !(tuntas && baris.sama));
        S.dibuang = null;
        if (jumlah.baru + jumlah.ubah) S.selesai = { baru: (S.selesai?.baru ?? 0) + jumlah.baru, ubah: (S.selesai?.ubah ?? 0) + jumlah.ubah };
        nilai();
        gambar(true);
    }

    /* ---------- Kejadian ---------- */
    let jeda = null;
    const berubah = new Set();

    /** Kartu tetap di tempatnya selama diisi supaya tidak meloncat; hanya pesannya yang diperbarui. */
    function segarkanKartu() {
        $$('[data-li]', root).forEach((kartu) => {
            const baris = S.baris.find(({ no }) => no === Number(kartu.dataset.li));
            if (!baris) return;
            kartu.classList.toggle('siap', baris.oke);
            $('header b', kartu).textContent = nama(baris);
            $$('[data-k]', kartu).forEach((kotak) => {
                const galat = baris.galat[kotak.dataset.k] ?? '';
                document.getElementById(`galat-${kotak.id}`).textContent = galat;
                if (galat) kotak.setAttribute('aria-invalid', 'true');
                else kotak.removeAttribute('aria-invalid');
            });
        });
        kaki();

        // Satu perbaikan bisa membuat baris atau isian lain ikut salah, misalnya kodenya jadi sama.
        const adaYangBelumTampil = S.baris.filter((baris) => baris.perlu).slice(0, S.batas)
            .some((baris) => !$(`[data-li="${baris.no}"]`, root) || Object.keys(baris.galat).some((kunci) => !document.getElementById(`b${baris.no}-${kunci}`)));
        if (adaYangBelumTampil && !document.activeElement?.matches('input[data-k]')) gambarTetapFokus();
    }

    /** Baris tersisa bergeser ke tempat barunya. Kartu yang memuat baris tidak ikut digeser supaya tidak dihitung dua kali. */
    const tataUlang = () => geser(() => [
        ...$$('[data-li]', root).map((el) => [el.dataset.li, el]),
        ...$$('.u-col > *', root).filter((el) => !$('[data-li]', el)).map((el) => [$('h2', el)?.textContent ?? el.className, el]),
    ], gambar);

    async function buangBaris(no, kartu) {
        await pudar(kartu);
        const letak = S.baris.findIndex((baris) => baris.no === no);
        if (letak < 0 || S.sibuk || S.tahap !== 'periksa') return;
        S.dibuang = { letak, baris: S.baris[letak] };
        S.baris.splice(letak, 1);
        nilai();
        tataUlang();
        $('[data-urung]', root)?.focus({ preventScroll: true });
    }

    function gambarTetapFokus() {
        const id = document.activeElement?.id;
        gambar();
        if (id) document.getElementById(id)?.focus({ preventScroll: true });
    }

    async function periksaYangBerubah() {
        const daftar = [...berubah].filter((baris) => S.baris.includes(baris));
        berubah.clear();
        if (!daftar.length) return;
        try {
            await periksa(daftar);
        } catch (galat) {
            toast('Belum bisa diperiksa', galat.message);
            daftar.forEach((baris) => berubah.add(baris));

            return;
        }
        if (S.tahap === 'periksa' && !S.sibuk) segarkanKartu();
    }

    root.addEventListener('paste', (event) => {
        if (event.target.id !== 'tempel') return;
        const teks = event.clipboardData?.getData('text/plain');
        if (!teks?.trim()) return;
        event.preventDefault();
        tempel(teks);
    });
    root.addEventListener('dragover', ({ target }) => target.closest('.l-drop')?.classList.add('over'));
    ['dragleave', 'drop'].forEach((jenis) => root.addEventListener(jenis, ({ target }) => target.closest('.l-drop')?.classList.remove('over')));

    root.addEventListener('input', ({ target }) => {
        if (target.id === 'tempel') {
            $('[data-manual]', root).hidden = !target.value.trim();

            return;
        }
        if (!target.dataset.k) return;
        const baris = S.baris.find(({ no }) => no === Number(target.dataset.baris));
        baris.d[target.dataset.k] = target.value.trim();
        baris.versi = (baris.versi ?? 0) + 1;
        // Belum boleh disimpan sebelum isian barunya diperiksa.
        baris.oke = false;
        S.disentuh = true;
        berubah.add(baris);
        kaki();
        clearTimeout(jeda);
        jeda = setTimeout(periksaYangBerubah, target.matches('select') ? 0 : 450);
    });

    root.addEventListener('change', async ({ target }) => {
        if (target.type === 'file') return void baca(target.files[0]);
        if (target.dataset.peta !== undefined) {
            const { peta } = target.dataset;
            S.peta = S.peta.map((kunci) => (kunci === target.value ? '' : kunci));
            S.peta[Number(peta)] = target.value;
            gambar();
            $(`[data-peta="${peta}"]`, root).focus();
        } else if (target.dataset.massal !== undefined && target.value) {
            const kena = S.baris.filter((baris) => baris.galat[C.kelompok] && baris.d[C.kelompok] === target.dataset.massal);
            kena.forEach((baris) => { baris.d[C.kelompok] = target.value; });
            S.disentuh = true;
            try {
                await periksa(kena);
            } catch (galat) {
                toast('Belum bisa diperiksa', galat.message);
            }
            gambar();
        }
    });
    root.addEventListener('focusout', () => setTimeout(() => {
        if (S.tahap === 'periksa' && !berubah.size && !S.sibuk && !root.contains(document.activeElement)) segarkanKartu();
    }));

    root.addEventListener('click', ({ target }) => {
        const tombol = target.closest('button');
        if (!tombol || S.sibuk) return;
        const aksi = tombol.dataset;

        if (aksi.cara) {
            S.cara = aksi.cara;
            S.pesan = '';
            gambar();
            const kotak = $('#tempel', root);
            if (kotak && window.matchMedia('(hover: hover)').matches) kotak.focus();
            else $(`[data-cara="${aksi.cara}"]`, root).focus();
        } else if ('periksaTeks' in aksi) tempel($('#tempel', root).value);
        else if ('ulang' in aksi) {
            Object.assign(S, { tahap: 'isi', pesan: '', baris: [], selesai: null, dibuang: null, disentuh: false });
            gambar(true);
        } else if ('cocok' in aksi) {
            S.tahap = 'cocok';
            gambar(true);
        } else if ('susun' in aksi) susun();
        else if (aksi.lagi) {
            S[aksi.lagi] += aksi.lagi === 'batas' ? 20 : 50;
            gambar();
        } else if (aksi.buangBaris) {
            buangBaris(Number(aksi.buangBaris), tombol.closest('[data-li]'));
        } else if ('urung' in aksi) {
            S.baris.splice(S.dibuang.letak, 0, S.dibuang.baris);
            S.dibuang = null;
            nilai();
            tataUlang();
        } else if ('simpan' in aksi) simpan();
    });

    // Perbaikan yang belum disimpan jangan hilang karena salah klik.
    window.addEventListener('beforeunload', (event) => {
        if (S.disentuh && S.baris.length) event.preventDefault();
    });

    gambar();
}

BERISIKO['impor-user'] = ({ jumlah }) => ({
    title: `Simpan ${jumlah} user?`,
    body: 'User akan ditambahkan atau diperbarui, termasuk rolenya.',
    button: 'Simpan',
});
