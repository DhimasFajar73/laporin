<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Baris import Excel yang belum bisa disimpan sebagai user karena datanya
 * kurang atau salah. Tersimpan sampai dilengkapi atau dibuang.
 */
class ImportUserTertunda extends Model
{
    protected $table = 'import_user_tertunda';

    protected $fillable = [
        'created_by',
        'nama_file',
        'nomor_baris',
        'data',
    ];

    protected $hidden = ['data'];

    protected function casts(): array
    {
        return [
            'nomor_baris' => 'integer',
            'data' => 'encrypted:array',
        ];
    }

    public function scopeMilik(Builder $query, User $user): Builder
    {
        return $query->where('created_by', $user->id_user);
    }
}
