@props(['nilai'])
@php
    $akhir = count($nilai) - 1;
    $maks = max(1, ...$nilai);
    $titik = $akhir < 1 ? '' : implode(' ', array_map(fn ($i, $v) => round($i / $akhir * 100, 1) . ',' . round(37 - $v / $maks * 34, 1), array_keys($nilai), $nilai));
@endphp
@if($titik)<svg {{ $attributes->class('kc-mini') }} viewBox="0 0 100 40" preserveAspectRatio="none" aria-hidden="true"><polyline points="{{ $titik }}"/></svg>@endif
