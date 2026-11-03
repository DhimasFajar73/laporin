<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Halaman Edit Profil
    |--------------------------------------------------------------------------
    */

    public function edit()
    {
        $user = Auth::user();

        // Ambil penempatan (read-only) sesuai role user
        $penempatan = collect();

        if ($user->role?->hak_akses === 'operator') {
            $penempatan = $user->operatorLines()
                ->with(['lineProduksi.gedung'])
                ->get();
        } elseif ($user->role?->hak_akses === 'teknisi') {
            $penempatan = $user->teknisiLines()
                ->with(['lineProduksi.gedung', 'shift'])
                ->get();
        } elseif ($user->role?->hak_akses === 'leader_area') {
            $penempatan = $user->leaderLines()
                ->with(['lineProduksi.gedung', 'shift'])
                ->get();
        } elseif ($user->role?->hak_akses === 'maintenance_support') {
            $penempatan = $user->maintenanceSupportLines()
                ->with(['lineProduksi.gedung'])
                ->get();
        }

        return view('profile.edit', [
            'user' => $user,
            'penempatan' => $penempatan,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Update Data Diri
    |--------------------------------------------------------------------------
    |
    | HANYA field berikut yang boleh diubah user:
    |   - email
    |   - nomor_telepon
    |   - tanggal_lahir
    |   - kota_lahir
    |
    | Field lain (nik, nama_user, id_role, status_aktif, dll)
    | TIDAK ADA di $validated → otomatis nggak akan ke-update.
    |
    */

    public function update(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'email' => [
                'nullable',
                'email',
                'max:150',
                'unique:users,email,' . $user->id_user . ',id_user',
            ],
            'nomor_telepon' => [
                'nullable',
                'string',
                'max:30',
            ],
            'tanggal_lahir' => [
                'nullable',
                'date',
                'before:today',
            ],
            'kota_lahir' => [
                'nullable',
                'string',
                'max:50',
            ],
        ], [
            'email.email'           => 'Format email tidak valid.',
            'email.unique'          => 'Email sudah digunakan user lain.',
            'tanggal_lahir.date'    => 'Format tanggal lahir tidak valid.',
            'tanggal_lahir.before'  => 'Tanggal lahir harus sebelum hari ini.',
            'kota_lahir.max'        => 'Nama kota maksimal 50 karakter.',
        ]);

        $user->update($validated);

        return back()->with('success_profile', 'Data profil berhasil diperbarui!');
    }

    /*
    |--------------------------------------------------------------------------
    | Upload Foto Profil
    |--------------------------------------------------------------------------
    */

    public function updateFoto(Request $request)
    {
        $request->validate([
            'foto_profil' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'foto_profil.required' => 'Pilih foto terlebih dahulu.',
            'foto_profil.image'    => 'File harus berupa gambar.',
            'foto_profil.max'      => 'Ukuran maksimal 2MB.',
        ]);

        $user = Auth::user();

        if ($user->foto_profil && Storage::disk('public')->exists($user->foto_profil)) {
            Storage::disk('public')->delete($user->foto_profil);
        }

        $path = $request->file('foto_profil')->store('foto_profil', 'public');

        $user->update(['foto_profil' => $path]);

        return back()->with('success', 'Foto profil berhasil diperbarui!');
    }

    /*
    |--------------------------------------------------------------------------
    | Hapus Foto Profil
    |--------------------------------------------------------------------------
    */

    public function hapusFoto()
    {
        $user = Auth::user();

        if ($user->foto_profil && Storage::disk('public')->exists($user->foto_profil)) {
            Storage::disk('public')->delete($user->foto_profil);
        }

        $user->update(['foto_profil' => null]);

        return back()->with('success', 'Foto profil dihapus.');
    }
}