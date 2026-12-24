@props(['label', 'value', 'note', 'icon', 'tone'])
<div class="d-stat">
    <div class="d-stat-top">{{ $label }}<span class="d-ic {{ $tone }}"><x-ph :name="$icon" weight="duotone" /></span></div>
    <strong>{{ $value }}</strong>
    <small>{{ $note }}</small>
</div>
