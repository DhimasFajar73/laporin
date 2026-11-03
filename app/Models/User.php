<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use HasFactory;
    use Notifiable;
    use SoftDeletes;


    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Tabel
    |--------------------------------------------------------------------------
    */

    protected $table = 'users';

    protected $primaryKey = 'id_user';

    public $incrementing = true;

    protected $keyType = 'int';


    /*
    |--------------------------------------------------------------------------
    | Mass Assignment
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'nik',
        'id_role',
        'nama_user',
        'email',
        'foto_profil',
        'nomor_telepon',
        'password',
        'tanggal_lahir',
        'kota_lahir',
        'status_aktif',
        'alasan_nonaktif',
        'tanggal_nonaktif',
        'tanggal_join',
        'tanggal_berakhir_join',
        'wajib_ganti_password',
    ];


    /*
    |--------------------------------------------------------------------------
    | Hidden
    |--------------------------------------------------------------------------
    */

    protected $hidden = [
        'password',
        'remember_token',
    ];


    /*
    |--------------------------------------------------------------------------
    | Cast
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'tanggal_nonaktif' => 'date',
            'tanggal_join' => 'date',
            'tanggal_berakhir_join' => 'date',
            'status_aktif' => 'boolean',
            'wajib_ganti_password' => 'boolean',
            'password' => 'hashed',
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | Nama User
    |--------------------------------------------------------------------------
    */

    public function getNameAttribute(): string
    {
        return (string) $this->nama_user;
    }


    /*
    |--------------------------------------------------------------------------
    | URL Foto Profil
    |--------------------------------------------------------------------------
    |
    | Mengembalikan URL foto profil jika ada.
    | Mengembalikan null jika user belum upload foto
    | atau file sudah tidak ada di storage.
    |
    | URL menggunakan route custom 'foto-profil.serve'
    | karena route /storage/* bawaan Laravel bentrok.
    |
    */

    public function getFotoProfilUrlAttribute(): ?string
    {
        if (!$this->foto_profil) {
            return null;
        }

        if (!Storage::disk('public')->exists($this->foto_profil)) {
            return null;
        }

        // Ambil nama file saja (tanpa folder 'foto_profil/')
        $filename = basename($this->foto_profil);

        return route('foto-profil.serve', ['filename' => $filename]);
    }


    /*
    |--------------------------------------------------------------------------
    | Role
    |--------------------------------------------------------------------------
    */

    public function role(): BelongsTo
    {
        return $this->belongsTo(
            Role::class,
            'id_role',
            'id_role'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Laporan Kerusakan
    |--------------------------------------------------------------------------
    */

    public function laporan(): HasMany
    {
        return $this->hasMany(
            LaporanKerusakan::class,
            'id_user',
            'id_user'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Verifikasi Laporan
    |--------------------------------------------------------------------------
    */

    public function verifikasi(): HasMany
    {
        return $this->hasMany(
            VerifikasiLaporan::class,
            'id_leader',
            'id_user'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Riwayat Perbaikan
    |--------------------------------------------------------------------------
    */

    public function riwayatPerbaikan(): HasMany
    {
        return $this->hasMany(
            RiwayatPerbaikan::class,
            'id_user',
            'id_user'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Lampiran Laporan
    |--------------------------------------------------------------------------
    */

    public function lampiran(): HasMany
    {
        return $this->hasMany(
            LampiranLaporan::class,
            'diunggah_oleh',
            'id_user'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Assignment Leader
    |--------------------------------------------------------------------------
    */

    public function leaderLines(): HasMany
    {
        return $this->hasMany(
            LeaderLine::class,
            'id_user',
            'id_user'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Assignment Teknisi
    |--------------------------------------------------------------------------
    */

    public function teknisiLines(): HasMany
    {
        return $this->hasMany(
            TeknisiLine::class,
            'id_user',
            'id_user'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Assignment Maintenance Support
    |--------------------------------------------------------------------------
    */

    public function maintenanceSupportLines(): HasMany
    {
        return $this->hasMany(
            MaintenanceSupportLine::class,
            'id_user',
            'id_user'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Assignment Operator
    |--------------------------------------------------------------------------
    */

    public function operatorLines(): HasMany
    {
        return $this->hasMany(
            OperatorLine::class,
            'id_user',
            'id_user'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Mengambil ID Line yang Dapat Diakses User
    |--------------------------------------------------------------------------
    */

    public function accessibleLineIds(
        string $relation = 'operatorLines'
    ): array {
        if (!method_exists(
            $this,
            $relation
        )) {
            return [];
        }

        return $this
            ->{$relation}()
            ->pluck(
                'id_line_produksi'
            )
            ->map(
                fn ($id) => (int) $id
            )
            ->unique()
            ->values()
            ->all();
    }


    /*
    |--------------------------------------------------------------------------
    | Shortcut Operator
    |--------------------------------------------------------------------------
    */

    public function accessibleOperatorLineIds(): array
    {
        return $this->accessibleLineIds(
            'operatorLines'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Shortcut Leader
    |--------------------------------------------------------------------------
    */

    public function accessibleLeaderLineIds(): array
    {
        return $this->accessibleLineIds(
            'leaderLines'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Shortcut Teknisi
    |--------------------------------------------------------------------------
    */

    public function accessibleTeknisiLineIds(): array
    {
        return $this->accessibleLineIds(
            'teknisiLines'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Shortcut Maintenance Support
    |--------------------------------------------------------------------------
    */

    public function accessibleMaintenanceSupportLineIds(): array
    {
        return $this->accessibleLineIds(
            'maintenanceSupportLines'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Permission
    |--------------------------------------------------------------------------
    */

    public function hasPermission(
        mixed $permission
    ): bool {
        if (!$this->status_aktif) {
            return false;
        }

        if (!$this->role) {
            return false;
        }

        if (
            !is_string($permission) &&
            !is_numeric($permission)
        ) {
            return false;
        }

        $permission =
            strtolower(
                trim(
                    (string) $permission
                )
            );

        if ($permission === '') {
            return false;
        }

        return $this->role->hasPermission(
            $permission
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Cek Semua Permission
    |--------------------------------------------------------------------------
    */

    public function hasAllPermissions(
        array $permissions
    ): bool {
        if (!$this->status_aktif) {
            return false;
        }

        if (!$this->role) {
            return false;
        }

        return $this->role->hasAllPermissions(
            $permissions
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Cek Salah Satu Permission
    |--------------------------------------------------------------------------
    */

    public function hasAnyPermission(
        array $permissions
    ): bool {
        if (!$this->status_aktif) {
            return false;
        }

        if (!$this->role) {
            return false;
        }

        return $this->role->hasAnyPermission(
            $permissions
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Cek Profile
    |--------------------------------------------------------------------------
    */

    public function hasProfile(
        mixed $profile
    ): bool {
        if (!$this->status_aktif) {
            return false;
        }

        if (!$this->role) {
            return false;
        }

        return $this->role->hasProfile(
            $profile
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Access Tokens
    |--------------------------------------------------------------------------
    */

    public function accessTokens(): array
    {
        if (!$this->role) {
            return [];
        }

        return $this->role->accessTokens();
    }


    /*
    |--------------------------------------------------------------------------
    | Expanded Permissions
    |--------------------------------------------------------------------------
    */

    public function expandedPermissions(): array
    {
        if (!$this->role) {
            return [];
        }

        return $this->role->expandedPermissions();
    }


    /*
    |--------------------------------------------------------------------------
    | Status Aktif
    |--------------------------------------------------------------------------
    */

    public function isActive(): bool
    {
        return (bool) $this->status_aktif;
    }


    /*
    |--------------------------------------------------------------------------
    | Status Nonaktif
    |--------------------------------------------------------------------------
    */

    public function isInactive(): bool
    {
        return !$this->status_aktif;
    }
}