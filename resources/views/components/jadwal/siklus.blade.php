@props(['giliran'])
{{-- Satu putaran penuh grup; garis menandai hari ini. $giliran adalah App\Support\GiliranGrup. --}}
@php $jadwal = $giliran->jadwal; @endphp
<div class="j-siklus" aria-hidden="true">
    @foreach($giliran->siklus() as $potong)
        <span @class(['off' => !$potong['shift'], 'kini' => $potong['posisi'] !== null]) style="flex:{{ $potong['hari'] }} 1 0;--c:{{ $potong['shift']?->warnaTampil() ?? '#e2e8f0' }}">@if($potong['posisi'] !== null)<b style="left:{{ round($potong['posisi'] * 100, 1) }}%"></b>@endif</span>
    @endforeach
</div>
<div class="j-ket">
    @foreach($giliran->urutan() as $shift)
        <span><i class="j-dot" style="--c:{{ $shift->warnaTampil() }}"></i>{{ $shift->namaPendek() }} {{ $jadwal->interval_hari }} hari</span>
    @endforeach
    @if($jadwal->jumlah_hari_libur)
        <span><i class="j-dot" style="--c:#cbd5e1"></i>Libur {{ $jadwal->jumlah_hari_libur }} hari</span>
    @endif
</div>
