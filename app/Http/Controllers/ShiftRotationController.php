<?php

namespace App\Http\Controllers;

use App\Models\AnggotaJadwalRotasi;
use App\Models\JadwalRotasiShift;
use App\Models\SesiShiftOperator;
use App\Models\Shift;
use App\Models\User;
use App\Services\ShiftRotationService;
use App\Support\AuditLogger;
use App\Support\GiliranGrup;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ShiftRotationController extends Controller
{
    public function __construct(private readonly ShiftRotationService $rotasi)
    {
    }

    /** Daftar grup rotasi dan operator yang belum punya jadwal. */
    public function index()
    {
        $shifts = $this->semuaShift();
        $grup = JadwalRotasiShift::with('anggotaAktif.user')
            ->orderByDesc('status_aktif')
            ->orderBy('nama_jadwal')
            ->get();

        return view('master.shift-rotation.index', [
            'grup' => $grup->map(fn ($jadwal) => new GiliranGrup($jadwal, $shifts, $this->rotasi)),
            'grupAktif' => $grup->where('status_aktif', true)->values(),
            'tanpaJadwal' => User::query()
                ->with('role')
                ->where('status_aktif', true)
                ->whereNotIn('id_user', $this->keanggotaanAktif()->select('id_user'))
                ->orderBy('nama_user')
                ->get()
                ->filter->hasPermission('operator.checkin')
                ->values(),
        ]);
    }

    public function create()
    {
        return $this->form(new JadwalRotasiShift([
            'interval_hari' => 6,
            'jumlah_hari_libur' => 2,
            'urutan_shift' => [],
            'tanggal_mulai' => today(),
            'status_aktif' => true,
        ]));
    }

    public function store(Request $request)
    {
        $jadwal = JadwalRotasiShift::create($this->validateJadwal($request) + [
            'status_aktif' => true,
            'id_user_pembuat' => $request->user()->id_user,
        ]);

        AuditLogger::write('Membuat jadwal rotasi shift', 'jadwal_rotasi_shift', $jadwal->id_jadwal_rotasi, null, $jadwal->toArray());

        return redirect()
            ->route('master.shift-rotation.anggota', $jadwal)
            ->with('success', "{$jadwal->nama_jadwal} dibuat. Sekarang tambahkan anggotanya.");
    }

    public function edit(JadwalRotasiShift $jadwal)
    {
        return $this->form($jadwal);
    }

    public function update(Request $request, JadwalRotasiShift $jadwal)
    {
        $data = $this->validateJadwal($request, $jadwal);

        if ($data['status_aktif'] && !$jadwal->status_aktif) {
            $this->tolakAnggotaGrupLain($jadwal, $jadwal->anggotaAktif()->pluck('id_user')->all(), 'status_aktif');
        }

        $sebelum = $jadwal->toArray();
        $jadwal->update($data);

        AuditLogger::write('Mengubah jadwal rotasi shift', 'jadwal_rotasi_shift', $jadwal->id_jadwal_rotasi, $sebelum, $jadwal->fresh()->toArray());

        return redirect()
            ->route('master.shift-rotation.anggota', $jadwal)
            ->with('success', "Jadwal {$jadwal->nama_jadwal} disimpan.");
    }

    /** Menghapus grup beserta anggotanya. */
    public function destroy(JadwalRotasiShift $jadwal)
    {
        $sesiAktif = SesiShiftOperator::query()
            ->where('id_jadwal_rotasi', $jadwal->id_jadwal_rotasi)
            ->where('status', SesiShiftOperator::STATUS_AKTIF)
            ->exists();

        if ($sesiAktif) {
            return back()->with('error', 'Grup ini belum bisa dihapus karena masih ada operator yang sedang check in. Coba lagi setelah shiftnya selesai.');
        }

        $jadwal->load('anggota');

        $sebelum = $jadwal->toArray();
        $idJadwal = $jadwal->id_jadwal_rotasi;

        $jadwal->delete();

        AuditLogger::write('Menghapus jadwal rotasi shift', 'jadwal_rotasi_shift', $idJadwal, $sebelum, null);

        return redirect()
            ->route('master.shift-rotation.index')
            ->with('success', "{$jadwal->nama_jadwal} dihapus.");
    }

    /** Halaman satu grup: jadwal dan anggotanya. */
    public function anggota(JadwalRotasiShift $jadwal)
    {
        $jadwal->load('anggotaAktif.user.role');
        $jadwal->anggotaAktif->each->setRelation('jadwalRotasi', $jadwal);

        $anggota = $jadwal->anggotaAktif->sortBy(fn ($anggota) => mb_strtolower($anggota->user->nama_user))->values();

        $giliranHariIni = $this->rotasi->untukGrup($jadwal, today());

        return view('master.shift-rotation.anggota', [
            'jadwal' => $jadwal,
            'giliran' => new GiliranGrup($jadwal, $this->semuaShift(), $this->rotasi),
            'anggota' => $anggota,
            'hariIni' => $anggota->mapWithKeys(fn ($a) => [$a->id_anggota_rotasi => $this->rotasi->sudahIkut($a, today()) ? $giliranHariIni : null]),
            'users' => User::query()
                ->with('role')
                ->where('status_aktif', true)
                ->whereNotIn('id_user', $anggota->pluck('id_user'))
                ->orderBy('nama_user')
                ->get(),
            'grupLain' => $this->keanggotaanAktif()
                ->with('jadwalRotasi')
                ->where('id_jadwal_rotasi', '!=', $jadwal->id_jadwal_rotasi)
                ->get()
                ->mapWithKeys(fn ($a) => [$a->id_user => $a->jadwalRotasi->nama_jadwal]),
        ]);
    }

    public function simpanAnggota(Request $request, JadwalRotasiShift $jadwal)
    {
        $data = $request->validate([
            'id_user' => ['required', 'array', 'min:1'],
            'id_user.*' => ['required', 'integer', 'distinct', Rule::exists('users', 'id_user')->where('status_aktif', true)->whereNull('deleted_at')],
            'tanggal_mulai_rotasi' => ['required', 'date_format:Y-m-d'],
        ], [
            'id_user.required' => 'Pilih orangnya dulu.',
            'id_user.*.*' => 'Ada user yang sudah nonaktif. Muat ulang halaman, lalu pilih lagi.',
            'tanggal_mulai_rotasi.*' => 'Isi tanggal mulai ikut jadwal.',
        ]);

        $idUsers = array_map('intval', $data['id_user']);

        DB::transaction(function () use ($jadwal, $idUsers, $data) {
            User::whereIn('id_user', $idUsers)->lockForUpdate()->get(['id_user']);

            if ($jadwal->status_aktif) {
                $this->tolakAnggotaGrupLain($jadwal, $idUsers, 'id_user');
            }

            foreach ($idUsers as $idUser) {
                $jadwal->anggota()->updateOrCreate(['id_user' => $idUser], [
                    'tanggal_mulai_rotasi' => $data['tanggal_mulai_rotasi'],
                    'status_aktif' => true,
                ]);
            }
        });

        AuditLogger::write('Menambah anggota rotasi shift', 'jadwal_rotasi_shift', $jadwal->id_jadwal_rotasi, null, [
            'nama_jadwal' => $jadwal->nama_jadwal,
            'id_user' => $idUsers,
            'tanggal_mulai_rotasi' => $data['tanggal_mulai_rotasi'],
        ]);

        $mulai = CarbonImmutable::parse($data['tanggal_mulai_rotasi'])->locale('id')->isoFormat('D MMM YYYY');

        return redirect()
            ->route('master.shift-rotation.anggota', $jadwal)
            ->with('success', count($idUsers) . " orang ditambahkan ke {$jadwal->nama_jadwal}, mulai {$mulai}.");
    }

    public function hapusAnggota(JadwalRotasiShift $jadwal, AnggotaJadwalRotasi $anggota)
    {
        abort_if($anggota->id_jadwal_rotasi !== $jadwal->id_jadwal_rotasi, 404);

        $namaUser = $anggota->user()->withTrashed()->value('nama_user') ?? 'Anggota';
        $sebelum = $anggota->toArray();

        $anggota->delete();

        AuditLogger::write('Mengeluarkan anggota rotasi shift', 'anggota_jadwal_rotasi', $anggota->id_anggota_rotasi, $sebelum, null);

        return redirect()
            ->route('master.shift-rotation.anggota', $jadwal)
            ->with('success', "{$namaUser} dikeluarkan dari {$jadwal->nama_jadwal}.");
    }

    /** Jadwal user yang sedang login: hari ini sampai enam hari berikutnya. */
    public function jadwalSaya(Request $request)
    {
        $user = $request->user();

        $anggotaRotasi = AnggotaJadwalRotasi::with('jadwalRotasi')
            ->where('id_user', $user->id_user)
            ->where('status_aktif', true)
            ->get();

        // Shift null berarti libur atau belum ada jadwal.
        $minggu = [];

        foreach ($anggotaRotasi as $anggota) {
            for ($i = 0; $i < 7; $i++) {
                $tanggal = today()->addDays($i);
                $shift = $this->rotasi->calculateForMember($anggota, $tanggal);
                $minggu[$anggota->id_anggota_rotasi][] = compact('tanggal', 'shift');
            }
        }

        return view('master.shift-rotation.jadwal-saya', compact('user', 'anggotaRotasi', 'minggu'));
    }

    /** Tujuh hari jadwal semua grup, dan siapa saja yang masuk pada satu hari. */
    public function kalenderJadwal(Request $request)
    {
        $awal = $this->tanggal($request->query('mulai')) ?? CarbonImmutable::today();
        $hari = collect(range(0, 6))->map(fn ($i) => $awal->addDays($i));
        $diminta = $this->tanggal($request->query('tanggal'));
        $dipilih = $hari->first(fn ($tanggal) => $diminta && $tanggal->isSameDay($diminta)) ?? $awal;
        $cari = trim((string) $request->query('search'));

        $grup = JadwalRotasiShift::with('anggotaAktif.user.role')
            ->where('status_aktif', true)
            ->orderBy('nama_jadwal')
            ->get();
        $grup->each(fn ($jadwal) => $jadwal->anggotaAktif->each->setRelation('jadwalRotasi', $jadwal));

        $anggota = $grup->flatMap->anggotaAktif->sortBy(fn ($a) => mb_strtolower($a->user->nama_user))->values();

        $baris = $cari === ''
            ? $grup->map(fn ($jadwal) => [
                'nama' => $jadwal->nama_jadwal,
                'ket' => $jadwal->anggotaAktif->count() . ' orang',
                'url' => route('master.shift-rotation.anggota', $jadwal),
                'hari' => $hari->map(fn ($tanggal) => $this->rotasi->untukGrup($jadwal, $tanggal)),
            ])
            : $anggota
                ->filter(fn ($a) => mb_stripos("{$a->user->nama_user} {$a->user->nik}", $cari) !== false)
                ->map(fn ($a) => [
                    'nama' => $a->user->nama_user,
                    'ket' => $a->jadwalRotasi->nama_jadwal,
                    'url' => null,
                    'hari' => $hari->map(fn ($tanggal) => $this->rotasi->untukAnggota($a, $tanggal)),
                ]);

        // Giliran dihitung sekali per grup, lalu dipakai semua anggotanya.
        $giliranGrup = $grup->mapWithKeys(fn ($jadwal) => [$jadwal->id_jadwal_rotasi => $this->rotasi->untukGrup($jadwal, $dipilih)]);

        // Kunci: id_shift atau 'libur'. Yang belum punya jadwal hari itu tidak ikut.
        $masuk = $anggota
            ->groupBy(function ($a) use ($giliranGrup, $dipilih) {
                $giliran = $this->rotasi->sudahIkut($a, $dipilih) ? $giliranGrup[$a->id_jadwal_rotasi] : null;

                return $giliran instanceof Shift ? $giliran->id_shift : ($giliran ?? '');
            });

        return view('master.kalender-jadwal.index', [
            'hari' => $hari,
            'dipilih' => $dipilih,
            'cari' => $cari,
            'baris' => $baris->values(),
            'masuk' => $masuk,
            'shifts' => $this->semuaShift()
                ->filter(fn ($shift) => $shift->status_aktif && $grup->contains(fn ($jadwal) => $jadwal->memakai($shift)))
                ->sortBy('jam_mulai')
                ->values(),
        ]);
    }

    private function form(JadwalRotasiShift $jadwal)
    {
        return view('master.shift-rotation.form', [
            'jadwal' => $jadwal,
            'shifts' => $this->semuaShift()->sortBy('jam_mulai')->values(),
            'jumlahAnggota' => $jadwal->exists
                ? $jadwal->anggotaAktif()->whereDate('tanggal_mulai_rotasi', '<=', today())->count()
                : 0,
        ]);
    }

    private function validateJadwal(Request $request, ?JadwalRotasiShift $jadwal = null): array
    {
        $data = $request->validate([
            'nama_jadwal' => ['required', 'string', 'max:100'],
            'interval_hari' => ['required', 'integer', 'between:1,60'],
            'jumlah_hari_libur' => ['required', 'integer', 'between:0,60'],
            'urutan_shift' => ['required', 'array', 'min:1'],
            'urutan_shift.*' => ['required', 'integer', 'distinct', Rule::exists('shifts', 'id_shift')->where('status_aktif', true)],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'status_aktif' => $jadwal ? ['required', 'boolean'] : ['exclude'],
        ], [
            'nama_jadwal.required' => 'Nama grup wajib diisi.',
            'nama_jadwal.max' => 'Nama grup paling banyak 100 karakter.',
            'interval_hari.*' => 'Isi 1 sampai 60 hari.',
            'jumlah_hari_libur.*' => 'Isi 0 sampai 60 hari.',
            'urutan_shift.required' => 'Pilih minimal satu shift.',
            'urutan_shift.*.*' => 'Ada shift yang nonaktif atau sudah dihapus. Lepas dulu dari urutan.',
            'tanggal_mulai.*' => 'Isi tanggalnya.',
            'status_aktif.*' => 'Pilih status grup.',
        ]);

        $data['urutan_shift'] = array_map('intval', array_values($data['urutan_shift']));

        return $data;
    }

    /** Satu orang hanya boleh ada di satu grup aktif. */
    private function tolakAnggotaGrupLain(JadwalRotasiShift $jadwal, array $idUsers, string $isian): void
    {
        $bentrok = $this->keanggotaanAktif()
            ->with(['user', 'jadwalRotasi'])
            ->whereIn('id_user', $idUsers)
            ->where('id_jadwal_rotasi', '!=', $jadwal->id_jadwal_rotasi)
            ->get()
            ->map(fn ($a) => "{$a->user?->nama_user} sudah di {$a->jadwalRotasi->nama_jadwal}");

        if ($bentrok->isNotEmpty()) {
            throw ValidationException::withMessages([
                $isian => $bentrok->implode(', ') . '. Keluarkan dulu dari grup itu.',
            ]);
        }
    }

    private function keanggotaanAktif()
    {
        return AnggotaJadwalRotasi::query()
            ->where('status_aktif', true)
            ->whereHas('jadwalRotasi', fn ($query) => $query->where('status_aktif', true));
    }

    private function semuaShift(): Collection
    {
        return Shift::all()->keyBy('id_shift');
    }

    private function tanggal(mixed $nilai): ?CarbonImmutable
    {
        return is_string($nilai) && CarbonImmutable::canBeCreatedFromFormat($nilai, 'Y-m-d')
            ? CarbonImmutable::createFromFormat('!Y-m-d', $nilai)
            : null;
    }
}
