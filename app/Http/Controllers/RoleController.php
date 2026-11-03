<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | TOKEN HAK AKSES YANG DIIZINKAN
    |--------------------------------------------------------------------------
    */

    private function allowedTokens(): array
    {
        $permissions = array_keys(
            config('laporin.permissions', [])
        );

        $profiles = array_keys(
            config('laporin.access_profiles', [])
        );

        return array_values(
            array_unique(
                array_merge($permissions, $profiles)
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | MEMBERSIHKAN TOKEN
    |--------------------------------------------------------------------------
    */

    private function cleanTokens(array $tokens): string
    {
        $tokens = array_map(
            fn ($token) => strtolower(trim((string) $token)),
            $tokens
        );

        $tokens = array_filter(
            $tokens,
            fn ($token) => $token !== ''
        );

        $tokens = array_values(
            array_unique($tokens)
        );

        sort($tokens);

        return implode('|', $tokens);
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDASI DATA ROLE
    |--------------------------------------------------------------------------
    */

    private function validateRole(
        Request $request,
        ?Role $role = null
    ): array {
        $namaRoleRules = [
            'required',
            'string',
            'max:50',
        ];

        if ($role) {
            $namaRoleRules[] = Rule::unique(
                'roles',
                'nama_role'
            )->ignore(
                $role->id_role,
                'id_role'
            );
        } else {
            $namaRoleRules[] = Rule::unique(
                'roles',
                'nama_role'
            );
        }

        return $request->validate(
            [
                'nama_role' => $namaRoleRules,

                'hak_akses' => [
                    'nullable',
                    'array',
                ],

                'hak_akses.*' => [
                    'string',
                    'max:100',
                    Rule::in($this->allowedTokens()),
                ],

                'deskripsi' => [
                    'nullable',
                    'string',
                    'max:255',
                ],
            ],
            [
                'nama_role.required' =>
                    'Nama role wajib diisi.',

                'nama_role.max' =>
                    'Nama role maksimal 50 karakter.',

                'nama_role.unique' =>
                    'Nama role tersebut sudah digunakan.',

                'hak_akses.array' =>
                    'Format hak akses tidak valid.',

                'hak_akses.*.in' =>
                    'Ada permission yang tidak dikenal. Muat ulang halaman dan coba kembali.',

                'deskripsi.max' =>
                    'Deskripsi maksimal 255 karakter.',
            ]
        );
    }


    /*
    |--------------------------------------------------------------------------
    | DATA FORM YANG DIPAKAI CREATE DAN EDIT
    |--------------------------------------------------------------------------
    */

    private function formData(): array
    {
        return [
            'profiles' => config(
                'laporin.access_profiles',
                []
            ),

            'permissions' => config(
                'laporin.permissions',
                []
            ),

            'permissionGroups' => config(
                'laporin.permission_groups',
                []
            ),
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | INDEX
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $search = trim(
            $request->input('search', '')
        );

        $roles = Role::query()
            ->withCount('users')
            ->when(
                $search !== '',
                function ($query) use ($search) {
                    $query->where(function ($q) use ($search) {
                        $q->where(
                            'nama_role',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhere(
                            'deskripsi',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhere(
                            'hak_akses',
                            'like',
                            "%{$search}%"
                        );
                    });
                }
            )
            ->orderBy('nama_role')
            ->paginate(12)
            ->withQueryString();

        return view(
            'master.roles.index',
            compact(
                'roles',
                'search'
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | CREATE
    |--------------------------------------------------------------------------
    */

    public function create()
    {
        return view(
            'master.roles.create',
            $this->formData()
        );
    }


    /*
    |--------------------------------------------------------------------------
    | STORE
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $data = $this->validateRole($request);

        $hakAkses = $this->cleanTokens(
            $data['hak_akses'] ?? []
        );

        $role = Role::create([
            'nama_role' => $data['nama_role'],
            'hak_akses' => $hakAkses,
            'deskripsi' => $data['deskripsi'] ?? null,
        ]);

        AuditLogger::write(
            'Menambah role',
            'roles',
            $role->id_role,
            null,
            $role->fresh()->toArray()
        );

        return redirect()
            ->route('master.roles.index')
            ->with(
                'success',
                'Role berhasil ditambahkan.'
            );
    }


    /*
    |--------------------------------------------------------------------------
    | EDIT
    |--------------------------------------------------------------------------
    */

    public function edit(Role $role)
    {
        $data = $this->formData();

        /*
         * Gunakan accessTokens(), bukan expandedPermissions().
         * Dengan begitu, checkbox profile seperti "data_entry"
         * tetap terpilih ketika form Edit Role dibuka.
         */
        $selected = $role->accessTokens();

        $locked = auth()->check()
            && (int) auth()->user()->id_role === (int) $role->id_role;

        return view(
            'master.roles.edit',
            array_merge(
                $data,
                compact(
                    'role',
                    'selected',
                    'locked'
                )
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | UPDATE
    |--------------------------------------------------------------------------
    */

    public function update(
        Request $request,
        Role $role
    ) {
        $isOwnRole = auth()->check()
            && (int) auth()->user()->id_role === (int) $role->id_role;

        /*
         * Role akun sendiri tidak boleh dimodifikasi melalui request.
         */
        if ($isOwnRole) {
            return redirect()
                ->route('master.roles.edit', $role)
                ->withErrors([
                    'role' =>
                        'Role yang sedang digunakan tidak dapat diubah oleh akun sendiri.',
                ]);
        }

        $data = $this->validateRole(
            $request,
            $role
        );

        $before = $role->toArray();

        $hakAkses = $this->cleanTokens(
            $data['hak_akses'] ?? []
        );

        $role->update([
            'nama_role' => $data['nama_role'],
            'hak_akses' => $hakAkses,
            'deskripsi' => $data['deskripsi'] ?? null,
        ]);

        AuditLogger::write(
            'Mengubah role',
            'roles',
            $role->id_role,
            $before,
            $role->fresh()->toArray()
        );

        return redirect()
            ->route('master.roles.index')
            ->with(
                'success',
                'Role berhasil diperbarui.'
            );
    }


    /*
    |--------------------------------------------------------------------------
    | DESTROY
    |--------------------------------------------------------------------------
    */

    public function destroy(Role $role)
    {
        $isOwnRole = auth()->check()
            && (int) auth()->user()->id_role === (int) $role->id_role;

        if ($isOwnRole) {
            return back()->withErrors([
                'role' =>
                    'Role yang sedang Anda gunakan tidak dapat dihapus.',
            ]);
        }

        if ($role->users()->exists()) {
            return back()->withErrors([
                'role' =>
                    'Role masih digunakan oleh user.',
            ]);
        }

        $before = $role->toArray();

        $role->delete();

        AuditLogger::write(
            'Menghapus role',
            'roles',
            $role->id_role,
            $before,
            null
        );

        return redirect()
            ->route('master.roles.index')
            ->with(
                'success',
                'Role berhasil dihapus.'
            );
    }
}