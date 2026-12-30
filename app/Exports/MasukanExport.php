<?php

namespace App\Exports;

use App\Http\Controllers\SitusController;
use App\Support\BukuExcel;
use App\Support\Demo\Skenario;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Masukan pengunjung halaman depan. */
class MasukanExport
{
    public static function buku(Collection $daftar): BukuExcel
    {
        $buku = new BukuExcel();
        $buku->lembar(
            'Masukan',
            ['Waktu', 'Jenis', 'Masukan', 'Kepuasan (1-5)', 'Mau pakai', 'Role', 'Nama', 'Email'],
            $daftar->map(fn ($m) => [
                Carbon::parse($m->dikirim_pada)->format('d/m/Y H:i'), SitusController::KATEGORI[$m->kategori][0], $m->pesan, (int) $m->puas,
                ucfirst($m->minat), $m->peran ? Skenario::PERAN[$m->peran]['nama'] : 'Umum', $m->nama, $m->email,
            ]),
            ['judul' => 'Masukan Pengunjung', 'keterangan' => "{$daftar->count()} masukan."]
        );

        return $buku;
    }
}
