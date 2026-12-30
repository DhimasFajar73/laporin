<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi add_shift_to_operator_lines_table melepas semua foreign key
 * operator_lines di MySQL, tetapi hanya memasang lagi id_shift. Di sini
 * id_user dan id_line_produksi dipasang kembali seperti semula.
 */
return new class extends Migration
{
    private const TUJUAN = [
        'id_user' => ['users', 'fk_operator_lines_user'],
        'id_line_produksi' => ['line_produksi', 'fk_operator_lines_line'],
    ];

    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $terpasang = collect(Schema::getForeignKeys('operator_lines'))->pluck('columns')->flatten();
        $kurang = array_diff_key(self::TUJUAN, $terpasang->flip()->all());

        // Diperiksa semua dulu, dan tidak dihapus diam-diam: datanya perlu dilihat orang.
        foreach ($kurang as $kolom => [$tabel]) {
            $yatim = DB::table('operator_lines')
                ->whereNotIn($kolom, DB::table($tabel)->select($kolom))
                ->pluck('id');

            if ($yatim->isNotEmpty()) {
                throw new RuntimeException(
                    "Ada {$yatim->count()} baris operator_lines yang {$kolom}-nya tidak ada di {$tabel} (id: "
                    . $yatim->take(20)->implode(', ') . '). Perbaiki atau hapus baris itu, lalu jalankan migrasi lagi.'
                );
            }
        }

        Schema::table('operator_lines', function (Blueprint $table) use ($kurang) {
            foreach ($kurang as $kolom => [$tabel, $nama]) {
                $table->foreign($kolom, $nama)->references($kolom)->on($tabel)->cascadeOnDelete();
            }
        });
    }

    public function down(): void
    {
        $nama = collect(Schema::getForeignKeys('operator_lines'))->pluck('name');

        Schema::table('operator_lines', function (Blueprint $table) use ($nama) {
            foreach (self::TUJUAN as [, $kunci]) {
                if ($nama->contains($kunci)) {
                    $table->dropForeign($kunci);
                }
            }
        });
    }
};
