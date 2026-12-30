{{-- $actions: daftar [route, label, ikon, warna], sudah disaring menurut izin. --}}
<section class="d-card {{ $class ?? '' }}">
    <div class="d-head"><h2>Aksi cepat</h2></div>
    <div class="d-quick">
        @foreach($actions as [$route, $label, $icon, $tone])
            <a href="{{ route($route) }}">
                <span class="d-ic {{ $tone }}"><x-ph :name="$icon" weight="duotone" /></span>{{ $label }}
                <x-ph name="caret-right" />
            </a>
        @endforeach
    </div>
</section>
