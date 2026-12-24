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

    public function riwayatPersonel(): HasMany
    {
        return $this->hasMany(
            RiwayatShiftPersonel::class,
            'id_shift',
            'id_shift'
        );
    }

    /** Warna untuk tampilan; shift lama bisa belum punya warna. */
    public function warnaTampil(): string
    {
        return $this->warna ?: '#6366f1';
    }

    /** Nama tanpa awalan "Shift", untuk tempat yang sempit. */
    public function namaPendek(): string
    {
        return preg_replace('/^shift\s+/i', '', $this->nama_shift);
    }

    /** Jam mulai dan selesai tanpa detik, misalnya "06:00 sampai 14:00". */
    public function rentangJam(string $pemisah = ' sampai '): string
    {
        return substr($this->jam_mulai, 0, 5) . $pemisah . substr($this->jam_selesai, 0, 5);
    }

    /** Lama shift dalam kata, misalnya "8 jam 30 menit". */
    public function lama(): string
    {
        $menit = fn ($jam) => (int) substr($jam, 0, 2) * 60 + (int) substr($jam, 3, 2);
        $lama = ($menit($this->jam_selesai) - $menit($this->jam_mulai) + 1440) % 1440;

        return intdiv($lama, 60) . ' jam' . ($lama % 60 ? ' ' . $lama % 60 . ' menit' : '');
    }
}
