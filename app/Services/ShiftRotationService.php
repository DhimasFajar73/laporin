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
     * Menghitung shift aktif anggota berdasarkan siklus grup.
     *
     * Anggota baru langsung mengikuti posisi siklus grup
     * berdasarkan tanggal ketika anggota ditambahkan.
     */
    public function calculateForMember(
        AnggotaJadwalRotasi $anggota,
        ?CarbonInterface $tanggal = null
    ): ?Shift {
        $anggota->loadMissing(['jadwalRotasi', 'user']);

        $jadwal = $anggota->jadwalRotasi;

        if (
            !$anggota->status_aktif ||
            !$anggota->user?->status_aktif ||
            !$jadwal ||
            !$jadwal->status_aktif
        ) {
            return null;
        }

        $intervalKerja = (int) $jadwal->interval_hari;
        $jumlahHariLibur = (int) $jadwal->jumlah_hari_libur;

        if ($intervalKerja < 1) {
            throw new InvalidArgumentException(
                'Interval kerja harus minimal 1 hari.'
            );
        }

        if ($jumlahHariLibur < 0) {
            throw new InvalidArgumentException(
                'Jumlah hari libur tidak boleh negatif.'
            );
        }

        $urutanShift = $jadwal->urutan_shift;

        if (!is_array($urutanShift) || count($urutanShift) === 0) {
            throw new InvalidArgumentException(
                'Urutan shift belum dikonfigurasi.'
            );
        }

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

        if (!$jadwal->tanggal_mulai || !$anggota->created_at) {
            throw new InvalidArgumentException(
                'Tanggal mulai jadwal dan tanggal penambahan anggota wajib diisi.'
            );
        }

        // Awal siklus ditentukan oleh grup.
        $tanggalMulaiJadwal = CarbonImmutable::parse(
            $jadwal->tanggal_mulai
        )->startOfDay();

        // Tanggal anggota didaftarkan ke grup.
        $tanggalDitambahkan = CarbonImmutable::parse(
            $anggota->created_at
        )->startOfDay();

        // Tanggal yang ingin dihitung.
        $tanggalPerhitungan = $tanggal
            ? CarbonImmutable::instance($tanggal)->startOfDay()
            : CarbonImmutable::now()->startOfDay();

        // Anggota belum ditambahkan pada tanggal tersebut.
        if ($tanggalPerhitungan->lessThan($tanggalDitambahkan)) {
            return null;
        }

        // Jadwal grup belum dimulai.
        if ($tanggalPerhitungan->lessThan($tanggalMulaiJadwal)) {
            return null;
        }

        // Total satu siklus kerja dan libur.
        $totalHariSiklus = $intervalKerja + $jumlahHariLibur;

        // Hitung hari kalender sejak grup mulai.
        $jumlahHariSejakMulai = (int) $tanggalMulaiJadwal->diffInDays(
            $tanggalPerhitungan
        );

        // Posisi hari dalam siklus.
        $posisiHariSiklus = $jumlahHariSejakMulai % $totalHariSiklus;

        // Jika melewati jumlah hari kerja, berarti libur.
        if ($posisiHariSiklus >= $intervalKerja) {
            return null;
        }

        // Pergantian shift setelah periode kerja dan libur selesai.
        $jumlahSiklusSelesai = intdiv(
            $jumlahHariSejakMulai,
            $totalHariSiklus
        );

        $indeksShift = $jumlahSiklusSelesai % count($urutanShift);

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