{{-- Kartu utama gelap: satu angka terpenting dan satu tindakan. --}}
@props(['title', 'value', 'note', 'cta' => null, 'href' => null, 'shiftEnd' => null])
<div class="d-stat d-hot">
    <div class="d-stat-top">{{ $title }}</div>
    <div class="d-hot-row">
        <div>
            <strong @if($shiftEnd) data-shift-end="{{ $shiftEnd }}" @endif>{{ $value }}</strong>
            <small>{{ $note }}</small>
        </div>
        @if($cta)<a class="d-cta" href="{{ $href }}">{{ $cta }}</a>@endif
    </div>
</div>
