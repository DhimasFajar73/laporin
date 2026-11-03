<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $table = 'roles';

    protected $primaryKey = 'id_role';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'nama_role',
        'hak_akses',
        'deskripsi',
    ];


    /*
    |--------------------------------------------------------------------------
    | Relasi Users
    |--------------------------------------------------------------------------
    */

    public function users(): HasMany
    {
        return $this->hasMany(
            User::class,
            'id_role',
            'id_role'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Mengambil Token Hak Akses
    |--------------------------------------------------------------------------
    |
    | Contoh isi database:
    |
    | data_entry
    |
    | atau:
    |
    | data_entry|gedung.read|line.read
    |
    */

    public function accessTokens(): array
    {
        if (
            $this->hak_akses === null ||
            trim((string) $this->hak_akses) === ''
        ) {
            return [];
        }


        $tokens = explode(
            '|',
            (string) $this->hak_akses
        );


        $tokens = array_map(
            function ($token) {
                return strtolower(
                    trim((string) $token)
                );
            },
            $tokens
        );


        $tokens = array_filter(
            $tokens,
            function ($token) {
                return $token !== '';
            }
        );


        $tokens = array_unique(
            $tokens
        );


        return array_values(
            $tokens
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Mengembangkan Profile Menjadi Permission
    |--------------------------------------------------------------------------
    |
    | config/laporin.php menggunakan struktur:
    |
    | 'data_entry' => [
    |     'label' => 'Data Entry',
    |     'permissions' => [
    |         'dashboard.view',
    |         'gedung.read',
    |         ...
    |     ],
    | ],
    |
    */

    public function expandedPermissions(): array
    {
        $tokens = $this->accessTokens();

        $permissions = [];


        foreach ($tokens as $token) {

            /*
            |--------------------------------------------------------------------------
            | Ambil Profile dari Config
            |--------------------------------------------------------------------------
            */

            $profile = config(
                "laporin.access_profiles.{$token}",
                null
            );


            /*
            |--------------------------------------------------------------------------
            | Jika Token adalah Profile
            |--------------------------------------------------------------------------
            */

            if (
                is_array($profile)
            ) {

                /*
                |--------------------------------------------------------------------------
                | Struktur profile memiliki key "permissions"
                |--------------------------------------------------------------------------
                */

                $profilePermissions =
                    $profile['permissions'] ?? [];


                if (
                    is_array($profilePermissions)
                ) {

                    foreach (
                        $profilePermissions
                        as $permission
                    ) {

                        if (
                            is_string($permission) &&
                            trim($permission) !== ''
                        ) {

                            $permissions[] =
                                strtolower(
                                    trim($permission)
                                );
                        }
                    }
                }


                /*
                |--------------------------------------------------------------------------
                | Jangan memasukkan "label" sebagai permission.
                |--------------------------------------------------------------------------
                */

                continue;
            }


            /*
            |--------------------------------------------------------------------------
            | Jika Token Bukan Profile
            |--------------------------------------------------------------------------
            |
            | Berarti token tersebut adalah permission langsung.
            |
            | Contoh:
            |
            | user.read
            | gedung.read
            | mesin.update
            |
            */

            if (
                is_string($token) &&
                trim($token) !== ''
            ) {

                $permissions[] =
                    strtolower(
                        trim($token)
                    );
            }
        }


        /*
        |--------------------------------------------------------------------------
        | Hilangkan Duplikat
        |--------------------------------------------------------------------------
        */

        $permissions = array_unique(
            $permissions
        );


        return array_values(
            $permissions
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Cek Satu Permission
    |--------------------------------------------------------------------------
    */

    public function hasPermission(
        mixed $permission
    ): bool {
        if (
            !is_string($permission) &&
            !is_numeric($permission)
        ) {
            return false;
        }


        $permission = strtolower(
            trim((string) $permission)
        );


        if ($permission === '') {
            return false;
        }


        return in_array(
            $permission,
            $this->expandedPermissions(),
            true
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
        $currentPermissions =
            $this->expandedPermissions();


        foreach ($permissions as $permission) {

            if (
                !is_string($permission) &&
                !is_numeric($permission)
            ) {
                return false;
            }


            $permission = strtolower(
                trim((string) $permission)
            );


            if (
                $permission === ''
            ) {
                return false;
            }


            if (
                !in_array(
                    $permission,
                    $currentPermissions,
                    true
                )
            ) {
                return false;
            }
        }


        return true;
    }


    /*
    |--------------------------------------------------------------------------
    | Cek Salah Satu Permission
    |--------------------------------------------------------------------------
    */

    public function hasAnyPermission(
        array $permissions
    ): bool {
        $currentPermissions =
            $this->expandedPermissions();


        foreach ($permissions as $permission) {

            if (
                !is_string($permission) &&
                !is_numeric($permission)
            ) {
                continue;
            }


            $permission = strtolower(
                trim((string) $permission)
            );


            if (
                $permission === ''
            ) {
                continue;
            }


            if (
                in_array(
                    $permission,
                    $currentPermissions,
                    true
                )
            ) {
                return true;
            }
        }


        return false;
    }


    /*
    |--------------------------------------------------------------------------
    | Cek Profile
    |--------------------------------------------------------------------------
    */

    public function hasProfile(
        mixed $profile
    ): bool {
        if (
            !is_string($profile) &&
            !is_numeric($profile)
        ) {
            return false;
        }


        $profile = strtolower(
            trim((string) $profile)
        );


        if ($profile === '') {
            return false;
        }


        return in_array(
            $profile,
            $this->accessTokens(),
            true
        );
    }
}