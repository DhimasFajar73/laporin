<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LineProduksi extends Model
{
    private const RIWAYAT = ['laporan', 'dataMesin', 'leaders', 'teknisis', 'operators', 'maintenanceSupports', 'dataEntries'];

    protected $table = 'line_produksi';

    protected $primaryKey = 'id_line_produksi';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'id_gedung',
        'kode_line',
        'nama_line_produksi',
        'deskripsi',
    ];

    public function gedung(): BelongsTo
    {
        return $this->belongsTo(
            Gedung::class,
            'id_gedung',
            'id_gedung'
        );
    }

    public function mesins(): HasMany
    {
        return $this->hasMany(
            Mesin::class,
            'id_line_produksi',
            'id_line_produksi'
        );
    }

    public function laporan(): HasMany
    {
        return $this->hasMany(
            LaporanKerusakan::class,
            'id_line_produksi',
            'id_line_produksi'
        );
    }

    public function leaders(): HasMany
    {
        return $this->hasMany(
            LeaderLine::class,
            'id_line_produksi',
            'id_line_produksi'
        );
    }

    public function teknisis(): HasMany
    {
        return $this->hasMany(
            TeknisiLine::class,
            'id_line_produksi',
            'id_line_produksi'
        );
    }

    public function operators(): HasMany
    {
        return $this->hasMany(
            OperatorLine::class,
            'id_line_produksi',
            'id_line_produksi'
        );
    }

    public function maintenanceSupports(): HasMany
    {
        return $this->hasMany(
            MaintenanceSupportLine::class,
            'id_line_produksi',
            'id_line_produksi'
        );
    }

    public function dataEntries(): HasMany
    {
        return $this->hasMany(
            DataEntryLine::class,
            'id_line_produksi',
            'id_line_produksi'
        );
    }

    public function dataMesin(): HasMany
    {
        return $this->hasMany(
            DataMesinPerJam::class,
            'id_line_produksi',
            'id_line_produksi'
        );
    }

    /** Menghitung isi dan riwayat line untuk penghalangHapus(). */
    public function scopeDenganPemakaian(Builder $query): Builder
    {
        return $query
            ->withCount('mesins')
            ->withExists([...self::RIWAYAT, 'mesins as mesin_arsip_exists' => fn ($q) => $q->onlyTrashed()]);
    }

    /**
     * Alasan line belum bisa dihapus, atau null bila boleh. Menghapus line ikut
     * menghapus catatan penempatannya, jadi line yang pernah dipakai dijaga.
     * Butuh scopeDenganPemakaian(). $orang adalah jumlah yang sedang bertugas.
     */
    public function penghalangHapus(int $orang): ?string
    {
        $isi = array_filter([
            $this->mesins_count ? "{$this->mesins_count} mesin" : null,
            $orang ? "{$orang} orang" : null,
        ]);

        if ($isi) {
            return 'masih punya ' . implode(' dan ', $isi) . '. Pindahkan dulu ke line lain.';
        }

        $berriwayat = $this->mesin_arsip_exists
            || collect(self::RIWAYAT)->contains(fn ($relasi) => $this->{str($relasi)->snake() . '_exists'});

        return $berriwayat ? 'sudah punya riwayat mesin, laporan, atau penempatan orang yang harus tetap tersimpan.' : null;
    }
}
