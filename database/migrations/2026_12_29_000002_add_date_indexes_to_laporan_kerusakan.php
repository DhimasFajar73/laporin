<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Dashboard, analitik CEO, dan riwayat kerusakan mesin menyaring laporan menurut tanggal. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan_kerusakan', function (Blueprint $table) {
            $table->index(['id_mesin', 'tanggal_lapor'], 'idx_laporan_mesin_tanggal');
            $table->index('tanggal_lapor', 'idx_laporan_tanggal');
        });
    }

    public function down(): void
    {
        // MySQL membuang indeks bawaan foreign key saat ada penggantinya, dan menolak penghapusan indeks terakhirnya.
        if (!Schema::hasIndex('laporan_kerusakan', ['id_mesin'])) {
            Schema::table('laporan_kerusakan', fn (Blueprint $table) => $table->index('id_mesin', 'fk_laporan_mesin'));
        }

        Schema::table('laporan_kerusakan', function (Blueprint $table) {
            $table->dropIndex('idx_laporan_mesin_tanggal');
            $table->dropIndex('idx_laporan_tanggal');
        });
    }
};
