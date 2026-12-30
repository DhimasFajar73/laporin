<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class VerifikasiLaporan extends Model {
    protected $table='verifikasi_laporan'; protected $primaryKey='id_verifikasi'; public $incrementing=true; protected $keyType='int';
    protected $fillable=['id_laporan_kerusakan','id_leader','jenis_verifikasi','hasil_verifikasi','catatan_verifikasi'];
    public function laporan(): BelongsTo { return $this->belongsTo(LaporanKerusakan::class,'id_laporan_kerusakan','id_laporan_kerusakan'); }
    public function leader(): BelongsTo { return $this->belongsTo(User::class,'id_leader','id_user')->withTrashed(); }
}
