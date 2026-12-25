<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Hasil produksi harian dari import, untuk data yang tidak diisi operator per jam. */
class RekapProduksi extends Model
{
    protected $table = 'rekap_produksi';

    protected $primaryKey = 'id_rekap';

    protected $fillable = [
        'id_mesin',
        'id_line_produksi',
        'tanggal',
        'shift',
        'jumlah_produksi',
        'jumlah_reject',
        'kode_impor',
        'sumber',
        'diimpor_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jumlah_produksi' => 'integer',
            'jumlah_reject' => 'integer',
        ];
    }

    public function mesin(): BelongsTo
    {
        return $this->belongsTo(Mesin::class, 'id_mesin', 'id_mesin');
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(LineProduksi::class, 'id_line_produksi', 'id_line_produksi');
    }

    /** Yang dihitung: mesin dan tanggalnya belum diisi operator, supaya hasilnya tidak terhitung dua kali. */
    public function scopeDihitung(Builder $query): Builder
    {
        return $query->whereNotExists(fn ($operator) => $operator
            ->selectRaw('1')
            ->from('data_mesin_per_jam')
            ->whereColumn('data_mesin_per_jam.id_mesin', 'rekap_produksi.id_mesin')
            ->whereColumn('data_mesin_per_jam.tanggal', 'rekap_produksi.tanggal'));
    }
}
