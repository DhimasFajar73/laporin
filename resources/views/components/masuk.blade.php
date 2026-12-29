@props(['kata', 'isi', 'rupa' => 'login', 'beranda' => true])
{{-- Kerangka login, lupa password, dan password sementara: lantai pabrik memenuhi layar, form berupa kartu di atasnya. Tiap `rupa` punya ilustrasinya (app/Support/Iso.php). Gaya di css/masuk.css, perilaku di js/masuk.js. --}}
<main {{ $attributes->class(['lap mk', "mk-{$rupa}"]) }}>
    <div class="mk-merek">
        @if($beranda)<a href="{{ url('/') }}" class="mk-logo" aria-label="LaporIN, ke halaman depan">@else<span class="mk-logo">@endif
            <img class="gelap" src="{{ asset('images/Long-gelap.svg') }}" alt="LaporIN"><img class="terang" src="{{ asset('images/Long.svg') }}" alt="LaporIN">
        @if($beranda)</a>@else</span>@endif
    </div>
    <aside class="mk-blok">
        <div class="mk-kata">
            <h2>{{ $kata }}</h2>
            <p>{{ $isi }}</p>
        </div>
        <div class="mk-adegan" aria-hidden="true">{{ App\Support\Iso::adegan(['login' => 'shift', 'lupa' => 'meja', 'baru' => 'loker'][$rupa])->svg() }}</div>
    </aside>
    <section class="mk-kanan">
        <div class="mk-kartu">{{ $slot }}</div>
    </section>
    <p class="mk-hak">&copy; {{ date('Y') }} LaporIN. Sistem pelaporan kerusakan mesin</p>
</main>
<div class="toast-stack"><div id="toast-root" class="toast-root" role="status" aria-live="polite"></div></div>
