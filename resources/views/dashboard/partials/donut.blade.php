{{--
    Kartu donat. $items: daftar [label, jumlah, warna].
    Rincian selalu ada di legenda, jadi grafik tidak menjadi satu-satunya sumber.
--}}
@php $total = array_sum(array_column($items, 1)); @endphp
<section class="d-card {{ $class ?? '' }}">
    <div class="d-head">
        <div>
            <h2>{{ $title }}</h2>
            <p>{{ $sub }}</p>
        </div>
        <span class="d-ic {{ $tone }}"><x-ph :name="$icon" weight="duotone" /></span>
    </div>
    @if($total === 0)
        <p class="d-empty">Belum ada data.</p>
    @else
        <div class="d-donut">
            <canvas role="img" aria-label="{{ $title }}, rincian ada di daftar" data-chart="donut"
                    data-labels="{{ json_encode(array_column($items, 0)) }}"
                    data-values="{{ json_encode(array_column($items, 1)) }}"
                    data-colors="{{ json_encode(array_column($items, 2)) }}"></canvas>
            <div><b>{{ $total }}</b><span>Total</span></div>
        </div>
        <ul class="d-legend">
            @foreach($items as [$label, $value, $color])
                <li><i style="background:{{ $color }}"></i>{{ $label }}<b>{{ $value }}</b><small>{{ round($value / $total * 100) }}%</small></li>
            @endforeach
        </ul>
    @endif
</section>
