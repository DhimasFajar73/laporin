<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengalihan_teknisi', function (Blueprint $table) {
            $table->increments('id_pengalihan');

            $table->unsignedInteger('id_laporan_kerusakan');
            $table->unsignedInteger('id_teknisi_lama');
            $table->unsignedInteger('id_teknisi_baru');
            $table->unsignedInteger('id_leader');

            $table->text('alasan');
            $table->timestamps();

            $table->index('id_laporan_kerusakan');
            $table->index('id_teknisi_lama');
            $table->index('id_teknisi_baru');
            $table->index('id_leader');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengalihan_teknisi');
    }
};