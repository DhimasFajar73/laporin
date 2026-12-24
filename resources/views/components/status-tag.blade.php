@props(['badge', 'dot' => true])
{{-- $badge berasal dari App\Support\Formatter: label, class, dot. --}}
<span {{ $attributes->class(['status-tag', $badge['class']]) }}>@if($dot)<i class="{{ $badge['dot'] }}"></i>@endif{{ $badge['label'] }}</span>
