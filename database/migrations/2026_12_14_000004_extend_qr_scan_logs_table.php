<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('qr_scan_logs', function (Blueprint $table) {
            $table->dropForeign(['id_mesin']);
        });

        Schema::table('qr_scan_logs', function (Blueprint $table) {
            // Pemindaian gagal tidak selalu memiliki mesin yang cocok.
            $table->unsignedBigInteger('id_mesin')->nullable()->change();

            // Referensi token yang dipindai (token memang identitas publik
            // yang tercetak pada mesin, bukan rahasia autentikasi).
            $table->string('qr_token', 64)->nullable()->after('id_mesin');

            // berhasil | gagal
            $table->string('hasil', 20)->nullable()->default('berhasil')->after('action');

            $table->foreign('id_mesin')
                ->references('id_mesin')
                ->on('mesin')
                ->nullOnDelete();
        });

        Schema::table('qr_scan_logs', function (Blueprint $table) {
            $table->index('qr_token');
        });
    }

    public function down(): void
    {
        Schema::table('qr_scan_logs', function (Blueprint $table) {
            $table->dropForeign(['id_mesin']);
            $table->dropIndex(['qr_token']);
            $table->dropColumn(['qr_token', 'hasil']);
        });

        DB::table('qr_scan_logs')->whereNull('id_mesin')->delete();

        Schema::table('qr_scan_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('id_mesin')->nullable(false)->change();

            $table->foreign('id_mesin')
                ->references('id_mesin')
                ->on('mesin')
                ->onDelete('cascade');
        });
    }
};
