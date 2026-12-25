<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekap_produksi', function (Blueprint $table) {
            $table->id('id_rekap');
            $table->unsignedBigInteger('id_mesin');
            $table->unsignedBigInteger('id_line_produksi');
            $table->date('tanggal');
            // Kosong berarti jumlah untuk satu hari penuh. Tidak nullable supaya kunci uniknya berlaku.
            $table->string('shift', 40)->default('');
            $table->unsignedInteger('jumlah_produksi');
            $table->unsignedInteger('jumlah_reject');

            // Satu kode untuk satu kali import, supaya bisa dibatalkan sekaligus.
            $table->uuid('kode_impor');
            $table->string('sumber', 180);
            $table->unsignedBigInteger('diimpor_oleh');
            $table->timestamps();

            $table->foreign('id_mesin')->references('id_mesin')->on('mesin')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('id_line_produksi')->references('id_line_produksi')->on('line_produksi')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('diimpor_oleh')->references('id_user')->on('users')->restrictOnDelete()->cascadeOnUpdate();

            $table->unique(['id_mesin', 'tanggal', 'shift'], 'rekap_produksi_unik');
            $table->index(['id_line_produksi', 'tanggal'], 'rekap_produksi_line_tanggal');
            $table->index('kode_impor', 'rekap_produksi_kode_impor');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekap_produksi');
    }
};
