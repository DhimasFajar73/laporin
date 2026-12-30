<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

/** Isi lembar pertama file Excel atau CSV sebagai teks, untuk diperiksa sebelum di-import. */
class BacaTabel
{
    /** Baris data paling banyak sekali import. */
    public const MAKS_BARIS = 2000;

    /** Cadangan untuk judul dan baris pembuka, supaya kelebihan baris tetap ketahuan. */
    private const BACA_BARIS = self::MAKS_BARIS + 10;

    private const BACA_KOLOM = 60;

    public const ATURAN = ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'extensions:xlsx,xls,csv', 'max:10240'];

    public const PESAN = [
        'file.required' => 'Pilih file dulu.',
        'file.mimes' => 'File harus berformat .xlsx, .xls, atau .csv.',
        'file.extensions' => 'File harus berformat .xlsx, .xls, atau .csv.',
        'file.max' => 'Ukuran file maksimal 10 MB.',
        'file.uploaded' => 'File gagal diunggah. Ukurannya mungkin terlalu besar.',
    ];

    /** @return list<list<string>> */
    public static function dariRequest(Request $request): array
    {
        $request->validate(['file' => self::ATURAN], self::PESAN);

        try {
            return self::baca($request->file('file'));
        } catch (Throwable $e) {
            Log::warning('File import tidak terbaca.', ['message' => $e->getMessage()]);

            throw ValidationException::withMessages([
                'file' => 'File ini tidak bisa dibaca. Coba simpan ulang sebagai .xlsx, lalu pilih lagi.',
            ]);
        }
    }

    /** @return list<list<string>> */
    private static function baca(UploadedFile $file): array
    {
        $jenis = ucfirst(strtolower($file->getClientOriginalExtension()));
        $pembaca = IOFactory::createReader($jenis);
        $pembaca->setReadFilter(new class(self::BACA_BARIS) implements IReadFilter
        {
            public function __construct(private int $baris)
            {
            }

            public function readCell($columnAddress, $row, $worksheetName = ''): bool
            {
                return $row <= $this->baris;
            }
        });

        $pengikat = Cell::getValueBinder();

        if ($pembaca instanceof Csv) {
            // Isi CSV tetap teks: nol di depan dan "+62" tidak berubah menjadi angka.
            Cell::setValueBinder(new StringValueBinder());
            $pembaca->setInputEncoding(Csv::guessEncoding($file->getRealPath()));
        } else {
            $pembaca->setLoadSheetsOnly($pembaca->listWorksheetNames($file->getRealPath())[0]);
        }

        try {
            $buku = $pembaca->load($file->getRealPath());
        } finally {
            Cell::setValueBinder($pengikat);
        }

        $lembar = $buku->getSheet(0);
        $kolom = min(self::BACA_KOLOM, Coordinate::columnIndexFromString($lembar->getHighestDataColumn()));
        $hasil = [];

        for ($r = 1, $akhir = min(self::BACA_BARIS, $lembar->getHighestDataRow()); $r <= $akhir; $r++) {
            $baris = [];

            for ($k = 1; $k <= $kolom; $k++) {
                $baris[] = $lembar->cellExists([$k, $r]) ? self::teks($lembar->getCell([$k, $r])) : '';
            }

            $hasil[] = $baris;
        }

        $buku->disconnectWorksheets();

        return $hasil;
    }

    private static function teks(Cell $sel): string
    {
        // Rumus tidak dihitung di server; dipakai hasil terakhir yang disimpan Excel.
        $nilai = $sel->isFormula() ? $sel->getOldCalculatedValue() : $sel->getValue();

        if ($nilai instanceof RichText) {
            $nilai = $nilai->getPlainText();
        }

        if (is_bool($nilai)) {
            return $nilai ? '1' : '0';
        }

        if ((is_int($nilai) || is_float($nilai)) && ExcelDate::isDateTimeFormatCode((string) $sel->getStyle()->getNumberFormat()->getFormatCode())) {
            return ExcelDate::excelToDateTimeObject($nilai)->format('Y-m-d');
        }

        // Nomor panjang jangan sampai menjadi 8,1E+11.
        if (is_float($nilai) && floor($nilai) === $nilai) {
            return number_format($nilai, 0, '', '');
        }

        return mb_scrub(trim((string) $nilai), 'UTF-8');
    }
}
