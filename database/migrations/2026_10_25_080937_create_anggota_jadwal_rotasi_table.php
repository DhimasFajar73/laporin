
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anggota_jadwal_rotasi', function (Blueprint $table) {
            $table->id('id_anggota_rotasi');

            $table->unsignedBigInteger('id_jadwal_rotasi');
            $table->unsignedBigInteger('id_user');

            $table->date('tanggal_mulai_rotasi');
            $table->boolean('status_aktif')->default(true);

            $table->timestamps();

            $table->foreign('id_jadwal_rotasi')
                ->references('id_jadwal_rotasi')
                ->on('jadwal_rotasi_shift')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('id_user')
                ->references('id_user')
                ->on('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->unique(
                ['id_jadwal_rotasi', 'id_user'],
                'anggota_rotasi_jadwal_user_unique'
            );

            $table->index(['id_user', 'status_aktif']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anggota_jadwal_rotasi');
    }
};
