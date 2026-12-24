<?php

namespace App\Http\Controllers;

use App\Models\JadwalRotasiShift;
use App\Models\Shift;
use App\Models\AnggotaJadwalRotasi;
use App\Models\SesiShiftOperator;
use App\Models\User;
use App\Services\ShiftRotationService;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Pagination\LengthAwarePaginator;
use Carbon\Carbon;

class ShiftRotationController extends Controller
{
    /**
     * Halaman daftar jadwal rotasi shift.
     */
    public function index()
    {
        $jadwal = JadwalRotasiShift::with([
            'pembuat',
            'anggota.user',
        ])
            ->orderByDesc('created_at')
            ->paginate(10);

        $shifts = Shift::where('status_aktif', true)
            ->orderBy('nama_shift')
            ->get();

        return view('master.shift-rotation.index', compact(
            'jadwal',
            'shifts'
        ));
    }

    /**
     * Menyimpan jadwal rotasi baru.
     */
    public function store(Request $request)
    {
        $data = $this->validateJadwal($request);

        $data['id_user_pembuat'] = $request->user()->id_user;

        JadwalRotasiShift::create($data);

        return redirect()
            ->route('master.shift-rotation.index')
            ->with('success', 'Jadwal rotasi shift berhasil dibuat.');
    }

    /**
     * Memperbarui jadwal rotasi.
     */
    public function update(Request $request, JadwalRotasiShift $jadwal)
    {
        $data = $this->validateJadwal($request, $jadwal);

        $jadwal->update($data);

        return redirect()
            ->route('master.shift-rotation.index')
            ->with('success', 'Jadwal rotasi shift berhasil diperbarui.');
    }

    /**
     * Menghapus jadwal rotasi beserta anggotanya.
     */
    public function destroy(JadwalRotasiShift $jadwal)
    {
        $sesiAktif = SesiShiftOperator::query()
            ->where('id_jadwal_rotasi', $jadwal->id_jadwal_rotasi)
            ->where('status', SesiShiftOperator::STATUS_AKTIF)
            ->exists();

        if ($sesiAktif) {
            return back()->withErrors([
                'jadwal' => 'Jadwal rotasi tidak dapat dihapus karena masih digunakan pada sesi operator yang aktif.',
            ]);
        }

        $jadwal->load('anggota');

        $sebelum = $jadwal->toArray();
        $idJadwal = $jadwal->id_jadwal_rotasi;

        $jadwal->delete();

        AuditLogger::write(
            'Menghapus jadwal rotasi shift',
            'jadwal_rotasi_shift',
            $idJadwal,
            $sebelum,
            null
        );

        return redirect()
            ->route('master.shift-rotation.index')
            ->with('success', 'Jadwal rotasi shift berhasil dihapus.');
    }

    /**
     * Validasi data jadwal rotasi.
     */
    protected function validateJadwal(
        Request $request,
        ?JadwalRotasiShift $jadwal = null
    ): array {
        $data = $request->validate([
            'nama_jadwal' => [
                'required',
                'string',
                'max:100',
            ],

            'interval_hari' => [
                'required',
                'integer',
                'min:1',
            ],

            'jumlah_hari_libur' => [
                'required',
                'integer',
                'min:0',
            ],

            'urutan_shift' => [
                'required',
                'array',
                'min:1',
            ],

            'urutan_shift.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('shifts', 'id_shift')
                    ->where('status_aktif', true),
            ],

            'tanggal_mulai' => [
                'required',
                'date',
            ],

            'status_aktif' => [
                'required',
                'boolean',
            ],
        ]);

        $data['urutan_shift'] = array_map(
            'intval',
            array_values($data['urutan_shift'])
        );

        $data['interval_hari'] = (int) $data['interval_hari'];

        $data['jumlah_hari_libur'] = (int) $data['jumlah_hari_libur'];

        return $data;
    }

    /**
     * Halaman pengelolaan anggota jadwal rotasi.
     */
    public function anggota(
        JadwalRotasiShift $jadwal,
        ShiftRotationService $rotation
    ) {
        $jadwal->load('anggota.user.role');

        $anggotaTerdaftar = $jadwal->anggota
            ->pluck('id_user')
            ->all();

        $shiftSekarang = [];

        foreach ($jadwal->anggota as $anggota) {
            try {
                $shiftSekarang[$anggota->id_anggota_rotasi] =
                    $rotation->calculateForMember($anggota);
            } catch (\Throwable $e) {
                $shiftSekarang[$anggota->id_anggota_rotasi] = null;
            }
        }

        $users = User::query()
            ->with('role')
            ->where('status_aktif', true)
            ->whereNotIn('id_user', $anggotaTerdaftar)
            ->orderBy('nama_user')
            ->get();

        return view('master.shift-rotation.anggota', compact(
            'jadwal',
            'users',
            'anggotaTerdaftar',
            'shiftSekarang'
        ));
    }

    /**
     * Menambahkan anggota ke jadwal rotasi.
     */
    public function simpanAnggota(
        Request $request,
        JadwalRotasiShift $jadwal
    ) {
        $data = $request->validate([
            'id_user' => [
                'required',
                'array',
                'min:1',
            ],

            'id_user.*' => [
                'required',
                'numeric',
                'distinct',
                Rule::exists('users', 'id_user')
                    ->where('status_aktif', true),
            ],
        ]);

        $idUsers = array_map('intval', $data['id_user']);

        $tanggalDitambahkan = now();

        $sudahDiGrupLain = AnggotaJadwalRotasi::whereIn(
            'id_user',
            $idUsers
        )
            ->where('status_aktif', true)
            ->where(
                'id_jadwal_rotasi',
                '!=',
                $jadwal->id_jadwal_rotasi
            )
            ->pluck('id_user')
            ->all();

        $berhasil = 0;
        $dilewati = [];

        foreach ($idUsers as $idUser) {
            if (in_array($idUser, $sudahDiGrupLain)) {
                $user = User::where('id_user', $idUser)->first();

                $dilewati[] = $user?->nama_user ?? "ID {$idUser}";

                continue;
            }

            // Cari anggota yang sudah terdaftar.
            // Jika belum ada, buat instance baru.
            $anggota = AnggotaJadwalRotasi::firstOrNew([
                'id_jadwal_rotasi' => $jadwal->id_jadwal_rotasi,
                'id_user' => $idUser,
            ]);

            // Atur tanggal bergabung secara langsung.
            // Tidak menggunakan mass assignment untuk created_at.
            $anggota->tanggal_mulai_rotasi =
                $tanggalDitambahkan->toDateString();

            $anggota->status_aktif = true;

            $anggota->created_at = $tanggalDitambahkan;

            $anggota->save();

            $berhasil++;
        }

        $pesan = "{$berhasil} anggota berhasil ditambahkan.";

        if (count($dilewati) > 0) {
            $pesan .= ' Dilewati (sudah di grup rotasi lain): '
                . implode(', ', $dilewati)
                . '.';
        }

        return redirect()
            ->route('master.shift-rotation.anggota', $jadwal)
            ->with('success', $pesan);
    }

    /**
     * Menghapus anggota dari jadwal rotasi.
     */
    public function hapusAnggota(
        JadwalRotasiShift $jadwal,
        AnggotaJadwalRotasi $anggota
    ) {
        if (
            $anggota->id_jadwal_rotasi !==
            $jadwal->id_jadwal_rotasi
        ) {
            abort(404);
        }

        $namaUser = $anggota->user?->nama_user ?? 'Anggota';

        $anggota->delete();

        return redirect()
            ->route('master.shift-rotation.anggota', $jadwal)
            ->with(
                'success',
                "{$namaUser} berhasil dihapus dari grup rotasi."
            );
    }

    /**
     * Halaman jadwal rotasi untuk user yang sedang login.
     */
    public function jadwalSaya(
        Request $request,
        ShiftRotationService $rotation
    ) {
        $user = $request->user();

        $anggotaRotasi = AnggotaJadwalRotasi::with('jadwalRotasi')
            ->where('id_user', $user->id_user)
            ->where('status_aktif', true)
            ->get();

        // Shift hari ini sampai enam hari berikutnya. Null berarti libur.
        $minggu = [];

        foreach ($anggotaRotasi as $anggota) {
            for ($i = 0; $i < 7; $i++) {
                $tanggal = today()->addDays($i);

                try {
                    $shift = $rotation->calculateForMember($anggota, $tanggal);
                } catch (\Throwable $e) {
                    $shift = null;
                }

                $minggu[$anggota->id_anggota_rotasi][] = compact('tanggal', 'shift');
            }
        }

        return view('master.shift-rotation.jadwal-saya', compact(
            'user',
            'anggotaRotasi',
            'minggu'
        ));
    }

    /**
     * Kalender jadwal rotasi untuk admin.
     * Menampilkan jadwal 7 hari ke depan.
     */
    public function kalenderJadwal(
        Request $request,
        ShiftRotationService $rotation
    ) {
        $jadwalAktif = JadwalRotasiShift::with('anggota.user')
            ->where('status_aktif', true)
            ->orderBy('nama_jadwal')
            ->get();

        $jadwalDipilih = $request->input('jadwal');

        $jadwalList = $jadwalDipilih
            ? $jadwalAktif->where(
                'id_jadwal_rotasi',
                (int) $jadwalDipilih
            )
            : $jadwalAktif;

        $kalender = [];

        foreach ($jadwalList as $jadwal) {
            foreach ($jadwal->anggota as $anggota) {
                $hari = [];

                for ($i = 0; $i < 7; $i++) {
                    $tanggal = Carbon::today()->addDays($i);

                    try {
                        $shift = $rotation->calculateForMember(
                            $anggota,
                            $tanggal
                        );

                        $tanggalMulaiJadwal = Carbon::parse(
                            $jadwal->tanggal_mulai
                        )->startOfDay();

                        $tanggalMulaiAnggota = Carbon::parse(
                            $anggota->created_at
                        )->startOfDay();

                        $tanggalEfektif = $tanggalMulaiJadwal->greaterThan(
                            $tanggalMulaiAnggota
                        )
                            ? $tanggalMulaiJadwal
                            : $tanggalMulaiAnggota;

                        $sudahMulai = $tanggal->greaterThanOrEqualTo(
                            $tanggalEfektif
                        );

                        $isLibur = $sudahMulai && $shift === null;

                        $belumMulai = !$sudahMulai;
                    } catch (\Throwable $e) {
                        $shift = null;
                        $isLibur = false;
                        $belumMulai = true;
                    }

                    $hari[] = [
                        'tanggal' => $tanggal,
                        'shift' => $shift,
                        'is_libur' => $isLibur,
                        'belum_mulai' => $belumMulai,
                    ];
                }

                $kalender[] = [
                    'jadwal' => $jadwal,
                    'anggota' => $anggota,
                    'hari' => $hari,
                ];
            }
        }

        $perPage = 10;

        $page = max(1, (int) $request->input('page', 1));

        $offset = ($page * $perPage) - $perPage;

        $kalenderPage = array_slice(
            $kalender,
            $offset,
            $perPage,
            true
        );

        $paginatedKalender = new LengthAwarePaginator(
            $kalenderPage,
            count($kalender),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        return view('master.kalender-jadwal.index', [
            'jadwalAktif' => $jadwalAktif,
            'jadwalDipilih' => $jadwalDipilih,
            'kalender' => $paginatedKalender,
        ]);
    }
}