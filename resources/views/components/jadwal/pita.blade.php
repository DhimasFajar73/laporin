@props(['shift', 'garis' => false])
{{-- Letak shift dalam 24 jam. Shift malam terbelah di pukul 00:00. --}}
@php
    $persen = fn ($jam) => round(((int) substr($jam, 0, 2) * 60 + (int) substr($jam, 3, 2)) / 14.4, 2);
    [$a, $z] = [$persen($shift->jam_mulai), $persen($shift->jam_selesai)];
@endphp
<div class="j-pita" style="--c:{{ $shift->warnaTampil() }}" aria-hidden="true">
    @if($a < $z)
        <i style="left:{{ $a }}%;width:{{ $z - $a }}%"></i>
    @else
        <i class="kiri" style="left:0;width:{{ $z }}%"></i><i class="kanan" style="left:{{ $a }}%;width:{{ 100 - $a }}%"></i>
    @endif
    @if($garis)<b style="left:{{ $persen(now()->format('H:i')) }}%"></b>@endif
</div>
