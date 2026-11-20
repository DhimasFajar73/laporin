<?php

namespace App\Http\Controllers;

use App\Models\JadwalRotasiShift;
use App\Models\Shift;
use App\Models\AnggotaJadwalRotasi;
use App\Models\User;
use App\Services\ShiftRotationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Pagination\LengthAwarePaginator; // <-- TAMBAHKAN IMPORT INI

class ShiftRotationController extends Controller
{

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

        return view(
            'master.shift-rotation.index',
            compact('jadwal', 'shifts')
        );
    }


    public function store(Request $request)
    {
        $data = $this->validateJadwal($request);

        $data['id_user_pembuat'] = $request->user()->id_user;

        JadwalRotasiShift::create($data);

        return redirect()
            ->route('master.shift-rotation.index')
            ->with('success', 'Jadwal rotasi shift berhasil dibuat.');
    }

    public function update(
        Request $request,
        JadwalRotasiShift $jadwal
    ) {
        $data = $this->validateJadwal($request);

        $jadwal->update($data);

        return redirect()
            ->route('master.shift-rotation.index')
            ->with('success', 'Jadwal rotasi shift berhasil diperbarui.');
    }

    protected function validateJadwal(Request $request): array
    {
        $data = $request->validate([
            'nama_jadwal' => ['required', 'string', 'max:255'],
            'interval_hari' => ['required', 'integer', 'min:1'],
            'urutan_shift' => ['required', 'array', 'min:1'],
            'urutan_shift.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('shifts', 'id_shift')
                    ->where('status_aktif', true),
            ],
            'tanggal_mulai' => ['required', 'date'],
            'status_aktif' => ['required', 'boolean'],
        ]);

        $data['urutan_shift'] = array_map(
            'intval',
            array_values($data['urutan_shift'])
        );

        return $data;
    }


    public function anggota(
        JadwalRotasiShift $jadwal,
        ShiftRotationService $rotation
    ) {
        $jadwal->load('anggota.user');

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

    public function simpanAnggota(Request $request, JadwalRotasiShift $jadwal)
    {
        $data = $request->validate([
            'id_user' => ['required', 'array', 'min:1'],
            'id_user.*' => [
                'required',
                'numeric',
                Rule::exists('users', 'id_user'),
            ],
            'tanggal_mulai_rotasi' => [
                'required',
                'date',
                'after_or_equal:' . $jadwal->tanggal_mulai->format('Y-m-d'),
            ],
        ]);

        $idUsers = array_map('intval', $data['id_user']);
        $tanggalMulai = $data['tanggal_mulai_rotasi'];

        $sudahDiGrupLain = AnggotaJadwalRotasi::whereIn('id_user', $idUsers)
            ->where('status_aktif', true)
            ->where('id_jadwal_rotasi', '!=', $jadwal->id_jadwal_rotasi)
            ->pluck('id_user')
            ->all();

        $berhasil = 0;
        $dilewati = [];

        foreach ($idUsers as $idUser) {
            if (in_array($idUser, $sudahDiGrupLain)) {
                $user = User::find($idUser);
                $dilewati[] = $user?->nama_user ?? "ID {$idUser}";
                continue;
            }

            AnggotaJadwalRotasi::updateOrCreate(
                [
                    'id_jadwal_rotasi' => $jadwal->id_jadwal_rotasi,
                    'id_user' => $idUser,
                ],
                [
                    'tanggal_mulai_rotasi' => $tanggalMulai,
                    'status_aktif' => true,
                ]
            );

            $berhasil++;
        }

        $pesan = "{$berhasil} anggota berhasil ditambahkan.";
        if (count($dilewati) > 0) {
            $pesan .= ' Dilewati (sudah di grup rotasi lain): ' . implode(', ', $dilewati) . '.';
        }

        return redirect()
            ->route('master.shift-rotation.anggota', $jadwal)
            ->with('success', $pesan);
    }

    public function hapusAnggota(
        JadwalRotasiShift $jadwal,
        AnggotaJadwalRotasi $anggota
    ) {
        if ($anggota->id_jadwal_rotasi !== $jadwal->id_jadwal_rotasi) {
            abort(404);
        }

        $namaUser = $anggota->user?->nama_user ?? 'Anggota';

        $anggota->delete();

        return redirect()
            ->route('master.shift-rotation.anggota', $jadwal)
            ->with('success', "{$namaUser} berhasil dihapus dari grup rotasi.");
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

        $shiftSekarang = [];
        foreach ($anggotaRotasi as $anggota) {
            try {
                $shiftSekarang[$anggota->id_anggota_rotasi] =
                    $rotation->calculateForMember($anggota);
            } catch (\Throwable $e) {
                $shiftSekarang[$anggota->id_anggota_rotasi] = null;
            }
        }

        return view('master.shift-rotation.jadwal-saya', compact(
            'user',
            'anggotaRotasi',
            'shiftSekarang'
        ));
    }


    /**
     * Halaman kalender jadwal rotasi (admin).
     * Tampilkan semua anggota di semua grup, 7 hari ke depan.
     */
    public function kalenderJadwal(
        Request $request,
        ShiftRotationService $rotation
    ) {
        // Semua jadwal aktif
        $jadwalAktif = JadwalRotasiShift::with('anggota.user')
            ->where('status_aktif', true)
            ->orderBy('nama_jadwal')
            ->get();

        // Filter by ?jadwal=ID
        $jadwalDipilih = $request->input('jadwal');
        $jadwalList = $jadwalDipilih
            ? $jadwalAktif->where('id_jadwal_rotasi', (int) $jadwalDipilih)
            : $jadwalAktif;

        // Bangun matriks kalender 7 hari
        $kalender = [];
        foreach ($jadwalList as $jadwal) {
            foreach ($jadwal->anggota as $anggota) {
                $hari = [];
                for ($i = 0; $i < 7; $i++) {
                    $tanggal = \Carbon\Carbon::today()->addDays($i);
                    try {
                        $shift = $rotation->calculateForMember($anggota, $tanggal);
                    } catch (\Throwable $e) {
                        $shift = null;
                    }
                    $hari[] = [
                        'tanggal' => $tanggal,
                        'shift' => $shift,
                    ];
                }
                $kalender[] = [
                    'jadwal' => $jadwal,
                    'anggota' => $anggota,
                    'hari' => $hari,
                ];
            }
        }

        // ============================================
        // PROSES PAGINASI MANUAL
        // ============================================
        $perPage = 10; // Jumlah baris per halaman
        $page = $request->input('page', 1);
        $offset = ($page * $perPage) - $perPage;

        // Potong array sesuai halaman
        $kalenderPage = array_slice($kalender, $offset, $perPage, true);

        // Buat LengthAwarePaginator
        $paginatedKalender = new LengthAwarePaginator(
            $kalenderPage,
            count($kalender), // Total semua data
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(), // Pertahankan filter ?jadwal=
            ]
        );

        return view('master.kalender-jadwal.index', [
            'jadwalAktif' => $jadwalAktif,
            'jadwalDipilih' => $jadwalDipilih,
            'kalender' => $paginatedKalender, // <-- Kirim data yang sudah dipaginasi
        ]);
    }

}