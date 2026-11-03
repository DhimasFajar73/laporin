
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_shift_personel', function (Blueprint $table) {
            $table->id('id_riwayat_shift');

            $table->unsignedBigInteger('id_user');
            $table->unsignedBigInteger('id_shift');

            $table->unsignedBigInteger('id_jadwal_rotasi')->nullable();

            $table->dateTime('berlaku_mulai');
            $table->dateTime('berlaku_sampai')->nullable();

            $table->string('sumber_perubahan', 30)->default('rotasi');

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

            $table->index(
                ['id_user', 'berlaku_mulai'],
                'riwayat_shift_user_mulai_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_shift_personel');
    }
};
