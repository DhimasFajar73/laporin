<?php

namespace App\Support;

use DateTimeInterface;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Chart\Axis;
use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\ChartColor;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\Chart\Legend;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Chart\Title;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Buku Excel bergaya LaporIN: beberapa lembar tabel, boleh dengan kepala berlogo di atasnya.
 *
 * Teks selalu ditulis sebagai teks, jadi isian yang diawali "=" tidak menjadi rumus
 * dan nol di depan tidak hilang. Bilangan bulat menjadi angka, pecahan menjadi
 * persen, dan tanggal menjadi tanggal Excel.
 */
class BukuExcel
{
    /** Baris terakhir contoh file yang diberi daftar pilihan. */
    public const BARIS_ISIAN = 2001;

    /** Letak judul kolom di lembar yang berkepala. Halaman import mencari judul sampai baris keenam. */
    public const BARIS_JUDUL = 5;

    private const LEBAR_MAKS = 46;

    private Spreadsheet $buku;

    private int $jumlah = 0;

    public function __construct()
    {
        $this->buku = new Spreadsheet();
    }

    /**
     * @param iterable<array> $baris
     * @param array{judul?: string, keterangan?: string, warna?: array<string, array>, teks?: list<string>, total?: array} $gaya
     *        judul: menampilkan kepala berlogo; warna: judul kolom => warna label dari GayaDokumen;
     *        teks: judul kolom yang tetap teks walaupun diketik ulang; total: baris penutup tabel
     */
    public function lembar(string $nama, array $judul, iterable $baris = [], array $gaya = []): Worksheet
    {
        $lembar = $this->jumlah++ === 0 ? $this->buku->getActiveSheet() : $this->buku->createSheet();
        $lembar->setTitle($nama);
        $awal = isset($gaya['judul']) ? self::BARIS_JUDUL : 1;
        $jumlahKolom = count($judul);
        $format = [];
        $angka = [];
        $panjang = [];
        $r = $awal;

        $tulis = function (array $sel) use ($lembar, &$r, &$format, &$angka, &$panjang, $awal) {
            foreach (array_values($sel) as $k => $nilai) {
                [$isi, $jenis, $pola] = $this->sel($nilai);

                if ($jenis === DataType::TYPE_NULL) {
                    continue;
                }

                $lembar->setCellValueExplicit([$k + 1, $r], $isi, $jenis);
                $panjang[$r][$k + 1] = $jenis === DataType::TYPE_NUMERIC ? 11 : mb_strlen($isi);

                if ($pola !== null) {
                    $format[$k + 1] = $pola;
                }

                if ($r > $awal && $jenis === DataType::TYPE_NUMERIC && !$nilai instanceof DateTimeInterface) {
                    $angka[$k + 1] = true;
                }
            }

            $r++;
        };

        foreach ([$judul, ...$baris] as $sel) {
            $tulis($sel);
        }

        $akhir = $r - 1;

        if (isset($gaya['total'])) {
            $tulis($gaya['total']);
        }

        $bawah = max($awal + 1, $r - 1);

        foreach ($format as $k => $pola) {
            $lembar->getStyle([$k, $awal + 1, $k, $bawah])->getNumberFormat()->setFormatCode($pola);
        }

        foreach ($gaya['teks'] ?? [] as $kolom) {
            $k = array_search($kolom, $judul, true) + 1;
            $lembar->getStyle([$k, $awal + 1, $k, $bawah])->getNumberFormat()->setFormatCode('@');
        }

        $lebar = $this->aturUkuran($lembar, $jumlahKolom, $awal, $panjang);
        $this->hiasTabel($lembar, $judul, $awal, $akhir, $bawah, array_keys($angka), $gaya);

        if (isset($gaya['judul'])) {
            $this->kepala($lembar, $jumlahKolom, $lebar, $gaya['judul'], $gaya['keterangan'] ?? '');
        }

        return $lembar;
    }

    /** Grafik batang bertumpuk di kanan tabel. Seri: nomor kolom => warna. */
    public function grafik(Worksheet $lembar, string $judul, int $jumlahKolom, int $jumlahBaris, array $seri): void
    {
        $awal = self::BARIS_JUDUL + 1;
        $akhir = self::BARIS_JUDUL + $jumlahBaris;
        $nama = "'" . $lembar->getTitle() . "'!";
        $rentang = function (int $k, int $dari, int $sampai) use ($nama) {
            $kolom = Coordinate::stringFromColumnIndex($k);

            return "{$nama}\${$kolom}\${$dari}:\${$kolom}\${$sampai}";
        };
        $label = [];
        $nilai = [];

        foreach ($seri as $k => $warna) {
            $label[] = new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, $rentang($k, $awal - 1, $awal - 1), null, 1);
            $nilai[] = (new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_NUMBER, $rentang($k, $awal, $akhir), null, $jumlahBaris))
                ->setFillColor(new ChartColor($warna));
        }

        // Label teks tidak boleh membawa format angka: Excel menolak membuka berkasnya.
        [$jenisLabel, $pola] = $lembar->getCell([1, $awal])->getDataType() === DataType::TYPE_NUMERIC
            ? [DataSeriesValues::DATASERIES_TYPE_NUMBER, $lembar->getStyle([1, $awal])->getNumberFormat()->getFormatCode()]
            : [DataSeriesValues::DATASERIES_TYPE_STRING, null];
        $isi = new DataSeries(
            DataSeries::TYPE_BARCHART,
            DataSeries::GROUPING_STACKED,
            array_keys($nilai),
            $label,
            [new DataSeriesValues($jenisLabel, $rentang(1, $awal, $akhir), $pola, $jumlahBaris)],
            $nilai
        );
        $isi->setPlotDirection(DataSeries::DIRECTION_COL);

        // Sumbu nilai harus mulai dari 0; bawaan Excel memotongnya sehingga porsi reject tampak membesar.
        $sumbuNilai = new Axis();
        $sumbuNilai->setAxisOptionsProperties(Axis::AXIS_LABELS_NEXT_TO, minimum: '0');

        $grafik = new Chart('grafik', new Title($judul), new Legend(Legend::POSITION_BOTTOM), new PlotArea(null, [$isi]), yAxis: $sumbuNilai);
        $grafik->setTopLeftPosition(Coordinate::stringFromColumnIndex($jumlahKolom + 2) . $awal);
        $grafik->setBottomRightPosition(Coordinate::stringFromColumnIndex($jumlahKolom + 12) . ($awal + 15));
        $lembar->addChart($grafik);
    }

    /** Lebar kolom mengikuti isi, isian panjang turun ke bawah, dan tinggi baris cukup untuk semuanya. */
    private function aturUkuran(Worksheet $lembar, int $jumlahKolom, int $awal, array $panjang): int
    {
        $lebar = [];

        foreach (range(1, $jumlahKolom) as $k) {
            // Ruang tambahan di judul untuk tombol saring.
            $isi = max([($panjang[$awal][$k] ?? 0) + 4, ...array_column($panjang, $k)]);
            $lebar[$k] = min(self::LEBAR_MAKS, max(8, $isi + 3));
            $lembar->getColumnDimensionByColumn($k)->setWidth($lebar[$k]);
        }

        foreach ($panjang as $r => $sel) {
            $barisTeks = 1;

            foreach ($sel as $k => $jumlah) {
                $barisTeks = max($barisTeks, $jumlah + 3 <= $lebar[$k] ? 1 : (int) ceil($jumlah * 1.15 / ($lebar[$k] - 3)));
            }

            $lembar->getRowDimension($r)->setRowHeight($r === $awal ? 26 : min(300, 7 + 15 * $barisTeks));
        }

        return array_sum($lebar);
    }

    private function hiasTabel(Worksheet $lembar, array $judul, int $awal, int $akhir, int $bawah, array $angka, array $gaya): void
    {
        $jumlahKolom = count($judul);
        $lembar->setShowGridlines(false);

        $lembar->getStyle([1, $awal, $jumlahKolom, $bawah])->applyFromArray([
            'font' => ['size' => 10, 'color' => ['rgb' => '334155']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1, 'wrapText' => true],
        ]);
        $lembar->getStyle([1, $awal, $jumlahKolom, $awal])->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $awal > 1 ? '1E293B' : GayaDokumen::NAVY]],
        ]);

        foreach ($angka as $k) {
            $lembar->getStyle([$k, $awal, $k, $bawah])->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }

        if ($akhir > $awal) {
            // Warna dari aturan, bukan dari sel, supaya tetap benar setelah diurutkan atau disaring.
            foreach ($gaya['warna'] ?? [] as $kolom => $label) {
                $k = array_search($kolom, $judul, true) + 1;
                $lembar->getStyle([$k, $awal + 1, $k, $akhir])->setConditionalStyles(
                    array_map($this->aturanWarna(...), array_keys($label), array_values($label))
                );
            }

            $selang = $this->aturan(Conditional::CONDITION_EXPRESSION, Conditional::OPERATOR_NONE, 'MOD(ROW(),2)=1', ['F1F5F9', '334155']);
            $lembar->getStyle([1, $awal + 1, $jumlahKolom, $akhir])->setConditionalStyles([$selang]);
            $lembar->setAutoFilter([1, $awal, $jumlahKolom, $akhir]);
        }

        if (isset($gaya['total'])) {
            $lembar->getStyle([1, $bawah, $jumlahKolom, $bawah])->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => GayaDokumen::NAVY]],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9F99D']],
            ]);
        }

        $lembar->freezePane([1, $awal + 1]);
        $lembar->getTabColor()->setRGB(GayaDokumen::LIMAU);
        $lembar->getPageSetup()
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setOrientation($jumlahKolom > 6 ? PageSetup::ORIENTATION_LANDSCAPE : PageSetup::ORIENTATION_PORTRAIT)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setHorizontalCentered(true)
            ->setRowsToRepeatAtTopByStartAndEnd($awal, $awal);
        $lembar->getPageMargins()->setTop(0.4)->setLeft(0.4)->setRight(0.4)->setBottom(0.6);
        $lembar->getHeaderFooter()->setOddFooter('&L&8LaporIN&R&8Halaman &P dari &N');
    }

    private function kepala(Worksheet $lembar, int $jumlahKolom, int $lebar, string $judul, string $keterangan): void
    {
        $lembar->setCellValueExplicit('A2', $judul, DataType::TYPE_STRING);
        $lembar->setCellValueExplicit('A3', trim($keterangan . ' Dibuat ' . Formatter::tanggal(now()) . '.'), DataType::TYPE_STRING);
        $lembar->mergeCells([1, 2, $jumlahKolom, 2])->mergeCells([1, 3, $jumlahKolom, 3]);

        $lembar->getStyle([1, 1, $jumlahKolom, 3])->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => GayaDokumen::NAVY]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1, 'wrapText' => true],
        ]);
        $lembar->getStyle('A2')->getFont()->setBold(true)->setSize(18)->getColor()->setRGB('FFFFFF');
        $lembar->getStyle('A3')->getFont()->setSize(10)->getColor()->setRGB('CBD5E1');
        $lembar->getStyle([1, 4, $jumlahKolom, 4])->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(GayaDokumen::LIMAU);

        $panjang = mb_strlen($lembar->getCell('A3')->getValue());
        $lembar->getRowDimension(1)->setRowHeight(40);
        $lembar->getRowDimension(2)->setRowHeight(30);
        $lembar->getRowDimension(3)->setRowHeight(8 + 15 * (int) ceil($panjang * 1.1 / max(1, $lebar - 2)));
        $lembar->getRowDimension(4)->setRowHeight(4);

        $logo = new Drawing();
        $logo->setName('LaporIN')->setDescription('LaporIN')->setPath(public_path('images/logo-dokumen.png'));
        $logo->setHeight(26)->setCoordinates('A1')->setOffsetX(10)->setOffsetY(16)->setWorksheet($lembar);
    }

    /** Label biasa berarti isi sel sama dengan label itu; ">=0.02" membandingkan angka. */
    private function aturanWarna(string $label, array $warna): Conditional
    {
        [$operator, $nilai] = match (true) {
            str_starts_with($label, '>=') => [Conditional::OPERATOR_GREATERTHANOREQUAL, substr($label, 2)],
            default => [Conditional::OPERATOR_EQUAL, '"' . str_replace('"', '""', $label) . '"'],
        };

        return $this->aturan(Conditional::CONDITION_CELLIS, $operator, $nilai, $warna)->setStopIfTrue(true);
    }

    private function aturan(string $jenis, string $operator, string $syarat, array $warna): Conditional
    {
        $aturan = (new Conditional())->setConditionType($jenis)->setOperatorType($operator)->setConditions([$syarat]);
        $aturan->getStyle()->getFont()->setBold($jenis === Conditional::CONDITION_CELLIS)->getColor()->setRGB($warna[1]);
        $aturan->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($warna[0]);
        $aturan->getStyle()->getFill()->getEndColor()->setRGB($warna[0]);

        return $aturan;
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
            fn () => (new Xlsx($this->buku))->setIncludeCharts(true)->save('php://output'),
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
