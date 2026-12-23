<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_perubahan_produksi', function (Blueprint $table) {
            $table->id('id_riwayat');

            $table->unsignedBigInteger('id_produksi');
            $table->unsignedBigInteger('id_user');

            // Data produksi sebelum diedit
            $table->unsignedInteger('output_sebelumnya')->default(0);
            $table->unsignedInteger('reject_sebelumnya')->default(0);
            $table->text('keterangan_sebelumnya')->nullable();

            // Data produksi setelah diedit
            $table->unsignedInteger('output_sesudahnya')->default(0);
            $table->unsignedInteger('reject_sesudahnya')->default(0);
            $table->text('keterangan_sesudahnya')->nullable();

            $table->timestamp('waktu_perubahan')->useCurrent();

            $table->timestamps();

            // Relasi ke data produksi
            $table->foreign('id_produksi')
                ->references('id_produksi')
                ->on('produksi_per_jam')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            // Relasi ke pengguna yang mengedit
            $table->foreign('id_user')
                ->references('id_user')
                ->on('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->index('waktu_perubahan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_perubahan_produksi');
    }
};
