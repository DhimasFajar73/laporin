<?php

namespace App\Http\Controllers;

use App\Http\Middleware\RequirePassword;
use App\Models\Role;
use App\Support\AturanUser;
use App\Support\AuditLogger;
use App\Support\HakAkses;
use App\Support\KabarCeo;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function index()
    {
        return view('master.roles.index', [
            'roles' => Role::query()->withCount('users')->orderBy('nama_role')->get(),
        ]);
    }

    public function create()
    {
        return view('master.roles.form', ['role' => null, 'terkunci' => false]);
    }

    public function store(Request $request)
    {
        $role = Role::create($this->validated($request));

        AuditLogger::write('Menambah role', 'roles', $role->id_role, null, $role->fresh()->toArray());

        return redirect()
            ->route('master.roles.index')
            ->with('success', "{$role->nama_role} ditambahkan dan bisa dipilih di form user.");
    }

    public function edit(Request $request, Role $role)
    {
        return view('master.roles.form', [
            'role' => $role->loadCount('users'),
            'terkunci' => $this->dipakaiSendiri($request, $role),
        ]);
    }

    public function update(Request $request, Role $role)
    {
        if ($this->dipakaiSendiri($request, $role)) {
            return redirect()
                ->route('master.roles.edit', $role)
                ->with('error', 'Role yang sedang Anda pakai tidak bisa diubah sendiri.');
        }

        $data = $this->validated($request, $role);

        // Mengubah nama atau keterangan tidak perlu password, mengubah izin perlu.
        if ($data['hak_akses'] !== $role->hak_akses && RequirePassword::sisa() === 0 && $this->izinBerubah($role, $data)) {
            return RequirePassword::tolak($request);
        }

        $before = $role->toArray();
        // Diambil sebelum disimpan: CEO yang aksesnya dicabut juga harus tahu.
        $ceo = AturanUser::roleCeo($role);
        $penerima = KabarCeo::penerima();
        $role->update($data);

        if ($role->wasChanged('hak_akses') && ($ceo || AturanUser::roleCeo($role))) {
            KabarCeo::kirim("mengubah izin role {$role->nama_role} yang memuat akses CEO.", penerima: $penerima);
        }

        AuditLogger::write('Mengubah role', 'roles', $role->id_role, $before, $role->fresh()->toArray());

        return redirect()
            ->route('master.roles.index')
            ->with('success', "{$role->nama_role} diubah.");
    }

    public function destroy(Request $request, Role $role)
    {
        if ($this->dipakaiSendiri($request, $role)) {
            return back()->with('error', 'Role yang sedang Anda pakai tidak bisa dihapus.');
        }

        // User di arsip masih memegang role ini.
        if ($role->users()->withTrashed()->exists()) {
            return back()->with('error', "{$role->nama_role} masih dipakai user, termasuk yang ada di arsip. Pindahkan usernya ke role lain dulu.");
        }

        $before = $role->toArray();
        $role->delete();

        AuditLogger::write('Menghapus role', 'roles', $role->id_role, $before, null);

        return redirect()
            ->route('master.roles.index')
            ->with('success', "{$role->nama_role} dihapus.");
    }

    private function izinBerubah(Role $role, array $data): bool
    {
        $lama = $role->expandedPermissions();
        $baru = (clone $role)->fill($data)->expandedPermissions();

        return array_diff($lama, $baru) !== [] || array_diff($baru, $lama) !== [];
    }

    private function dipakaiSendiri(Request $request, Role $role): bool
    {
        return (int) $request->user()->id_role === (int) $role->id_role;
    }

    private function validated(Request $request, ?Role $role = null): array
    {
        $dikenal = [
            ...array_keys(config('laporin.permissions', [])),
            ...array_keys(config('laporin.access_profiles', [])),
        ];

        $data = $request->validate([
            'nama_role' => ['required', 'string', 'max:50', Rule::unique('roles', 'nama_role')->ignore($role)],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'hak_akses' => ['required', 'array'],
            'hak_akses.*' => ['string', Rule::in($dikenal)],
        ], [
            'nama_role.required' => 'Nama role wajib diisi.',
            'nama_role.max' => 'Nama role paling banyak 50 karakter.',
            'nama_role.unique' => 'Nama ini sudah dipakai role lain.',
            'deskripsi.max' => 'Keterangan paling banyak 255 karakter.',
            'hak_akses.required' => 'Pilih minimal satu profil atau izin.',
            'hak_akses.array' => 'Pilih minimal satu profil atau izin.',
            'hak_akses.*.*' => 'Ada izin yang tidak dikenal. Muat ulang halaman, lalu coba lagi.',
        ]);

        $token = HakAkses::lengkapi($data['hak_akses']);
        sort($token);

        return [
            'nama_role' => $data['nama_role'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'hak_akses' => implode('|', $token),
        ];
    }
}
