@props(['ikon'])
{{-- Ikon untuk elemen yang dibuat skrip (fungsi icon() di resources/js/laporan.js). --}}
<template id="ikon-laporan">
    @foreach($ikon as $nama => $tebal)
        <x-ph :name="$nama" :weight="$tebal" data-ikon="{{ $nama }}" />
    @endforeach
</template>
