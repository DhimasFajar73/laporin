<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Mesin lama belum memiliki QR token karena kolom ditambahkan setelah
     * data mesin dibuat. Lengkapi token agar QR Code dapat dicetak dan
     * dipindai tanpa mengubah data mesin lainnya.
     */
    public function up(): void
    {
        DB::table('mesin')
            ->whereNull('qr_token')
            ->orderBy('id_mesin')
            ->each(function ($mesin) {
                do {
                    $token = (string) Str::uuid();
                } while (
                    DB::table('mesin')
                        ->where('qr_token', $token)
                        ->exists()
                );

                DB::table('mesin')
                    ->where('id_mesin', $mesin->id_mesin)
                    ->whereNull('qr_token')
                    ->update(['qr_token' => $token]);
            });
    }

    /**
     * Token QR adalah identitas permanen mesin. Rollback tidak menghapus
     * token agar QR yang sudah dicetak tetap berlaku.
     */
    public function down(): void
    {
        // Sengaja tidak melakukan apa-apa.
    }
};
