<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class LeaderLine extends Model {
    protected $table='leader_lines'; protected $primaryKey='id'; public $incrementing=true; protected $keyType='int';
    protected $fillable=['id_user','id_line_produksi','id_shift','tipe','prioritas','tanggal_bergabung','tanggal_berakhir'];
    protected function casts(): array { return ['tanggal_bergabung'=>'date','tanggal_berakhir'=>'date']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class,'id_user','id_user'); }
    public function line(): BelongsTo { return $this->belongsTo(LineProduksi::class,'id_line_produksi','id_line_produksi'); }
    public function shift(): BelongsTo { return $this->belongsTo(Shift::class,'id_shift','id_shift'); }
}
