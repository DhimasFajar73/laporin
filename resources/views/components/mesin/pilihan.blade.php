@props(['url', 'icon', 'tone' => 'blue', 'judul', 'utama' => false])
{{-- Tombol besar di halaman setelah QR dipindai. Slot berisi keterangan. --}}
<a href="{{ $url }}" @class(['utama' => $utama])>
    <span class="d-ic {{ $tone }}"><x-ph :name="$icon" weight="duotone" /></span>
    <span><b>{{ $judul }}</b><small>{{ $slot }}</small></span>
    <x-ph name="caret-right" />
</a>
