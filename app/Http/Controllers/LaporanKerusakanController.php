<?php

namespace App\Http\Controllers;

use App\Events\LaporanUpdated;
use App\Http\Requests\Laporan\StoreLaporanRequest;
use App\Models\Gedung;
use App\Models\LampiranLaporan;
use App\Models\LaporanKerusakan;
use App\Models\LineProduksi;
use App\Models\Mesin;
use App\Models\User;
use App\Services\Notifications\LaporanNotifier;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class LaporanKerusakanController extends Controller
{
    private const MAX_LAMPIRAN = 10;

    public function __construct(
        protected LaporanNotifier $notifier
    ) {}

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

    private function gedungsQuery()
    {
        return Gedung::query()
            ->whereHas('lines', function ($q) {
                $q->whereIn('id_line_produksi', $this->operatorLineIds());
            })
            ->orderBy('nama_gedung');
    }

    /**
     * ID mesin yang memiliki laporan aktif (belum selesai).
     * Saat edit, laporan yang sedang diedit dikecualikan.
     */
    private function activeMachineIds(?int $exceptLaporanId = null): array
    {
        $query = LaporanKerusakan::query()
            ->where('status_laporan', '!=', 'selesai');

        if ($exceptLaporanId !== null) {
            $query->where('id_laporan_kerusakan', '!=', $exceptLaporanId);
        }

        return $query->pluck('id_mesin')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    private function hasActivePlacementOnLine(
        \App\Models\User $user,
        string $relation,
        int $lineId
    ): bool {
        $tanggalHariIni = now()->toDateString();

        return $user->{$relation}()
            ->where('id_line_produksi', $lineId)
            ->where(function ($query) use ($tanggalHariIni) {
                $query->whereNull('tanggal_bergabung')
                    ->orWhereDate('tanggal_bergabung', '<=', $tanggalHariIni);
            })
            ->where(function ($query) use ($tanggalHariIni) {
                $query->whereNull('tanggal_berakhir')
                    ->orWhereDate('tanggal_berakhir', '>=', $tanggalHariIni);
            })
            ->exists();
    }

    private function authorizeReportView(LaporanKerusakan $laporan): void
    {
        $user = auth()->user();

        // Pelapor selalu dapat melihat laporannya sendiri.
        if ((int) $laporan->id_user === (int) $user->id_user) {
            return;
        }

        // CEO/Supervisor dengan akses analitik global.
        if ($user->hasPermission('dashboard.analytics')) {
            return;
        }

        // Leader dengan hak verifikasi awal dapat meninjau laporan pada
        // antrean verifikasi awal dari line mana pun, serta laporan yang
        // pernah diverifikasinya berdasarkan riwayat id_leader.
        if ($user->hasPermission('laporan.verify')) {
            if ($laporan->status_laporan === 'menunggu_verifikasi_leader') {
                return;
            }

            if (
                $laporan->verifikasi()
                    ->where('id_leader', $user->id_user)
                    ->exists()
            ) {
                return;
            }

            // Di luar antrean verifikasi, penempatan aktif tetap menjadi
            // syarat akses seperti sebelumnya.
            abort_unless(
                $this->hasActivePlacementOnLine(
                    $user,
                    'leaderLines',
                    (int) $laporan->id_line_produksi
                ),
                403
            );

            return;
        }

        // Pemegang hak verifikasi akhir yang tercatat sebagai pemilik
        // verifikasi akhir tetap dapat membuka detail laporan.
        if (
            $user->hasPermission('laporan.final_verify')
            && $laporan->isFinalVerificationOwner((int) $user->id_user)
        ) {
            return;
        }

        // Teknisi: tiket antrean global `disetujui_leader`, atau tiket yang
        // sedang menjadi tanggung jawabnya pada tahap yang relevan.
        if ($user->hasPermission('laporan.queue') || $user->hasPermission('laporan.repair')) {
            $globalQueueDetail = $laporan->status_laporan === 'disetujui_leader';

            $stageTanggungJawab = in_array($laporan->status_laporan, [
                'diambil_teknisi',
                'dalam_pengecekan',
                'menunggu_sparepart',
                'sedang_diperbaiki',
                'menunggu_verifikasi_selesai',
                'perbaikan_ulang',
                'selesai',
            ], true);

            $allowed = $globalQueueDetail
                || (
                    $stageTanggungJawab
                    && $laporan->isResponsibleTechnician((int) $user->id_user)
                );

            abort_unless($allowed, 403);

            return;
        }

        abort(403);
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $role = $user->role?->hak_akses;

        $query = LaporanKerusakan::with(['mesin', 'line', 'user']);

        if ($role === 'teknisi') {
            $query->responsibleTechnician((int) $user->id_user)
                ->latest('updated_at');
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
                  ->orWhere('produk', 'like', "%{$search}%")
                  ->orWhereHas('mesin', function ($m) use ($search) {
                      $m->where('nama_mesin', 'like', "%{$search}%")
                        ->orWhere('kode_mesin', 'like', "%{$search}%");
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
        $gedungs = $this->gedungsQuery()->get();
        $activeMachineIds = $this->activeMachineIds();

        return view('laporan.create', compact('mesin', 'lines', 'gedungs', 'mesinTerpilih', 'activeMachineIds'));
    }

    public function store(StoreLaporanRequest $request)
    {
        $data = $request->validated();

        $machine = Mesin::with('line')->findOrFail($data['id_mesin']);
        $data['id_line_produksi'] = $machine->id_line_produksi;

        $accessibleLineIds = array_map('intval', $this->operatorLineIds());

        if (!in_array((int) $data['id_line_produksi'], $accessibleLineIds, true)) {
            abort(403, 'Anda tidak memiliki akses ke line produksi tersebut.');
        }

        $uploadedFiles = $request->file('lampiran', []);
        $storedPaths = [];

        try {
            $laporan = DB::transaction(function () use ($data, $uploadedFiles, &$storedPaths) {
                // Kunci baris mesin agar dua laporan untuk mesin yang sama
                // tidak dapat dibuat bersamaan.
                $lockedMachine = Mesin::query()
                    ->whereKey($data['id_mesin'])
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_unless(
                    in_array((int) $lockedMachine->id_line_produksi, array_map('intval', $this->operatorLineIds()), true),
                    403,
                    'Anda tidak memiliki akses ke line produksi tersebut.'
                );

                $hasActiveReport = LaporanKerusakan::where('id_mesin', $lockedMachine->id_mesin)
                    ->where('status_laporan', '!=', 'selesai')
                    ->exists();

                if ($hasActiveReport) {
                    throw ValidationException::withMessages([
                        'id_mesin' => 'Mesin ini masih memiliki laporan kerusakan yang belum selesai. Selesaikan laporan sebelumnya terlebih dahulu sebelum membuat laporan baru.',
                    ]);
                }

                do {
                    $ticket = 'LPN-' . now()->format('YmdHis') . '-' . random_int(100, 999);
                } while (LaporanKerusakan::where('nomor_tiket', $ticket)->exists());

                $laporan = LaporanKerusakan::create([
                    'nomor_tiket' => $ticket,
                    'id_user' => auth()->id(),
                    'id_mesin' => $lockedMachine->id_mesin,
                    'id_line_produksi' => $lockedMachine->id_line_produksi,
                    'produk' => $data['produk'] ?? null,
                    'deskripsi_kerusakan' => $data['deskripsi_kerusakan'],
                    'tingkat_urgensi' => $data['tingkat_urgensi'],
                    'status_laporan' => 'menunggu_verifikasi_leader',
                    'tanggal_lapor' => now(),
                ]);

                foreach ($uploadedFiles as $file) {
                    $path = $file->store('laporan/kerusakan', 'public');
                    $storedPaths[] = $path;

                    LampiranLaporan::create([
                        'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
                        'jenis' => 'kerusakan',
                        'file_path' => $path,
                        'file_type' => $file->getMimeType() ?: $file->getClientMimeType(),
                        'diunggah_oleh' => auth()->id(),
                    ]);
                }

                return $laporan;
            });
        } catch (Throwable $e) {
            foreach ($storedPaths as $path) {
                Storage::disk('public')->delete($path);
            }

            throw $e;
        }

        AuditLogger::write(
            'Membuat laporan kerusakan',
            'laporan_kerusakan',
            $laporan->id_laporan_kerusakan,
            null,
            $laporan->toArray()
        );

        event(new LaporanUpdated($laporan->fresh(), 'created'));

        $this->notifyLeaders(
            $laporan,
            $data['id_line_produksi'],
            'Laporan baru masuk',
            'created:' . $laporan->id_laporan_kerusakan
        );

        return redirect()->route('laporan.index')->with(
            'success',
            'Laporan berhasil dikirim. Nomor tiket: ' . $laporan->nomor_tiket
        );
    }

    public function show(LaporanKerusakan $laporan)
    {
        $this->authorizeReportView($laporan);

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

    public function lampiran(LaporanKerusakan $laporan, LampiranLaporan $lampiran)
    {
        $this->authorizeReportView($laporan);

        abort_unless(
            (int) $lampiran->id_laporan_kerusakan === (int) $laporan->id_laporan_kerusakan,
            404
        );

        $disk = Storage::disk('public');
        $path = trim((string) $lampiran->file_path);

        abort_if($path === '', 404);
        abort_unless($disk->exists($path), 404);

        $mimeType = trim((string) $lampiran->file_type);

        // Data lampiran lama bisa memiliki file_type kosong/generik. Deteksi
        // dari isi berkas hanya sebagai fallback, bukan penimpa MIME tersimpan.
        if (
            $mimeType === ''
            || in_array(strtolower($mimeType), ['application/octet-stream', 'binary/octet-stream'], true)
        ) {
            try {
                $detectedMimeType = $disk->mimeType($path);
            } catch (Throwable) {
                $detectedMimeType = null;
            }

            if (is_string($detectedMimeType) && $detectedMimeType !== '') {
                $mimeType = $detectedMimeType;
            }
        }

        return $disk->response(
            $path,
            basename($path),
            ['Content-Type' => $mimeType ?: 'application/octet-stream']
        );
    }

    public function edit(LaporanKerusakan $laporan)
    {
        abort_unless((int) $laporan->id_user === (int) auth()->user()->id_user, 403);
        abort_unless($laporan->status_laporan === 'ditolak_leader', 403);

        $laporan->load('lampiran');

        $mesin = $this->machinesQuery()->orderBy('nama_mesin')->get();
        $lines = $this->linesQuery()->orderBy('nama_line_produksi')->get();
        $gedungs = $this->gedungsQuery()->get();
        $activeMachineIds = $this->activeMachineIds($laporan->id_laporan_kerusakan);

        return view('laporan.edit', compact('laporan', 'mesin', 'lines', 'gedungs', 'activeMachineIds'));
    }

    public function update(Request $request, LaporanKerusakan $laporan)
    {
        abort_unless((int) $laporan->id_user === (int) auth()->user()->id_user, 403);
        abort_unless($laporan->status_laporan === 'ditolak_leader', 403);

        $data = $request->validate([
            'id_mesin' => ['required', 'integer', 'exists:mesin,id_mesin'],
            'produk' => ['nullable', 'string', 'max:150'],
            'deskripsi_kerusakan' => ['required', 'string', 'min:10', 'max:2000'],
            'tingkat_urgensi' => ['required', Rule::in(array_keys(config('laporin.urgencies', [])))],
            'lampiran' => ['nullable', 'array', 'max:' . self::MAX_LAMPIRAN],
            'lampiran.*' => ['file', 'max:5120', 'mimes:jpg,jpeg,png,pdf,webp'],
            'lampiran_hapus' => ['nullable', 'array', 'max:' . self::MAX_LAMPIRAN],
            'lampiran_hapus.*' => ['integer'],
        ], [
            'id_mesin.required' => 'Mesin wajib dipilih.',
            'id_mesin.exists' => 'Mesin tidak ditemukan.',
            'produk.max' => 'Nama produk maksimal 150 karakter.',
            'deskripsi_kerusakan.required' => 'Deskripsi kerusakan wajib diisi.',
            'deskripsi_kerusakan.min' => 'Deskripsi kerusakan minimal 10 karakter.',
            'deskripsi_kerusakan.max' => 'Deskripsi kerusakan maksimal 2000 karakter.',
            'tingkat_urgensi.required' => 'Tingkat urgensi wajib dipilih.',
            'tingkat_urgensi.in' => 'Tingkat urgensi tidak valid.',
            'lampiran.max' => 'Maksimal 10 file lampiran.',
            'lampiran.*.file' => 'Lampiran harus berupa file.',
            'lampiran.*.max' => 'Ukuran setiap file maksimal 5 MB.',
            'lampiran.*.mimes' => 'Tipe file harus JPG, JPEG, PNG, WEBP, atau PDF.',
            'lampiran_hapus.array' => 'Pilihan hapus lampiran tidak valid.',
            'lampiran_hapus.*.integer' => 'Pilihan hapus lampiran tidak valid.',
        ]);

        $before = $laporan->toArray();
        $machine = Mesin::findOrFail($data['id_mesin']);

        $data['id_line_produksi'] = $machine->id_line_produksi;

        $accessibleLineIds = array_map('intval', $this->operatorLineIds());

        if (!in_array((int) $data['id_line_produksi'], $accessibleLineIds, true)) {
            abort(403, 'Anda tidak memiliki akses ke line produksi tersebut.');
        }

        $uploadedFiles = $request->file('lampiran', []);
        $deleteIds = array_values(array_unique(array_map('intval', $data['lampiran_hapus'] ?? [])));

        $existingDeleteQuery = LampiranLaporan::where('id_laporan_kerusakan', $laporan->id_laporan_kerusakan);
        $existingTotal = (clone $existingDeleteQuery)->count();
        $deletable = $deleteIds === [] ? collect() : (clone $existingDeleteQuery)->whereIn('id_lampiran', $deleteIds)->get();
        $deleteCount = $deletable->count();

        if ($existingTotal - $deleteCount + count($uploadedFiles) > self::MAX_LAMPIRAN) {
            throw ValidationException::withMessages([
                'lampiran' => 'Total lampiran tidak boleh melebihi 10 file. Hapus beberapa lampiran lama terlebih dahulu.',
            ]);
        }

        unset($data['lampiran'], $data['lampiran_hapus']);

        // Jangan ubah nomor tiket maupun tanggal lapor pertama.
        $data['status_laporan'] = 'menunggu_verifikasi_leader';

        $storedPaths = [];
        $oldPathsToDelete = $deletable->pluck('file_path')->filter()->values()->all();

        try {
            DB::transaction(function () use ($laporan, $data, $uploadedFiles, $deleteIds, &$storedPaths) {
                $laporanTerkunci = LaporanKerusakan::query()
                    ->whereKey($laporan->id_laporan_kerusakan)
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_unless(
                    (int) $laporanTerkunci->id_user === (int) auth()->id(),
                    403
                );

                abort_unless(
                    $laporanTerkunci->status_laporan === 'ditolak_leader',
                    403
                );

                // Kunci mesin tujuan untuk mencegah balapan laporan aktif.
                $lockedMachine = Mesin::query()
                    ->whereKey($data['id_mesin'])
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_unless(
                    in_array((int) $lockedMachine->id_line_produksi, array_map('intval', $this->operatorLineIds()), true),
                    403,
                    'Anda tidak memiliki akses ke line produksi tersebut.'
                );

                $hasOtherActiveReport = LaporanKerusakan::query()
                    ->where('id_mesin', $lockedMachine->id_mesin)
                    ->where('id_laporan_kerusakan', '!=', $laporanTerkunci->id_laporan_kerusakan)
                    ->where('status_laporan', '!=', 'selesai')
                    ->exists();

                if ($hasOtherActiveReport) {
                    throw ValidationException::withMessages([
                        'id_mesin' => 'Mesin ini masih memiliki laporan kerusakan lain yang belum selesai.',
                    ]);
                }

                $laporanTerkunci->update($data);

                if ($deleteIds !== []) {
                    LampiranLaporan::query()
                        ->where('id_laporan_kerusakan', $laporanTerkunci->id_laporan_kerusakan)
                        ->whereIn('id_lampiran', $deleteIds)
                        ->delete();
                }

                foreach ($uploadedFiles as $file) {
                    $path = $file->store('laporan/kerusakan', 'public');
                    $storedPaths[] = $path;

                    LampiranLaporan::create([
                        'id_laporan_kerusakan' => $laporanTerkunci->id_laporan_kerusakan,
                        'jenis' => 'kerusakan',
                        'file_path' => $path,
                        'file_type' => $file->getMimeType() ?: $file->getClientMimeType(),
                        'diunggah_oleh' => auth()->id(),
                    ]);
                }
            });
        } catch (Throwable $e) {
            foreach ($storedPaths as $path) {
                Storage::disk('public')->delete($path);
            }

            throw $e;
        }

        // File lama baru dihapus setelah transaksi berhasil.
        foreach ($oldPathsToDelete as $path) {
            Storage::disk('public')->delete($path);
        }

        AuditLogger::write(
            'Mengirim ulang laporan kerusakan',
            'laporan_kerusakan',
            $laporan->id_laporan_kerusakan,
            $before,
            $laporan->fresh()->toArray()
        );

        event(new LaporanUpdated($laporan->fresh(), 'resubmitted'));

        $resubmitSequence = $laporan->verifikasi()->count() + 1;

        $this->notifyLeaders(
            $laporan,
            $data['id_line_produksi'],
            'Laporan revisi masuk',
            'resubmitted:' . $resubmitSequence
        );

        return redirect()->route('laporan.index')->with(
            'success',
            'Laporan diperbarui dan dikirim kembali ke Leader.'
        );
    }

    private function notifyLeaders(
        LaporanKerusakan $laporan,
        int $idLine,
        string $prefix,
        string $eventKey
    ): void {
        $message = "{$prefix}: {$laporan->nomor_tiket} dari " . auth()->user()->nama_user . '.';

        $this->notifier->notifyLineLeaders($laporan, $message, $eventKey);
    }
}
