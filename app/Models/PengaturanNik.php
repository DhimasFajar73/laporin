<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanNik extends Model
{
    protected $table = 'pengaturan_nik';

    protected $fillable = [
        'prefix',
        'jumlah_digit',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_digit' => 'integer',
        ];
    }

    /**
     * Mengambil satu konfigurasi NIK perusahaan.
     */
    public static function current(): self
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            [
                'prefix' => 'EPE',
                'jumlah_digit' => 2,
            ]
        );
    }
}
