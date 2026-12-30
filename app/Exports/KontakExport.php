<?php

namespace App\Exports;

use App\Http\Controllers\SitusController;
use App\Support\BukuExcel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Permintaan demo dari halaman depan. */
class KontakExport
{
    public static function buku(Collection $daftar): BukuExcel
    {
        $buku = new BukuExcel();
        $buku->lembar(
            'Permintaan demo',
            ['Waktu', 'Nama', 'Perusahaan', 'Email', 'WhatsApp', 'Jumlah mesin', 'Yang ingin dibahas'],
            $daftar->map(fn ($m) => [
                Carbon::parse($m->dikirim_pada)->format('d/m/Y H:i'), $m->nama, $m->perusahaan, $m->email, $m->telepon,
                SitusController::MESIN[$m->mesin] ?? '', $m->pesan,
            ]),
            ['judul' => 'Permintaan Demo', 'keterangan' => "{$daftar->count()} permintaan.", 'teks' => ['WhatsApp']]
        );

        return $buku;
    }
}
