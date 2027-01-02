{{--
    Pasang pilihan panel Tampilan sebelum halaman digambar supaya tidak berkedip.
    Panelnya di resources/js/tampilan.js, kamus Inggris di resources/js/bahasa.js.
    Halaman error yang berdiri sendiri memakai $bahasa = false karena tidak boleh bergantung pada build.
--}}
<script>
    (function (akar) {
        function ambil(kunci, bawaan) {
            try { return localStorage.getItem('laporin:' + kunci) || bawaan; } catch (e) { return bawaan; }
        }

        var tema = ambil('tema', 'terang'), asli = window.matchMedia.bind(window);
        if (tema === 'sistem') tema = asli('(prefers-color-scheme: dark)').matches ? 'gelap' : 'terang';
        akar.dataset.tema = tema;
        akar.dataset.teks = ambil('teks', 'normal');
        akar.dataset.latar = ambil('latar', 'gradasi');
        akar.dataset.lihat = ambil('lihat', 'tabel');
        akar.dataset.gerak = ambil('gerak', 'nyala');

        // Bilah status HP ikut warna halaman, juga saat temanya diganti. Halaman yang mengaturnya sendiri dibiarkan.
        if (!document.querySelector('meta[name="theme-color"]')) {
            var warna = document.head.appendChild(document.createElement('meta'));
            warna.name = 'theme-color';
            var ikuti = function () { warna.content = akar.dataset.tema === 'gelap' ? '#0b1120' : '#f1f5f9'; };
            ikuti();
            new MutationObserver(ikuti).observe(akar, { attributes: true, attributeFilter: ['data-tema'] });
        }

        // "Kurangi animasi" diperlakukan sama dengan pengaturan gerak minimal di perangkat.
        if (akar.dataset.gerak === 'kurang') {
            window.matchMedia = function (kueri) {
                return kueri.indexOf('prefers-reduced-motion') < 0 ? asli(kueri)
                    : { matches: true, media: kueri, addEventListener: function () {}, removeEventListener: function () {} };
            };
        }
        @if($bahasa ?? true)

        // Menahan halaman sebentar supaya tidak tampil dalam bahasa Indonesia dulu.
        if (ambil('bahasa', 'id') === 'en') document.write('<script src="{{ Vite::asset('resources/js/bahasa.js') }}"><\/script>');
        @endif
        @if($panel ?? false)

        // Dimuat ulang dari panel Tampilan: halaman ditahan sampai panelnya terbuka lagi.
        try {
            if (sessionStorage.getItem('tampilan-buka')) {
                akar.classList.add('tp-buka', 'tp-langsung');
                document.write('<script type="module" blocking="render" src="{{ Vite::asset('resources/js/app.js') }}"><\/script>');
            }
        } catch (e) {}
        @endif
    })(document.documentElement);
</script>
