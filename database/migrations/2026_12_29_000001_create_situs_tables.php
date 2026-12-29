<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Data halaman depan: penghitung pengunjung, demo yang dijalankan, masukan, dan permintaan demo. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('situs_kunjungan', function (Blueprint $table) {
            $table->uuid('pengunjung');
            $table->date('tanggal');
            $table->primary(['pengunjung', 'tanggal']);
            $table->index('tanggal');
        });

        Schema::create('situs_uji', function (Blueprint $table) {
            $table->id();
            $table->uuid('pengunjung')->index();
            $table->string('peran', 20);
            $table->unsignedTinyInteger('langkah')->default(0);
            $table->dateTime('mulai_pada');
            $table->dateTime('selesai_pada')->nullable();
        });

        Schema::create('situs_masukan', function (Blueprint $table) {
            $table->id();
            $table->string('kategori', 20);
            $table->unsignedTinyInteger('puas');
            $table->string('minat', 10);
            $table->string('peran', 20)->nullable();
            $table->text('pesan');
            $table->string('nama', 80)->nullable();
            $table->string('email', 120)->nullable();
            $table->dateTime('dikirim_pada')->index();
        });

        Schema::create('situs_kontak', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 80);
            $table->string('perusahaan', 120);
            $table->string('email', 120);
            $table->string('telepon', 25)->nullable();
            $table->string('mesin', 10)->nullable();
            $table->text('pesan')->nullable();
            $table->dateTime('dikirim_pada')->index();
        });
    }

    public function down(): void
    {
        foreach (['situs_kontak', 'situs_masukan', 'situs_uji', 'situs_kunjungan'] as $tabel) Schema::dropIfExists($tabel);
    }
};
