<?php

namespace App\Http\Controllers;

use App\Events\LaporanUpdated;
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
    /*
    |--------------------------------------------------------------------------
    | Line Operator
    |--------------------------------------------------------------------------
    */

    private function operatorLineIds(): array
    {
        return auth()
            ->user()
            ->accessibleLineIds('operatorLines');
    }


    /*
    |--------------------------------------------------------------------------
    | Query Mesin yang Dapat Diakses Operator
    |--------------------------------------------------------------------------
    */

    private function machinesQuery()
    {
        return Mesin::with('line')
            ->whereIn(
                'id_line_produksi',
                $this->operatorLineIds()
            );
    }


    /*
    |--------------------------------------------------------------------------
    | Query Line Produksi yang Dapat Diakses Operator
    |--------------------------------------------------------------------------
    */

    private function linesQuery()
    {
        return LineProduksi::with('gedung')
            ->whereIn(
                'id_line_produksi',
                $this->operatorLineIds()
            );
    }


    /*
    |--------------------------------------------------------------------------
    | Index
    |--------------------------------------------------------------------------
    */

    public function index()
    {
        $user = auth()->user();
        $role = $user->role?->hak_akses;

        // Teknisi: laporan yang pernah dikerjakan.
        if ($role === 'teknisi') {
            $laporan = LaporanKerusakan::with([
                    'mesin',
                    'line',
                    'user',
                ])
                ->whereHas('riwayatPerbaikan', function ($query) use ($user) {
                    $query->where('id_user', $user->id_user);
                })
                ->latest('updated_at')
                ->paginate(12);

            return view('laporan.index', compact('laporan'));
        }

        // Leader Area / CEO: laporan untuk kebutuhan pemantauan.
        if (in_array($role, ['leader_area', 'ceo'], true)) {
            $laporan = LaporanKerusakan::with([
                    'mesin',
                    'line',
                    'user',
                ])
                ->latest('tanggal_lapor')
                ->paginate(12);

            return view('laporan.index', compact('laporan'));
        }

        // Pengguna lain: laporan yang dibuat sendiri.
        $laporan = LaporanKerusakan::with([
                'mesin',
                'line',
            ])
            ->where('id_user', $user->id_user)
            ->latest('tanggal_lapor')
            ->paginate(12);

        return view('laporan.index', compact('laporan'));
    }


    /*
    |--------------------------------------------------------------------------
    | Create
    |--------------------------------------------------------------------------
    */

    public function create(Request $request)
    {
        $mesinTerpilih = null;
        $requestedMachineId = $request->query('mesin');

        if ($requestedMachineId !== null && $requestedMachineId !== '') {
            $validMachineId = filter_var(
                $requestedMachineId,
                FILTER_VALIDATE_INT
            );

            if ($validMachineId === false || $validMachineId < 1) {
                abort(404, 'Mesin tidak ditemukan.');
            }

            // Pencarian dibatasi pada line yang dapat diakses operator.
            $mesinTerpilih = $this->machinesQuery()
                ->where('id_mesin', $validMachineId)
                ->first();

            // Tidak membocorkan keberadaan mesin di luar area operator.
            if (!$mesinTerpilih) {
                abort(404, 'Mesin tidak ditemukan atau tidak dapat diakses.');
            }
        }

        $mesin = $this->machinesQuery()
            ->orderBy('nama_mesin')
            ->get();

        $lines = $this->linesQuery()
            ->orderBy('nama_line_produksi')
            ->get();

        return view('laporan.create', compact(
            'mesin',
            'lines',
            'mesinTerpilih'
        ));
    }


    /*
    |--------------------------------------------------------------------------
    | Store
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $data = $request->validate(
            [
                'id_mesin' => [
                    'required',
                    'integer',
                    'exists:mesin,id_mesin',
                ],

                'id_line_produksi' => [
                    'required',
                    'integer',
                    'exists:line_produksi,id_line_produksi',
                ],

                'deskripsi_kerusakan' => [
                    'required',
                    'string',
                    'max:2000',
                ],

                'tingkat_urgensi' => [
                    'required',
                    Rule::in(array_keys(config('laporin.urgencies', []))),
                ],

                'lampiran' => [
                    'nullable',
                    'array',
                    'max:10',
                ],

                'lampiran.*' => [
                    'file',
                    'max:5120',
                    'mimes:jpg,jpeg,png,pdf,webp',
                ],
            ]
        );

        $machine = Mesin::with('line')
            ->findOrFail($data['id_mesin']);

        abort_unless(
            (int) $machine->id_line_produksi ===
                (int) $data['id_line_produksi'],
            422,
            'Line produksi tidak sesuai dengan mesin.'
        );

        $accessibleLineIds = array_map(
            'intval',
            $this->operatorLineIds()
        );

        if (!in_array(
            (int) $data['id_line_produksi'],
            $accessibleLineIds,
            true
        )) {
            abort(
                403,
                'Anda tidak memiliki akses ke line produksi tersebut.'
            );
        }

        $hasActiveReport = LaporanKerusakan::where(
            'id_mesin',
            $data['id_mesin']
        )
            ->where('status_laporan', '!=', 'selesai')
            ->exists();

        if ($hasActiveReport) {
            return back()
                ->withInput()
                ->withErrors([
                    'id_mesin' =>
                        'Mesin ini masih memiliki laporan kerusakan yang belum selesai. '
                        . 'Selesaikan laporan sebelumnya terlebih dahulu '
                        . 'sebelum membuat laporan baru.',
                ]);
        }

        $uploadedFiles = $request->file('lampiran', []);

        $laporan = DB::transaction(function () use (
            $data,
            $uploadedFiles
        ) {
            do {
                $ticket = 'LPN-'
                    . now()->format('YmdHis')
                    . '-'
                    . random_int(100, 999);
            } while (
                LaporanKerusakan::where(
                    'nomor_tiket',
                    $ticket
                )->exists()
            );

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
                $path = $file->store(
                    'laporan/kerusakan',
                    'public'
                );

                LampiranLaporan::create([
                    'id_laporan_kerusakan' =>
                        $laporan->id_laporan_kerusakan,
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

        event(new LaporanUpdated(
            $laporan->fresh(),
            'created'
        ));

        /*
        |--------------------------------------------------------------------------
        | 🔔 NOTIFIKASI KE LEADER
        |--------------------------------------------------------------------------
        */

        $leaderUsers = User::whereHas('role', function ($q) {
                $q->where('hak_akses', 'like', '%laporan.verify%');
            })
            ->whereHas('leaderLines', function ($q) use ($data) {
                $q->where('id_line_produksi', $data['id_line_produksi']);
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
                "Laporan baru masuk: {$laporan->nomor_tiket} dari " . auth()->user()->nama_user . "."
            ));
        }

        return redirect()
            ->route('laporan.index')
            ->with(
                'success',
                'Laporan berhasil dikirim. Nomor tiket: '
                    . $laporan->nomor_tiket
            );
    }


    /*
    |--------------------------------------------------------------------------
    | Show
    |--------------------------------------------------------------------------
    */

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


    /*
    |--------------------------------------------------------------------------
    | Edit
    |--------------------------------------------------------------------------
    */

    public function edit(LaporanKerusakan $laporan)
    {
        abort_unless(
            (int) $laporan->id_user === (int) auth()->user()->id_user,
            403
        );

        abort_unless(
            $laporan->status_laporan === 'ditolak_leader',
            403
        );

        $mesin = $this->machinesQuery()
            ->orderBy('nama_mesin')
            ->get();

        $lines = $this->linesQuery()
            ->orderBy('nama_line_produksi')
            ->get();

        return view('laporan.edit', compact(
            'laporan',
            'mesin',
            'lines'
        ));
    }


    /*
    |--------------------------------------------------------------------------
    | Update
    |--------------------------------------------------------------------------
    */

    public function update(
        Request $request,
        LaporanKerusakan $laporan
    ) {
        abort_unless(
            (int) $laporan->id_user === (int) auth()->user()->id_user,
            403
        );

        abort_unless(
            $laporan->status_laporan === 'ditolak_leader',
            403
        );

        $data = $request->validate(
            [
                'id_mesin' => [
                    'required',
                    'integer',
                    'exists:mesin,id_mesin',
                ],

                'id_line_produksi' => [
                    'required',
                    'integer',
                    'exists:line_produksi,id_line_produksi',
                ],

                'deskripsi_kerusakan' => [
                    'required',
                    'string',
                    'max:2000',
                ],

                'tingkat_urgensi' => [
                    'required',
                    Rule::in(array_keys(config('laporin.urgencies', []))),
                ],

                'lampiran' => [
                    'nullable',
                    'array',
                    'max:10',
                ],

                'lampiran.*' => [
                    'file',
                    'max:5120',
                    'mimes:jpg,jpeg,png,pdf,webp',
                ],
            ]
        );

        $before = $laporan->toArray();

        $machine = Mesin::findOrFail($data['id_mesin']);

        abort_unless(
            (int) $machine->id_line_produksi ===
                (int) $data['id_line_produksi'],
            422,
            'Line produksi tidak sesuai dengan mesin.'
        );

        $accessibleLineIds = array_map(
            'intval',
            $this->operatorLineIds()
        );

        if (!in_array(
            (int) $data['id_line_produksi'],
            $accessibleLineIds,
            true
        )) {
            abort(
                403,
                'Anda tidak memiliki akses ke line produksi tersebut.'
            );
        }

        $uploadedFiles = $request->file('lampiran', []);

        unset($data['lampiran']);

        $data['status_laporan'] = 'menunggu_verifikasi_leader';
        $data['tanggal_lapor'] = now();

        DB::transaction(function () use (
            $laporan,
            $data,
            $uploadedFiles
        ) {
            $laporan->update($data);

            foreach ($uploadedFiles as $file) {
                $path = $file->store(
                    'laporan/kerusakan',
                    'public'
                );

                LampiranLaporan::create([
                    'id_laporan_kerusakan' =>
                        $laporan->id_laporan_kerusakan,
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

        event(new LaporanUpdated(
            $laporan->fresh(),
            'resubmitted'
        ));

        /*
        |--------------------------------------------------------------------------
        | 🔔 NOTIFIKASI KE LEADER (SETELAH REVISI)
        |--------------------------------------------------------------------------
        */

        $leaderUsers = User::whereHas('role', function ($q) {
                $q->where('hak_akses', 'like', '%laporan.verify%');
            })
            ->whereHas('leaderLines', function ($q) use ($data) {
                $q->where('id_line_produksi', $data['id_line_produksi']);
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
                "Laporan revisi masuk: {$laporan->nomor_tiket} dari " . auth()->user()->nama_user . "."
            ));
        }

        return redirect()
            ->route('laporan.index')
            ->with(
                'success',
                'Laporan diperbarui dan dikirim kembali ke Leader.'
            );
    }
}