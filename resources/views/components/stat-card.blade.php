{{-- Ringkasan satu angka. $lencana: keterangan pendek di samping angka, misalnya "72%". --}}
@props(['label', 'value', 'note' => null, 'icon', 'tone', 'lencana' => null])
<div class="d-stat d-kpi" @if($note) title="{{ $note }}" @endif>
    <span class="d-ic {{ $tone }}"><x-ph :name="$icon" weight="duotone" /></span>
    <div>
        <p><strong>{{ $value }}</strong>@if($lencana !== null)<em class="{{ $tone }}">{{ $lencana }}</em>@endif</p>
        <small>{{ $label }}</small>
    </div>
</div>
