@extends('layouts.app')

@section('title', 'Hasil Produksi Line')
@section('heading', 'Hasil Produksi Line')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')
@php
    $card = 'rounded-3xl border border-slate-200/70 bg-white shadow-sm';
    $input = 'h-11 w-full rounded-2xl border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10';
    $angka = fn ($n) => number_format($n, 0, ',', '.');
    $persen = fn ($n) => number_format($n, 2, ',', '.') . '%';

    $hariIni = now()->toDateString();
    $kemarin = now()->subDay()->toDateString();
    $pintasan = [
        'Hari ini' => [$hariIni, $hariIni],
        'Kemarin' => [$kemarin, $kemarin],
        '7 hari' => [now()->subDays(6)->toDateString(), $hariIni],
        '30 hari' => [now()->subDays(29)->toDateString(), $hariIni],
    ];

    $periode = $perHari
        ? $dari->translatedFormat('d M Y') . ' – ' . $sampai->translatedFormat('d M Y')
        : $dari->translatedFormat('d M Y');

    $kartu = [
        ['Total Produksi', 'package', $angka($ringkasan['produksi']), 'text-slate-900'],
        ['Hasil Baik', 'package-check', $angka($ringkasan['baik']), 'text-slate-900'],
        ['Reject', 'package-x', $angka($ringkasan['reject']), 'text-rose-600'],
        ['Reject Rate', 'percent', $persen($ringkasan['reject_rate']), 'text-amber-600'],
    ];
@endphp

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    <section class="{{ $card }} p-5 sm:p-8">
        <h2 class="text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl">Hasil Produksi Line</h2>
        <p class="mt-3 text-sm text-slate-500 sm:text-base">
            Total dari data mesin per jam yang diisi operator di line penempatan Anda.
        </p>
        <div class="mt-3 flex flex-wrap items-center gap-2">
            @foreach($lines as $line)
                <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white/80 px-3 py-1.5 text-xs font-medium text-slate-600">
                    <i data-lucide="git-branch" class="h-3.5 w-3.5 text-slate-400"></i>
                    {{ $line->nama_line_produksi }}
                </span>
            @endforeach
        </div>
    </section>

    @if($errors->any())
        <div class="rounded-2xl border border-rose-100 bg-rose-50 p-4 text-sm font-semibold text-rose-700">
            {{ $errors->first() }}
        </div>
    @endif

    @if($lines->isEmpty())
        <section class="{{ $card }} p-5 text-center sm:p-8">
            <p class="text-sm font-semibold text-slate-600">Anda belum memiliki penempatan line yang aktif.</p>
            <p class="mt-1 text-xs text-slate-400">Hubungi Data Entry untuk mengatur penempatan.</p>
        </section>
    @else

    {{-- ============ FILTER ============ --}}
    <section class="{{ $card }} space-y-4 p-4 sm:p-5">
        <div class="flex flex-wrap gap-2">
            @foreach($pintasan as $label => [$awal, $akhir])
                @php $aktif = $dari->toDateString() === $awal && $sampai->toDateString() === $akhir; @endphp
                <a href="{{ route('leader.produksi.index', array_filter(['dari' => $awal, 'sampai' => $akhir, 'line' => $lineDipilih])) }}"
                   @if($aktif) aria-current="true" @endif
                   class="rounded-full border px-3 py-1.5 text-xs font-semibold transition {{ $aktif ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('leader.produksi.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
            <div>
                <label for="dari" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500">Dari</label>
                <input type="date" name="dari" id="dari" value="{{ $dari->toDateString() }}" class="{{ $input }}">
            </div>
            <div>
                <label for="sampai" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500">Sampai</label>
                <input type="date" name="sampai" id="sampai" value="{{ $sampai->toDateString() }}" class="{{ $input }}">
            </div>
            <div>
                <label for="line" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500">Line</label>
                <select name="line" id="line" class="{{ $input }}">
                    <option value="">Semua line saya</option>
                    @foreach($lines as $line)
                        <option value="{{ $line->id_line_produksi }}" @selected($lineDipilih === (int) $line->id_line_produksi)>
                            {{ $line->nama_line_produksi }}
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-2xl bg-slate-900 px-5 text-sm font-semibold text-white transition hover:bg-slate-800">
                <i data-lucide="filter" class="h-4 w-4"></i> Tampilkan
            </button>
        </form>
        <p class="text-[11px] text-slate-400">Shift malam dihitung pada tanggal shift dimulai.</p>
    </section>

    {{-- ============ RINGKASAN ============ --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        @foreach($kartu as [$label, $ikon, $nilai, $warna])
            <div class="{{ $card }} p-4 sm:p-5">
                <div class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                    <i data-lucide="{{ $ikon }}" class="h-3.5 w-3.5"></i> {{ $label }}
                </div>
                <p class="mt-2 text-2xl font-black tabular-nums {{ $warna }}">{{ $nilai }}</p>
            </div>
        @endforeach
    </div>

    @if(empty($rincian))
        <section class="{{ $card }} p-5 text-center sm:p-8">
            <p class="text-sm font-semibold text-slate-600">Belum ada data produksi pada {{ $periode }}.</p>
            <p class="mt-1 text-xs text-slate-400">Data muncul setelah operator mengisi Data Mesin per Jam.</p>
        </section>
    @else

    {{-- ============ GRAFIK ============ --}}
    <div class="grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-3 lg:gap-6">
        <section class="{{ $card }} min-w-0 p-4 sm:p-5 lg:col-span-2">
            <h3 class="text-base font-extrabold text-slate-900">Produksi {{ $perHari ? 'per Hari' : 'per Jam' }}</h3>
            <p class="mt-0.5 text-xs text-slate-500">{{ $periode }}</p>
            <div class="relative mt-4" style="height: 320px;">
                <canvas id="produksiTrenChart" role="img" aria-label="Grafik hasil baik dan reject {{ $perHari ? 'per hari' : 'per jam' }}"></canvas>
            </div>
        </section>

        <section class="{{ $card }} min-w-0 p-4 sm:p-5 lg:col-span-1">
            <h3 class="text-base font-extrabold text-slate-900">Produksi per Mesin</h3>
            <p class="mt-0.5 text-xs text-slate-500">{{ $periode }}</p>
            <div class="mt-4 overflow-y-auto" style="max-height: 320px;">
                <div class="relative" style="height: {{ max(180, count($perMesin['labels']) * 56 + 70) }}px;">
                    <canvas id="produksiMesinChart" role="img" aria-label="Grafik hasil baik dan reject per mesin"></canvas>
                </div>
            </div>
        </section>
    </div>

    {{-- ============ RINCIAN ============ --}}
    <section class="{{ $card }} overflow-hidden">
        <div class="border-b border-slate-100 p-4 sm:p-5">
            <h3 class="text-base font-extrabold text-slate-900">Rincian Mesin &amp; Operator</h3>
            <p class="mt-0.5 text-xs text-slate-500">Diurutkan dari produksi terbanyak.</p>
        </div>
        <div class="overflow-x-auto p-3 sm:p-5">
            <table class="table-standard w-full text-left text-sm">
                <thead>
                    <tr>
                        <th>Mesin</th>
                        <th>Operator</th>
                        <th>Jam Terisi</th>
                        <th>Produksi</th>
                        <th>Reject</th>
                        <th>Reject Rate</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rincian as $baris)
                        <tr>
                            <td>
                                <p class="font-semibold text-slate-900">{{ $baris['mesin'] }}</p>
                                <p class="text-[11px] text-slate-500">{{ $baris['kode_mesin'] }} &bull; {{ $baris['line'] }}</p>
                            </td>
                            <td class="font-medium text-slate-700">{{ $baris['operator'] }}</td>
                            <td class="tabular-nums text-slate-700">{{ $angka($baris['jam_terisi']) }}</td>
                            <td class="tabular-nums font-semibold text-slate-700">{{ $angka($baris['produksi']) }}</td>
                            <td class="tabular-nums font-semibold {{ $baris['reject'] > 0 ? 'text-rose-600' : 'text-slate-500' }}">{{ $angka($baris['reject']) }}</td>
                            <td class="tabular-nums text-slate-700">{{ $persen($baris['reject_rate']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @endif
    @endif
</div>
@endsection

@if(!empty($rincian))
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof Chart === 'undefined') {
            console.error('Chart.js belum dimuat!');
            return;
        }

        const angka = new Intl.NumberFormat('id-ID');
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        function buatGrafik(id, data, horizontal) {
            const sumbuNilai = {
                stacked: true, beginAtZero: true,
                ticks: { precision: 0, maxTicksLimit: 6, callback: (v) => angka.format(v) },
                grid: { color: 'rgba(148, 163, 184, 0.15)' }, border: { display: false },
            };
            const sumbuKategori = { stacked: true, grid: { display: false }, border: { display: false } };
            const seri = (label, nilai, warna) => ({
                label: label, data: nilai, backgroundColor: warna,
                borderColor: '#ffffff',
                // Jarak tipis antara segmen bertumpuk.
                borderWidth: horizontal ? { right: 1 } : { top: 1 },
                borderRadius: 4, maxBarThickness: 24,
            });

            new Chart(document.getElementById(id), {
                type: 'bar',
                data: {
                    labels: data.labels,
                    datasets: [
                        seri('Hasil baik', data.baik, '#2563eb'),
                        seri('Reject', data.reject, '#e11d48'),
                    ],
                },
                options: {
                    indexAxis: horizontal ? 'y' : 'x',
                    responsive: true, maintainAspectRatio: false,
                    animation: reduceMotion ? false : { duration: 600 },
                    interaction: { mode: 'index', axis: horizontal ? 'y' : 'x', intersect: false },
                    scales: horizontal
                        ? { x: sumbuNilai, y: sumbuKategori }
                        : { x: sumbuKategori, y: sumbuNilai },
                    plugins: {
                        legend: { position: 'bottom', labels: { usePointStyle: true, padding: 16, color: '#475569' } },
                        tooltip: {
                            callbacks: {
                                title: (items) => [].concat(data.labels[items[0].dataIndex]).join(' '),
                                label: (c) => c.dataset.label + ': ' + angka.format(c.raw),
                                footer: (items) => 'Total: ' + angka.format(items.reduce((t, c) => t + c.raw, 0)),
                            },
                        },
                    },
                },
            });
        }

        buatGrafik('produksiTrenChart', @json($tren), false);
        buatGrafik('produksiMesinChart', @json($perMesin), true);
    });
</script>
@endpush
@endif
