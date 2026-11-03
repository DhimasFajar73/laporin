<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LaporanExport implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize
{
    public function __construct(protected $laporan) {}

    public function collection()
    {
        return $this->laporan;
    }

    public function headings(): array
    {
        return [
            'No',
            'Nomor Tiket',
            'Tanggal Lapor',
            'Pelapor',
            'Mesin',
            'Kode Mesin',
            'Line Produksi',
            'Gedung',
            'Urgensi',
            'Status',
            'Deskripsi Kerusakan',
        ];
    }

    public function map($item): array
    {
        static $no = 0;
        $no++;

        return [
            $no,
            $item->nomor_tiket,
            $item->tanggal_lapor?->format('d/m/Y H:i') ?? '-',
            $item->user?->nama_user ?? '-',
            $item->mesin?->nama_mesin ?? '-',
            $item->mesin?->kode_mesin ?? '-',
            $item->line?->nama_line_produksi ?? '-',
            $item->line?->gedung?->nama_gedung ?? '-',
            $item->urgencyLabel(),
            $item->statusLabel(),
            $item->deskripsi_kerusakan ?? '-',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => [
                    'bold'  => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType'   => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '0F172A'],
                ],
            ],
        ];
    }
}