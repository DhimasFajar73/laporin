<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class RiwayatPerbaikan extends Model {
    protected $table='riwayat_perbaikan'; protected $primaryKey='id_riwayat'; public $incrementing=true; protected $keyType='int';
    protected $fillable=['id_laporan_kerusakan','id_user','status_pekerjaan','tindakan','penyebab','downtime_menit','sparepart_diganti','waktu_mulai','waktu_selesai','catatan'];
    protected function casts(): array { return ['waktu_mulai'=>'datetime','waktu_selesai'=>'datetime','downtime_menit'=>'integer']; }
    public function laporan(): BelongsTo { return $this->belongsTo(LaporanKerusakan::class,'id_laporan_kerusakan','id_laporan_kerusakan'); }
    public function teknisi(): BelongsTo { return $this->belongsTo(User::class,'id_user','id_user')->withTrashed(); }
}
