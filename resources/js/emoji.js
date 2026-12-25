/* ============================================================ */
/* PEMILIH EMOJI di halaman Pesan. Dimuat saat pertama dibuka.  */
/* Gambarnya memakai emoji bawaan perangkat, jadi tanpa unduhan.*/
/* Kata setelah emoji dipakai untuk pencarian. Bendera tidak    */
/* disertakan karena Windows tidak menampilkannya.              */
/* ============================================================ */
import { $, $$, esc } from './laporan';

const KUNCI = 'laporin:emoji';
const MAKS_TERAKHIR = 16;

const KELOMPOK = [
    ['Wajah', '😀 senyum senang smile|😃 senyum gembira smile|😄 tertawa senang laugh|😁 nyengir senang grin|😆 ngakak tertawa laugh|😅 lega keringat gugup sweat|😂 ngakak nangis tertawa joy lol|🤣 ngakak guling tertawa rofl lol|🙂 senyum tipis smile|🙃 terbalik bercanda|😉 kedip wink|😊 senyum malu ramah blush|😇 malaikat baik angel|🥰 sayang cinta love|😍 suka cinta love|🤩 kagum bintang wow|😘 cium kiss|😋 enak lezat yummy|😜 bercanda melet joke|🤪 gila lucu crazy|🤗 peluk hug|🤭 malu tutup mulut ups|🤫 diam rahasia quiet|🤔 mikir pikir bingung think|🫡 siap hormat salute|🤐 diam kunci zip|😐 datar biasa neutral|😑 datar malas|😏 smirk sombong|🙄 malas eyeroll|😬 meringis canggung|😌 lega tenang relieved|😴 tidur ngantuk sleep|🥱 ngantuk menguap yawn|😷 sakit masker sick mask|🤒 sakit demam sick fever|🤕 luka sakit cedera hurt|🥵 panas gerah hot|🥶 dingin cold|😵 pusing dizzy|🤯 pusing kaget meledak|🥳 pesta ulang tahun party|😎 keren santai cool|🤓 pintar kacamata nerd|😕 bingung confused|😟 khawatir worried|🙁 sedih sad|😮 kaget wow surprised|😳 malu kaget|🥺 mohon tolong please|😢 sedih nangis cry sad|😭 nangis sedih cry|😱 takut kaget scream|😣 susah tahan|😩 capek lelah tired|😫 capek lelah tired|😤 kesal semangat|😡 marah angry|😠 kesal marah angry|🤬 marah kasar angry|😈 jahil nakal|💀 mati tengkorak dead|🤖 robot mesin'],
    ['Tangan & orang', '👍 oke setuju jempol bagus yes ok like|👎 tidak jelek no|👌 oke sip ok|✌️ damai dua peace|🤞 semoga harap luck|🤝 sepakat salaman deal|👏 tepuk tangan selamat clap|🙌 hore bagus|🙏 terima kasih makasih maaf tolong doa thanks please|💪 semangat kuat strong|👊 tinju semangat|✊ semangat|👋 halo dadah hai hello bye|🤚 tangan stop|✋ stop tunggu tangan|👆 atas tunjuk up|👇 bawah tunjuk down|👈 kiri tunjuk left|👉 kanan tunjuk right|☝️ satu perhatian one|✍️ tulis catat write|🤙 telepon santai call|👀 lihat mata cek look|🧠 otak pikir|🙋 angkat tangan hadir tanya|🙅 tidak dilarang no|🙆 oke boleh|🤷 tidak tahu entah|🤦 aduh tepok jidat|🙇 maaf hormat sorry|🏃 lari cepat run|🚶 jalan walk|👷 pekerja proyek helm worker|🧑‍🔧 teknisi mekanik technician|🧑‍🏭 operator pabrik factory|🧑‍💻 komputer admin|👥 tim orang team'],
    ['Pekerjaan', '🔧 kunci perbaikan alat repair wrench|🔨 palu hammer|🛠️ alat perbaikan tools|🪛 obeng screwdriver|🔩 baut mur bolt|⚙️ mesin gir setting gear|🏭 pabrik factory|🧰 kotak alat toolbox|⚡ listrik cepat electric|🔌 colokan listrik plug|🔋 baterai battery|💡 ide lampu idea|🔥 api panas mantap fire|💧 air bocor water|🛢️ oli minyak oil|🧯 pemadam api|🪫 baterai habis lemah|🧪 uji tes lab test|📦 paket barang produk box|🚚 kirim truk delivery|🏷️ label harga|📋 daftar laporan clipboard|📝 catatan tulis note|📄 dokumen document|📊 grafik data chart|📈 naik grafik up|📉 turun grafik down|📅 tanggal jadwal calendar|⏰ alarm waktu jam time|⏳ tunggu proses wait|⌛ waktu habis|🕐 jam waktu clock|📞 telepon call|📱 hp ponsel phone|💻 laptop komputer|🖨️ cetak printer print|📷 foto kamera photo|🔍 cari cek search|🔑 kunci key|🔒 kunci aman lock|🔓 buka unlock|📌 penting sematkan pin|📎 lampiran klip|🗑️ sampah hapus trash|💰 uang gaji money|🎯 target sasaran'],
    ['Tanda', '✅ selesai sudah oke centang done check|❌ salah batal tidak no|⚠️ awas bahaya peringatan warning|🚨 darurat sirene urgent|⛔ dilarang stop|🚫 dilarang tidak boleh|🛑 stop berhenti|❗ penting seru|❓ tanya question|‼️ penting sekali|⁉️ tanya kaget|💯 seratus sempurna perfect|🔴 merah red|🟠 oranye orange|🟡 kuning yellow|🟢 hijau green|🔵 biru blue|⚫ hitam black|⚪ putih white|🔄 ulang putar refresh|🔁 ulang repeat|➡️ kanan panah right|⬅️ kiri panah left|⬆️ atas panah up|⬇️ bawah panah down|➕ tambah plus|➖ kurang minus|ℹ️ info|🆕 baru new|🆗 oke ok|🆘 tolong darurat help sos|🔔 notifikasi lonceng bell|🔕 bisu mute|💬 pesan chat|📢 pengumuman umum announce|1️⃣ satu one|2️⃣ dua two|3️⃣ tiga three|4️⃣ empat four|5️⃣ lima five'],
    ['Hati & perayaan', '❤️ cinta hati merah love|🧡 hati oranye love|💛 hati kuning love|💚 hati hijau love|💙 hati biru love|💜 hati ungu love|🖤 hati hitam love|🤍 hati putih love|💔 patah hati sedih|💕 cinta sayang love|✨ bersih kilau sparkle|⭐ bintang bagus star|🌟 bintang hebat star|🎉 selamat pesta hore party congrats|🎊 selamat pesta congrats|🎂 ulang tahun kue birthday cake|🎁 hadiah kado gift|🏆 juara piala menang trophy|🥇 juara satu emas first|🏅 medali|🚀 cepat luncur roket rocket|🌈 pelangi'],
    ['Makanan & alam', '☕ kopi istirahat coffee|🍵 teh tea|🥤 minum es drink|🧋 boba minum|💦 air minum keringat|🍚 nasi makan rice|🍛 makan siang kari nasi|🍜 mie bakso noodle|🍲 sup soto makan|🍳 telur sarapan|🍗 ayam makan chicken|🍔 burger makan|🍕 pizza makan|🍞 roti bread|🍰 kue cake|🍪 kue biskuit cookie|🍌 pisang banana|🍎 apel apple|🍉 semangka|🥭 mangga|🌶️ cabai pedas spicy|🌞 matahari pagi siang sun|🌙 bulan malam moon|☀️ cerah panas sun|⛅ berawan|🌧️ hujan rain|⛈️ badai petir|🌊 ombak banjir laut|🌴 libur pantai palm|🌹 bunga mawar rose|🌸 bunga|🌱 tanaman|🐱 kucing cat|🐶 anjing dog|🐔 ayam|🐟 ikan fish|🏠 rumah pulang home|🏥 rumah sakit klinik|🕌 masjid sholat|⛪ gereja|🚗 mobil car|🏍️ motor|🚌 bus|⛽ bensin|⚽ bola olahraga|🎮 main game|🎵 musik lagu music'],
].map(([nama, isi]) => [nama, isi.split('|').map((satu) => {
    const [emoji, ...kata] = satu.split(' ');

    return { emoji, kata: kata.join(' ') };
})]);

function terakhir() {
    try {
        const isi = JSON.parse(localStorage.getItem(KUNCI));

        return Array.isArray(isi) ? isi.filter((satu) => typeof satu === 'string').slice(0, MAKS_TERAKHIR) : [];
    } catch {
        return [];
    }
}

function ingat(emoji) {
    try {
        localStorage.setItem(KUNCI, JSON.stringify([emoji, ...terakhir().filter((satu) => satu !== emoji)].slice(0, MAKS_TERAKHIR)));
    } catch { /* penyimpanan ditutup browser */ }
}

const KATA = new Map(KELOMPOK.flatMap(([, isi]) => isi).map(({ emoji, kata }) => [emoji, kata]));
const tombol = (emoji) => `<button type="button" data-emoji="${esc(emoji)}" aria-label="${esc(`${emoji} ${(KATA.get(emoji) ?? '').split(' ')[0]}`)}">${esc(emoji)}</button>`;
const bagian = (nama, isi) => `<section data-bagian="${esc(nama)}"><h3>${esc(nama)}</h3><div>${isi.map(tombol).join('')}</div></section>`;

/** Isi `panel` dengan pemilih emoji. `pilih` dipanggil dengan emoji yang ditekan. */
export function pasangEmoji(panel, { ikonCari, pilih }) {
    const baru = terakhir();
    panel.innerHTML = `<div class="l-search">${ikonCari}<input class="l-in" type="search" placeholder="Cari emoji" aria-label="Cari emoji" autocomplete="off" enterkeyhint="search"></div>
        <nav aria-label="Kelompok emoji">${KELOMPOK.map(([nama, isi]) => `<button type="button" data-ke="${esc(nama)}" aria-label="${esc(nama)}" title="${esc(nama)}">${isi[0].emoji}</button>`).join('')}</nav>
        <div class="c-emoji-isi" data-lenis-prevent></div>`;
    const input = $('input', panel);
    const isi = $('.c-emoji-isi', panel);

    const gambar = () => {
        const cari = input.value.trim().toLowerCase();
        $('nav', panel).hidden = Boolean(cari);
        if (!cari) {
            isi.innerHTML = (baru.length ? bagian('Terakhir dipakai', baru) : '') + KELOMPOK.map(([nama, daftar]) => bagian(nama, daftar.map(({ emoji }) => emoji))).join('');

            return;
        }
        const cocok = [...KATA].filter(([, kata]) => kata.split(' ').some((satu) => satu.startsWith(cari)) || kata.includes(cari)).map(([emoji]) => emoji);
        isi.innerHTML = cocok.length ? bagian('Hasil', cocok) : '<p>Emoji tidak ditemukan. Coba kata lain, misalnya "selesai".</p>';
        isi.scrollTop = 0;
    };

    input.addEventListener('input', gambar);
    panel.addEventListener('click', ({ target }) => {
        const ke = target.closest('[data-ke]');
        const emoji = target.closest('[data-emoji]')?.dataset.emoji;
        if (ke) isi.scrollTop = $(`[data-bagian="${ke.dataset.ke}"]`, isi).offsetTop - isi.offsetTop;
        if (!emoji) return;
        ingat(emoji);
        pilih(emoji);
    });
    panel.addEventListener('keydown', (event) => {
        const semua = $$('[data-emoji]', isi);
        const kini = semua.indexOf(document.activeElement);
        if (event.key === 'Enter' && document.activeElement === input) {
            event.preventDefault();
            if (input.value.trim()) semua[0]?.click();
        }
        if (event.key === 'ArrowDown' && document.activeElement === input) {
            event.preventDefault();
            semua[0]?.focus();
        }
        if (kini < 0 || !event.key.startsWith('Arrow')) return;
        event.preventDefault();
        const x = semua[kini].offsetLeft;
        const y = semua[kini].offsetTop;
        const tujuan = {
            ArrowRight: () => semua[kini + 1],
            ArrowLeft: () => semua[kini - 1],
            // Baris terdekat di bawah atau di atas, pada kolom yang sama atau sebelum ujungnya.
            ArrowDown: () => semua.slice(kini).find((el) => el.offsetTop > y && (el.offsetLeft >= x || el.nextElementSibling === null)),
            ArrowUp: () => semua.slice(0, kini).reverse().find((el) => el.offsetTop < y && el.offsetLeft <= x),
        }[event.key]?.();
        tujuan?.focus();
    });
    gambar();
}
