<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leader_lines', function (Blueprint $table) {
            $table->unsignedBigInteger('id_shift')->nullable()->change();
        });

        Schema::table('teknisi_lines', function (Blueprint $table) {
            $table->unsignedBigInteger('id_shift')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('leader_lines', function (Blueprint $table) {
            $table->unsignedBigInteger('id_shift')->nullable(false)->change();
        });

        Schema::table('teknisi_lines', function (Blueprint $table) {
            $table->unsignedBigInteger('id_shift')->nullable(false)->change();
        });
    }
};