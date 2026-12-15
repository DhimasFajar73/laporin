<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SesiShiftOperator extends Model
{
    public const STATUS_AKTIF = 'aktif';

    public const STATUS_SELESAI = 'selesai';

    public const CHECKOUT_MANUAL = 'manual';

    public const CHECKOUT_OTOMATIS = 'otomatis';

    protected $table = 'sesi_shift_operator';

    protected $primaryKey = 'id_sesi';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'id_user',
        'id_shift',
        'id_mesin',
        'id_jadwal_rotasi',
        'tanggal_shift',
        'shift_mulai_at',
        'shift_selesai_at',
        'batas_check_out_at',
        'check_in_at',
        'check_out_at',
        'status',
        'check_out_jenis',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'id_user' => 'integer',
            'id_shift' => 'integer',
            'id_mesin' => 'integer',
            'id_jadwal_rotasi' => 'integer',
            'tanggal_shift' => 'date',
            'shift_mulai_at' => 'datetime',
            'shift_selesai_at' => 'datetime',
            'batas_check_out_at' => 'datetime',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'id_user',
            'id_user'
        );
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(
            Shift::class,
            'id_shift',
            'id_shift'
        );
    }

    public function mesin(): BelongsTo
    {
        return $this->belongsTo(
            Mesin::class,
            'id_mesin',
            'id_mesin'
        );
    }

    public function jadwalRotasi(): BelongsTo
    {
        return $this->belongsTo(
            JadwalRotasiShift::class,
            'id_jadwal_rotasi',
            'id_jadwal_rotasi'
        );
    }

    public function dataMesin(): HasMany
    {
        return $this->hasMany(
            DataMesinPerJam::class,
            'id_sesi',
            'id_sesi'
        );
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_AKTIF);
    }

    public function scopeMilik(Builder $query, int $idUser): Builder
    {
        return $query->where('id_user', $idUser);
    }

    public function scopeLewatBatasCheckOut(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_AKTIF)
            ->where('batas_check_out_at', '<=', now());
    }

    public function isAktif(): bool
    {
        return $this->status === self::STATUS_AKTIF;
    }

    public function statusLabel(): string
    {
        return $this->isAktif() ? 'Sesi Aktif' : 'Sesi Selesai';
    }

    public function checkOutJenisLabel(): string
    {
        return match ($this->check_out_jenis) {
            self::CHECKOUT_MANUAL => 'Manual',
            self::CHECKOUT_OTOMATIS => 'Otomatis',
            default => '-',
        };
    }

    public function durasiKerjaMenit(): ?int
    {
        if (!$this->check_in_at) {
            return null;
        }

        $selesai = $this->check_out_at ?? now();

        return max(
            0,
            (int) $this->check_in_at->diffInMinutes($selesai)
        );
    }
}
