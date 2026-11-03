<?php

namespace App\Services;

use App\Models\AnggotaJadwalRotasi;
use App\Models\Shift;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;

class ShiftRotationService
{
    /**
     * Menghitung shift yang seharusnya aktif untuk anggota.
     *
     * Tidak mengubah tabel penempatan atau riwayat shift.
     */
    public function calculateForMember(
        AnggotaJadwalRotasi $anggota,
        ?CarbonInterface $tanggal = null
    ): ?Shift {
        $anggota->loadMissing(['jadwalRotasi', 'user']);

        $jadwal = $anggota->jadwalRotasi;

        // Anggota, user, atau jadwal tidak aktif.
        if (
            !$anggota->status_aktif ||
            !$anggota->user?->status_aktif ||
            !$jadwal ||
            !$jadwal->status_aktif
        ) {
            return null;
        }

        if ($jadwal->interval_hari < 1) {
            throw new InvalidArgumentException(
                'Interval rotasi harus minimal 1 hari.'
            );
        }

        $urutanShift = $jadwal->urutan_shift;

        if (!is_array($urutanShift) || count($urutanShift) === 0) {
            throw new InvalidArgumentException(
                'Urutan shift belum dikonfigurasi.'
            );
        }

        // Pastikan setiap elemen merupakan ID shift yang valid.
        foreach ($urutanShift as $idShift) {
            if (
                !is_int($idShift) &&
                !(is_string($idShift) && ctype_digit($idShift))
            ) {
                throw new InvalidArgumentException(
                    'Urutan shift harus berisi ID shift berupa angka.'
                );
            }

            if ((int) $idShift < 1) {
                throw new InvalidArgumentException(
                    'ID shift pada urutan harus lebih besar dari nol.'
                );
            }
        }

        $urutanShift = array_map(
            'intval',
            array_values($urutanShift)
        );

        // Tanggal mulai jadwal dan tanggal mulai khusus anggota.
        if (
            !$jadwal->tanggal_mulai ||
            !$anggota->tanggal_mulai_rotasi
        ) {
            throw new InvalidArgumentException(
                'Tanggal mulai jadwal dan anggota wajib diisi.'
            );
        }

        $tanggalMulaiJadwal = CarbonImmutable::parse(
            $jadwal->tanggal_mulai
        )->startOfDay();

        $tanggalMulaiAnggota = CarbonImmutable::parse(
            $anggota->tanggal_mulai_rotasi
        )->startOfDay();

        // Rotasi anggota tidak dimulai sebelum jadwal berlaku.
        $tanggalEfektif = $tanggalMulaiJadwal->greaterThan(
            $tanggalMulaiAnggota
        )
            ? $tanggalMulaiJadwal
            : $tanggalMulaiAnggota;

        $tanggalPerhitungan = $tanggal
            ? CarbonImmutable::instance($tanggal)->startOfDay()
            : CarbonImmutable::now()->startOfDay();

        // Belum masuk tanggal efektif rotasi.
        if ($tanggalPerhitungan->lessThan($tanggalEfektif)) {
            return null;
        }

        // Selisih hari kalender sejak rotasi efektif dimulai.
        $jumlahHari = (int) $tanggalEfektif->diffInDays(
            $tanggalPerhitungan
        );

        // Setiap interval berpindah ke shift berikutnya.
        $indeksShift = intdiv(
            $jumlahHari,
            $jadwal->interval_hari
        ) % count($urutanShift);

        $idShiftAktif = $urutanShift[$indeksShift];

        $shift = Shift::query()
            ->where('id_shift', $idShiftAktif)
            ->where('status_aktif', true)
            ->first();

        if (!$shift) {
            throw new InvalidArgumentException(
                "Shift ID {$idShiftAktif} tidak ditemukan atau nonaktif."
            );
        }

        return $shift;
    }
}