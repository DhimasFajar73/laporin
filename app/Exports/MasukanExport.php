<?php

namespace App\Exports;

use App\Http\Controllers\SitusController;
use App\Support\Demo\Skenario;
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

/** Masukan pengunjung ke Excel. Teksnya ditulis orang luar, jadi selalu disimpan sebagai teks, tidak pernah sebagai rumus. */
class MasukanExport extends DefaultValueBinder implements FromCollection, WithHeadings, WithMapping, WithColumnWidths, WithStyles, WithCustomValueBinder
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
        return ['Waktu', 'Jenis', 'Masukan', 'Kepuasan (1-5)', 'Mau pakai', 'Role', 'Nama', 'Email'];
    }

    public function map($m): array
    {
        return [Carbon::parse($m->dikirim_pada)->format('d/m/Y H:i'), SitusController::KATEGORI[$m->kategori][0], $m->pesan, (int) $m->puas, ucfirst($m->minat), $m->peran ? Skenario::PERAN[$m->peran]['nama'] : 'Umum', $m->nama, $m->email];
    }

    public function bindValue(Cell $cell, $value): bool
    {
        if (!is_string($value)) return parent::bindValue($cell, $value);
        $cell->setValueExplicit($value, DataType::TYPE_STRING);

        return true;
    }

    public function columnWidths(): array
    {
        return ['A' => 18, 'B' => 18, 'C' => 70, 'D' => 15, 'E' => 12, 'F' => 22, 'G' => 22, 'H' => 30];
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:H' . ($this->daftar->count() + 1));
        $sheet->getStyle('A:H')->getAlignment()->setVertical('top');
        $sheet->getStyle('C')->getAlignment()->setWrapText(true);

        return [1 => ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '0F172A']]]];
    }
}
