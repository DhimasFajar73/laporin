<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan_kerusakan', function (Blueprint $table) {
            $table->unsignedInteger('id_teknisi_aktif')
                ->nullable()
                ->after('status_laporan')
                ->index();
        });
    }

    public function down(): void
    {
        Schema::table('laporan_kerusakan', function (Blueprint $table) {
            $table->dropIndex(['id_teknisi_aktif']);
            $table->dropColumn('id_teknisi_aktif');
        });
    }
};