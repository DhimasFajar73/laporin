@extends('layouts.app')

@section('title', 'Hasil Produksi')
@section('heading', 'Hasil Produksi')
@section('subheading', 'Dari isian operator dan data import di line Anda')
@section('bare_content', '1')

@section('content')
@php
    use App\Http\Controllers\LeaderProduksiController as Produksi;
    use App\Support\Formatter;

    $hariIni = now()->toDateString();
    $kemarin = now()->subDay()->toDateString();
    $pintasan = [
        'Hari ini' => [$hariIni, $hariIni],
        'Kemarin' => [$kemarin, $kemarin],
        '7 hari' => [now()->subDays(6)->toDateString(), $hariIni],
        '30 hari' => [now()->subDays(29)->toDateString(), $hariIni],
    ];
    $tgl = fn ($waktu) => $waktu->locale('id')->isoFormat('D MMM YYYY');
    $periode = $perHari ? $tgl($dari) . ' sampai ' . $tgl($sampai) : $tgl($dari);

    // Tampilan memakai satu angka desimal; tingkatnya mengikuti angka yang tampil.
    $rate = fn (float $nilai) => Formatter::persen(round($nilai, 1));
    $porsi = fn (int $bagian, int $semua) => $semua > 0 ? $bagian / $semua * 100 : 0.0;
    $namaTingkat = ['aman' => 'Aman', 'pantau' => 'Perlu dipantau', 'tinggi' => 'Tinggi'];
    $satuan = $perHari ? 'hari' : 'jam';
@endphp

<div class="lap kc">
    @if($lines->isEmpty())
        <section class="l-card l-empty"><b>Anda belum memiliki penempatan line yang aktif</b>Hubungi Data Entry untuk mengatur penempatan.</section>
    @else
        <section class="l-card kc-saring">
            <nav class="k-pre" aria-label="Pilih periode">
                @foreach($pintasan as $label => [$awal, $akhir])
                    @php $aktif = $dari->toDateString() === $awal && $sampai->toDateString() === $akhir; @endphp
                    <a href="{{ route('leader.produksi.index', array_filter(['dari' => $awal, 'sampai' => $akhir, 'line' => $lineDipilih])) }}"
                       @class(['l-btn', 'dark' => $aktif]) @if($aktif) aria-current="true" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            <form method="GET" action="{{ route('leader.produksi.index') }}" class="k-fil" data-maks-hari="{{ $maksHari }}">
                <label>Dari<input type="date" name="dari" class="l-in" data-kirim-otomatis required value="{{ $dari->toDateString() }}"></label>
                <label>Sampai<input type="date" name="sampai" class="l-in" data-kirim-otomatis required value="{{ $sampai->toDateString() }}"></label>
                <label>Line
                    <select name="line" class="l-in" data-kirim-otomatis>
                        <option value="">Semua line saya</option>
                        @foreach($lines as $line)
                            <option value="{{ $line->id_line_produksi }}" @selected($lineDipilih === (int) $line->id_line_produksi)>{{ $line->nama_line_produksi }}</option>
                        @endforeach
                    </select>
                </label>
            </form>
            <x-laporan.galat untuk="sampai" />
            <div class="kc-bawah"><p class="d-note">Shift malam dihitung pada tanggal shift dimulai.</p><a class="l-btn kc-ke-impor" href="{{ route('leader.produksi.import.create') }}"><x-ph name="upload-simple" /><span>Import data</span></a></div>
        </section>

        @if(empty($rincian))
            <section class="l-card l-empty k-gap"><b>Belum ada data produksi</b>Tidak ada data pada {{ $periode }}. Data muncul setelah operator mengisi Data Mesin, atau setelah Anda meng-import hasil produksinya.</section>
        @else
            @php
                $total = $ringkasan['produksi'];
                $terisi = array_map(fn ($baik, $reject) => $baik + $reject, $tren['baik'], $tren['reject']);
                $aktif = array_filter($terisi);
                $puncak = $aktif ? array_search(max($aktif), $terisi, true) : 0;
                $tingkatTotal = Produksi::tingkat($ringkasan['reject_rate']);
                $titik = array_map(fn ($i) => [
                    'l' => $tren['labels'][$i],
                    'v' => round($porsi($tren['reject'][$i], $terisi[$i]), 2),
                    'r' => $tren['reject'][$i],
                    'p' => $terisi[$i],
                ], array_keys($aktif));

                $mesin = collect($perMesin)->map(fn ($m) => $m + ['tingkat' => Produksi::tingkat($m['reject_rate'])]);
                $jumlahTingkat = $mesin->countBy('tingkat');
                $terbanyak = max(1, ...array_column($rincian, 'produksi'));
                $inisial = fn (string $nama) => mb_strtoupper(collect(preg_split('/\s+/', trim($nama)))->take(2)->map(fn ($kata) => mb_substr($kata, 0, 1))->implode(''));

                $ekspor = [
                    ['semua', 'Semua data', null],
                    ...($aktif || $perHari ? [['waktu', "Per {$satuan}", count($tren['labels'])]] : []),
                    ['mesin', 'Per mesin', count($perMesin)],
                    ['operator', 'Mesin dan operator', count($rincian)],
                ];
            @endphp

            <section class="l-card kc-ekspor">
                <i><x-ph name="download-simple" /></i>
                <div><h2>Export ke Excel</h2><p>Mengikuti periode dan line yang dipilih</p></div>
                <nav aria-label="Pilih data yang diunduh">
                    @foreach($ekspor as [$bagian, $nama, $jumlah])
                        <a class="kc-chip" href="{{ route('leader.produksi.export', array_filter(['dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString(), 'line' => $lineDipilih, 'bagian' => $bagian])) }}"><span>{{ $nama }}</span>@if($jumlah !== null)<b>{{ $jumlah }}</b>@endif</a>
                    @endforeach
                </nav>
            </section>

            @if($impor['produksi'] > 0)
                <p class="kc-info"><x-ph name="upload-simple" /><span><b>{{ $impor['produksi'] === $total ? 'Semua' : Formatter::angka($impor['produksi']) . ' dari ' . Formatter::angka($total) }}</b> <span>produksi berasal dari data import{{ $perHari ? ", di {$impor['hari']} hari" : '' }}. Mesin dan tanggal yang sudah diisi operator memakai data operator.</span></span></p>
            @endif

            <div class="kc-kpis">
                <article class="kc-kpi gelap">
                    <header><span>Total produksi</span><i><x-ph name="package" /></i></header>
                    <strong>{{ Formatter::angka($total) }}</strong>
                    <small>{{ $aktif ? "Tertinggi {$tren['labels'][$puncak]}, " . Formatter::angka($terisi[$puncak]) : 'Semuanya dari data import' }}</small>
                    @if($aktif)<x-produksi.garis-kecil :nilai="$terisi" class="limau" />@endif
                </article>
                <article class="kc-kpi">
                    <header><span>Hasil baik</span><i><x-ph name="check-circle" /></i></header>
                    <strong>{{ Formatter::angka($ringkasan['baik']) }}</strong>
                    <small>{{ $rate($porsi($ringkasan['baik'], $total)) }} dari produksi</small>
                    <span class="kc-batang"><u style="width:{{ round($porsi($ringkasan['baik'], $total), 1) }}%"></u></span>
                </article>
                <article class="kc-kpi">
                    <header><span>Reject</span><i><x-ph name="x-circle" /></i></header>
                    <strong>{{ Formatter::angka($ringkasan['reject']) }}</strong>
                    <small>{{ $aktif ? 'Rata-rata ' . Formatter::angka(round(array_sum($tren['reject']) / count($aktif))) . " per {$satuan} terisi" : $rate($porsi($ringkasan['reject'], $total)) . ' dari produksi' }}</small>
                    @if($aktif)<x-produksi.garis-kecil :nilai="$tren['reject']" class="merah" />@endif
                </article>
                <article class="kc-kpi t-{{ $tingkatTotal }}">
                    <header><span>Reject rate</span><i><x-ph name="percent" /></i></header>
                    <strong>{{ $rate($ringkasan['reject_rate']) }}</strong>
                    <small>{{ $namaTingkat[$tingkatTotal] }}</small>
                    {{-- Busur penuh pada 10%. --}}
                    <x-produksi.meter :persen="$ringkasan['reject_rate'] * 10" />
                </article>
            </div>

            @if($aktif)
            <div class="k-charts">
                <section class="l-card">
                    <div class="l-head"><div><h2>Produksi per {{ $satuan }}</h2><p>{{ $periode }}@if(!$perHari && $impor['produksi'] > 0){{ '. Data import tidak punya jam, jadi tidak ada di grafik ini.' }}@endif</p></div></div>
                    <div class="k-ch g-ganti" data-grafik="{{ json_encode($tren) }}" @unless($perHari) data-per-jam @endunless></div>
                </section>
                @if($titik)
                    <section class="l-card">
                        <div class="l-head"><div><h2>Reject rate per {{ $satuan }}</h2><p>Hanya {{ $satuan }} yang ada produksinya</p></div></div>
                        <div class="kc-garis" data-titik="{{ json_encode($titik) }}"></div>
                    </section>
                @endif
            </div>
            @else
                <section class="l-card l-empty"><b>Tidak ada rincian per jam</b>Data import hanya punya jumlah per hari.</section>
            @endif

            <section class="kc-bagian">
                <div class="kc-judul">
                    <h2>Per mesin</h2>
                    <div class="kc-tab" role="group" aria-label="Saring menurut reject rate">
                        <button type="button" data-tingkat="" aria-pressed="true"><span>Semua</span> <b>{{ $mesin->count() }}</b></button>
                        @foreach($namaTingkat as $kunci => $nama)
                            <button type="button" data-tingkat="{{ $kunci }}" aria-pressed="false" @disabled(!$jumlahTingkat->get($kunci))><span>{{ $nama }}</span> <b>{{ $jumlahTingkat->get($kunci, 0) }}</b></button>
                        @endforeach
                    </div>
                </div>
                <div class="kc-grid">
                    @foreach($mesin as $m)
                        <article class="kc-mesin t-{{ $m['tingkat'] }}" data-tingkat="{{ $m['tingkat'] }}">
                            <span class="kc-label">Reject {{ $rate($m['reject_rate']) }}</span>
                            <div class="kc-putar"><x-produksi.meter :persen="$porsi($m['produksi'], $total)" /><b>{{ round($porsi($m['produksi'], $total)) }}%</b><small>dari total</small></div>
                            <em>{{ $namaTingkat[$m['tingkat']] }}<span> {{ $rate($m['reject_rate']) }}</span></em>
                            <h3>{{ $m['mesin'] }}</h3>
                            <p>{{ $m['kode_mesin'] }}, {{ $m['line'] }}</p>
                            @if($m['impor'])<span class="kc-impor"><x-ph name="upload-simple" /><span>Data import</span></span>@endif
                            <dl>
                                <div><dt>Produksi</dt><dd>{{ Formatter::angka($m['produksi']) }}</dd></div>
                                <div><dt>Reject</dt><dd>{{ Formatter::angka($m['reject']) }}</dd></div>
                            </dl>
                            <button type="button" class="kc-buka" data-mesin="{{ $m['id_mesin'] }}" data-nama="{{ $m['mesin'] }}" aria-label="Lihat operator {{ $m['mesin'] }}"><x-ph name="arrow-down" /></button>
                        </article>
                    @endforeach
                </div>
                <p class="kc-ket">Aman di bawah 2%, perlu dipantau 2 sampai 5%, tinggi di atas 5%.</p>
                <button type="button" class="l-btn kc-lagi" hidden></button>
            </section>

            <section class="l-card kc-daftar" tabindex="-1" aria-label="Mesin dan operator">
                <div class="l-head"><h2>Mesin dan operator</h2><button type="button" class="kc-lepas" hidden></button></div>
                <div class="k-tblw">
                    <table class="l-table k-tbl kc-tbl">
                        <thead>
                            <tr>
                                @foreach(['Mesin', 'Operator', 'Jam terisi', 'Produksi', 'Reject', 'Reject rate'] as $judul)<th scope="col">{{ $judul }}</th>@endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($rincian as $b)
                                <tr data-mesin="{{ $b['id_mesin'] }}">
                                    <td><b>{{ $b['mesin'] }}</b><small>{{ $b['kode_mesin'] }}, {{ $b['line'] }}</small></td>
                                    <td>@if($b['impor'])<span class="kc-impor"><x-ph name="upload-simple" /><span>Data import</span></span>@else<span class="kc-orang"><i aria-hidden="true">{{ $inisial($b['operator']) }}</i>{{ $b['operator'] }}</span>@endif</td>
                                    <td>{{ $b['impor'] ? "{$b['hari_impor']} hari" : Formatter::angka($b['jam_terisi']) }}</td>
                                    <td><span class="kc-pro">{{ Formatter::angka($b['produksi']) }}<span class="kc-batang"><u style="width:{{ round($b['produksi'] / $terbanyak * 100, 1) }}%"></u></span></span></td>
                                    <td>{{ Formatter::angka($b['reject']) }}</td>
                                    <td><span class="kc-rate t-{{ Produksi::tingkat($b['reject_rate']) }}">{{ $rate($b['reject_rate']) }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="k-cards">
                    @foreach($rincian as $b)
                        <article class="k-card" data-mesin="{{ $b['id_mesin'] }}">
                            <header>
                                <span><b>{{ $b['mesin'] }}</b><small>{{ $b['kode_mesin'] }}, {{ $b['line'] }}</small></span>
                                <span class="kc-rate t-{{ Produksi::tingkat($b['reject_rate']) }}">{{ $rate($b['reject_rate']) }}</span>
                            </header>
                            @if($b['impor'])<span class="kc-impor"><x-ph name="upload-simple" /><span>Data import</span></span>@else<span class="kc-orang"><i aria-hidden="true">{{ $inisial($b['operator']) }}</i>{{ $b['operator'] }}</span>@endif
                            <dl>
                                <div><dt>Produksi</dt><dd>{{ Formatter::angka($b['produksi']) }}</dd></div>
                                <div><dt>Reject</dt><dd>{{ Formatter::angka($b['reject']) }}</dd></div>
                                <div><dt>{{ $b['impor'] ? 'Hari' : 'Jam terisi' }}</dt><dd>{{ Formatter::angka($b['impor'] ? $b['hari_impor'] : $b['jam_terisi']) }}</dd></div>
                            </dl>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    @endif
</div>
@endsection
