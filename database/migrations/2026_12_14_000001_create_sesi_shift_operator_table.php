<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sesi_shift_operator', function (Blueprint $table) {
            $table->id('id_sesi');

            $table->unsignedBigInteger('id_user');
            $table->unsignedBigInteger('id_shift');
            $table->unsignedBigInteger('id_jadwal_rotasi')->nullable();

            // Tanggal acuan shift (hari saat shift dimulai).
            $table->date('tanggal_shift');

            // Waktu yang dibekukan saat check in agar perubahan rotasi
            // tidak mengubah perhitungan sesi yang sedang berjalan.
            $table->dateTime('shift_mulai_at');
            $table->dateTime('shift_selesai_at');
            $table->dateTime('batas_check_out_at');

            $table->dateTime('check_in_at');
            $table->dateTime('check_out_at')->nullable();

            // aktif | selesai
            $table->string('status', 20)->default('aktif');

            // manual | otomatis
            $table->string('check_out_jenis', 20)->nullable();

            $table->text('catatan')->nullable();

            $table->timestamps();

            $table->foreign('id_user')
                ->references('id_user')
                ->on('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('id_shift')
                ->references('id_shift')
                ->on('shifts')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('id_jadwal_rotasi')
                ->references('id_jadwal_rotasi')
                ->on('jadwal_rotasi_shift')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table->unique(
                ['id_user', 'tanggal_shift', 'id_shift'],
                'sesi_operator_unik'
            );

            $table->index(
                ['id_user', 'status'],
                'sesi_operator_user_status'
            );

            $table->index(
                ['status', 'batas_check_out_at'],
                'sesi_operator_auto_checkout'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sesi_shift_operator');
    }
};
