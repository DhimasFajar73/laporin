<section class="d-card">
    <div class="d-head">
        <div><h2>{{ $title }}</h2><p>{{ $sub }}</p></div>
        @if($reports->isNotEmpty())<a class="d-link" href="{{ $href }}">Lihat semua</a>@endif
    </div>
    @if($reports->isEmpty())
        <p class="d-empty">{{ $empty }}</p>
    @else
        <ul class="d-mini">
            @foreach($reports as $report)
                <li>
                    <a href="{{ route($detailRoute, $report) }}">
                        <span><b>{{ $report->mesin?->nama_mesin ?? $report->nomor_tiket }}</b><small>{{ $report->line?->nama_line_produksi ?? '-' }}, {{ $report->tanggal_lapor?->diffForHumans() }}</small></span>
                        <x-status-tag :badge="\App\Support\Formatter::urgensiBadge($report->tingkat_urgensi)" :dot="false" />
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</section>
