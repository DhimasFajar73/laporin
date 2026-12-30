/* Halaman error. Ditanam langsung di halaman, jadi ditulis tanpa import dan tanpa langkah build. */
(function () {
    var er = document.querySelector('.er'), kembali = er.querySelector('[data-kembali]'), ulang = er.querySelector('[data-ulang]');
    var inggris = false;
    var hitung = er.querySelector('[data-detik]'), robot = document.querySelectorAll('.rb3');

    terjemahkan();
    // Kaki halaman ditulis sesudah skrip ini, jadi diterjemahkan setelah halaman lengkap.
    document.addEventListener('DOMContentLoaded', terjemahkan);

    if (kembali) {
        if (history.length < 2) kembali.hidden = true;
        kembali.onclick = function () { history.back(); };
    }
    // Pindah alamat, bukan reload: setelah mengirim form, reload akan mengirim ulang isinya.
    if (ulang) ulang.onclick = function () { location.replace(ulang.dataset.ulang); };

    if (hitung) {
        var akhir = Date.now() + hitung.dataset.detik * 1000;
        (function jalan() {
            var sisa = Math.max(0, Math.ceil((akhir - Date.now()) / 1000));
            hitung.textContent = sisa + (inggris ? ' seconds' : ' detik');
            if (sisa) return setTimeout(jalan, 1000);
            if (hitung.dataset.ke) return location.replace(hitung.dataset.ke);
            er.dataset.lampu = document.body.dataset.lampu = 'hijau';
            ulang.disabled = false;
            er.querySelector('.er-catat span').textContent = inggris ? 'You can try again now.' : 'Sudah bisa dicoba lagi.';
        })();
    }

    /**
     * Bahasa Inggris untuk halaman error yang berdiri sendiri. Di dalam aplikasi, bahasa.js yang menerjemahkan.
     * Alasan khusus dari server yang tidak ada di sini tetap berbahasa Indonesia.
     */
    function terjemahkan() {
        try { inggris = localStorage.getItem('laporin:bahasa') === 'en'; } catch (e) { /* Penyimpanan diblokir. */ }
        if (!inggris || !document.body.classList.contains('er-luar')) return;
        var kamus = {
            'Eits, bagian ini bukan untuk Anda': 'Oops, this part is not for you',
            'Halaman atau data ini hanya bisa dibuka oleh orang yang berkepentingan.': 'Only the people involved can open this page or data.',
            'Waduh, halamannya tidak ketemu': 'Uh-oh, we could not find that page',
            'Alamatnya mungkin salah ketik. Periksa lagi, atau masuk dulu kalau Anda belum login.': 'The address may be mistyped. Check it again, or log in first if you have not.',
            'Formnya sudah ketiduran': 'The form fell asleep',
            'Demi keamanan, formnya sudah tidak berlaku. Isian terakhir belum tersimpan, jadi muat ulang lalu kirim lagi.': 'For security, the form has expired. Your last entry was not saved, so reload and send it again.',
            'Pelan-pelan dulu, ya': 'Slow down a little',
            'Permintaan dari akun atau jaringan ini terlalu sering. Tunggu sebentar, tidak perlu memuat ulang.': 'Too many requests from this account or network. Wait a moment, no need to reload.',
            'Aduh, servernya sedang sakit': 'Ouch, the server is not feeling well',
            'Ini bukan kesalahan Anda. Kalau tadi sedang menyimpan sesuatu, cek dulu apakah sudah masuk sebelum mengirim ulang.': 'This is not your fault. If you were saving something, check whether it went through before sending it again.',
            'Sebentar, sedang dirapikan': 'One moment, we are tidying up',
            'Aplikasi ditutup sebentar supaya datanya aman. Halaman ini terbuka sendiri begitu selesai.': 'The app is closed for a moment to keep your data safe. This page opens by itself when we are done.',
            'Eh, salah pintu': 'Oops, wrong door',
            'Halaman ini hanya bisa dibuka lewat tombol di dalam aplikasi, bukan dari alamatnya langsung.': 'This page only opens from a button inside the app, not directly from its address.',
            'Berkasnya kebesaran': 'The file is too big',
            'Ukuran kiriman melewati batas server, jadi belum ada yang tersimpan. Pakai foto yang lebih kecil atau kurangi jumlahnya, lalu kirim lagi.': 'The upload is over the server limit, so nothing was saved. Use smaller photos or fewer of them, then send it again.',
            'Hmm, ini belum bisa diproses': 'Hmm, this cannot be processed yet',
            'Datanya mungkin sudah berubah. Muat ulang halamannya, lalu coba lagi.': 'The data may have changed. Reload the page, then try again.',
            'Permintaannya tidak bisa dibaca server. Muat ulang halamannya, lalu coba lagi.': 'The server could not read the request. Reload the page, then try again.',
            'Bisa dicoba lagi dalam': 'You can try again in', 'Dicek lagi dalam': 'Checking again in', 'Terjadi': 'Happened on',
            '. Sebutkan waktu ini kalau melapor ke admin.': '. Mention this time when you report it to the admin.',
            'Kembali': 'Back', 'Muat ulang': 'Reload', 'Coba lagi': 'Try again', 'Cek sekarang': 'Check now',
            'Ke dashboard': 'Go to dashboard', 'Ke halaman login': 'Go to login page', 'LaporIN, ke halaman depan': 'LaporIN, go to home page'
        };
        var bulan = { Mei: 'May', Agt: 'Aug', Agu: 'Aug', Okt: 'Oct', Des: 'Dec' };
        function ganti(teks) {
            var inti = teks.replace(/\s+/g, ' ').trim();
            if (kamus[inti]) return teks.replace(/\S[\s\S]*\S|\S/, kamus[inti]);
            return teks.replace(/\b(\d+) detik\b/, '$1 seconds').replace(/(\d )(Mei|Agt|Agu|Okt|Des)\b/, function (_, a, b) { return a + bulan[b]; })
                .replace('Sistem pelaporan kerusakan mesin', 'Machine breakdown reporting system');
        }
        document.documentElement.lang = 'en';
        document.title = document.title.replace(/^(.*)( - LaporIN)$/, function (_, a, b) { return ganti(a) + b; });
        document.querySelectorAll('img[alt]').forEach(function (img) { img.alt = ganti(img.alt); });
        var jalan = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT), n;
        while ((n = jalan.nextNode())) if (!n.parentElement.closest('script, style, svg')) n.data = ganti(n.data);
    }

    if (navigator.deviceMemory && navigator.deviceMemory <= 2) document.documentElement.classList.add('hemat');
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    robot.forEach(function (r) {
        r.addEventListener('click', function () { r.classList.add('lompat'); });
        r.addEventListener('animationend', function (e) { if (e.animationName === 'er-lompat') r.classList.remove('lompat'); });
    });

    // Menoleh ke arah kursor. Berhenti menghitung begitu sudah sampai.
    if (!matchMedia('(hover: hover)').matches) return;
    var x = 0, y = 0, tx = 0, ty = 0, jalan = false;
    function gambar() {
        x += (tx - x) * .09;
        y += (ty - y) * .09;
        robot.forEach(function (r) {
            r.firstElementChild.style.setProperty('--ry', x.toFixed(2) + 'deg');
            r.firstElementChild.style.setProperty('--rx', y.toFixed(2) + 'deg');
        });
        jalan = Math.abs(tx - x) + Math.abs(ty - y) > .05;
        if (jalan) requestAnimationFrame(gambar);
    }
    addEventListener('pointermove', function (e) {
        tx = (e.clientX / innerWidth - .5) * 26;
        ty = (.5 - e.clientY / innerHeight) * 14;
        if (!jalan) { jalan = true; requestAnimationFrame(gambar); }
    }, { passive: true });
})();
