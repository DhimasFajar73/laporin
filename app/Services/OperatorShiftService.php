<?php

namespace App\Services;

use App\Models\AnggotaJadwalRotasi;
use App\Models\Mesin;
use App\Models\SesiShiftOperator;
use App\Models\User;
use App\Support\AuditLogger;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class OperatorShiftService
{
    /**
     * Jarak maksimal (menit) sebelum shift dimulai saat check in dibuka.
     */
    public function checkInOpenMinutes(): int
    {
        return max(
            0,
            (int) config(
                'laporin.operator_shift.checkin_open_before_minutes',
                60
            )
        );
    }

    /**
     * Batas check in setelah shift dimulai (menit).
     */
    public function checkInCloseMinutes(): int
    {
        return max(
            0,
            (int) config(
                'laporin.operator_shift.checkin_close_after_minutes',
                60
            )
        );
    }

    /**
     * Toleransi check out otomatis setelah shift selesai (menit).
     */
    public function checkoutGraceMinutes(): int
    {
        return max(
            0,
            (int) config(
                'laporin.operator_shift.checkout_grace_minutes',
                30
            )
        );
    }

    public function now(?CarbonInterface $at = null): CarbonImmutable
    {
        return $at
            ? CarbonImmutable::instance($at)
            : CarbonImmutable::now();
    }

    /**
     * Menyusun jendela waktu sebuah shift.
     *
     * Shift malam (jam selesai <= jam mulai) otomatis dianggap berakhir
     * pada hari berikutnya.
     */
    public static function buildWindow(
        CarbonInterface $tanggalShift,
        string $jamMulai,
        string $jamSelesai,
        int $openBeforeMinutes = 60,
        int $closeAfterMinutes = 60,
        int $graceMinutes = 30
    ): array {
        $tanggal = CarbonImmutable::instance($tanggalShift)->startOfDay();

        $mulai = $tanggal->setTimeFromTimeString($jamMulai);

        $selesai = $tanggal->setTimeFromTimeString($jamSelesai);

        if ($selesai->lessThanOrEqualTo($mulai)) {
            $selesai = $selesai->addDay();
        }

        $dibuka = $mulai->subMinutes(max(0, $openBeforeMinutes));

        $ditutup = $mulai->addMinutes(max(0, $closeAfterMinutes));

        if ($ditutup->greaterThan($selesai)) {
            $ditutup = $selesai;
        }

        $batasCheckOut = $selesai->addMinutes(max(0, $graceMinutes));

        return [
            'tanggal_shift' => $tanggal,
            'shift_mulai_at' => $mulai,
            'shift_selesai_at' => $selesai,
            'check_in_dibuka_at' => $dibuka,
            'check_in_ditutup_at' => $ditutup,
            'batas_check_out_at' => $batasCheckOut,
        ];
    }

    /**
     * Memecah durasi shift menjadi slot satu jam.
     *
     * Slot pertama dimulai tepat saat shift dimulai. Slot terakhir dapat
     * lebih pendek jika durasi shift bukan kelipatan 60 menit.
     */
    public static function buildHourSlots(
        CarbonInterface $shiftMulai,
        CarbonInterface $shiftSelesai
    ): array {
        $mulai = CarbonImmutable::instance($shiftMulai)->seconds(0);

        $selesai = CarbonImmutable::instance($shiftSelesai)->seconds(0);

        if ($selesai->lessThanOrEqualTo($mulai)) {
            return [];
        }

        $totalMenit = (int) $mulai->diffInMinutes($selesai);

        $jumlahSlot = max(1, (int) ceil($totalMenit / 60));

        $slots = [];

        for ($i = 1; $i <= $jumlahSlot; $i++) {
            $slotMulai = $mulai->addMinutes(($i - 1) * 60);

            $slotSelesai = $slotMulai->addMinutes(60);

            if ($slotSelesai->greaterThan($selesai)) {
                $slotSelesai = $selesai;
            }

            if ($slotSelesai->lessThanOrEqualTo($slotMulai)) {
                continue;
            }

            $slots[] = [
                'jam_ke' => $i,
                'mulai' => $slotMulai,
                'selesai' => $slotSelesai,
                'label' => $slotMulai->format('H:i')
                    . ' - '
                    . $slotSelesai->format('H:i'),
            ];
        }

        return $slots;
    }

    /**
     * Semua kemungkinan jadwal pada H-1, hari ini, dan H+1.
     */
    public function scheduleWindows(
        User $user,
        ?CarbonInterface $at = null
    ): array {
        $at = $this->now($at);

        $tanggalKandidat = [
            $at->startOfDay()->subDay(),
            $at->startOfDay(),
            $at->startOfDay()->addDay(),
        ];

        $windows = [];

        foreach ($this->activeMemberships($user) as $anggota) {
            foreach ($tanggalKandidat as $tanggal) {
                $window = $this->windowForMember($anggota, $tanggal);

                if ($window === null) {
                    continue;
                }

                $kunci = $window['shift']->id_shift
                    . '|'
                    . $window['tanggal_shift']->toDateString();

                $windows[$kunci] = $window;
            }
        }

        $windows = array_values($windows);

        usort($windows, function (array $a, array $b) {
            return $a['shift_mulai_at'] <=> $b['shift_mulai_at'];
        });

        return $windows;
    }

    /**
     * Jadwal yang jendela check in-nya sedang terbuka.
     */
    public function checkInSchedule(
        User $user,
        ?CarbonInterface $at = null
    ): ?array {
        $at = $this->now($at);

        $kandidat = array_values(array_filter(
            $this->scheduleWindows($user, $at),
            function (array $window) use ($at) {
                return $at->greaterThanOrEqualTo($window['check_in_dibuka_at'])
                    && $at->lessThanOrEqualTo($window['check_in_ditutup_at']);
            }
        ));

        if ($kandidat === []) {
            return null;
        }

        usort($kandidat, function (array $a, array $b) {
            return $a['shift_mulai_at'] <=> $b['shift_mulai_at'];
        });

        return $kandidat[0];
    }

    /**
     * Jadwal yang sedang berjalan atau sebentar lagi berjalan.
     * Dipakai untuk menampilkan status di halaman check in.
     */
    public function currentSchedule(
        User $user,
        ?CarbonInterface $at = null
    ): ?array {
        $at = $this->now($at);

        $windows = $this->scheduleWindows($user, $at);

        $aktif = array_values(array_filter(
            $windows,
            function (array $window) use ($at) {
                return $at->greaterThanOrEqualTo($window['shift_mulai_at'])
                    && $at->lessThanOrEqualTo($window['batas_check_out_at']);
            }
        ));

        if ($aktif !== []) {
            usort($aktif, function (array $a, array $b) {
                return $b['shift_mulai_at'] <=> $a['shift_mulai_at'];
            });

            return $aktif[0];
        }

        $akanDatang = array_values(array_filter(
            $windows,
            function (array $window) use ($at) {
                return $at->greaterThanOrEqualTo($window['check_in_dibuka_at'])
                    && $at->lessThan($window['shift_mulai_at']);
            }
        ));

        if ($akanDatang !== []) {
            usort($akanDatang, function (array $a, array $b) {
                return $a['shift_mulai_at'] <=> $b['shift_mulai_at'];
            });

            return $akanDatang[0];
        }

        return null;
    }

    /**
     * Jadwal pada tanggal hari ini.
     */
    public function todaySchedule(
        User $user,
        ?CarbonInterface $at = null
    ): ?array {
        $at = $this->now($at);

        $hariIni = $at->startOfDay();

        $windows = array_values(array_filter(
            $this->scheduleWindows($user, $at),
            function (array $window) use ($hariIni) {
                return $window['tanggal_shift']->isSameDay($hariIni);
            }
        ));

        if ($windows === []) {
            return null;
        }

        usort($windows, function (array $a, array $b) {
            return $a['shift_mulai_at'] <=> $b['shift_mulai_at'];
        });

        return $windows[0];
    }

    /**
     * Jadwal terdekat dalam 7 hari ke depan.
     */
    public function upcomingSchedule(
        User $user,
        ?CarbonInterface $at = null
    ): ?array {
        $at = $this->now($at);

        for ($i = 0; $i < 7; $i++) {
            $tanggal = $at->startOfDay()->addDays($i);

            $windows = [];

            foreach ($this->activeMemberships($user) as $anggota) {
                $window = $this->windowForMember($anggota, $tanggal);

                if ($window !== null) {
                    $windows[] = $window;
                }
            }

            usort($windows, function (array $a, array $b) {
                return $a['shift_mulai_at'] <=> $b['shift_mulai_at'];
            });

            foreach ($windows as $window) {
                if ($window['batas_check_out_at']->greaterThanOrEqualTo($at)) {
                    return $window;
                }
            }
        }

        return null;
    }

    /**
     * Mengubah sesi yang tersimpan menjadi struktur jadwal untuk view.
     */
    public function scheduleFromSession(SesiShiftOperator $sesi): array
    {
        return [
            'sesi' => $sesi,
            'shift' => $sesi->shift,
            'jadwal_rotasi' => $sesi->jadwalRotasi,
            'tanggal_shift' => CarbonImmutable::instance(
                $sesi->tanggal_shift
            )->startOfDay(),
            'shift_mulai_at' => CarbonImmutable::instance(
                $sesi->shift_mulai_at
            ),
            'shift_selesai_at' => CarbonImmutable::instance(
                $sesi->shift_selesai_at
            ),
            'check_in_dibuka_at' => CarbonImmutable::instance(
                $sesi->shift_mulai_at
            )->subMinutes($this->checkInOpenMinutes()),
            'check_in_ditutup_at' => CarbonImmutable::instance(
                $sesi->shift_mulai_at
            )->addMinutes($this->checkInCloseMinutes()),
            'batas_check_out_at' => CarbonImmutable::instance(
                $sesi->batas_check_out_at
            ),
        ];
    }

    /**
     * Sesi yang sudah ada untuk satu jadwal (aktif maupun selesai).
     * Dipakai untuk mencegah check in ulang pada shift yang sama.
     */
    public function sessionForSchedule(
        User $user,
        array $jadwal
    ): ?SesiShiftOperator {
        return SesiShiftOperator::query()
            ->with(['shift', 'jadwalRotasi', 'mesin'])
            ->where('id_user', $user->id_user)
            ->where('id_shift', $jadwal['shift']->id_shift)
            ->whereDate(
                'tanggal_shift',
                $jadwal['tanggal_shift']->toDateString()
            )
            ->first();
    }

    /**
     * Sesi aktif milik user. Sesi yang sudah melewati toleransi
     * otomatis ditutup sebelum hasil dikembalikan.
     */
    public function activeSession(
        User $user,
        ?CarbonInterface $at = null
    ): ?SesiShiftOperator {
        $at = $this->now($at);

        $this->closeExpired($user, $at);

        return SesiShiftOperator::query()
            ->with(['shift', 'jadwalRotasi', 'mesin'])
            ->where('id_user', $user->id_user)
            ->aktif()
            ->latest('check_in_at')
            ->first();
    }

    /**
     * Mesin yang sudah dipegang operator lain pada jam shift ini, supaya satu
     * mesin tidak punya dua catatan produksi. Shift sebelumnya yang belum check
     * out tidak dihitung, karena jamnya tidak bertumpuk.
     *
     * @param array $jadwal hasil checkInSchedule()
     * @return array<int, string> id_mesin => nama pemegangnya
     */
    public function mesinDipakai(
        User $user,
        array $jadwal,
        array $idMesin,
        ?CarbonInterface $at = null
    ): array {
        return SesiShiftOperator::query()
            ->aktif()
            ->whereIn('id_mesin', $idMesin)
            ->where('id_user', '!=', $user->id_user)
            ->where('batas_check_out_at', '>', $this->now($at))
            ->where('shift_mulai_at', '<', $jadwal['shift_selesai_at'])
            ->where('shift_selesai_at', '>', $jadwal['shift_mulai_at'])
            ->with(['user' => fn ($q) => $q->withTrashed()])
            ->get()
            ->mapWithKeys(fn ($sesi) => [(int) $sesi->id_mesin => $sesi->user?->nama_user ?? 'operator lain'])
            ->all();
    }

    public static function pesanDipakai(Mesin $mesin, string $pemegang): string
    {
        return "{$mesin->nama_mesin} sedang dipakai {$pemegang}. Pilih mesin lain, atau minta ia check out dulu.";
    }

    /**
     * Check in operator pada jadwal yang sedang dibuka.
     *
     * Mesin wajib dipilih saat check in dan harus berada pada line
     * penempatan aktif operator.
     */
    public function checkIn(
        User $user,
        int $idMesin,
        ?CarbonInterface $at = null
    ): SesiShiftOperator {
        $at = $this->now($at);

        if (!$user->isActive()) {
            throw new RuntimeException(
                'Akun Anda sedang nonaktif sehingga tidak dapat check in.'
            );
        }

        $lineIds = $user->accessibleOperatorLineIds();

        if ($lineIds === []) {
            throw new RuntimeException(
                'Anda belum memiliki penempatan line aktif. Hubungi Data Entry untuk mengatur penempatan operator.'
            );
        }

        $mesin = Mesin::query()
            ->whereKey($idMesin)
            ->whereIn('id_line_produksi', $lineIds)
            ->first();

        if (!$mesin) {
            throw new RuntimeException(
                'Mesin yang dipilih tidak tersedia pada line penempatan Anda.'
            );
        }

        // Tutup sesi lama yang sudah melewati toleransi agar tidak
        // menghalangi check in shift berikutnya.
        $this->closeExpired($user, $at);

        return DB::transaction(function () use ($user, $at, $mesin) {
            // Kunci baris user supaya dua request check in bersamaan
            // tidak menghasilkan dua sesi aktif.
            User::query()
                ->whereKey($user->id_user)
                ->lockForUpdate()
                ->firstOrFail();

            // Mesin bisa saja baru diarsipkan sejak pemeriksaan di atas.
            if (!Mesin::query()->whereKey($mesin->id_mesin)->lockForUpdate()->first(['id_mesin'])) {
                throw new RuntimeException(
                    'Mesin yang dipilih tidak tersedia pada line penempatan Anda.'
                );
            }

            $jadwal = $this->checkInSchedule($user, $at);

            $sesiAktif = SesiShiftOperator::query()
                ->where('id_user', $user->id_user)
                ->aktif()
                ->lockForUpdate()
                ->first();

            if ($sesiAktif) {
                if (
                    $jadwal !== null
                    && (int) $sesiAktif->id_shift === (int) $jadwal['shift']->id_shift
                    && (int) $sesiAktif->id_mesin === (int) $mesin->id_mesin
                    && $sesiAktif->tanggal_shift->toDateString()
                        === $jadwal['tanggal_shift']->toDateString()
                ) {
                    // Request ganda (double submit) dianggap idempoten.
                    return $sesiAktif;
                }

                throw new RuntimeException(
                    'Anda masih memiliki sesi shift aktif. Lakukan check out terlebih dahulu.'
                );
            }

            if ($jadwal === null) {
                $this->throwCheckInWindowMessage($user, $at);
            }

            // Sesi untuk shift ini mungkin sudah ditutup (manual/otomatis).
            // Check in ulang pada shift yang sama tidak diizinkan.
            $sesiSebelumnya = SesiShiftOperator::query()
                ->where('id_user', $user->id_user)
                ->where('id_shift', $jadwal['shift']->id_shift)
                ->whereDate('tanggal_shift', $jadwal['tanggal_shift']->toDateString())
                ->lockForUpdate()
                ->first();

            if ($sesiSebelumnya) {
                throw new RuntimeException(
                    'Sesi untuk shift ini sudah ditutup. Check in ulang pada shift yang sama tidak diizinkan.'
                );
            }

            // Baris mesin sudah dikunci, jadi dua operator tidak bisa lolos bersamaan.
            $pemegang = $this->mesinDipakai($user, $jadwal, [$mesin->id_mesin], $at)[$mesin->id_mesin] ?? null;

            if ($pemegang !== null) {
                throw new RuntimeException(self::pesanDipakai($mesin, $pemegang));
            }

            $sesi = SesiShiftOperator::create([
                'id_user' => $user->id_user,
                'id_shift' => $jadwal['shift']->id_shift,
                'id_mesin' => $mesin->id_mesin,
                'id_jadwal_rotasi' => $jadwal['jadwal_rotasi']?->id_jadwal_rotasi,
                'tanggal_shift' => $jadwal['tanggal_shift']->toDateString(),
                'shift_mulai_at' => $jadwal['shift_mulai_at'],
                'shift_selesai_at' => $jadwal['shift_selesai_at'],
                'batas_check_out_at' => $jadwal['batas_check_out_at'],
                'check_in_at' => $at,
                'status' => SesiShiftOperator::STATUS_AKTIF,
            ]);

            AuditLogger::record(
                action: 'CHECK_IN',
                module: 'CHECK_IN',
                description: 'Operator melakukan Check In shift.',
                subjectType: 'sesi_shift_operator',
                subjectId: $sesi->id_sesi,
                old: null,
                new: $this->sessionAuditPayload($sesi),
                metadata: [
                    'sumber' => 'manual',
                ],
                status: 'success',
                actorType: 'user',
                actorId: $user->id_user,
            );

            return $sesi->fresh(['shift', 'jadwalRotasi', 'mesin']);
        });
    }

    /**
     * Check out manual oleh operator.
     */
    public function checkOut(
        User $user,
        ?CarbonInterface $at = null
    ): SesiShiftOperator {
        $at = $this->now($at);

        return DB::transaction(function () use ($user, $at) {
            $sesi = SesiShiftOperator::query()
                ->where('id_user', $user->id_user)
                ->aktif()
                ->lockForUpdate()
                ->latest('check_in_at')
                ->first();

            if (!$sesi) {
                throw new RuntimeException(
                    'Tidak ada sesi shift aktif yang dapat di-check out.'
                );
            }

            $sebelum = $this->sessionAuditPayload($sesi);

            $sesi->update([
                'check_out_at' => $at,
                'status' => SesiShiftOperator::STATUS_SELESAI,
                'check_out_jenis' => SesiShiftOperator::CHECKOUT_MANUAL,
            ]);

            AuditLogger::record(
                action: 'CHECK_OUT',
                module: 'CHECK_IN',
                description: 'Operator melakukan Check Out shift.',
                subjectType: 'sesi_shift_operator',
                subjectId: $sesi->id_sesi,
                old: $sebelum,
                new: $this->sessionAuditPayload($sesi->fresh()),
                metadata: [
                    'sumber' => 'manual',
                ],
                status: 'success',
                actorType: 'user',
                actorId: $user->id_user,
            );

            return $sesi->fresh(['shift', 'jadwalRotasi', 'mesin']);
        });
    }

    /**
     * Menutup semua sesi yang melewati batas toleransi.
     *
     * Dipakai oleh scheduler dan juga dipanggil malas (lazy) saat operator
     * membuka halaman agar akses tetap tertutup walau scheduler mati.
     */
    public function closeExpired(
        ?User $user = null,
        ?CarbonInterface $at = null
    ): int {
        $at = $this->now($at);

        $query = SesiShiftOperator::query()
            ->where('status', SesiShiftOperator::STATUS_AKTIF)
            ->where('batas_check_out_at', '<=', $at);

        if ($user) {
            $query->where('id_user', $user->id_user);
        }

        $ditutup = 0;

        foreach ($query->pluck('id_sesi')->all() as $idSesi) {
            $berhasil = DB::transaction(function () use ($idSesi, $at) {
                $sesi = SesiShiftOperator::query()
                    ->whereKey($idSesi)
                    ->lockForUpdate()
                    ->first();

                if (
                    !$sesi
                    || !$sesi->isAktif()
                    || $sesi->batas_check_out_at->greaterThan($at)
                ) {
                    return false;
                }

                $sebelum = $this->sessionAuditPayload($sesi);

                // Check out otomatis dicatat tepat pada batas toleransi,
                // bukan pada saat scheduler kebetulan berjalan.
                $sesi->update([
                    'check_out_at' => $sesi->batas_check_out_at,
                    'status' => SesiShiftOperator::STATUS_SELESAI,
                    'check_out_jenis' => SesiShiftOperator::CHECKOUT_OTOMATIS,
                ]);

                AuditLogger::record(
                    action: 'CHECK_OUT',
                    module: 'CHECK_IN',
                    description: 'Sistem melakukan Check Out otomatis karena melewati batas toleransi.',
                    subjectType: 'sesi_shift_operator',
                    subjectId: $sesi->id_sesi,
                    old: $sebelum,
                    new: $this->sessionAuditPayload($sesi->fresh()),
                    metadata: [
                        'process' => 'auto_checkout',
                        'id_user_operator' => $sesi->id_user,
                    ],
                    status: 'success',
                    actorType: 'system',
                );

                return true;
            });

            if ($berhasil) {
                $ditutup++;
            }
        }

        return $ditutup;
    }

    /**
     * Tutup sesi yang sedang berjalan karena user dinonaktifkan atau bukan
     * operator lagi. Ia tidak bisa check out sendiri, dan tanpa ini mesinnya
     * tercatat masih dipakai sampai akhir shift. Data yang sudah diisi tetap ada.
     */
    public function tutupSesiBerjalan(User $user, ?CarbonInterface $at = null): void
    {
        $at = $this->now($at);

        // Yang sudah lewat batas dicatat tepat pada batasnya.
        $this->closeExpired($user, $at);

        DB::transaction(function () use ($user, $at) {
            $berjalan = SesiShiftOperator::query()
                ->where('id_user', $user->id_user)
                ->aktif()
                ->lockForUpdate()
                ->get();

            foreach ($berjalan as $sesi) {
                $sebelum = $this->sessionAuditPayload($sesi);

                $sesi->update([
                    'check_out_at' => $at,
                    'status' => SesiShiftOperator::STATUS_SELESAI,
                    'check_out_jenis' => SesiShiftOperator::CHECKOUT_OTOMATIS,
                ]);

                AuditLogger::record(
                    action: 'CHECK_OUT',
                    module: 'CHECK_IN',
                    description: 'Sistem melakukan Check Out otomatis karena user dinonaktifkan atau berganti role.',
                    subjectType: 'sesi_shift_operator',
                    subjectId: $sesi->id_sesi,
                    old: $sebelum,
                    new: $this->sessionAuditPayload($sesi->fresh()),
                    metadata: [
                        'process' => 'user_lepas_tugas',
                        'id_user_operator' => $sesi->id_user,
                    ],
                    status: 'success',
                    actorType: 'system',
                );
            }
        });
    }

    /**
     * Slot jam pada sebuah sesi.
     */
    public function hourSlots(SesiShiftOperator $sesi): array
    {
        return self::buildHourSlots(
            $sesi->shift_mulai_at,
            $sesi->shift_selesai_at
        );
    }

    /**
     * Jumlah jam yang sudah lewat tetapi belum ada datanya.
     */
    public function emptyHourCount(
        SesiShiftOperator $sesi,
        ?CarbonInterface $at = null
    ): int {
        $at = $this->now($at);

        $terisi = $sesi->dataMesin()->pluck('jam_ke')->all();

        return collect($this->hourSlots($sesi))
            ->filter(fn (array $slot) => $slot['selesai']->lessThanOrEqualTo($at)
                && !in_array($slot['jam_ke'], $terisi, true))
            ->count();
    }

    /**
     * Mengambil satu slot jam dan memastikan slot sudah boleh diisi.
     */
    public function slotForHour(
        SesiShiftOperator $sesi,
        int $jamKe,
        ?CarbonInterface $at = null
    ): array {
        $at = $this->now($at);

        if (!$sesi->isAktif()) {
            throw new RuntimeException(
                'Sesi shift sudah selesai. Data mesin tidak dapat diubah.'
            );
        }

        if ($at->greaterThan($sesi->batas_check_out_at)) {
            throw new RuntimeException(
                'Batas toleransi check out sudah lewat. Sesi telah ditutup.'
            );
        }

        $slot = null;

        foreach ($this->hourSlots($sesi) as $kandidat) {
            if ((int) $kandidat['jam_ke'] === $jamKe) {
                $slot = $kandidat;
                break;
            }
        }

        if ($slot === null) {
            throw new RuntimeException(
                'Jam ke-' . $jamKe . ' tidak tersedia pada shift ini.'
            );
        }

        if ($at->lessThan($slot['mulai'])) {
            throw new RuntimeException(
                'Slot ' . $slot['label'] . ' belum dimulai.'
            );
        }

        return $slot;
    }

    public function canInputData(
        SesiShiftOperator $sesi,
        ?CarbonInterface $at = null
    ): bool {
        $at = $this->now($at);

        return $sesi->isAktif()
            && $at->lessThanOrEqualTo($sesi->batas_check_out_at);
    }

    /**
     * Daftar anggota rotasi aktif milik user.
     */
    protected function activeMemberships(User $user): array
    {
        return AnggotaJadwalRotasi::query()
            ->with('jadwalRotasi')
            ->where('id_user', $user->id_user)
            ->where('status_aktif', true)
            ->get()
            ->all();
    }

    /**
     * Menghitung satu window jadwal untuk anggota pada tanggal tertentu.
     */
    protected function windowForMember(
        AnggotaJadwalRotasi $anggota,
        CarbonInterface $tanggal
    ): ?array {
        try {
            $shift = app(ShiftRotationService::class)
                ->calculateForMember($anggota, $tanggal);
        } catch (Throwable $e) {
            return null;
        }

        if (!$shift) {
            return null;
        }

        $window = self::buildWindow(
            $tanggal,
            (string) $shift->jam_mulai,
            (string) $shift->jam_selesai,
            $this->checkInOpenMinutes(),
            $this->checkInCloseMinutes(),
            $this->checkoutGraceMinutes()
        );

        return array_merge($window, [
            'shift' => $shift,
            'jadwal_rotasi' => $anggota->jadwalRotasi,
            'anggota' => $anggota,
        ]);
    }

    /**
     * Pesan yang lebih spesifik ketika check in tidak bisa dilakukan.
     */
    protected function throwCheckInWindowMessage(
        User $user,
        CarbonImmutable $at
    ): void {
        $today = $this->todaySchedule($user, $at);

        if ($today === null) {
            $upcoming = $this->upcomingSchedule($user, $at);

            if ($upcoming === null) {
                throw new RuntimeException(
                    'Tidak ada jadwal shift aktif untuk akun Anda. Hubungi admin atau leader area.'
                );
            }

            throw new RuntimeException(
                'Belum ada shift yang dapat di-check in. Shift berikutnya '
                . $upcoming['shift']->nama_shift
                . ' pada '
                . $upcoming['shift_mulai_at']->translatedFormat('d M Y H:i')
                . '.'
            );
        }

        if ($at->lessThan($today['check_in_dibuka_at'])) {
            throw new RuntimeException(
                'Check in untuk '
                . $today['shift']->nama_shift
                . ' dibuka pukul '
                . $today['check_in_dibuka_at']->format('H:i')
                . '.'
            );
        }

        if ($at->greaterThan($today['check_in_ditutup_at'])) {
            throw new RuntimeException(
                'Check in untuk '
                . $today['shift']->nama_shift
                . ' sudah ditutup pukul '
                . $today['check_in_ditutup_at']->format('H:i')
                . '.'
            );
        }

        throw new RuntimeException(
            'Tidak ada jadwal shift yang dapat di-check in saat ini.'
        );
    }

    /**
     * Payload audit yang aman disimpan sebagai JSON.
     */
    protected function sessionAuditPayload(?SesiShiftOperator $sesi): ?array
    {
        if (!$sesi) {
            return null;
        }

        return [
            'id_sesi' => $sesi->id_sesi,
            'id_shift' => $sesi->id_shift,
            'shift' => $sesi->shift?->nama_shift,
            'id_mesin' => $sesi->id_mesin,
            'mesin' => $sesi->mesin?->nama_mesin,
            'tanggal_shift' => $sesi->tanggal_shift?->toDateString(),
            'shift_mulai_at' => $sesi->shift_mulai_at?->format('Y-m-d H:i:s'),
            'shift_selesai_at' => $sesi->shift_selesai_at?->format('Y-m-d H:i:s'),
            'batas_check_out_at' => $sesi->batas_check_out_at?->format('Y-m-d H:i:s'),
            'check_in_at' => $sesi->check_in_at?->format('Y-m-d H:i:s'),
            'check_out_at' => $sesi->check_out_at?->format('Y-m-d H:i:s'),
            'status' => $sesi->status,
            'check_out_jenis' => $sesi->check_out_jenis,
        ];
    }
}
