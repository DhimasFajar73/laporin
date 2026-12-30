@props(['laporan', 'satuan' => 'laporan'])

@php
    $kini = $laporan->currentPage();
    $akhir = $laporan->lastPage();
    // Lima nomor di sekitar halaman yang terbuka.
    $dari = max(1, min($kini - 2, $akhir - 4));
@endphp

<div class="l-foot">
    <span>{{ $laporan->firstItem() }} sampai {{ $laporan->lastItem() }} dari {{ $laporan->total() }} {{ $satuan }}</span>
    @if($akhir > 1)
        <nav class="l-page" aria-label="Halaman">
            @if($kini > 1)
                <a class="panah" href="{{ $laporan->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya"><x-ph name="caret-left" /></a>
            @else
                <span class="panah" aria-hidden="true"><x-ph name="caret-left" /></span>
            @endif
            @foreach($laporan->getUrlRange($dari, min($akhir, $dari + 4)) as $nomor => $url)
                <a href="{{ $url }}" @if($nomor === $kini) aria-current="page" @endif>{{ $nomor }}</a>
            @endforeach
            @if($laporan->hasMorePages())
                <a class="panah" href="{{ $laporan->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya"><x-ph name="caret-right" /></a>
            @else
                <span class="panah" aria-hidden="true"><x-ph name="caret-right" /></span>
            @endif
        </nav>
        <form method="GET" action="{{ $laporan->path() }}" class="l-lompat" data-halaman data-live-search-off>
            @foreach(request()->except('page') as $nama => $nilai)
                @if(is_scalar($nilai))<input type="hidden" name="{{ $nama }}" value="{{ $nilai }}">@endif
            @endforeach
            <label>Ke halaman <input class="l-in" type="number" name="page" min="1" max="{{ $akhir }}" placeholder="1–{{ $akhir }}" inputmode="numeric" required></label>
        </form>
    @endif
</div>
