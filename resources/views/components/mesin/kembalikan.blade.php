@props(['mesin'])
<form method="POST" action="{{ route('mesin.restore', $mesin->id_mesin) }}" data-periksa="kembalikan-mesin" data-nama="{{ $mesin->nama_mesin }} ({{ $mesin->kode_mesin }})">
    @csrf
    @method('PUT')
    <button type="submit" {{ $attributes->class('l-btn') }}><x-ph name="arrow-counter-clockwise" />Kembalikan</button>
</form>
