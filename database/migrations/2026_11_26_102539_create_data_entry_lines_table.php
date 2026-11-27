<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_entry_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_user');
            $table->unsignedBigInteger('id_line_produksi');
            $table->date('tanggal_bergabung')->nullable();
            $table->date('tanggal_berakhir')->nullable();
            $table->timestamps();

            // Mencegah duplikasi user di line yang sama
            $table->unique(['id_user', 'id_line_produksi'], 'data_entry_unique');
            
            $table->foreign('id_user')->references('id_user')->on('users')->cascadeOnDelete();
            $table->foreign('id_line_produksi')->references('id_line_produksi')->on('line_produksi')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_entry_lines');
    }
};