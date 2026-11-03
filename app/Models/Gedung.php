<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Gedung extends Model
{
    protected $table = 'gedung';

    protected $primaryKey = 'id_gedung';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'kode_gedung',
        'nama_gedung',
        'lokasi',
    ];

    public function lines(): HasMany
    {
        return $this->hasMany(
            LineProduksi::class,
            'id_gedung',
            'id_gedung'
        );
    }
}