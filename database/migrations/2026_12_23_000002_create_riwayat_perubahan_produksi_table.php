<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Migrasi versi lama merujuk tabel yang tidak pernah dibuat, sehingga
        // di MySQL ia gagal dan meninggalkan tabel kosong tanpa foreign key.
        if (Schema::hasTable('riwayat_perubahan_produksi')) {
            if (DB::table('riwayat_perubahan_produksi')->exists()) {
                throw new RuntimeException(
                    'Tabel riwayat_perubahan_produksi versi lama masih berisi data. Cadangkan lalu kosongkan sebelum migrasi.'
                );
            }

            Schema::drop('riwayat_perubahan_produksi');
        }

        Schema::create('riwayat_perubahan_produksi', function (Blueprint $table) {
            $table->id('id_riwayat');

            $table->unsignedBigInteger('id_data_mesin');
            $table->unsignedBigInteger('id_user');

            $table->unsignedInteger('produksi_sebelumnya');
            $table->unsignedInteger('reject_sebelumnya');
            $table->string('kondisi_sebelumnya', 20)->nullable();
            $table->text('catatan_sebelumnya')->nullable();

            $table->unsignedInteger('produksi_sesudahnya');
            $table->unsignedInteger('reject_sesudahnya');
            $table->string('kondisi_sesudahnya', 20)->nullable();
            $table->text('catatan_sesudahnya')->nullable();

            $table->timestamps();

            $table->foreign('id_data_mesin')
                ->references('id_data_mesin')
                ->on('data_mesin_per_jam')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('id_user')
                ->references('id_user')
                ->on('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_perubahan_produksi');
    }
};
