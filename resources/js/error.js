/* Halaman error. Ditanam langsung di halaman, jadi ditulis tanpa import dan tanpa langkah build. */
(function () {
    var er = document.querySelector('.er'), kembali = er.querySelector('[data-kembali]'), ulang = er.querySelector('[data-ulang]');
    var hitung = er.querySelector('[data-detik]'), robot = document.querySelectorAll('.rb3');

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
            hitung.textContent = sisa + ' detik';
            if (sisa) return setTimeout(jalan, 1000);
            if (hitung.dataset.ke) return location.replace(hitung.dataset.ke);
            er.dataset.lampu = document.body.dataset.lampu = 'hijau';
            ulang.disabled = false;
            er.querySelector('.er-catat span').textContent = 'Sudah bisa dicoba lagi.';
        })();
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
