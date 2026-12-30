@props(['untuk'])
<p class="l-err" id="galat-{{ $untuk }}" data-galat="{{ $untuk }}" role="alert">{{ $errors->first($untuk) }}</p>
