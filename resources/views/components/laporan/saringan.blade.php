@props([
    'action',               // URL halaman daftar
    'tab' => null,          // App\Support\DaftarLaporan::tab()
    'filter' => [],         // param => App\Support\DaftarLaporan::filter()
    'cari',
    'labelCari' => 'Cari laporan',
])

{{--
    Tab, pencarian, dan filter di atas daftar. Slot berisi tombol di samping tab,
    slot "aksi" tombol di baris pencarian, slot "rentang" isian tanggal di bawah filter.
    Di layar kecil tab disembunyikan dan pilihannya pindah ke panel Filter, kecuali tab bertanda 'tetap'.
--}}
@php
    $tautan = fn (array $ganti) => request()->fullUrlWithQuery($ganti + ['page' => null]);
    $terpakai = App\Support\DaftarLaporan::terpakai($filter);
    $tabDiPanel = $tab && !($tab['tetap'] ?? false);
    $tabAktif = $tabDiPanel && $tab['aktif'] !== $tab['bawaan']
        ? collect($tab['opsi'])->first(fn ($opsi) => (string) $opsi['nilai'] === $tab['aktif'])
        : null;
    $jumlahTerpakai = count($terpakai) + ($tabAktif ? 1 : 0);
    // Bawaan yang mempersempit data (misalnya "Bulan ini") tetap disebut saat tab-nya tersembunyi.
    $tabBawaan = $tabDiPanel && !$tabAktif && $tab['bawaan'] !== ''
        ? collect($tab['opsi'])->first(fn ($opsi) => (string) $opsi['nilai'] === $tab['bawaan'])
        : null;
@endphp

@if($tab || $slot->isNotEmpty())
    <div class="l-bar">
        @if($tab)
            <nav @class(['l-tabs', 'tetap' => !$tabDiPanel]) aria-label="{{ $tab['label'] }}">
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
        <select name="{{ $tab['param'] }}" hidden aria-label="{{ $tab['label'] }}" @if($tabDiPanel) data-filter data-bawaan="{{ $tab['bawaan'] }}" @endif>
            @foreach($tab['opsi'] as $opsi)
                <option value="{{ $opsi['nilai'] }}" @selected($tab['aktif'] === (string) $opsi['nilai']) @isset($opsi['warna']) data-warna="{{ $opsi['warna'] }}" @endisset @isset($opsi['jumlah']) data-jumlah="{{ $opsi['jumlah'] }}" @endisset>{{ $opsi['label'] }}</option>
            @endforeach
        </select>
    @endif

    <div class="l-search">
        <x-ph name="magnifying-glass" />
        <input class="l-in" type="search" name="search" value="{{ is_string(request('search')) ? request('search') : '' }}" placeholder="{{ $cari }}" aria-label="{{ $labelCari }}" autocomplete="off">
    </div>

    @if($filter || $tabDiPanel)
        <button type="button" class="l-btn l-ftoggle" data-buka-filter aria-haspopup="dialog">
            <x-ph name="funnel" /><span>Filter</span>@if($jumlahTerpakai)<em>{{ $jumlahTerpakai }}</em>@endif
        </button>
    @endif
    @if($filter)
        <div class="l-selects">
            @foreach($filter as $param => $f)
                <select name="{{ $param }}" @class(['l-in', 'on' => isset($terpakai[$param])]) aria-label="{{ $f['label'] }}" data-filter data-bawaan="{{ $f['bawaan'] }}">
                    @if($f['semua'] !== '')<option value="">{{ $f['semua'] }}</option>@endif
                    @foreach($f['opsi'] as $nilai => $label)
                        <option value="{{ $nilai }}" @selected($f['nilai'] === (string) $nilai) @isset($f['warna'][$nilai]) data-warna="{{ $f['warna'][$nilai] }}" @endisset>{{ $label }}</option>
                    @endforeach
                </select>
            @endforeach
            {{ $rentang ?? '' }}
        </div>
    @endif
    {{ $aksi ?? '' }}
    {{-- Hanya tampil di layar lebar dan bila daftarnya punya versi kartu; tandanya diatur js/tampilan.js. --}}
    <div class="l-lihat" role="group" aria-label="Tampilan daftar">
        <button type="button" data-lihat="tabel" aria-pressed="true"><x-ph name="list" />Tabel</button>
        <button type="button" data-lihat="kartu" aria-pressed="false"><x-ph name="squares-four" />Kartu</button>
    </div>
</form>

@if($jumlahTerpakai || $tabBawaan)
    <div class="l-active">
        @if($tabBawaan)
            <button type="button" class="dari-tab" data-buka-filter aria-label="{{ $tab['label'] }}: {{ $tabBawaan['label'] }}, ubah lewat filter">{{ $tabBawaan['label'] }}</button>
        @endif
        @if($tabAktif)
            <a href="{{ $tautan([$tab['param'] => $tab['bawaan'] ?: null]) }}" class="dari-tab" data-atur="{{ $tab['param'] }}" data-nilai="{{ $tab['bawaan'] }}"
               aria-label="Hapus filter {{ $tab['label'] }}: {{ $tabAktif['label'] }}">{{ $tabAktif['label'] }}<x-ph name="x" /></a>
        @endif
        @foreach($terpakai as $param => $f)
            <a href="{{ $tautan([$param => $f['bawaan'] ?: null]) }}" data-atur="{{ $param }}" data-nilai="{{ $f['bawaan'] }}"
               aria-label="Hapus filter {{ $f['label'] }}: {{ $f['teks'] ?? $f['opsi'][$f['nilai']] }}">{{ $f['teks'] ?? $f['opsi'][$f['nilai']] }}<x-ph name="x" /></a>
        @endforeach
        @if($jumlahTerpakai > 1)
            <a href="{{ $tautan(array_map(fn ($f) => $f['bawaan'] ?: null, $filter)) }}" @class(['all', 'dari-tab' => count($terpakai) < 2]) data-hapus-filter>Hapus semua</a>
        @endif
    </div>
@endif
