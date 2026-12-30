<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sesi_shift_operator', function (Blueprint $table) {
            $table->unsignedBigInteger('id_mesin')
                ->nullable()
                ->after('id_shift');

            $table->foreign('id_mesin')
                ->references('id_mesin')
                ->on('mesin')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('sesi_shift_operator', function (Blueprint $table) {
            $table->dropForeign(['id_mesin']);
            $table->dropColumn('id_mesin');
        });
    }
};
