<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class LampiranLaporan extends Model {
    protected $table='lampiran_laporan'; protected $primaryKey='id_lampiran'; public $incrementing=true; protected $keyType='int';
    protected $fillable=['id_laporan_kerusakan','jenis','file_path','file_type','diunggah_oleh'];
    public function laporan(): BelongsTo { return $this->belongsTo(LaporanKerusakan::class,'id_laporan_kerusakan','id_laporan_kerusakan'); }
    public function uploader(): BelongsTo { return $this->belongsTo(User::class,'diunggah_oleh','id_user'); }
}
