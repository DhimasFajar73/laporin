@props(['nama', 'label', 'ikon', 'nilai' => '', 'contoh' => '', 'maks', 'opsional' => false, 'galat' => ''])
{{-- Satu isian teks dengan ikon, untuk panel gedung dan line serta form role. --}}
<div class="l-field">
    <label class="l-label" for="{{ $nama }}">{{ $label }}@if($opsional) <span>(boleh kosong)</span>@endif</label>
    <div class="u-ik">
        <x-ph :name="$ikon" />
        <input {{ $attributes->class('l-in') }} name="{{ $nama }}" id="{{ $nama }}" maxlength="{{ $maks }}" value="{{ $nilai }}" placeholder="{{ $contoh }}" autocomplete="off" aria-describedby="galat-{{ $nama }}" @if($galat) aria-invalid="true" @endif>
    </div>
    <p class="l-err" id="galat-{{ $nama }}" data-galat="{{ $nama }}" role="alert">{{ $galat }}</p>
</div>
