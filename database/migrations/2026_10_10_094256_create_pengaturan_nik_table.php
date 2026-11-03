<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_nik', function (Blueprint $table) {
            $table->id();

            // Prefix NIK perusahaan, misalnya EPE, KRY, atau MFG.
            $table->string('prefix', 10)->default('EPE');

            // Jumlah digit nomor urut, misalnya 2 untuk 01 atau 3 untuk 001.
            $table->unsignedTinyInteger('jumlah_digit')->default(2);

            $table->timestamps();
        });

        // Konfigurasi awal untuk mempertahankan prefix yang sedang digunakan.
        DB::table('pengaturan_nik')->insert([
            'id' => 1,
            'prefix' => 'EPE',
            'jumlah_digit' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_nik');
    }
};
