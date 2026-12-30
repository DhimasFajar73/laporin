<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat penempatan disimpan sebagai baris tersendiri, jadi satu user boleh
 * punya beberapa baris di line yang sama pada masa yang berbeda. Unique index
 * lama membuat user yang kembali ke line sebelumnya gagal disimpan (error 500).
 * Bentrok tanggal diperiksa di UserController.
 */
return new class extends Migration
{
    private const UNIK = [
        'maintenance_support_lines' => 'ms_unique',
        'data_entry_lines' => 'data_entry_unique',
        // Di MySQL sudah dilepas migrasi add_shift_to_operator_lines_table.
        'operator_lines' => 'operator_unique',
    ];

    public function up(): void
    {
        foreach (self::UNIK as $tabel => $unik) {
            $index = collect(Schema::getIndexes($tabel))->pluck('name');
            $pengganti = $tabel . '_user_line_index';

            // Dibuat lebih dulu: foreign key id_user di MySQL selalu butuh index.
            if (! $index->contains($pengganti)) {
                Schema::table($tabel, fn (Blueprint $table) => $table->index(['id_user', 'id_line_produksi'], $pengganti));
            }

            if ($index->contains($unik)) {
                Schema::table($tabel, fn (Blueprint $table) => $table->dropUnique($unik));
            }
        }
    }

    public function down(): void
    {
        $tabelUnik = array_diff_key(self::UNIK, ['operator_lines' => true]);

        // Diperiksa semua dulu supaya tidak berhenti di tengah jalan.
        foreach (array_keys($tabelUnik) as $tabel) {
            $kembar = DB::table($tabel)
                ->select('id_user', 'id_line_produksi')
                ->groupBy('id_user', 'id_line_produksi')
                ->havingRaw('COUNT(*) > 1')
                ->exists();

            if ($kembar) {
                throw new RuntimeException("Tidak bisa dibatalkan: di {$tabel} sudah ada user yang kembali ke line lamanya.");
            }
        }

        foreach ($tabelUnik as $tabel => $unik) {
            Schema::table($tabel, fn (Blueprint $table) => $table->unique(['id_user', 'id_line_produksi'], $unik));
        }

        foreach (array_keys($tabelUnik) as $tabel) {
            Schema::table($tabel, fn (Blueprint $table) => $table->dropIndex($tabel . '_user_line_index'));
        }
    }
};
