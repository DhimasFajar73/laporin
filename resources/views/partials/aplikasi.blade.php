{{--
    Ikon dan data untuk memasang LaporIN di layar utama HP. Isi manifestnya di public/site.webmanifest.
    $tombol = true di halaman yang punya tombol "Pasang aplikasi" (resources/js/pasang.js).
--}}
<link rel="icon" type="image/png" sizes="192x192" href="{{ asset('android-chrome-192x192.png') }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
<link rel="manifest" href="{{ asset('site.webmanifest') }}">
<meta name="apple-mobile-web-app-title" content="LaporIN">
@if($tombol ?? false)
    <script>
        // Tawaran browser bisa datang sebelum skrip halaman siap, jadi disimpan dulu untuk tombolnya.
        window.addEventListener('beforeinstallprompt', function (event) {
            event.preventDefault();
            window.tawaranPasang = event;
            window.dispatchEvent(new Event('tawaran-pasang'));
        });
    </script>
@endif
