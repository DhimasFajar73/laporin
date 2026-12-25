@props(['warna', 'ikon', 'judul'])
{{-- Warna: merah, kuning, hijau. --}}
<div {{ $attributes->class(['mk-kabar', $warna]) }} role="{{ $warna === 'merah' ? 'alert' : 'status' }}">
    <x-ph :name="$ikon" weight="fill" />
    <div><b>{{ $judul }}</b>{{ $slot }}</div>
</div>
