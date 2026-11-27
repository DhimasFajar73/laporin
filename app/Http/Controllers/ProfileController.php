<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function edit()
    {
        $user = Auth::user();
        $penempatan = collect();
        
        // Perbaikan: Deteksi role menggunakan string contains agar kebal terhadap multi-token
        $roleName = strtolower(trim((string) ($user->role?->nama_role ?? '')));

        if (str_contains($roleName, 'operator')) {
            $penempatan = $user->operatorLines()->with(['line.gedung', 'shift'])->get();
        } elseif (str_contains($roleName, 'teknisi')) {
            $penempatan = $user->teknisiLines()->with(['line.gedung', 'shift'])->get();
        } elseif (str_contains($roleName, 'leader')) {
            // FIX: Gunakan relasi 'line', bukan 'lineProduksi'
            $penempatan = $user->leaderLines()->with(['line.gedung', 'shift'])->get();
        } elseif (str_contains($roleName, 'maintenance')) {
            $penempatan = $user->maintenanceSupportLines()->with(['line.gedung'])->get();
        } elseif (str_contains($roleName, 'data entry')) {
            $penempatan = $user->dataEntryLines()->with(['line.gedung'])->get();
        }

        return view('profile.edit', [
            'user' => $user,
            'penempatan' => $penempatan,
        ]);
    }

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
            'nomor_telepon' => ['nullable', 'string', 'max:30'],
            'tanggal_lahir' => ['nullable', 'date', 'before:today'],
            'kota_lahir' => ['nullable', 'string', 'max:50'],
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