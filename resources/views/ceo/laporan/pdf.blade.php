<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Kerusakan Mesin</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; font-size: 9px; color: #0f172a; padding: 20px; }
        h1 { font-size: 16px; font-weight: bold; margin-bottom: 4px; color: #0f172a; }
        .meta { font-size: 8.5px; color: #64748b; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid #e2e8f0; }
        .meta span { margin-right: 12px; display: inline-block; }
        table { width: 100%; table-layout: fixed; border-collapse: separate; border-spacing: 0; }
        thead th { background: #0f172a; color: #ffffff; padding: 8px 6px; text-align: left; font-size: 8px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: bold; }
        tbody td { padding: 6px; border-bottom: 1px solid #f1f5f9; font-size: 8.5px; vertical-align: top; color: #334155; }
        tbody tr:nth-child(even) { background: #f8fafc; }
        .center { text-align: center; }
        .footer { margin-top: 16px; font-size: 7.5px; color: #94a3b8; text-align: right; }
        .empty { text-align: center; padding: 32px; color: #94a3b8; }
        .badge { display: inline-block; padding: 2px 6px; border-radius: 4px; font-size: 7.5px; font-weight: bold; }
        .badge-selesai { background: #dcfce7; color: #166534; }
        .badge-proses { background: #fef3c7; color: #92400e; }
        .badge-ditolak { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>

    <h1>Laporan Kerusakan Mesin</h1>
    <div class="meta">
        <span><strong>Dicetak:</strong> {{ $generatedAt->format('d M Y H:i') }}</span>
        <span><strong>Total:</strong> {{ $total }} laporan</span>
        @if($total > $laporan->count()) <span><strong>PDF ini memuat {{ $laporan->count() }} laporan terbaru.</strong> Unduh Excel untuk semuanya, atau persempit filternya.</span> @endif
        @if(!empty($filters['periode'])) <span><strong>Periode:</strong> {{ ucfirst($filters['periode']) }}</span> @endif
        @if(!empty($filters['status'])) <span><strong>Status:</strong> {{ config('laporin.report_statuses.' . $filters['status'], $filters['status']) }}</span> @endif
        @if(!empty($filters['urgensi'])) <span><strong>Urgensi:</strong> {{ config('laporin.urgencies.' . $filters['urgensi'], $filters['urgensi']) }}</span> @endif
        @if(!empty($filters['search'])) <span><strong>Cari:</strong> "{{ $filters['search'] }}"</span> @endif
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 24px;" class="center">No</th>
                <th style="width: 80px;">Tiket</th>
                <th style="width: 80px;">Tanggal</th>
                <th style="width: 90px;">Pelapor</th>
                <th style="width: 120px;">Mesin</th>
                <th style="width: 110px;">Line / Gedung</th>
                <th style="width: 100px;">Produk</th>
                <th style="width: 60px;">Urgensi</th>
                <th style="width: 70px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($laporan as $i => $item)
                @php
                    $statusClass = 'badge-proses';
                    if ($item->status_laporan === 'selesai') $statusClass = 'badge-selesai';
                    elseif ($item->status_laporan === 'ditolak_leader') $statusClass = 'badge-ditolak';
                @endphp
                <tr>
                    <td class="center">{{ $i + 1 }}</td>
                    <td style="font-family: monospace; font-weight: bold;">{{ $item->nomor_tiket }}</td>
                    <td>{{ $item->tanggal_lapor?->format('d/m/Y H:i') ?? '-' }}</td>
                    <td>{{ $item->user?->nama_user ?? '-' }}</td>
                    <td>
                        <strong>{{ $item->mesin?->nama_mesin ?? '-' }}</strong>
                        @if($item->mesin?->kode_mesin)
                            <div style="color:#94a3b8; font-size:7.5px;">{{ $item->mesin->kode_mesin }}</div>
                        @endif
                    </td>
                    <td>
                        {{ $item->line?->nama_line_produksi ?? '-' }}
                        @if($item->line?->gedung?->nama_gedung)
                            <div style="color:#94a3b8; font-size:7.5px;">{{ $item->line->gedung->nama_gedung }}</div>
                        @endif
                    </td>
                    <td>{{ $item->produk ?: '-' }}</td>
                    <td>{{ $item->urgencyLabel() }}</td>
                    <td><span class="badge {{ $statusClass }}">{{ $item->statusLabel() }}</span></td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="empty">Tidak ada data sesuai filter.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Sistem LaporIN — {{ config('app.name') }}
    </div>

</body>
</html>