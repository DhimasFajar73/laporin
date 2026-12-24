@extends('layouts.app')

@section('title', 'Hasil Produksi')
@section('heading', 'Hasil Produksi')
@section('subheading', 'Dari data yang diisi operator di line Anda')
@section('bare_content', '1')

@section('content')
@php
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
@endphp

<div class="lap">
    @if($lines->isEmpty())
        <section class="l-card l-empty"><b>Anda belum memiliki penempatan line yang aktif</b>Hubungi Data Entry untuk mengatur penempatan.</section>
    @else
        <section class="l-card">
            <nav class="k-pre" aria-label="Pilih periode">
                @foreach($pintasan as $label => [$awal, $akhir])
                    @php $aktif = $dari->toDateString() === $awal && $sampai->toDateString() === $akhir; @endphp
                    <a href="{{ route('leader.produksi.index', array_filter(['dari' => $awal, 'sampai' => $akhir, 'line' => $lineDipilih])) }}"
                       @class(['l-btn', 'dark' => $aktif]) @if($aktif) aria-current="true" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            <form method="GET" action="{{ route('leader.produksi.index') }}" class="k-fil">
                <label>Dari<input type="date" name="dari" class="l-in" value="{{ $dari->toDateString() }}"></label>
                <label>Sampai<input type="date" name="sampai" class="l-in" value="{{ $sampai->toDateString() }}"></label>
                <label>Line
                    <select name="line" class="l-in" data-kirim-otomatis>
                        <option value="">Semua line saya</option>
                        @foreach($lines as $line)
                            <option value="{{ $line->id_line_produksi }}" @selected($lineDipilih === (int) $line->id_line_produksi)>{{ $line->nama_line_produksi }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="l-btn">Tampilkan</button>
            </form>
            <x-laporan.galat untuk="sampai" />
            <p class="d-note">Shift malam dihitung pada tanggal shift dimulai.</p>
        </section>

        <div class="d-stats k-gap">
            <x-stat-card label="Total produksi" :value="Formatter::angka($ringkasan['produksi'])" icon="package" tone="blue" />
            <x-stat-card label="Hasil baik" :value="Formatter::angka($ringkasan['baik'])" icon="check-circle" tone="green" />
            <x-stat-card label="Reject" :value="Formatter::angka($ringkasan['reject'])" icon="x-circle" tone="red" />
            <x-stat-card label="Reject rate" :value="Formatter::persen($ringkasan['reject_rate'])" icon="percent" tone="amber" />
        </div>

        @if(empty($rincian))
            <section class="l-card l-empty k-gap"><b>Belum ada data produksi</b>Tidak ada data pada {{ $periode }}. Data muncul setelah operator mengisi Data Mesin.</section>
        @else
            <div class="k-charts">
                <section class="l-card">
                    <div class="l-head"><div><h2>Produksi {{ $perHari ? 'per hari' : 'per jam' }}</h2><p>{{ $periode }}</p></div></div>
                    <div class="k-ch"><canvas data-grafik="{{ json_encode($tren) }}" role="img" aria-label="Grafik hasil baik dan reject {{ $perHari ? 'per hari' : 'per jam' }}"></canvas></div>
                </section>
                <section class="l-card">
                    <div class="l-head"><div><h2>Produksi per mesin</h2><p>{{ $periode }}</p></div></div>
                    <div class="k-gulir">
                        <div class="k-ch" style="height:{{ max(300, count($perMesin['labels']) * 56 + 70) }}px"><canvas data-grafik="{{ json_encode($perMesin) }}" data-mendatar role="img" aria-label="Grafik hasil baik dan reject per mesin"></canvas></div>
                    </div>
                </section>
            </div>

            <section class="l-card">
                <div class="l-head"><h2>Mesin dan operator</h2></div>
                <div class="k-tblw">
                    <table class="l-table k-tbl">
                        <thead>
                            <tr>
                                @foreach(['Mesin', 'Operator', 'Jam terisi', 'Produksi', 'Reject', 'Reject rate'] as $judul)<th scope="col">{{ $judul }}</th>@endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($rincian as $b)
                                <tr>
                                    <td><b>{{ $b['mesin'] }}</b><small>{{ $b['kode_mesin'] }}, {{ $b['line'] }}</small></td>
                                    <td>{{ $b['operator'] }}</td>
                                    <td>{{ Formatter::angka($b['jam_terisi']) }}</td>
                                    <td>{{ Formatter::angka($b['produksi']) }}</td>
                                    <td>{{ Formatter::angka($b['reject']) }}</td>
                                    <td>{{ Formatter::persen($b['reject_rate']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="k-cards">
                    @foreach($rincian as $b)
                        <article class="k-card">
                            <header>
                                <span><b>{{ $b['mesin'] }}</b><small>{{ $b['kode_mesin'] }}, {{ $b['line'] }}</small></span>
                                <span class="k-kanan"><small>Operator</small>{{ $b['operator'] }}</span>
                            </header>
                            <dl>
                                <div><dt>Produksi</dt><dd>{{ Formatter::angka($b['produksi']) }}</dd></div>
                                <div><dt>Reject</dt><dd>{{ Formatter::angka($b['reject']) }} ({{ Formatter::persen($b['reject_rate']) }})</dd></div>
                                <div><dt>Jam terisi</dt><dd>{{ Formatter::angka($b['jam_terisi']) }}</dd></div>
                            </dl>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    @endif
</div>
@endsection
