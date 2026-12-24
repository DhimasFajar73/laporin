{{-- Peringkat berupa batang. $items: daftar [label, jumlah]. --}}
@php $max = max([1, ...array_column($items, 1)]); @endphp
<section class="d-card {{ $class ?? '' }}">
    <div class="d-head"><div><h2>{{ $title }}</h2><p>{{ $sub }}</p></div></div>
    @if($items === [])
        <p class="d-empty">Belum ada data pada rentang ini.</p>
    @else
        <ul class="d-bars">
            @foreach($items as [$label, $value])
                <li><span>{{ $label }}</span><div><i style="width:{{ $value / $max * 100 }}%;background:{{ $color }}"></i></div><b>{{ $value }}</b></li>
            @endforeach
        </ul>
    @endif
</section>
