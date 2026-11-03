<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_rotasi_shift', function (Blueprint $table) {
            $table->id('id_jadwal_rotasi');

            $table->string('nama_jadwal', 100);
            $table->unsignedInteger('interval_hari');
            $table->json('urutan_shift');

            $table->date('tanggal_mulai');
            $table->boolean('status_aktif')->default(true);

            $table->unsignedBigInteger('id_user_pembuat')->nullable();

            $table->timestamps();

            $table->foreign('id_user_pembuat')
                ->references('id_user')
                ->on('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_rotasi_shift');
    }
};
