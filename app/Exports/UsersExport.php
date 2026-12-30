<?php

namespace App\Exports;

use App\Support\BukuExcel;
use App\Support\Formatter;
use App\Support\GayaDokumen;
use Illuminate\Database\Eloquent\Builder;

/** Daftar user. Kolomnya dikenali halaman import, jadi bisa diubah lalu di-import lagi. */
class UsersExport
{
    /** @param Builder $daftar query dari App\Support\DaftarUser, sama dengan daftar yang tampil */
    public static function buku(Builder $daftar, string $keterangan = ''): BukuExcel
    {
        $baris = $daftar->get()->map(fn ($user) => [
            $user->nik,
            $user->nama_user,
            $user->email,
            $user->role?->nama_role,
            $user->nomor_telepon,
            $user->tanggal_lahir,
            $user->kota_lahir,
            null, // Password sengaja dikosongkan.
            $user->tanggal_join,
            $user->tanggal_berakhir_join,
            $user->status_aktif ? 'Aktif' : 'Nonaktif',
        ]);

        $buku = new BukuExcel();
        $buku->lembar(
            'User',
            ['NIK', 'Nama User', 'Email', 'Role', 'Nomor Telepon', 'Tanggal Lahir', 'Kota Lahir', 'Password', 'Tanggal Join', 'Tanggal Berakhir Join', 'Status'],
            $baris,
            [
                'judul' => 'Daftar User',
                'keterangan' => trim(Formatter::angka($baris->count()) . " user. {$keterangan}"),
                'warna' => ['Status' => GayaDokumen::statusUser()],
                'teks' => ['NIK', 'Nomor Telepon'],
            ]
        );

        return $buku;
    }
}
