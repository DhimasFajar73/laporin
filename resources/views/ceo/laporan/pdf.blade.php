<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Kerusakan Mesin</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
            color: #0f172a;
            padding: 16px;
        }
        h1 { font-size: 15px; margin-bottom: 3px; }
        .meta { font-size: 8.5px; color: #64748b; margin-bottom: 10px; }
        .meta span { margin-right: 10px; }
        table { width: 100%; border-collapse: collapse; }
        thead th {
            background: #0f172a;
            color: #ffffff;
            padding: 6px 6px;
            text-align: left;
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        tbody td {
            padding: 5px 6px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 8.5px;
            vertical-align: top;
        }
        tbody tr:nth-child(even) { background: #f8fafc; }
        .center { text-align: center; }
        .footer {
            margin-top: 12px;
            font-size: 7.5px;
            color: #94a3b8;
            text-align: right;
        }
        .empty {
            text-align: center;
            padding: 24px;
            color: #94a3b8;
        }
    </style>
</head>
<body>

    <h1>Laporan Kerusakan Mesin</h1>
    <div class="meta">
        <span><strong>Dicetak:</strong> {{ $generatedAt->format('d M Y H:i') }}</span>
        <span><strong>Total:</strong> {{ $laporan->count() }} laporan</span>
        @if(!empty($filters['periode']))
            <span><strong>Periode:</strong> {{ ucfirst($filters['periode']) }}</span>
        @endif
        @if(!empty($filters['status']))
            <span><strong>Status:</strong> {{ config('laporin.report_statuses.' . $filters['status'], $filters['status']) }}</span>
        @endif
        @if(!empty($filters['urgensi']))
            <span><strong>Urgensi:</strong> {{ config('laporin.urgencies.' . $filters['urgensi'], $filters['urgensi']) }}</span>
        @endif
        @if(!empty($filters['search']))
            <span><strong>Cari:</strong> "{{ $filters['search'] }}"</span>
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 26px;">No</th>
                <th style="width: 90px;">Tiket</th>
                <th style="width: 80px;">Tanggal</th>
                <th style="width: 90px;">Pelapor</th>
                <th style="width: 110px;">Mesin</th>
                <th style="width: 100px;">Line</th>
                <th style="width: 60px;">Urgensi</th>
                <th style="width: 90px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($laporan as $i => $item)
                <tr>
                    <td class="center">{{ $i + 1 }}</td>
                    <td>{{ $item->nomor_tiket }}</td>
                    <td>{{ $item->tanggal_lapor?->format('d/m/Y H:i') ?? '-' }}</td>
                    <td>{{ $item->user?->nama_user ?? '-' }}</td>
                    <td>
                        {{ $item->mesin?->nama_mesin ?? '-' }}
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
                    <td>{{ $item->urgencyLabel() }}</td>
                    <td>{{ $item->statusLabel() }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="empty">Tidak ada data sesuai filter.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Sistem Laporin — {{ config('app.name') }}
    </div>

</body>
</html>