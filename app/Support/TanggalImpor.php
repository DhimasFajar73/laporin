<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Str;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/** Tanggal dari Excel atau hasil tempel, misalnya "2025-03-17", "17/03/2025", dan "5 Mei 2025". */
class TanggalImpor
{
    private const BULAN = [
        'jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'mei' => 5, 'may' => 5, 'jun' => 6, 'jul' => 7,
        'agu' => 8, 'agt' => 8, 'aug' => 8, 'sep' => 9, 'okt' => 10, 'oct' => 10, 'nov' => 11, 'des' => 12, 'dec' => 12,
    ];

    /** @throws InvalidArgumentException bila tanggalnya tidak dikenali */
    public static function baca(string $nilai): ?Carbon
    {
        $nilai = trim($nilai);

        if ($nilai === '') {
            return null;
        }

        [$tahun, $bulan, $hari] = self::urai($nilai);

        if ($tahun < 1900 || $tahun > 2200 || !checkdate($bulan, $hari, $tahun)) {
            throw new InvalidArgumentException('Tanggal "' . Str::limit($nilai, 30) . '" tidak dikenali.');
        }

        return Carbon::create($tahun, $bulan, $hari)->startOfDay();
    }

    /** @return array{0: int, 1: int, 2: int} tahun, bulan, hari; nol semua bila polanya tidak dikenal */
    private static function urai(string $nilai): array
    {
        // Lima angka berarti nomor seri tanggal Excel.
        if (preg_match('/^\d{5}(\.\d+)?$/', $nilai)) {
            $tanggal = ExcelDate::excelToDateTimeObject((float) $nilai);

            return [(int) $tanggal->format('Y'), (int) $tanggal->format('n'), (int) $tanggal->format('j')];
        }

        $jam = '(?:[ T]+\d{1,2}[:.]\d{2}.*)?';

        if (preg_match("~^(\d{4})[-/.](\d{1,2})[-/.](\d{1,2}){$jam}$~", $nilai, $m)
            || preg_match('/^(\d{4})(\d{2})(\d{2})$/', $nilai, $m)) {
            return [(int) $m[1], (int) $m[2], (int) $m[3]];
        }

        if (preg_match("~^(\d{1,2})[-/. ](\d{1,2})[-/. ](\d{4}){$jam}$~", $nilai, $m)) {
            [$hari, $bulan] = [(int) $m[1], (int) $m[2]];

            // 03/17/2025 hanya mungkin bulan di depan.
            return $bulan > 12 && $hari <= 12 ? [(int) $m[3], $hari, $bulan] : [(int) $m[3], $bulan, $hari];
        }

        if (preg_match("~^(\d{1,2})[-/ ]*([a-z]{3,})\.?[-/ ,]*(\d{4}){$jam}$~i", $nilai, $m)) {
            return [(int) $m[3], self::bulan($m[2]), (int) $m[1]];
        }

        if (preg_match("~^([a-z]{3,})\.? +(\d{1,2}),? +(\d{4}){$jam}$~i", $nilai, $m)) {
            return [(int) $m[3], self::bulan($m[1]), (int) $m[2]];
        }

        return [0, 0, 0];
    }

    private static function bulan(string $nama): int
    {
        return self::BULAN[strtolower(substr($nama, 0, 3))] ?? 0;
    }
}
