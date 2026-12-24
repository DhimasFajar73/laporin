@props([
    'laporan',              // paginator LaporanKerusakan
    'action',               // URL halaman daftar
    'filter' => [],         // param => App\Support\DaftarLaporan::filter()
    'tab' => null,          // App\Support\DaftarLaporan::tab()
    'kolom' => ['mesin', 'urgensi', 'status', 'tanggal'],
    'detail',               // fn (laporan) => URL detail
    'aksi' => null,         // fn (laporan) => [url, label, utama] atau null
    'lineAnda' => [],       // line yang diberi tanda "Line Anda"
    'shifts' => [],
    'produk' => false,      // tampilkan nama produk
    'cari' => 'Cari tiket, mesin, atau kerusakan',
    'kosong' => 'Laporan akan muncul di sini setelah masuk.',
])

{{--
    Daftar laporan: tab, filter, tabel (kartu di layar <1200px), dan halaman.
    <section> terluar dimuat ulang oleh partials/live-search saat filter berubah;
    perilaku lain ada di resources/js/laporan.js.
--}}
@php
    use App\Support\Formatter;

    $judul = ['mesin' => 'Mesin', 'pelapor' => 'Pelapor', 'teknisi' => 'Teknisi', 'shift' => 'Shift', 'hasil' => 'Verifikasi Anda',
        'urgensi' => 'Urgensi', 'status' => 'Status', 'tanggal' => 'Dilaporkan', 'diperbarui' => 'Terakhir diperbarui', 'durasi' => 'Durasi'];
    $kelas = ['pelapor' => 'opt nw', 'shift' => 'opt nw', 'tanggal' => 'opt nw', 'diperbarui' => 'opt nw', 'durasi' => 'nw'];

    $tautan = fn (array $ganti) => request()->fullUrlWithQuery($ganti + ['page' => null]);
    $terpakai = array_filter($filter, fn ($f) => $f['nilai'] !== $f['bawaan'] && isset($f['opsi'][$f['nilai']]));
    $adaPenyaring = $terpakai || request()->filled('search') || ($tab && $tab['aktif'] !== $tab['bawaan']);
    $lineAnda = array_map('intval', $lineAnda);
@endphp

<section class="l-daftar" data-total="{{ $laporan->total() }}">
    {{ $atas ?? '' }}

    <div class="l-card l-list">
        @if($tab || isset($alat))
            <div class="l-bar">
                @if($tab)
                    <nav class="l-tabs" aria-label="{{ $tab['label'] }}">
                        @foreach($tab['opsi'] as $opsi)
                            <a href="{{ $tautan([$tab['param'] => $opsi['nilai'] === '' ? null : $opsi['nilai']]) }}"
                               data-atur="{{ $tab['param'] }}" data-nilai="{{ $opsi['nilai'] }}"
                               @if($tab['aktif'] === $opsi['nilai']) aria-current="true" @endif>{{ $opsi['label'] }}<small>{{ $opsi['jumlah'] }}</small></a>
                        @endforeach
                    </nav>
                @endif
                {{ $alat ?? '' }}
            </div>
        @endif

        <form method="GET" action="{{ $action }}" class="l-filter" role="search">
            @if($tab)
                <select name="{{ $tab['param'] }}" hidden aria-hidden="true" tabindex="-1">
                    @foreach($tab['opsi'] as $opsi)
                        <option value="{{ $opsi['nilai'] }}" @selected($tab['aktif'] === $opsi['nilai'])>{{ $opsi['label'] }}</option>
                    @endforeach
                </select>
            @endif

            <div class="l-search">
                <x-ph name="magnifying-glass" />
                <input class="l-in" type="search" name="search" value="{{ request('search') }}" placeholder="{{ $cari }}" aria-label="Cari laporan" autocomplete="off">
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

        <x-laporan.kerangka-baris class="l-muat" />

        <div class="l-rows" aria-live="polite" data-total-baru="{{ $laporan->total() }}">
            @if($laporan->isEmpty())
                <div class="l-empty">
                    @if($adaPenyaring)
                        <b>Tidak ada laporan yang cocok</b>Ubah kata kunci atau hapus filternya.<br>
                        <a class="l-btn" href="{{ $action }}">Hapus filter</a>
                    @else
                        <b>Belum ada laporan</b>{{ $kosong }}
                    @endif
                </div>
            @else
                <table class="l-table">
                    <thead>
                        <tr>
                            <th scope="col">Laporan</th>
                            @foreach($kolom as $k)
                                <th scope="col" @class(['opt' => str_contains($kelas[$k] ?? '', 'opt')])>{{ $judul[$k] }}</th>
                            @endforeach
                            <th scope="col"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($laporan as $item)
                            @php $tombol = $aksi ? $aksi($item) : null; @endphp
                            <tr data-href="{{ $detail($item) }}">
                                <td class="w"><a href="{{ $detail($item) }}">{{ $item->deskripsi_kerusakan ?: '-' }}</a><small>{{ $item->nomor_tiket }}@if($produk && $item->produk), {{ $item->produk }}@endif</small></td>
                                @foreach($kolom as $k)
                                    <td class="{{ $kelas[$k] ?? '' }}">
                                        @switch($k)
                                            @case('mesin')
                                                {{ $item->mesin?->nama_mesin ?? '-' }}
                                                @if(in_array((int) $item->id_line_produksi, $lineAnda, true))
                                                    <small class="mine">{{ $item->line?->nama_line_produksi }}<span title="Line Anda"><x-ph name="star" weight="fill" /><span class="sr-only">line Anda</span></span></small>
                                                @else
                                                    <small>{{ $item->line?->nama_line_produksi ?? '-' }}</small>
                                                @endif
                                                @break
                                            @case('pelapor')
                                                {{ $item->user?->nama_user ?? '-' }}<small>{{ Formatter::tanggal($item->tanggal_lapor) }}</small>
                                                @break
                                            @case('teknisi')
                                                <span class="l-who"><x-laporan.inisial :nama="$item->teknisiAktif?->nama_user" />{{ $item->teknisiAktif?->nama_user ?? '-' }}</span>
                                                @break
                                            @case('shift')
                                                @if($shift = $shifts[$item->id_laporan_kerusakan] ?? null)
                                                    {{ $shift->nama_shift }}<small>{{ substr($shift->jam_mulai, 0, 5) }} - {{ substr($shift->jam_selesai, 0, 5) }}</small>
                                                @else
                                                    -
                                                @endif
                                                @break
                                            @case('hasil')
                                                @foreach(['Verifikasi Awal' => $item->verifikasiAwal, 'Verifikasi Akhir' => $item->verifikasiAkhir] as $nama => $v)
                                                    @if($v)<small title="oleh {{ $v->leader?->nama_user }}">{{ $nama }}: <x-laporan.hasil :verifikasi="$v" /></small>@endif
                                                @endforeach
                                                @break
                                            @case('urgensi')
                                                <x-status-tag :badge="Formatter::urgensiBadge($item->tingkat_urgensi)" :dot="false" />
                                                @break
                                            @case('status')
                                                <x-status-tag :badge="Formatter::statusLaporanBadge($item->status_laporan)" />
                                                @break
                                            @case('tanggal')
                                                @php [$tgl, $jam] = array_pad(explode(', ', Formatter::tanggal($item->tanggal_lapor)), 2, ''); @endphp
                                                {{ $tgl }}<small>{{ $jam }}</small>
                                                @break
                                            @case('diperbarui')
                                                @php [$tgl, $jam] = array_pad(explode(', ', Formatter::tanggal($item->updated_at)), 2, ''); @endphp
                                                {{ $tgl }}<small>{{ $jam }}</small>
                                                @break
                                            @case('durasi')
                                                {{ Formatter::durasi($item->durasiPenyelesaian()) }}
                                                @break
                                        @endswitch
                                    </td>
                                @endforeach
                                <td class="act">
                                    @if($tombol)
                                        <a href="{{ $tombol[0] }}" @class(['l-btn sm', 'dark' => $tombol[2]])>{{ $tombol[1] }}</a>
                                    @else
                                        <x-ph name="caret-right" />
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <ul class="l-cards">
                    @foreach($laporan as $item)
                        @php
                            $tombol = $aksi ? $aksi($item) : null;
                            $kode = Formatter::kodeMesin($item->mesin?->kode_mesin, $item->id_line_produksi);
                            $shift = $shifts[$item->id_laporan_kerusakan] ?? null;
                            $durasi = in_array('durasi', $kolom, true) ? $item->durasiPenyelesaian() : null;
                            $hasil = in_array('hasil', $kolom, true)
                                ? array_filter(['Verifikasi Awal' => $item->verifikasiAwal, 'Verifikasi Akhir' => $item->verifikasiAkhir])
                                : [];
                        @endphp
                        <li class="l-rc" data-href="{{ $detail($item) }}">
                            <div class="l-rc-top">
                                <x-status-tag :badge="Formatter::statusLaporanBadge($item->status_laporan)" />
                                <time datetime="{{ $item->tanggal_lapor?->toIso8601String() }}">{{ Formatter::tanggal($item->tanggal_lapor, false) }}</time>
                            </div>
                            <h3><a href="{{ $detail($item) }}">{{ $item->deskripsi_kerusakan ?: '-' }}</a></h3>
                            <div class="l-rc-m">
                                <span class="d-ic l-code {{ $kode['nada'] }}" aria-hidden="true">{{ $kode['label'] }}</span>
                                <span>
                                    <b>{{ $item->mesin?->nama_mesin ?? '-' }}
                                        @if(in_array((int) $item->id_line_produksi, $lineAnda, true))
                                            <span class="mine" title="Line Anda"><x-ph name="star" weight="fill" /><span class="sr-only">line Anda</span></span>
                                        @endif
                                    </b>
                                    <small>{{ $item->line?->nama_line_produksi ?? '-' }}</small>
                                </span>
                                <x-status-tag :badge="Formatter::urgensiBadge($item->tingkat_urgensi)" :dot="false" />
                            </div>
                            @if(array_intersect(['pelapor', 'teknisi'], $kolom) || ($produk && $item->produk) || $shift || $durasi !== null || $hasil)
                                <dl>
                                    @if(in_array('pelapor', $kolom, true))<div><dt>Pelapor</dt><dd>{{ $item->user?->nama_user ?? '-' }}</dd></div>@endif
                                    @if(in_array('teknisi', $kolom, true))<div><dt>Teknisi</dt><dd>{{ $item->teknisiAktif?->nama_user ?? '-' }}</dd></div>@endif
                                    @if($produk && $item->produk)<div><dt>Produk</dt><dd>{{ $item->produk }}</dd></div>@endif
                                    @if($shift)<div><dt>Shift</dt><dd>{{ $shift->nama_shift }}</dd></div>@endif
                                    @if($durasi !== null)<div><dt>Durasi</dt><dd>{{ Formatter::durasi($durasi) }}</dd></div>@endif
                                    @foreach($hasil as $nama => $v)
                                        <div><dt>{{ $nama }}</dt><dd><x-laporan.hasil :verifikasi="$v" /></dd></div>
                                    @endforeach
                                </dl>
                            @endif
                            @if($tombol)
                                <a href="{{ $tombol[0] }}" @class(['l-btn', 'dark' => $tombol[2]])>{{ $tombol[1] }}</a>
                            @endif
                        </li>
                    @endforeach
                </ul>

                <x-laporan.halaman :laporan="$laporan" />
            @endif
        </div>
    </div>
</section>
