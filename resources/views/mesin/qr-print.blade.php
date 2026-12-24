<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cetak QR — {{ $massal ? $daftarMesin->count() . ' mesin' : $daftarMesin->first()->kode_mesin }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 24px;
            background: #f1f5f9;
            color: #0f172a;
            font-family: Inter, Arial, Helvetica, sans-serif;
            text-align: center;
        }

        .print-toolbar {
            max-width: 420px;
            margin: 0 auto 18px;
            display: flex;
            gap: 8px;
            justify-content: center;
        }

        .print-toolbar button,
        .print-toolbar a {
            appearance: none;
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            background: #fff;
            color: #0f172a;
            cursor: pointer;
            font: inherit;
            font-size: 13px;
            font-weight: 600;
            padding: 10px 16px;
            text-decoration: none;
        }

        .print-toolbar button {
            background: #0f172a;
            border-color: #0f172a;
            color: #fff;
        }

        .label {
            width: 100%;
            max-width: 420px;
            margin: 0 auto;
            padding: 24px;
            border: 2px solid #0f172a;
            border-radius: 18px;
            background: #fff;
        }

        .brand {
            font-size: 22px;
            font-weight: 800;
            letter-spacing: 0.08em;
        }

        .brand-sub {
            margin-top: 2px;
            font-size: 10px;
            color: #64748b;
            letter-spacing: 0.04em;
        }

        .machine-code {
            margin-top: 16px;
            font-family: "Courier New", monospace;
            font-size: 22px;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .machine-name {
            margin-top: 4px;
            font-size: 14px;
            color: #334155;
        }

        .qr-box {
            width: 260px;
            height: 260px;
            margin: 18px auto 0;
            padding: 10px;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .qr-box canvas,
        .qr-box img {
            width: 100% !important;
            height: 100% !important;
            display: block;
        }

        .url {
            margin-top: 14px;
            font-size: 9px;
            line-height: 1.4;
            color: #64748b;
            overflow-wrap: anywhere;
        }

        .instruction {
            margin-top: 14px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .line-info {
            margin-top: 10px;
            font-size: 11px;
            color: #475569;
        }

        .print-note {
            max-width: 560px;
            margin: 0 auto 18px;
            font-size: 13px;
            line-height: 1.5;
            color: #475569;
            overflow-wrap: anywhere;
        }

        .print-warning {
            padding: 12px 16px;
            border: 1px solid #fecaca;
            border-radius: 12px;
            background: #fef2f2;
            color: #b91c1c;
        }

        /* Cetak massal: 6 label per lembar A4. */
        .sheet-massal {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 16px;
            max-width: 900px;
            margin: 0 auto;
        }

        .sheet-massal .label {
            padding: 14px;
            break-inside: avoid;
        }

        .sheet-massal .brand { font-size: 15px; }
        .sheet-massal .machine-code { margin-top: 6px; font-size: 17px; }
        .sheet-massal .machine-name { font-size: 12px; }
        .sheet-massal .line-info { margin-top: 4px; }
        .sheet-massal .qr-box { width: 170px; height: 170px; margin-top: 8px; padding: 6px; }
        .sheet-massal .url { margin-top: 6px; font-size: 7px; }
        .sheet-massal .brand-sub,
        .sheet-massal .instruction { display: none; }

        @page {
            size: {{ $massal ? 'A4' : 'A5' }} portrait;
            margin: 10mm;
        }

        @media print {
            body {
                padding: 0;
                background: #fff;
            }

            .print-toolbar,
            .print-note {
                display: none !important;
            }

            .sheet-massal {
                grid-template-columns: repeat(2, 1fr);
                gap: 4mm;
                max-width: none;
            }

            .sheet-massal .label {
                height: 88mm;
                padding: 4mm;
                overflow: hidden;
            }

            .label {
                max-width: none;
                border: 1px solid #334155;
                border-radius: 0;
            }
        }
    </style>
</head>
<body>

<div class="print-toolbar">
    <button type="button" onclick="window.print()">Cetak Sekarang</button>
    <a href="{{ $kembaliUrl }}">Kembali</a>
</div>

@if($alamatLokal)
    <p class="print-note print-warning">
        <strong>Jangan cetak dulu.</strong> Alamat QR adalah {{ config('app.url') }}, yang hanya bisa dibuka dari komputer ini.
        Ganti APP_URL di file .env ke alamat server yang bisa dibuka dari HP.
    </p>
@else
    <p class="print-note">
        {{ $daftarMesin->count() }} QR dengan alamat <strong>{{ config('app.url') }}</strong>.
        Jika alamat server berubah, QR harus dicetak ulang.
    </p>
@endif

<div class="{{ $massal ? 'sheet-massal' : '' }}">
    @foreach($daftarMesin as $mesin)
        <div class="label">
            <div class="brand">LaporIN</div>
            <div class="brand-sub">Sistem Monitoring dan Pelaporan Kerusakan Infrastruktur Industri</div>

            <div class="machine-code">{{ $mesin->kode_mesin }}</div>
            <div class="machine-name">{{ $mesin->nama_mesin }}</div>

            <div class="line-info">
                {{ $mesin->line?->nama_line_produksi ?? '-' }}
                &bull;
                {{ $mesin->line?->gedung?->nama_gedung ?? '-' }}
            </div>

            <div class="qr-box" data-qr-url="{{ $mesin->qr_url }}">
                <span style="font-size: 12px; color: #94a3b8;">Menyiapkan QR Code...</span>
            </div>

            <div class="url">{{ $mesin->qr_url }}</div>
            <div class="instruction">Scan QR Code ini untuk informasi mesin dan laporan kerusakan</div>
        </div>
    @endforeach
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    (function () {
        var targets = document.querySelectorAll('[data-qr-url]');
        var bolehOtomatis = @json(!$massal && !$alamatLokal);
        var printed = false;

        function autoPrint() {
            if (printed || !bolehOtomatis) return;
            printed = true;

            window.setTimeout(function () {
                window.focus();
                window.print();
            }, 350);
        }

        targets.forEach(function (target) {
            target.innerHTML = '';

            if (typeof QRCode === 'undefined') {
                bolehOtomatis = false;
                target.innerHTML = '<span style="font-size: 12px; color: #b91c1c; padding: 16px; text-align: center;">Library QR gagal dimuat. Periksa koneksi internet lalu muat ulang halaman.</span>';
                return;
            }

            new QRCode(target, {
                text: target.dataset.qrUrl,
                width: 520,
                height: 520,
                colorDark: '#0f172a',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.H
            });
        });

        if (document.readyState === 'complete') {
            autoPrint();
        } else {
            window.addEventListener('load', autoPrint);
        }
    })();
</script>
</body>
</html>
