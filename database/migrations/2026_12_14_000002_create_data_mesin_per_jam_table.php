<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_mesin_per_jam', function (Blueprint $table) {
            $table->id('id_data_mesin');

            $table->unsignedBigInteger('id_sesi');
            $table->unsignedBigInteger('id_user');
            $table->unsignedBigInteger('id_mesin');
            $table->unsignedBigInteger('id_line_produksi');

            $table->date('tanggal');
            $table->unsignedTinyInteger('jam_ke');

            // Slot waktu dihitung dari jam mulai shift. Untuk shift malam,
            // slot dapat melewati tengah malam sehingga memakai datetime.
            $table->dateTime('slot_mulai_at');
            $table->dateTime('slot_selesai_at');

            $table->unsignedInteger('jumlah_produksi')->default(0);
            $table->unsignedInteger('jumlah_reject')->default(0);

            $table->string('kondisi_mesin', 20)->nullable();
            $table->text('catatan')->nullable();

            $table->timestamps();

            $table->foreign('id_sesi')
                ->references('id_sesi')
                ->on('sesi_shift_operator')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('id_user')
                ->references('id_user')
                ->on('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('id_mesin')
                ->references('id_mesin')
                ->on('mesin')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('id_line_produksi')
                ->references('id_line_produksi')
                ->on('line_produksi')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->unique(
                ['id_sesi', 'id_mesin', 'jam_ke'],
                'data_mesin_sesi_mesin_jam_unik'
            );

            $table->index(
                ['id_sesi', 'tanggal'],
                'data_mesin_sesi_tanggal'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_mesin_per_jam');
    }
};
