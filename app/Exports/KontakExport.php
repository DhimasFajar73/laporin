<?php

namespace App\Exports;

use App\Http\Controllers\SitusController;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Permintaan demo ke Excel. Teksnya ditulis orang luar, jadi selalu disimpan sebagai teks, tidak pernah sebagai rumus. */
class KontakExport extends DefaultValueBinder implements FromCollection, WithHeadings, WithMapping, WithColumnWidths, WithStyles, WithCustomValueBinder
{
    public function __construct(private Collection $daftar)
    {
    }

    public function collection(): Collection
    {
        return $this->daftar;
    }

    public function headings(): array
    {
        return ['Waktu', 'Nama', 'Perusahaan', 'Email', 'WhatsApp', 'Jumlah mesin', 'Yang ingin dibahas'];
    }

    public function map($m): array
    {
        return [Carbon::parse($m->dikirim_pada)->format('d/m/Y H:i'), $m->nama, $m->perusahaan, $m->email, $m->telepon, SitusController::MESIN[$m->mesin] ?? '', $m->pesan];
    }

    public function bindValue(Cell $cell, $value): bool
    {
        if (!is_string($value)) return parent::bindValue($cell, $value);
        $cell->setValueExplicit($value, DataType::TYPE_STRING);

        return true;
    }

    public function columnWidths(): array
    {
        return ['A' => 18, 'B' => 24, 'C' => 30, 'D' => 30, 'E' => 20, 'F' => 18, 'G' => 70];
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:G' . ($this->daftar->count() + 1));
        $sheet->getStyle('A:G')->getAlignment()->setVertical('top');
        $sheet->getStyle('G')->getAlignment()->setWrapText(true);

        return [1 => ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '0F172A']]]];
    }
}
