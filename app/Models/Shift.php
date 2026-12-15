<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shift extends Model
{
    protected $table = 'shifts';

    protected $primaryKey = 'id_shift';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'nama_shift',
        'jam_mulai',
        'jam_selesai',
        'warna',
        'status_aktif',
    ];

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
        ];
    }

    public function leaders(): HasMany
    {
        return $this->hasMany(
            LeaderLine::class,
            'id_shift',
            'id_shift'
        );
    }

    public function teknisis(): HasMany
    {
        return $this->hasMany(
            TeknisiLine::class,
            'id_shift',
            'id_shift'
        );
    }

    public function operators(): HasMany
    {
        return $this->hasMany(
            OperatorLine::class,
            'id_shift',
            'id_shift'
        );
    }

    public function sesiOperator(): HasMany
    {
        return $this->hasMany(
            SesiShiftOperator::class,
            'id_shift',
            'id_shift'
        );
    }
}
