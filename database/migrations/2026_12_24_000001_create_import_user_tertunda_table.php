<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_user_tertunda', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('created_by');
            $table->string('nama_file', 191);
            $table->unsignedInteger('nomor_baris');

            // Isi baris Excel, termasuk password, disimpan terenkripsi.
            $table->longText('data');

            $table->timestamps();

            $table->unique(['created_by', 'nama_file', 'nomor_baris'], 'import_user_tertunda_baris_unique');

            $table->foreign('created_by')
                ->references('id_user')
                ->on('users')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_user_tertunda');
    }
};
