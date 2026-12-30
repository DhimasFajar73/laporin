<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menambah penanda edit/hapus dan mengenkripsi isi pesan yang sudah tersimpan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->dateTime('edited_at')->nullable()->after('isi');
            $table->dateTime('removed_at')->nullable()->after('edited_at');
        });

        $this->rewrite(function (string $isi): string {
            // Lewati baris yang sudah terenkripsi agar tidak terenkripsi ganda.
            if ($this->decrypt($isi) !== null) {
                return $isi;
            }

            $encrypted = Crypt::encryptString($isi);

            if (Crypt::decryptString($encrypted) !== $isi) {
                throw new RuntimeException('Verifikasi enkripsi pesan gagal.');
            }

            return $encrypted;
        });
    }

    public function down(): void
    {
        $this->rewrite(fn (string $isi): string => $this->decrypt($isi) ?? $isi);

        Schema::table('chat_messages', function (Blueprint $table) {
            $table->dropColumn(['edited_at', 'removed_at']);
        });
    }

    private function rewrite(Closure $transform): void
    {
        DB::transaction(function () use ($transform) {
            DB::table('chat_messages')
                ->whereNotNull('isi')
                ->select(['id_message', 'isi'])
                ->chunkById(500, function ($rows) use ($transform) {
                    foreach ($rows as $row) {
                        DB::table('chat_messages')
                            ->where('id_message', $row->id_message)
                            ->update(['isi' => $transform($row->isi)]);
                    }
                }, 'id_message');
        });
    }

    private function decrypt(string $value): ?string
    {
        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            return null;
        }
    }
};
