<?php

namespace App\Exports;

use App\Support\BukuExcel;
use App\Support\GayaDokumen;

/** Laporan kerusakan untuk CEO. */
class LaporanExport
{
    public static function buku(iterable $laporan, string $keterangan): BukuExcel
    {
        $baris = [];

        foreach ($laporan as $item) {
            $baris[] = [
                count($baris) + 1,
                $item->nomor_tiket,
                $item->tanggal_lapor?->format('d/m/Y H:i') ?? '-',
                $item->user?->nama_user ?? '-',
                $item->mesin?->nama_mesin ?? '-',
                $item->mesin?->kode_mesin ?? '-',
                $item->line?->nama_line_produksi ?? '-',
                $item->line?->gedung?->nama_gedung ?? '-',
                $item->produk ?: '-',
                $item->urgencyLabel(),
                $item->statusLabel(),
                $item->deskripsi_kerusakan ?? '-',
            ];
        }

        $buku = new BukuExcel();
        $buku->lembar(
            'Laporan',
            ['No', 'Nomor Tiket', 'Tanggal Lapor', 'Pelapor', 'Mesin', 'Kode Mesin', 'Line Produksi', 'Gedung', 'Produk', 'Urgensi', 'Status', 'Deskripsi Kerusakan'],
            $baris,
            [
                'judul' => 'Laporan Kerusakan Mesin',
                'keterangan' => $keterangan,
                'warna' => ['Urgensi' => GayaDokumen::urgensi(), 'Status' => GayaDokumen::status()],
            ]
        );

        return $buku;
    }
}
