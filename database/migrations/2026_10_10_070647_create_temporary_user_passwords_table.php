<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * Jika tabel sudah ada, jangan membuatnya kembali.
         * Ini mencegah error dan mempertahankan data yang sudah tersimpan.
         */
        if (Schema::hasTable('temporary_user_passwords')) {
            return;
        }

        Schema::create('temporary_user_passwords', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('id_user');
            $table->unsignedBigInteger('created_by');

            // Password asli disimpan dalam bentuk terenkripsi.
            $table->longText('password_encrypted');

            $table->timestamps();

            $table->unique(
                ['id_user', 'created_by'],
                'temporary_password_user_creator_unique'
            );

            $table->foreign('id_user')
                ->references('id_user')
                ->on('users')
                ->cascadeOnDelete();

            $table->foreign('created_by')
                ->references('id_user')
                ->on('users')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('temporary_user_passwords');
    }
};