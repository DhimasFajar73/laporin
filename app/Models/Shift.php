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

    /**
     * Apakah jam "HH:MM:SS" berada dalam shift ini, termasuk shift yang
     * melewati tengah malam.
     */
    public function mencakup(string $jam): bool
    {
        if (!$this->jam_mulai || !$this->jam_selesai) {
            return false;
        }

        $mulai = substr($this->jam_mulai, 0, 8);
        $selesai = substr($this->jam_selesai, 0, 8);

        return $mulai <= $selesai
            ? $jam >= $mulai && $jam < $selesai
            : $jam >= $mulai || $jam < $selesai;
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
