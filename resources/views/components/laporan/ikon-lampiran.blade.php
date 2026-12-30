@props(['laporan', 'lampiran'])
@if(str_starts_with((string) $lampiran->file_type, 'image/'))
    <img src="{{ route('laporan.lampiran', [$laporan, $lampiran]) }}" alt="" loading="lazy" width="44" height="44">
@else
    <span class="d-ic red"><x-ph name="file-pdf" weight="duotone" /></span>
@endif
