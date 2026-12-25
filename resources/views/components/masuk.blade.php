@props(['kata', 'isi', 'beranda' => true])
{{-- Kerangka login, lupa password, dan password sementara: foto pabrik dan kartu kaca. Gaya di css/masuk.css, perilaku di js/masuk.js. --}}
@php($foto = asset('images/masuk-pabrik.webp'))
<main {{ $attributes->class('lap mk') }}>
    <div class="mk-merek">
        @if($beranda)
            <a href="{{ url('/') }}" class="mk-logo"><img src="{{ asset('images/Long.svg') }}" alt="LaporIN, ke halaman depan"></a>
        @else
            <span class="mk-logo"><img src="{{ asset('images/Long.svg') }}" alt="LaporIN"></span>
        @endif
        <p>Lapor kerusakan mesin, pantau sampai beres</p>
    </div>
    <aside class="mk-foto">
        <img src="{{ $foto }}" alt="" fetchpriority="high">
        <div class="mk-kata">
            <h2>{{ $kata }}</h2>
            <p>{{ $isi }}</p>
        </div>
    </aside>
    <section class="mk-kanan">
        <div class="mk-sinar" aria-hidden="true"><img src="{{ asset('images/masuk-pabrik-kecil.webp') }}" alt=""></div>
        <div class="mk-kartu">{{ $slot }}</div>
    </section>
    <p class="mk-hak">&copy; {{ date('Y') }} LaporIN. Sistem pelaporan kerusakan mesin</p>
</main>
<div class="toast-stack"><div id="toast-root" class="toast-root" role="status" aria-live="polite"></div></div>
