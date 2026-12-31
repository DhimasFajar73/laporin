<?php

namespace App\Models;

use App\Services\Notifications\LaporanNotifier;
use App\Services\OperatorShiftService;
use App\Support\AuditLogger;
use App\Support\Penempatan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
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
    */

    public function getFotoProfilUrlAttribute(): ?string
    {
        if (!$this->foto_profil) {
            return null;
        }

        // Di S3 pengecekan ini satu permintaan jaringan per foto; foto yang hilang diganti inisial oleh onerror di tampilan.
        if (config('filesystems.disks.public.driver') !== 's3' && !Storage::disk('public')->exists($this->foto_profil)) {
            return null;
        }

        return route('profile.foto', basename($this->foto_profil));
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

    /*
    |--------------------------------------------------------------------------
    | Kanal Notifikasi Eksternal
    |--------------------------------------------------------------------------
    */

    public function telegramConnection(): HasOne
    {
        return $this->hasOne(
            TelegramConnection::class,
            'id_user',
            'id_user'
        );
    }

    public function telegramLinkTokens(): HasMany
    {
        return $this->hasMany(
            TelegramLinkToken::class,
            'id_user',
            'id_user'
        );
    }

    public function webPushSubscriptions(): HasMany
    {
        return $this->hasMany(
            WebPushSubscription::class,
            'id_user',
            'id_user'
        );
    }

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
    | Sesi Check In / Check Out Operator
    |--------------------------------------------------------------------------
    */

    public function sesiShiftOperator(): HasMany
    {
        return $this->hasMany(
            SesiShiftOperator::class,
            'id_user',
            'id_user'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Chat
    |--------------------------------------------------------------------------
    */

    public function chatParticipants(): HasMany
    {
        return $this->hasMany(ChatParticipant::class, 'id_user', 'id_user');
    }

    public function chatMessagesSent(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'id_sender', 'id_user');
    }

    public function chatConversationsCreated(): HasMany
    {
        return $this->hasMany(ChatConversation::class, 'created_by', 'id_user');
    }

    /*
    |--------------------------------------------------------------------------
    | Data Mesin per Jam
    |--------------------------------------------------------------------------
    */

    public function dataMesinPerJam(): HasMany
    {
        return $this->hasMany(
            DataMesinPerJam::class,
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
    | Assignment Data Entry
    |--------------------------------------------------------------------------
    */

    public function dataEntryLines(): HasMany
    {
        return $this->hasMany(
            DataEntryLine::class,
            'id_user',
            'id_user'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Scope Penempatan Aktif
    |--------------------------------------------------------------------------
    | Penempatan dianggap aktif jika:
    | 1. Tanggal bergabung sudah tiba.
    | 2. Tanggal berakhir belum diisi atau belum terlewati.
    */

    public function scopePenempatanAktif(Builder $query): Builder
    {
        return $query
            ->whereDate('tanggal_bergabung', '<=', now()->toDateString())
            ->where(function ($q) {
                $q->whereNull('tanggal_berakhir')
                    ->orWhereDate(
                        'tanggal_berakhir',
                        '>=',
                        now()->toDateString()
                    );
            });
    }

    /*
    |--------------------------------------------------------------------------
    | Mengambil Riwayat Penempatan
    |--------------------------------------------------------------------------
    */

    public function riwayatPenempatan(string $relation): HasMany
    {
        if (!method_exists($this, $relation)) {
            throw new \InvalidArgumentException(
                'Relasi penempatan tidak ditemukan.'
            );
        }

        return $this->{$relation}();
    }

    /*
    |--------------------------------------------------------------------------
    | Mengambil Penempatan Aktif
    |--------------------------------------------------------------------------
    */

    public function penempatanAktif(string $relation): HasMany
    {
        if (!method_exists($this, $relation)) {
            throw new \InvalidArgumentException(
                'Relasi penempatan tidak ditemukan.'
            );
        }

        return $this->{$relation}()
            ->whereDate(
                'tanggal_bergabung',
                '<=',
                now()->toDateString()
            )
            ->where(function ($query) {
                $query->whereNull('tanggal_berakhir')
                    ->orWhereDate(
                        'tanggal_berakhir',
                        '>=',
                        now()->toDateString()
                    );
            });
    }

    /*
    |--------------------------------------------------------------------------
    | Mengambil ID Line yang Dapat Diakses User
    |--------------------------------------------------------------------------
    */

    public function accessibleLineIds(
        string $relation = 'operatorLines'
    ): array {
        if (!method_exists($this, $relation)) {
            return [];
        }

        return $this->penempatanAktif($relation)
            ->pluck('id_line_produksi')
            ->map(fn ($id) => (int) $id)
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
        return $this->accessibleLineIds('operatorLines');
    }

    /*
    |--------------------------------------------------------------------------
    | Shortcut Leader
    |--------------------------------------------------------------------------
    */

    public function accessibleLeaderLineIds(): array
    {
        return $this->accessibleLineIds('leaderLines');
    }

    /*
    |--------------------------------------------------------------------------
    | Shortcut Teknisi
    |--------------------------------------------------------------------------
    */

    public function accessibleTeknisiLineIds(): array
    {
        return $this->accessibleLineIds('teknisiLines');
    }

    /*
    |--------------------------------------------------------------------------
    | Shortcut Maintenance Support
    |--------------------------------------------------------------------------
    */

    public function accessibleMaintenanceSupportLineIds(): array
    {
        return $this->accessibleLineIds('maintenanceSupportLines');
    }

    /*
    |--------------------------------------------------------------------------
    | Pemeriksaan Masa Kerja
    |--------------------------------------------------------------------------
    | Tanggal keluar merupakan hari pertama user tidak boleh mengakses sistem.
    */

    public function isEmploymentExpired(): bool
    {
        if (!$this->tanggal_berakhir_join) {
            return false;
        }

        return $this->tanggal_berakhir_join->toDateString()
            <= now()->toDateString();
    }

    /*
    |--------------------------------------------------------------------------
    | Penonaktifan Otomatis Berdasarkan Tanggal Keluar
    |--------------------------------------------------------------------------
    */

    public function deactivateIfEmploymentExpired(): bool
    {
        if (!$this->status_aktif || !$this->isEmploymentExpired()) {
            return false;
        }

        DB::transaction(function () {
            $this->status_aktif = false;
            $this->tanggal_nonaktif = now()->toDateString();
            $this->alasan_nonaktif = $this->alasan_nonaktif
                ?: 'Masa kerja berakhir sesuai tanggal keluar.';
            $this->save();

            $this->lepasTugas($this->tanggal_berakhir_join->toDateString());

            AuditLogger::write(
                'Menonaktifkan user otomatis karena tanggal keluar',
                'users',
                $this->id_user,
                ['status_aktif' => true],
                [
                    'status_aktif' => false,
                    'tanggal_berakhir_join' => $this->tanggal_berakhir_join->toDateString(),
                    'tanggal_nonaktif' => $this->tanggal_nonaktif->toDateString(),
                    'alasan_nonaktif' => $this->alasan_nonaktif,
                ],
                $this->id_user
            );
        });

        return true;
    }

    /**
     * Keluarkan user dari semua line, jadwal rotasi shift, dan sesi shift yang
     * sedang berjalan. Laporan yang sedang ia perbaiki dikabarkan ke Leader.
     */
    public function lepasTugas(string $tanggalAkhir): void
    {
        Penempatan::tutupSemua($this, $tanggalAkhir);
        app(OperatorShiftService::class)->tutupSesiBerjalan($this);

        AnggotaJadwalRotasi::query()
            ->where('id_user', $this->id_user)
            ->where('status_aktif', true)
            ->update(['status_aktif' => false, 'updated_at' => now()]);

        app(LaporanNotifier::class)->teknisiBerhenti($this);
    }

    /*
    |--------------------------------------------------------------------------
    | Permission
    |--------------------------------------------------------------------------
    */

    public function hasPermission(mixed $permission): bool
    {
        if (!$this->isActive()) {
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

        $permission = strtolower(trim((string) $permission));

        if ($permission === '') {
            return false;
        }

        return $this->role->hasPermission($permission);
    }

    /*
    |--------------------------------------------------------------------------
    | Cek Semua Permission
    |--------------------------------------------------------------------------
    */

    public function hasAllPermissions(array $permissions): bool
    {
        if (!$this->isActive()) {
            return false;
        }

        if (!$this->role) {
            return false;
        }

        return $this->role->hasAllPermissions($permissions);
    }

    /*
    |--------------------------------------------------------------------------
    | Cek Salah Satu Permission
    |--------------------------------------------------------------------------
    */

    public function hasAnyPermission(array $permissions): bool
    {
        if (!$this->isActive()) {
            return false;
        }

        if (!$this->role) {
            return false;
        }

        return $this->role->hasAnyPermission($permissions);
    }

    /*
    |--------------------------------------------------------------------------
    | Cek Profile
    |--------------------------------------------------------------------------
    */

    public function hasProfile(mixed $profile): bool
    {
        if (!$this->isActive()) {
            return false;
        }

        if (!$this->role) {
            return false;
        }

        return $this->role->hasProfile($profile);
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
    | User dianggap aktif jika:
    | 1. status_aktif bernilai true.
    | 2. Tanggal keluar belum tiba.
    */

    public function isActive(): bool
    {
        return (bool) $this->status_aktif
            && !$this->isEmploymentExpired();
    }

    /*
    |--------------------------------------------------------------------------
    | Status Nonaktif
    |--------------------------------------------------------------------------
    */

    public function isInactive(): bool
    {
        return !$this->isActive();
    }
}
