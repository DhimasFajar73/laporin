<?php

namespace App\Http\Controllers;

use App\Rules\EmailDomain;
use App\Rules\PhoneNumber;
use App\Services\Notifications\TelegramBotService;
use App\Services\Notifications\WebPushService;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProfileController extends Controller
{
    public function edit(TelegramBotService $telegram, WebPushService $webPush)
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
            'telegramConfigured' => $telegram->isConfigured(),
            'telegramConnection' => $user->telegramConnection()->first(),
            'webPushConfigured' => $webPush->isConfigured(),
            'webPushPublicKey' => $webPush->publicKey(),
            'webPushSubscriptions' => $user->webPushSubscriptions()->orderBy('id')->get(),
        ]);
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'email' => [
                'nullable',
                'email',
                new EmailDomain(),
                'max:150',
                'unique:users,email,' . $user->id_user . ',id_user',
            ],
            'nomor_telepon' => ['nullable', 'string', 'max:30', new PhoneNumber()],
            'tanggal_lahir' => ['nullable', 'date', 'before:today'],
            'kota_lahir' => ['nullable', 'string', 'max:50'],
        ], [
            'email.email'           => 'Format email tidak valid.',
            'email.max'             => 'Email maksimal 150 karakter.',
            'email.unique'          => 'Email sudah digunakan user lain.',
            'nomor_telepon.string'  => 'Nomor telepon tidak valid.',
            'nomor_telepon.max'     => 'Nomor telepon maksimal 30 karakter.',
            'tanggal_lahir.date'    => 'Format tanggal lahir tidak valid.',
            'tanggal_lahir.before'  => 'Tanggal lahir harus sebelum hari ini.',
            'kota_lahir.max'        => 'Nama kota maksimal 50 karakter.',
        ]);

        $fields = ['email', 'nomor_telepon', 'tanggal_lahir', 'kota_lahir'];
        $before = [];

        foreach ($fields as $field) {
            $value = $user->getAttribute($field);

            $before[$field] = $value instanceof \DateTimeInterface
                ? $value->format('Y-m-d')
                : $value;
        }

        $user->update($validated);

        $after = [];

        foreach ($fields as $field) {
            $value = $user->fresh()->getAttribute($field);

            $after[$field] = $value instanceof \DateTimeInterface
                ? $value->format('Y-m-d')
                : $value;
        }

        AuditLogger::record(
            action: 'PROFILE_UPDATE',
            module: 'USER',
            description: 'Pengguna memperbarui data profil.',
            subjectType: 'users',
            subjectId: $user->id_user,
            old: $before,
            new: $after,
        );

        return back()->with('success', 'Data diri Anda diperbarui.');
    }

    /** Foto disajikan lewat aplikasi, jadi hanya bisa dibuka setelah masuk dan bucket S3 boleh privat. */
    public function foto(string $nama)
    {
        $isi = Storage::disk('public')->readStream("foto_profil/{$nama}");
        abort_unless(is_resource($isi), 404);

        $jenis = ['png' => 'image/png', 'webp' => 'image/webp'][pathinfo($nama, PATHINFO_EXTENSION)] ?? 'image/jpeg';

        // Nama berkasnya acak dan berganti setiap unggah, jadi aman disimpan lama di browser.
        return response()->stream(function () use ($isi) {
            fpassthru($isi);
            fclose($isi);
        }, 200, ['Content-Type' => $jenis, 'Cache-Control' => 'private, max-age=31536000, immutable']);
    }

    public function updateFoto(Request $request)
    {
        $request->validate([
            'foto_profil' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'foto_profil.required' => 'Pilih foto terlebih dahulu.',
            'foto_profil.image'    => 'File harus berupa gambar.',
            'foto_profil.mimes'    => 'Pilih foto JPG, PNG, atau WebP.',
            'foto_profil.max'      => 'Ukuran foto maksimal 2 MB.',
            'foto_profil.uploaded' => 'Foto gagal diunggah. Ukuran maksimal 2 MB.',
        ]);

        $user = Auth::user();
        $fotoLama = $user->foto_profil;

        $path = $request->file('foto_profil')->store('foto_profil', 'public');

        if (!$path) {
            return back()->withErrors([
                'foto_profil' => 'Foto profil gagal disimpan. Silakan coba lagi.',
            ]);
        }

        try {
            $user->update(['foto_profil' => $path]);
        } catch (Throwable $e) {
            Storage::disk('public')->delete($path);
            throw $e;
        }

        // Hapus foto lama hanya setelah foto baru berhasil disimpan.
        if ($fotoLama && $fotoLama !== $path) {
            Storage::disk('public')->delete($fotoLama);
        }

        AuditLogger::record(
            action: 'PHOTO_UPDATE',
            module: 'USER',
            description: 'Pengguna memperbarui foto profil.',
            subjectType: 'users',
            subjectId: $user->id_user,
            old: ['foto_profil' => $fotoLama],
            new: ['foto_profil' => $path],
        );

        return back()->with('success', 'Foto profil berhasil diperbarui!');
    }

    public function hapusFoto()
    {
        $user = Auth::user();
        $fotoLama = $user->foto_profil;

        $user->update(['foto_profil' => null]);

        if ($fotoLama) {
            Storage::disk('public')->delete($fotoLama);
        }

        AuditLogger::record(
            action: 'PHOTO_DELETE',
            module: 'USER',
            description: 'Pengguna menghapus foto profil.',
            subjectType: 'users',
            subjectId: $user->id_user,
            old: ['foto_profil' => $fotoLama],
            new: ['foto_profil' => null],
        );

        return back()->with('success', 'Foto profil dihapus.');
    }
}