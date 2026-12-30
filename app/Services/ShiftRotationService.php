<?php

namespace App\Services;

use App\Models\AnggotaJadwalRotasi;
use App\Models\JadwalRotasiShift;
use App\Models\Shift;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Menghitung giliran shift. Siklus ditentukan oleh grup: hari kerja, hari
 * libur, lalu pindah ke shift berikutnya di urutan. Anggota mengikuti posisi
 * siklus grup sejak tanggal mulai ikutnya.
 */
class ShiftRotationService
{
    public const LIBUR = 'libur';

    /** Shift aktif per ID, diambil sekali untuk banyak hitungan. */
    private ?Collection $shifts = null;

    /** Shift anggota pada tanggal itu; null saat libur atau tanpa jadwal. */
    public function calculateForMember(
        AnggotaJadwalRotasi $anggota,
        ?CarbonInterface $tanggal = null
    ): ?Shift {
        $giliran = $this->untukAnggota($anggota, $tanggal ?? now());

        return $giliran instanceof Shift ? $giliran : null;
    }

    /** Shift, LIBUR, atau null bila anggota belum ikut atau grupnya tidak berjalan. */
    public function untukAnggota(AnggotaJadwalRotasi $anggota, CarbonInterface $tanggal): Shift|string|null
    {
        return $this->sudahIkut($anggota, $tanggal)
            ? $this->untukGrup($anggota->jadwalRotasi, $tanggal)
            : null;
    }

    /** Anggota aktif yang pada tanggal itu sudah mulai mengikuti grupnya. */
    public function sudahIkut(AnggotaJadwalRotasi $anggota, CarbonInterface $tanggal): bool
    {
        $anggota->loadMissing(['jadwalRotasi', 'user']);

        return $anggota->status_aktif
            && $anggota->user?->status_aktif
            && $anggota->jadwalRotasi
            && $tanggal->toDateString() >= $anggota->tanggal_mulai_rotasi?->toDateString();
    }

    /** Shift, LIBUR, atau null bila grup nonaktif, belum mulai, atau shiftnya tidak bisa dipakai. */
    public function untukGrup(JadwalRotasiShift $jadwal, CarbonInterface $tanggal): Shift|string|null
    {
        $urutan = $jadwal->idShift();
        $kerja = $jadwal->interval_hari;

        if (!$jadwal->status_aktif || !$jadwal->tanggal_mulai || $urutan === [] || $kerja < 1) {
            return null;
        }

        $hariKe = (int) CarbonImmutable::parse($jadwal->tanggal_mulai->toDateString())
            ->diffInDays(CarbonImmutable::parse($tanggal->toDateString()));

        if ($hariKe < 0) {
            return null;
        }

        $putaran = $kerja + max(0, $jadwal->jumlah_hari_libur);

        if ($hariKe % $putaran >= $kerja) {
            return self::LIBUR;
        }

        return $this->shiftAktif()->get($urutan[intdiv($hariKe, $putaran) % count($urutan)]);
    }

    private function shiftAktif(): Collection
    {
        return $this->shifts ??= Shift::query()->where('status_aktif', true)->get()->keyBy('id_shift');
    }
}
