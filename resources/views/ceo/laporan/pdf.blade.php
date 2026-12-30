@php
    use App\Support\Formatter;
    use App\Support\GayaDokumen;

    $warnaStatus = GayaDokumen::status();
    $warnaUrgensi = GayaDokumen::urgensi();
    $label = fn ($teks, $warna) => '<span class="label" style="background:#' . ($warna[0] ?? 'E2E8F0') . ';color:#' . ($warna[1] ?? '475569') . '">' . e($teks) . '</span>';
    $jumlah = fn (array $status) => array_sum(array_intersect_key($perStatus, array_flip($status)));

    $selesai = $jumlah(['selesai']);
    $ditolak = $jumlah(['ditolak_leader']);
    $menunggu = $jumlah(['menunggu_verifikasi_leader', 'menunggu_verifikasi_selesai']);
    $kotak = [
        ['Total laporan', $total, '#0f172a', '#ffffff', '#cbd5e1'],
        ['Menunggu leader', $menunggu, '#fef3c7', '#92400e', '#92400e'],
        ['Sedang ditangani', $total - $selesai - $ditolak - $menunggu, '#ede9fe', '#5b21b6', '#5b21b6'],
        ['Selesai', $selesai, '#d1fae5', '#065f46', '#065f46'],
        ['Ditolak', $ditolak, '#fee2e2', '#991b1b', '#991b1b'],
    ];
    $batang = ['kritis' => '#ef4444', 'tinggi' => '#f97316', 'sedang' => '#f59e0b', 'rendah' => '#22c55e'];
    $isiBatang = array_filter(array_intersect_key($perUrgensi, $batang));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Kerusakan Mesin</title>
    <style>
        @page { margin: 28px 30px 44px; }
        /* Jangan memakai * untuk margin: dompdf ikut menghapus margin halaman. */
        h1, p { margin: 0; }
        body { margin: 0; font-family: Helvetica, Arial, sans-serif; font-size: 8.5px; line-height: 1.35; color: #334155; }
        /* Bukan collapse: untuk 300 baris dompdf memakai 28 MB lebih banyak. */
        table { width: 100%; border-collapse: separate; border-spacing: 0; }

        .kepala { margin: -28px -30px 0; padding: 20px 30px 18px; background: #0f172a; border-bottom: 5px solid #bef264; }
        .kepala td { vertical-align: middle; }
        .kepala h1 { font-size: 20px; line-height: 1.2; color: #ffffff; }
        .kepala p { margin-top: 4px; font-size: 9px; color: #cbd5e1; }
        .kepala .logo { width: 150px; text-align: right; }

        .bingkai { margin: 14px -6px 0; }
        .angka { table-layout: fixed; border-collapse: separate; border-spacing: 6px 0; }
        .angka td { width: 20%; vertical-align: top; padding: 9px 12px; border-radius: 8px; }
        .angka b { display: block; font-size: 20px; line-height: 1.15; }

        .urgensi { margin-top: 12px; }
        .urgensi .batang td { height: 8px; font-size: 1px; line-height: 1px; }
        .urgensi p { margin-top: 5px; color: #475569; }
        .urgensi span { padding-right: 16px; }
        .urgensi i { display: inline-block; width: 7px; height: 7px; margin-right: 4px; border-radius: 4px; }

        .catatan { margin-top: 12px; padding: 7px 10px; border-radius: 6px; background: #fef3c7; color: #92400e; }

        .daftar { margin-top: 14px; table-layout: fixed; }
        .daftar th { padding: 8px 7px; background: #1e293b; color: #ffffff; font-size: 8.5px; text-align: left; }
        .daftar td { padding: 7px; vertical-align: top; }
        .daftar tr { page-break-inside: avoid; }
        .daftar .genap td { background: #f1f5f9; }
        .daftar b { color: #0f172a; }
        .daftar small { display: block; font-size: 7.5px; color: #64748b; }
        .tengah { text-align: center; }
        .label { display: inline-block; padding: 2px 6px; border-radius: 6px; font-size: 7.5px; font-weight: bold; }
        .kosong { padding: 36px !important; text-align: center; color: #64748b; }
        .kaki { position: fixed; bottom: -26px; left: 0; font-size: 7.5px; color: #64748b; }
    </style>
</head>
<body>
    <div class="kaki">LaporIN, laporan kerusakan mesin</div>

    <div class="kepala">
        <table>
            <tr>
                <td>
                    <h1>Laporan Kerusakan Mesin</h1>
                    <p>{{ $keterangan }} Dibuat {{ Formatter::tanggal($generatedAt) }}.</p>
                </td>
                <td class="logo"><img src="{{ public_path('images/logo-dokumen.png') }}" width="122" height="30" alt="LaporIN"></td>
            </tr>
        </table>
    </div>

    <div class="bingkai"><table class="angka">
        <tr>
            @foreach($kotak as [$nama, $nilai, $latar, $warna, $warnaNama])
                <td style="background: {{ $latar }}; color: {{ $warnaNama }};"><b style="color: {{ $warna }};">{{ Formatter::angka($nilai) }}</b>{{ $nama }}</td>
            @endforeach
        </tr>
    </table></div>

    @if($isiBatang)
        <div class="urgensi">
            <table class="batang">
                <tr>
                    @foreach($batang as $kunci => $warna)
                        @isset($isiBatang[$kunci])<td style="width: {{ round($isiBatang[$kunci] / array_sum($isiBatang) * 100, 2) }}%; background: {{ $warna }};">&nbsp;</td>@endisset
                    @endforeach
                </tr>
            </table>
            <p>
                @foreach($batang as $kunci => $warna)
                    <span><i style="background: {{ $warna }};"></i>Urgensi {{ mb_strtolower(config("laporin.urgencies.{$kunci}")) }}: <b>{{ Formatter::angka($perUrgensi[$kunci] ?? 0) }}</b></span>
                @endforeach
            </p>
        </div>
    @endif

    @if($total > $laporan->count())
        <p class="catatan"><b>PDF ini memuat {{ $laporan->count() }} laporan terbaru.</b> Unduh Excel untuk semuanya, atau persempit filternya. Angka di atas menghitung semua laporan.</p>
    @endif

    <table class="daftar">
        <thead>
            <tr>
                <th style="width: 3.5%;" class="tengah">No</th>
                <th style="width: 13%;">Tiket</th>
                <th style="width: 10.5%;">Tanggal</th>
                <th style="width: 12%;">Pelapor</th>
                <th style="width: 15%;">Mesin</th>
                <th style="width: 13%;">Line dan gedung</th>
                <th style="width: 10%;">Produk</th>
                <th style="width: 7.5%;">Urgensi</th>
                <th style="width: 15.5%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($laporan as $item)
                <tr @class(['genap' => $loop->even])>
                    <td class="tengah">{{ $loop->iteration }}</td>
                    <td><b>{{ $item->nomor_tiket }}</b></td>
                    <td>{{ $item->tanggal_lapor?->format('d/m/Y H:i') ?? '-' }}</td>
                    <td>{{ $item->user?->nama_user ?? '-' }}</td>
                    <td><b>{{ $item->mesin?->nama_mesin ?? '-' }}</b>@if($item->mesin?->kode_mesin)<small>{{ $item->mesin->kode_mesin }}</small>@endif</td>
                    <td>{{ $item->line?->nama_line_produksi ?? '-' }}@if($item->line?->gedung?->nama_gedung)<small>{{ $item->line->gedung->nama_gedung }}</small>@endif</td>
                    <td>{{ $item->produk ?: '-' }}</td>
                    <td>{!! $label($item->urgencyLabel(), $warnaUrgensi[$item->urgencyLabel()] ?? []) !!}</td>
                    <td>{!! $label($item->statusLabel(), $warnaStatus[$item->statusLabel()] ?? []) !!}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="kosong">Tidak ada data sesuai filter.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
