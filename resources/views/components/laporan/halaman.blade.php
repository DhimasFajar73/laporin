@props(['laporan', 'satuan' => 'laporan'])

@php
    $kini = $laporan->currentPage();
    $akhir = $laporan->lastPage();
@endphp

<div class="l-foot">
    <span>{{ $laporan->firstItem() }} sampai {{ $laporan->lastItem() }} dari {{ $laporan->total() }} {{ $satuan }}</span>
    @if($akhir > 1)
        <nav class="l-page" aria-label="Halaman">
            @if($kini > 1)
                <a class="l-btn" href="{{ $laporan->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya"><x-ph name="caret-left" /></a>
            @else
                <span class="l-btn" aria-hidden="true"><x-ph name="caret-left" /></span>
            @endif
            <form method="GET" action="{{ $laporan->path() }}" class="l-page" data-halaman data-live-search-off>
                @foreach(request()->except('page') as $nama => $nilai)
                    @if(is_scalar($nilai))<input type="hidden" name="{{ $nama }}" value="{{ $nilai }}">@endif
                @endforeach
                <input class="l-in" type="number" name="page" min="1" max="{{ $akhir }}" value="{{ $kini }}" aria-label="Nomor halaman">
                <span>dari {{ $akhir }}</span>
            </form>
            @if($laporan->hasMorePages())
                <a class="l-btn" href="{{ $laporan->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya"><x-ph name="caret-right" /></a>
            @else
                <span class="l-btn" aria-hidden="true"><x-ph name="caret-right" /></span>
            @endif
        </nav>
    @endif
</div>
