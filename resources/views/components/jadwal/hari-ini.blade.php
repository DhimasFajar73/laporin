@props(['anggota', 'giliran'])
@if($giliran instanceof App\Models\Shift)
    <span class="j-nm"><i class="j-dot" style="--c:{{ $giliran->warnaTampil() }}"></i>{{ $giliran->namaPendek() }}</span>
@elseif($giliran)
    <span class="u-abu">Libur</span>
@elseif($anggota->tanggal_mulai_rotasi->isFuture())
    <span class="u-abu">Mulai {{ $anggota->tanggal_mulai_rotasi->locale('id')->isoFormat('D MMM') }}</span>
@else
    <span class="u-abu">{{ $anggota->jadwalRotasi->tanggal_mulai->isFuture() ? 'Belum mulai' : 'Tidak ada jadwal' }}</span>
@endif
