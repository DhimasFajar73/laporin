<?php

namespace App\Support;

use DateTimeInterface;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Buku Excel sederhana: beberapa lembar tabel dengan judul kolom di baris pertama.
 *
 * Teks selalu ditulis sebagai teks, jadi isian yang diawali "=" tidak menjadi rumus
 * dan nol di depan tidak hilang. Bilangan bulat menjadi angka, pecahan menjadi
 * persen, dan tanggal menjadi tanggal Excel.
 */
class BukuExcel
{
    /** Baris terakhir contoh file yang diberi daftar pilihan. */
    public const BARIS_ISIAN = 2001;

    private Spreadsheet $buku;

    private int $jumlah = 0;

    public function __construct()
    {
        $this->buku = new Spreadsheet();
    }

    /** @param iterable<array> $baris */
    public function lembar(string $nama, array $judul, iterable $baris = []): Worksheet
    {
        $lembar = $this->jumlah++ === 0 ? $this->buku->getActiveSheet() : $this->buku->createSheet();
        $lembar->setTitle($nama);
        $format = [];
        $r = 1;

        foreach ([$judul, ...$baris] as $sel) {
            foreach (array_values($sel) as $k => $nilai) {
                [$isi, $jenis, $pola] = $this->sel($nilai);

                if ($jenis === DataType::TYPE_NULL) {
                    continue;
                }

                $lembar->setCellValueExplicit([$k + 1, $r], $isi, $jenis);

                if ($pola !== null) {
                    $format[$k + 1] = $pola;
                }
            }

            $r++;
        }

        foreach ($format as $k => $pola) {
            $lembar->getStyle([$k, 2, $k, max(2, $r - 1)])->getNumberFormat()->setFormatCode($pola);
        }

        $kepala = $lembar->getStyle([1, 1, count($judul), 1]);
        $kepala->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $kepala->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('0F172A');

        foreach (range(1, count($judul)) as $k) {
            $lembar->getColumnDimensionByColumn($k)->setAutoSize(true);
        }

        $lembar->freezePane('A2');

        return $lembar;
    }

    /** Lembar kosong untuk diisi: semua sel berformat teks supaya kode dan nomor tidak diubah Excel. */
    public function lembarIsian(string $nama, array $judul): Worksheet
    {
        $lembar = $this->lembar($nama, $judul);
        $lembar->getStyle('A:' . Coordinate::stringFromColumnIndex(count($judul)))->getNumberFormat()->setFormatCode('@');

        return $lembar;
    }

    /** Daftar pilihan di satu kolom. Sumbernya daftar kata atau rentang di lembar lain, misalnya "'Daftar line'!$A$2:$A$9". */
    public function pilihan(Worksheet $lembar, string $kolom, array|string $sumber): void
    {
        $rumus = is_string($sumber) ? $sumber : '"' . implode(',', $sumber) . '"';

        $lembar->setDataValidation(
            "{$kolom}2:{$kolom}" . self::BARIS_ISIAN,
            (new DataValidation())
                ->setType(DataValidation::TYPE_LIST)
                ->setAllowBlank(true)
                ->setShowDropDown(true)
                ->setFormula1($rumus)
        );
    }

    public function unduh(string $namaFile): StreamedResponse
    {
        $this->buku->setActiveSheetIndex(0);

        return response()->streamDownload(
            fn () => (new Xlsx($this->buku))->save('php://output'),
            $namaFile,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    /** @return array{0: mixed, 1: string, 2: ?string} isi, jenis, format angka */
    private function sel(mixed $nilai): array
    {
        return match (true) {
            $nilai === null, $nilai === '' => [null, DataType::TYPE_NULL, null],
            is_int($nilai) => [$nilai, DataType::TYPE_NUMERIC, '#,##0'],
            is_float($nilai) => [$nilai, DataType::TYPE_NUMERIC, '0.00%'],
            $nilai instanceof DateTimeInterface => [ExcelDate::PHPToExcel($nilai->format('Y-m-d')), DataType::TYPE_NUMERIC, 'yyyy-mm-dd'],
            default => [(string) $nilai, DataType::TYPE_STRING, null],
        };
    }
}
