<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Laporan → User, Mesin, Line (RESTRICT: tidak boleh dihapus jika ada laporan)
        Schema::table('laporan_kerusakan', function (Blueprint $table) {
            $table->foreign('id_user', 'fk_laporan_user')
                ->references('id_user')->on('users')
                ->onDelete('restrict')
                ->onUpdate('cascade');

            $table->foreign('id_mesin', 'fk_laporan_mesin')
                ->references('id_mesin')->on('mesin')
                ->onDelete('restrict')
                ->onUpdate('cascade');

            $table->foreign('id_line_produksi', 'fk_laporan_line')
                ->references('id_line_produksi')->on('line_produksi')
                ->onDelete('restrict')
                ->onUpdate('cascade');
        });

        // Riwayat perbaikan → Laporan, User
        Schema::table('riwayat_perbaikan', function (Blueprint $table) {
            $table->foreign('id_laporan_kerusakan', 'fk_riwayat_laporan')
                ->references('id_laporan_kerusakan')->on('laporan_kerusakan')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            $table->foreign('id_user', 'fk_riwayat_user')
                ->references('id_user')->on('users')
                ->onDelete('restrict')
                ->onUpdate('cascade');
        });

        // Verifikasi → Laporan, Leader
        Schema::table('verifikasi_laporan', function (Blueprint $table) {
            $table->foreign('id_laporan_kerusakan', 'fk_verif_laporan')
                ->references('id_laporan_kerusakan')->on('laporan_kerusakan')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            $table->foreign('id_leader', 'fk_verif_leader')
                ->references('id_user')->on('users')
                ->onDelete('restrict')
                ->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('laporan_kerusakan', function (Blueprint $table) {
            $table->dropForeign('fk_laporan_user');
            $table->dropForeign('fk_laporan_mesin');
            $table->dropForeign('fk_laporan_line');
        });

        Schema::table('riwayat_perbaikan', function (Blueprint $table) {
            $table->dropForeign('fk_riwayat_laporan');
            $table->dropForeign('fk_riwayat_user');
        });

        Schema::table('verifikasi_laporan', function (Blueprint $table) {
            $table->dropForeign('fk_verif_laporan');
            $table->dropForeign('fk_verif_leader');
        });
    }
};