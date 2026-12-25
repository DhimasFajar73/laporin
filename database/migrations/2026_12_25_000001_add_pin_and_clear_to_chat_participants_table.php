<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sematkan chat dan hapus chat berlaku per peserta, jadi disimpan di baris pesertanya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_participants', function (Blueprint $table) {
            $table->dateTime('disematkan_pada')->nullable()->after('joined_at');
            // Id pesan terakhir saat chat dihapus; pesan sampai id ini tidak terlihat lagi olehnya.
            $table->unsignedBigInteger('dihapus_sampai')->nullable()->after('disematkan_pada');
        });
    }

    public function down(): void
    {
        Schema::table('chat_participants', function (Blueprint $table) {
            $table->dropColumn(['disematkan_pada', 'dihapus_sampai']);
        });
    }
};
