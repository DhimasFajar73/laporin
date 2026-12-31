<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
class LampiranLaporan extends Model {
    /** Folder privat: hanya bisa dibuka lewat LaporanKerusakanController::lampiran() yang memeriksa izin. */
    public const DISK='local';

    /** Disk tempat berkasnya berada. Lampiran lama masih ada di folder publik. */
    public static function disk(string $path): FilesystemAdapter {
        $disk = Storage::disk(self::DISK);
        // Di S3 tidak ada lampiran lama, jadi tidak perlu bertanya dulu ke bucket.
        return config('filesystems.disks.' . self::DISK . '.driver') === 's3' || $disk->exists($path) ? $disk : Storage::disk('public');
    }

    protected $table='lampiran_laporan'; protected $primaryKey='id_lampiran'; public $incrementing=true; protected $keyType='int';
    protected $fillable=['id_laporan_kerusakan','jenis','file_path','file_type','diunggah_oleh'];
    public function laporan(): BelongsTo { return $this->belongsTo(LaporanKerusakan::class,'id_laporan_kerusakan','id_laporan_kerusakan'); }
    public function uploader(): BelongsTo { return $this->belongsTo(User::class,'diunggah_oleh','id_user')->withTrashed(); }
}
