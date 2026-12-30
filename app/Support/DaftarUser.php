<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Pencarian, tab, dan filter daftar user. Dipakai juga oleh export dan arsip
 * supaya isinya sama dengan yang tampil.
 */
class DaftarUser
{
    /** Pencarian dan role saja, tanpa tab status. */
    public static function saring(Builder $query, Request $request): Builder
    {
        $cari = trim((string) $request->input('search', ''));
        $role = $request->input('role_id');

        return $query
            ->when($cari !== '', fn ($q) => $q->where(fn ($sub) => $sub
                ->where('nik', 'like', "%{$cari}%")
                ->orWhere('nama_user', 'like', "%{$cari}%")
                ->orWhere('email', 'like', "%{$cari}%")
                ->orWhere('nomor_telepon', 'like', "%{$cari}%")
                ->orWhere('kota_lahir', 'like', "%{$cari}%")
                ->orWhereHas('role', fn ($r) => $r->where('nama_role', 'like', "%{$cari}%"))))
            ->when(is_scalar($role) && $role !== '', fn ($q) => $q->where('id_role', $role));
    }

    public static function status(Builder $query, mixed $status): Builder
    {
        return match ($status) {
            'aktif' => $query->where('status_aktif', true),
            'nonaktif' => $query->where('status_aktif', false),
            'belum' => Penempatan::belumDitempatkan($query),
            default => $query,
        };
    }

    public static function query(Request $request): Builder
    {
        return self::status(self::saring(User::query()->with('role'), $request), $request->input('status'))
            ->orderByDesc('status_aktif')
            ->orderBy('nama_user')
            ->orderBy('id_user');
    }

    /** Tab status untuk <x-laporan.saringan>; jumlahnya mengikuti pencarian dan role. */
    public static function tab(Request $request): array
    {
        $aktif = $request->input('status');
        $opsi = [];

        foreach (['' => ['Semua', null], 'aktif' => ['Aktif', '#10b981'], 'belum' => ['Belum ditempatkan', '#f59e0b'], 'nonaktif' => ['Nonaktif', '#94a3b8']] as $nilai => [$label, $warna]) {
            $opsi[] = array_filter(['label' => $label, 'warna' => $warna]) + [
                'nilai' => $nilai,
                'jumlah' => self::status(self::saring(User::query(), $request), $nilai)->count(),
            ];
        }

        return [
            'param' => 'status',
            'label' => 'Status',
            'aktif' => in_array($aktif, ['aktif', 'belum', 'nonaktif'], true) ? $aktif : '',
            'bawaan' => '',
            'opsi' => $opsi,
        ];
    }

    public static function role(iterable $roles, mixed $nilai): array
    {
        $roles = collect($roles);

        return DaftarLaporan::filter(
            'Role',
            'Semua role',
            $roles->pluck('nama_role', 'id_role'),
            is_scalar($nilai) ? $nilai : '',
            '',
            $roles->mapWithKeys(fn ($role) => [$role->id_role => Formatter::roleBadge($role->nama_role)['hex']])->all()
        );
    }
}
