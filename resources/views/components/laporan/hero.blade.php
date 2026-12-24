@props(['laporan'])

@php
    use App\Support\Formatter;

    ['posisi' => $posisi, 'ditolak' => $ditolak, 'tahap' => $tahap] = \App\Support\TahapLaporan::untuk($laporan);
    $kini = $tahap[min($posisi, 4)];
@endphp

<section class="l-hero">
    <div class="l-hero-top">
        <div>
            <h2>{{ \Illuminate\Support\Str::limit($laporan->deskripsi_kerusakan ?: 'Laporan kerusakan', 140) }}</h2>
            <p>{{ $laporan->nomor_tiket }}</p>
        </div>
        <div class="l-hero-tags">
            <x-status-tag :badge="Formatter::urgensiBadge($laporan->tingkat_urgensi)" :dot="false" />
            <x-status-tag :badge="Formatter::statusLaporanBadge($laporan->status_laporan)" />
        </div>
    </div>

    <ol class="l-steps">
        @foreach($tahap as $i => [$nama, $keterangan])
            <li @class(['done' => $i < $posisi, 'bad' => $i === $posisi && $ditolak, 'now' => $i === $posisi && !$ditolak]) @if($i === $posisi) aria-current="step" @endif>
                <i>@if($i < $posisi)<x-ph name="check" />@elseif($i === $posisi && $ditolak)<x-ph name="x" />@endif</i>
                <div><b>{{ $nama }}</b><small>{{ $keterangan }}</small></div>
            </li>
        @endforeach
    </ol>

    {{-- Ringkasan tahap di ponsel, tempat lima tahap tampil sebagai garis saja. --}}
    <p class="l-now">
        <b>{{ $kini[0] }}</b>
        <span>@if($posisi < 5)Tahap {{ $posisi + 1 }} dari 5. @endif{{ $kini[1] }}</span>
    </p>
</section>
