<?php

namespace App\Console\Commands;

use App\Support\DataSitus;
use App\Support\Demo\Ruang;
use Illuminate\Console\Command;

class BersihkanSitus extends Command
{
    protected $signature = 'situs:bersihkan';

    protected $description = 'Siapkan data demo, hapus ruang demo yang ditinggalkan, serta permintaan demo dan masukan yang melewati batas simpan.';

    public function handle(): int
    {
        Ruang::bersihkan();
        if (Ruang::nyala()) Ruang::awal(); // Disiapkan di sini supaya pengunjung demo pertama tidak menunggu.
        $this->info(DataSitus::hapusYangLama() . ' data halaman depan dihapus.');

        return self::SUCCESS;
    }
}
