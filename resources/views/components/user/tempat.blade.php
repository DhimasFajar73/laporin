@props(['user', 'tempat', 'kartu' => false])
{{-- Line sekarang di daftar user. $tempat berasal dari App\Support\Penempatan::ringkas(). --}}
@php
    $kini = $tempat['kini']->first();
    $nanti = $tempat['nanti'];
    $lain = $tempat['kini']->count() - 1;
    $belum = $user->status_aktif && $tempat['perlu'] && !$kini && !$nanti;
    $line = $kini?->line?->nama_line_produksi ?? '-';
    $gedung = ($kini?->line?->gedung?->nama_gedung ?? '-') . ($lain > 0 ? ", dan {$lain} line lain" : '');
    $mulai = $nanti ? 'Mulai ' . $nanti->tanggal_bergabung->locale('id')->isoFormat('D MMM YYYY') : null;
    $kosong = $mulai ?? ($user->status_aktif ? 'Tidak perlu penempatan' : 'Tidak ditempatkan');
@endphp
@if($kartu)
    <div @class(['u-line', 'b' => $belum, 'k' => !$kini && !$belum])>
        <x-ph :name="$belum ? 'warning' : 'map-pin'" />
        @if($kini){{ $line }}<small>{{ $gedung }}</small>@elseif($belum)Belum ditempatkan @else{{ $kosong }}@endif
    </div>
@elseif($kini)
    {{ $line }}<small>{{ $gedung }}</small>
@elseif($belum)
    <span class="u-belum"><x-ph name="warning" />Belum ditempatkan</span>
@else
    <span class="u-abu">{{ $kosong }}</span>
@endif
