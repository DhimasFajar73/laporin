<?php

namespace App\Http\Controllers;

use App\Models\DataMesinPerJam;
use App\Models\RiwayatPerubahanProduksi;
use App\Models\SesiShiftOperator;
use App\Models\User;
use App\Services\OperatorShiftService;
use App\Support\AuditLogger;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use RuntimeException;

class OperatorMachineDataController extends Controller
{
    private const SUDAH_DIISI = 'Jam ini sudah diisi. Data yang tersimpan ditampilkan di formulir, ubah di sini bila perlu.';

    public function index(
        Request $request,
        OperatorShiftService $service
    ) {
        return $this->halaman($request, $service, $request->integer('jam'));
    }

    /**
     * Mengubah data memakai halaman yang sama dengan jam terkait terpilih.
     */
    public function edit(
        Request $request,
        DataMesinPerJam $dataMesin,
        OperatorShiftService $service
    ) {
        $this->pastikanMilikSesi(
            $dataMesin,
            $this->activeSession($request, $service),
            $request->user()
        );

        return $this->halaman($request, $service, (int) $dataMesin->jam_ke);
    }

    private function halaman(
        Request $request,
        OperatorShiftService $service,
        int $jamDiminta
    ) {
        $sesi = $this->activeSession($request, $service);

        $sesi->loadMissing(['shift', 'mesin.line', 'dataMesin']);

        abort_unless(
            $sesi->mesin !== null,
            409,
            'Mesin pada sesi shift ini tidak ditemukan. Hubungi Data Entry.'
        );

        $dataPerJam = $sesi->dataMesin->sortBy('jam_ke')->keyBy('jam_ke');

        // Hanya jam yang sudah mulai yang bisa diisi.
        $slots = collect($service->hourSlots($sesi));

        $terbuka = $slots
            ->filter(fn (array $slot) => $slot['mulai']->lessThanOrEqualTo(now()))
            ->keyBy('jam_ke');

        // Isian yang gagal divalidasi kembali ke jam yang sama.
        $jamDiminta = (int) $request->old('jam_ke', $jamDiminta);

        $slot = $terbuka->get($jamDiminta)
            ?? $terbuka->first(fn (array $slot) => !$dataPerJam->has($slot['jam_ke']))
            ?? $terbuka->last();

        return view('operator.machine-data.index', [
            'sesi' => $sesi,
            'slot' => $slot,
            'dipilih' => $slot !== null && $slot['jam_ke'] === $jamDiminta,
            'jumlahJam' => $slots->count(),
            'dataPerJam' => $dataPerJam,
            'record' => $slot ? $dataPerJam->get($slot['jam_ke']) : null,
            'ringkasan' => $this->ringkasan($dataPerJam),
        ]);
    }

    public function store(
        Request $request,
        OperatorShiftService $service
    ) {
        $user = $request->user();

        $sesi = $this->activeSession($request, $service);

        $data = $request->validate([
            'jam_ke' => [
                'required',
                'integer',
                'min:1',
                'max:24',
            ],
            'jumlah_produksi' => [
                'required',
                'integer',
                'min:0',
                'max:1000000',
            ],
            'jumlah_reject' => [
                'required',
                'integer',
                'min:0',
                'max:1000000',
                'lte:jumlah_produksi',
            ],
            'kondisi_mesin' => [
                'nullable',
                'string',
                Rule::in(array_keys(config('laporin.machine_conditions', []))),
            ],
            'catatan' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ], [
            'jumlah_reject.lte' => 'Jumlah reject tidak boleh melebihi jumlah produksi.',
        ]);

        $mesin = $sesi->mesin;

        abort_unless(
            $mesin !== null,
            409,
            'Mesin pada sesi shift ini tidak ditemukan. Hubungi Data Entry.'
        );

        try {
            $slot = $service->slotForHour(
                $sesi,
                (int) $data['jam_ke']
            );
        } catch (RuntimeException $e) {
            return back()
                ->withInput()
                ->withErrors(['jam_ke' => $e->getMessage()]);
        }

        $duplikat = DataMesinPerJam::query()
            ->where('id_sesi', $sesi->id_sesi)
            ->where('id_mesin', $mesin->id_mesin)
            ->where('jam_ke', (int) $data['jam_ke'])
            ->exists();

        if ($duplikat) {
            return back()
                ->withInput()
                ->withErrors([
                    'jam_ke' => self::SUDAH_DIISI,
                ]);
        }

        try {
            DB::transaction(function () use (
                $data,
                $sesi,
                $mesin,
                $slot,
                $user
            ) {
                $record = DataMesinPerJam::create([
                    'id_sesi' => $sesi->id_sesi,
                    'id_user' => $user->id_user,
                    'id_mesin' => $mesin->id_mesin,
                    'id_line_produksi' => $mesin->id_line_produksi,
                    'tanggal' => $sesi->tanggal_shift->toDateString(),
                    'jam_ke' => (int) $data['jam_ke'],
                    'slot_mulai_at' => $slot['mulai'],
                    'slot_selesai_at' => $slot['selesai'],
                    'jumlah_produksi' => (int) $data['jumlah_produksi'],
                    'jumlah_reject' => (int) $data['jumlah_reject'],
                    'kondisi_mesin' => $data['kondisi_mesin'] ?? null,
                    'catatan' => $data['catatan'] ?? null,
                ]);

                AuditLogger::write(
                    'input_data_mesin_per_jam',
                    'data_mesin_per_jam',
                    $record->id_data_mesin,
                    null,
                    $this->auditPayload($record),
                    $user->id_user
                );
            });
        } catch (UniqueConstraintViolationException) {
            return back()
                ->withInput()
                ->withErrors([
                    'jam_ke' => self::SUDAH_DIISI,
                ]);
        }

        return redirect()
            ->route('operator.machine-data.index')
            ->with(
                'success',
                'Data jam ' . $slot['mulai']->format('H:i') . ' disimpan.'
                . $this->sisaKosong($service, $sesi)
            );
    }

    public function update(
        Request $request,
        DataMesinPerJam $dataMesin,
        OperatorShiftService $service
    ) {
        $user = $request->user();

        $sesi = $this->activeSession($request, $service);

        $this->pastikanMilikSesi($dataMesin, $sesi, $user);

        if (!$service->canInputData($sesi)) {
            return back()->with(
                'error',
                'Sesi shift sudah melewati batas toleransi. Data tidak dapat diubah.'
            );
        }

        $data = $request->validate([
            'jumlah_produksi' => [
                'required',
                'integer',
                'min:0',
                'max:1000000',
            ],
            'jumlah_reject' => [
                'required',
                'integer',
                'min:0',
                'max:1000000',
                'lte:jumlah_produksi',
            ],
            'kondisi_mesin' => [
                'nullable',
                'string',
                Rule::in(array_keys(config('laporin.machine_conditions', []))),
            ],
            'catatan' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ], [
            'jumlah_reject.lte' => 'Jumlah reject tidak boleh melebihi jumlah produksi.',
        ]);

        $berubah = DB::transaction(function () use ($dataMesin, $data, $user) {
            // Kunci baris agar nilai "sebelumnya" pada riwayat selalu tepat.
            $record = DataMesinPerJam::query()
                ->whereKey($dataMesin->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $sebelum = $this->auditPayload($record);

            $record->fill([
                'jumlah_produksi' => (int) $data['jumlah_produksi'],
                'jumlah_reject' => (int) $data['jumlah_reject'],
                'kondisi_mesin' => $data['kondisi_mesin'] ?? null,
                'catatan' => $data['catatan'] ?? null,
            ]);

            if (!$record->isDirty()) {
                return false;
            }

            $record->save();

            RiwayatPerubahanProduksi::create([
                'id_data_mesin' => $record->id_data_mesin,
                'id_user' => $user->id_user,
                'produksi_sebelumnya' => $sebelum['jumlah_produksi'],
                'reject_sebelumnya' => $sebelum['jumlah_reject'],
                'kondisi_sebelumnya' => $sebelum['kondisi_mesin'],
                'catatan_sebelumnya' => $sebelum['catatan'],
                'produksi_sesudahnya' => $record->jumlah_produksi,
                'reject_sesudahnya' => $record->jumlah_reject,
                'kondisi_sesudahnya' => $record->kondisi_mesin,
                'catatan_sesudahnya' => $record->catatan,
            ]);

            AuditLogger::write(
                'ubah_data_mesin_per_jam',
                'data_mesin_per_jam',
                $record->id_data_mesin,
                $sebelum,
                $this->auditPayload($record),
                $user->id_user
            );

            return true;
        });

        return redirect()
            ->route('operator.machine-data.index')
            ->with(
                'success',
                $berubah
                    ? 'Data jam ' . $dataMesin->slot_mulai_at->format('H:i') . ' diperbarui.'
                        . $this->sisaKosong($service, $sesi)
                    : 'Tidak ada perubahan pada data mesin.'
            );
    }

    private function sisaKosong(
        OperatorShiftService $service,
        SesiShiftOperator $sesi
    ): string {
        $kosong = $service->emptyHourCount($sesi);

        return $kosong > 0 ? " {$kosong} jam masih kosong." : '';
    }

    protected function activeSession(
        Request $request,
        OperatorShiftService $service
    ): SesiShiftOperator {
        $sesi = $request->attributes->get('operator_session');

        if ($sesi instanceof SesiShiftOperator) {
            return $sesi;
        }

        $sesi = $service->activeSession($request->user());

        if (!$sesi) {
            abort(403, 'Sesi shift operator tidak aktif.');
        }

        return $sesi;
    }

    protected function pastikanMilikSesi(
        DataMesinPerJam $record,
        SesiShiftOperator $sesi,
        User $user
    ): void {
        abort_unless(
            (int) $record->id_sesi === (int) $sesi->id_sesi
            && (int) $record->id_user === (int) $user->id_user
            && (int) $record->id_mesin === (int) $sesi->id_mesin,
            403,
            'Data mesin bukan milik sesi shift Anda.'
        );
    }

    protected function ringkasan($records): array
    {
        $produksi = (int) $records->sum('jumlah_produksi');

        $reject = (int) $records->sum('jumlah_reject');

        return [
            'entri' => $records->count(),
            'produksi' => $produksi,
            'reject' => $reject,
            'reject_rate' => $produksi > 0
                ? round(($reject / $produksi) * 100, 2)
                : 0.0,
        ];
    }

    protected function auditPayload(DataMesinPerJam $record): array
    {
        return [
            'id_data_mesin' => $record->id_data_mesin,
            'id_sesi' => $record->id_sesi,
            'id_mesin' => $record->id_mesin,
            'jam_ke' => $record->jam_ke,
            'slot_mulai_at' => $record->slot_mulai_at?->format('Y-m-d H:i:s'),
            'slot_selesai_at' => $record->slot_selesai_at?->format('Y-m-d H:i:s'),
            'jumlah_produksi' => $record->jumlah_produksi,
            'jumlah_reject' => $record->jumlah_reject,
            'kondisi_mesin' => $record->kondisi_mesin,
            'catatan' => $record->catatan,
        ];
    }
}
