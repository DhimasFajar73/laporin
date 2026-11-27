<?php

namespace App\Http\Controllers;

use App\Events\LaporanUpdated;
use App\Http\Requests\Laporan\StoreLaporanRequest;
use App\Models\LampiranLaporan;
use App\Models\LaporanKerusakan;
use App\Models\LineProduksi;
use App\Models\Mesin;
use App\Models\User;
use App\Notifications\LaporanStatusNotification;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LaporanKerusakanController extends Controller
{
    private function operatorLineIds(): array
    {
        return auth()->user()->accessibleLineIds('operatorLines');
    }

    private function machinesQuery()
    {
        return Mesin::with('line')->whereIn('id_line_produksi', $this->operatorLineIds());
    }

    private function linesQuery()
    {
        return LineProduksi::with('gedung')->whereIn('id_line_produksi', $this->operatorLineIds());
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $role = $user->role?->hak_akses;

        $query = LaporanKerusakan::with(['mesin', 'line', 'user']);

        if ($role === 'teknisi') {
            $query->whereHas('riwayatPerbaikan', function ($q) use ($user) {
                $q->where('id_user', $user->id_user);
            })->latest('updated_at');
        } elseif (in_array($role, ['leader_area', 'ceo'], true)) {
            $query->latest('tanggal_lapor');
        } else {
            $query->where('id_user', $user->id_user)->latest('tanggal_lapor');
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nomor_tiket', 'like', "%{$search}%")
                  ->orWhere('deskripsi_kerusakan', 'like', "%{$search}%")
                  ->orWhereHas('mesin', function ($m) use ($search) {
                      $m->where('nama_mesin', 'like', "%{$search}%");
                  })
                  ->orWhereHas('line', function ($l) use ($search) {
                      $l->where('nama_line_produksi', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('status')) {
            $query->where('status_laporan', $request->status);
        }

        if ($request->filled('urgency')) {
            $query->where('tingkat_urgensi', $request->urgency);
        }

        $laporan = $query->paginate(12)->withQueryString();

        return view('laporan.index', compact('laporan'));
    }

    public function create(Request $request)
    {
        $mesinTerpilih = null;
        $requestedMachineId = $request->query('mesin');

        if ($requestedMachineId !== null && $requestedMachineId !== '') {
            $validMachineId = filter_var($requestedMachineId, FILTER_VALIDATE_INT);

            if ($validMachineId === false || $validMachineId < 1) {
                abort(404, 'Mesin tidak ditemukan.');
            }

            $mesinTerpilih = $this->machinesQuery()->where('id_mesin', $validMachineId)->first();

            if (!$mesinTerpilih) {
                abort(404, 'Mesin tidak ditemukan atau tidak dapat diakses.');
            }
        }

        $mesin = $this->machinesQuery()->orderBy('nama_mesin')->get();
        $lines = $this->linesQuery()->orderBy('nama_line_produksi')->get();

        return view('laporan.create', compact('mesin', 'lines', 'mesinTerpilih'));
    }

    public function store(StoreLaporanRequest $request)
    {
        $data = $request->validated();

        // Ambil mesin + line
        $machine = Mesin::with('line')->findOrFail($data['id_mesin']);

        // Derive id_line_produksi dari mesin
        $data['id_line_produksi'] = $machine->id_line_produksi;

        // Validasi akses ke line
        $accessibleLineIds = array_map('intval', $this->operatorLineIds());

        if (!in_array((int) $data['id_line_produksi'], $accessibleLineIds, true)) {
            abort(403, 'Anda tidak memiliki akses ke line produksi tersebut.');
        }

        // Cek laporan aktif
        $hasActiveReport = LaporanKerusakan::where('id_mesin', $data['id_mesin'])
            ->where('status_laporan', '!=', 'selesai')
            ->exists();

        if ($hasActiveReport) {
            return back()->withInput()->withErrors([
                'id_mesin' => 'Mesin ini masih memiliki laporan kerusakan yang belum selesai. Selesaikan laporan sebelumnya terlebih dahulu sebelum membuat laporan baru.',
            ]);
        }

        $uploadedFiles = $request->file('lampiran', []);

        $laporan = DB::transaction(function () use ($data, $uploadedFiles) {
            do {
                $ticket = 'LPN-' . now()->format('YmdHis') . '-' . random_int(100, 999);
            } while (LaporanKerusakan::where('nomor_tiket', $ticket)->exists());

            $laporan = LaporanKerusakan::create([
                'nomor_tiket' => $ticket,
                'id_user' => auth()->id(),
                'id_mesin' => $data['id_mesin'],
                'id_line_produksi' => $data['id_line_produksi'],
                'deskripsi_kerusakan' => $data['deskripsi_kerusakan'],
                'tingkat_urgensi' => $data['tingkat_urgensi'],
                'status_laporan' => 'menunggu_verifikasi_leader',
                'tanggal_lapor' => now(),
            ]);

            foreach ($uploadedFiles as $file) {
                $path = $file->store('laporan/kerusakan', 'public');

                LampiranLaporan::create([
                    'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
                    'jenis' => 'kerusakan',
                    'file_path' => $path,
                    'file_type' => $file->getClientMimeType(),
                    'diunggah_oleh' => auth()->id(),
                ]);
            }

            return $laporan;
        });

        AuditLogger::write(
            'Membuat laporan kerusakan',
            'laporan_kerusakan',
            $laporan->id_laporan_kerusakan,
            null,
            $laporan->toArray()
        );

        event(new LaporanUpdated($laporan->fresh(), 'created'));

        $this->notifyLeaders($laporan, $data['id_line_produksi'], 'Laporan baru masuk');

        return redirect()->route('laporan.index')->with(
            'success',
            'Laporan berhasil dikirim. Nomor tiket: ' . $laporan->nomor_tiket
        );
    }

    public function show(LaporanKerusakan $laporan)
    {
        $user = auth()->user();

        abort_unless(
            (int) $laporan->id_user === (int) $user->id_user
            || $user->hasPermission('laporan.verify')
            || $user->hasPermission('laporan.queue')
            || $user->hasPermission('dashboard.analytics'),
            403
        );

        $laporan->load([
            'user',
            'mesin.line.gedung',
            'line',
            'verifikasi.leader',
            'riwayatPerbaikan.teknisi',
            'lampiran.uploader',
        ]);

        return view('laporan.show', compact('laporan'));
    }

    public function edit(LaporanKerusakan $laporan)
    {
        abort_unless((int) $laporan->id_user === (int) auth()->user()->id_user, 403);
        abort_unless($laporan->status_laporan === 'ditolak_leader', 403);

        $mesin = $this->machinesQuery()->orderBy('nama_mesin')->get();
        $lines = $this->linesQuery()->orderBy('nama_line_produksi')->get();

        return view('laporan.edit', compact('laporan', 'mesin', 'lines'));
    }

    public function update(Request $request, LaporanKerusakan $laporan)
    {
        abort_unless((int) $laporan->id_user === (int) auth()->user()->id_user, 403);
        abort_unless($laporan->status_laporan === 'ditolak_leader', 403);

        $data = $request->validate([
            'id_mesin' => ['required', 'integer', 'exists:mesin,id_mesin'],
            'deskripsi_kerusakan' => ['required', 'string', 'max:2000'],
            'tingkat_urgensi' => ['required', Rule::in(array_keys(config('laporin.urgencies', [])))],
            'lampiran' => ['nullable', 'array', 'max:10'],
            'lampiran.*' => ['file', 'max:5120', 'mimes:jpg,jpeg,png,pdf,webp'],
        ]);

        $before = $laporan->toArray();
        $machine = Mesin::findOrFail($data['id_mesin']);

        // Derive id_line_produksi dari mesin
        $data['id_line_produksi'] = $machine->id_line_produksi;

        $accessibleLineIds = array_map('intval', $this->operatorLineIds());

        if (!in_array((int) $data['id_line_produksi'], $accessibleLineIds, true)) {
            abort(403, 'Anda tidak memiliki akses ke line produksi tersebut.');
        }

        $uploadedFiles = $request->file('lampiran', []);
        unset($data['lampiran']);

        $data['status_laporan'] = 'menunggu_verifikasi_leader';
        $data['tanggal_lapor'] = now();

        DB::transaction(function () use ($laporan, $data, $uploadedFiles) {
            $laporan->update($data);

            foreach ($uploadedFiles as $file) {
                $path = $file->store('laporan/kerusakan', 'public');

                LampiranLaporan::create([
                    'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
                    'jenis' => 'kerusakan',
                    'file_path' => $path,
                    'file_type' => $file->getClientMimeType(),
                    'diunggah_oleh' => auth()->id(),
                ]);
            }
        });

        AuditLogger::write(
            'Mengirim ulang laporan kerusakan',
            'laporan_kerusakan',
            $laporan->id_laporan_kerusakan,
            $before,
            $laporan->fresh()->toArray()
        );

        event(new LaporanUpdated($laporan->fresh(), 'resubmitted'));

        $this->notifyLeaders($laporan, $data['id_line_produksi'], 'Laporan revisi masuk');

        return redirect()->route('laporan.index')->with(
            'success',
            'Laporan diperbarui dan dikirim kembali ke Leader.'
        );
    }

    private function notifyLeaders(LaporanKerusakan $laporan, int $idLine, string $prefix): void
    {
        $leaderUsers = User::whereHas('role', function ($q) {
                $q->where('hak_akses', 'like', '%laporan.verify%');
            })
            ->whereHas('leaderLines', function ($q) use ($idLine) {
                $q->where('id_line_produksi', $idLine);
            })
            ->get();

        if ($leaderUsers->isEmpty()) {
            $leaderUsers = User::whereHas('role', function ($q) {
                $q->where('hak_akses', 'like', '%laporan.verify%');
            })->get();
        }

        foreach ($leaderUsers as $leader) {
            $leader->notify(new LaporanStatusNotification(
                $laporan,
                "{$prefix}: {$laporan->nomor_tiket} dari " . auth()->user()->nama_user . "."
            ));
        }
    }
}