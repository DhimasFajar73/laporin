<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan_kerusakan', function (Blueprint $table) {
            if (!Schema::hasColumn('laporan_kerusakan', 'produk')) {
                $table->string('produk', 150)->nullable()->after('id_line_produksi');
            }
        });
    }

    public function down(): void
    {
        Schema::table('laporan_kerusakan', function (Blueprint $table) {
            if (Schema::hasColumn('laporan_kerusakan', 'produk')) {
                $table->dropColumn('produk');
            }
        });
    }
};
