@props([
    'action',               // URL halaman daftar
    'tab' => null,          // App\Support\DaftarLaporan::tab()
    'filter' => [],         // param => App\Support\DaftarLaporan::filter()
    'cari',
    'labelCari' => 'Cari laporan',
])

{{-- Tab, pencarian, dan filter di atas daftar. Slot berisi tombol di samping tab. --}}
@php
    $tautan = fn (array $ganti) => request()->fullUrlWithQuery($ganti + ['page' => null]);
    $terpakai = App\Support\DaftarLaporan::terpakai($filter);
@endphp

@if($tab || $slot->isNotEmpty())
    <div class="l-bar">
        @if($tab)
            <nav class="l-tabs" aria-label="{{ $tab['label'] }}">
                @foreach($tab['opsi'] as $opsi)
                    <a href="{{ $tautan([$tab['param'] => $opsi['nilai'] === '' ? null : $opsi['nilai']]) }}"
                       data-atur="{{ $tab['param'] }}" data-nilai="{{ $opsi['nilai'] }}"
                       @if($tab['aktif'] === (string) $opsi['nilai']) aria-current="true" @endif>@isset($opsi['warna'])<i style="background:{{ $opsi['warna'] }}"></i>@endisset{{ $opsi['label'] }}@isset($opsi['jumlah'])<small>{{ $opsi['jumlah'] }}</small>@endisset</a>
                @endforeach
            </nav>
        @endif
        {{ $slot }}
    </div>
@endif

<form method="GET" action="{{ $action }}" class="l-filter" role="search">
    @if($tab)
        <select name="{{ $tab['param'] }}" hidden aria-hidden="true" tabindex="-1">
            @foreach($tab['opsi'] as $opsi)
                <option value="{{ $opsi['nilai'] }}" @selected($tab['aktif'] === (string) $opsi['nilai'])>{{ $opsi['label'] }}</option>
            @endforeach
        </select>
    @endif

    <div class="l-search">
        <x-ph name="magnifying-glass" />
        <input class="l-in" type="search" name="search" value="{{ request('search') }}" placeholder="{{ $cari }}" aria-label="{{ $labelCari }}" autocomplete="off">
    </div>

    @if($filter)
        <button type="button" class="l-btn l-ftoggle" data-buka-filter aria-haspopup="dialog">
            <x-ph name="funnel" /><span>Filter</span>@if($terpakai)<em>{{ count($terpakai) }}</em>@endif
        </button>
        <div class="l-selects">
            @foreach($filter as $param => $f)
                <select name="{{ $param }}" @class(['l-in', 'on' => isset($terpakai[$param])]) aria-label="{{ $f['label'] }}" data-filter data-bawaan="{{ $f['bawaan'] }}">
                    @if($f['semua'] !== '')<option value="">{{ $f['semua'] }}</option>@endif
                    @foreach($f['opsi'] as $nilai => $label)
                        <option value="{{ $nilai }}" @selected($f['nilai'] === (string) $nilai) @isset($f['warna'][$nilai]) data-warna="{{ $f['warna'][$nilai] }}" @endisset>{{ $label }}</option>
                    @endforeach
                </select>
            @endforeach
        </div>
    @endif
</form>

@if($terpakai)
    <div class="l-active">
        @foreach($terpakai as $param => $f)
            <a href="{{ $tautan([$param => $f['bawaan'] ?: null]) }}" data-atur="{{ $param }}" data-nilai="{{ $f['bawaan'] }}"
               aria-label="Hapus filter {{ $f['label'] }}: {{ $f['opsi'][$f['nilai']] }}">{{ $f['opsi'][$f['nilai']] }}<x-ph name="x" /></a>
        @endforeach
        @if(count($terpakai) > 1)
            <a href="{{ $tautan(array_map(fn ($f) => $f['bawaan'] ?: null, $filter)) }}" class="all" data-hapus-filter>Hapus semua</a>
        @endif
    </div>
@endif
