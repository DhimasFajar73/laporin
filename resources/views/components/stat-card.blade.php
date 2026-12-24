@props(['label', 'value', 'note' => null, 'icon', 'tone'])
<div class="d-stat">
    <div class="d-stat-top">{{ $label }}<span class="d-ic {{ $tone }}"><x-ph :name="$icon" weight="duotone" /></span></div>
    <strong>{{ $value }}</strong>
    @if($note)<small>{{ $note }}</small>@endif
</div>
