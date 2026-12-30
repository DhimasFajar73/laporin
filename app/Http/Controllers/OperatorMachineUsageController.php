<?php

namespace App\Http\Controllers;

use App\Models\RiwayatPerubahanProduksi;
use App\Models\SesiShiftOperator;
use App\Services\OperatorShiftService;
use Illuminate\Http\Request;

/**
 * Penggunaan mesin oleh operator, dibaca dari sesi check in dan data mesin
 * per jam. Halaman ini tidak menyimpan data sendiri.
 */
class OperatorMachineUsageController extends Controller
{
    public function index(Request $request, OperatorShiftService $service)
    {
        $user = $request->user();

        // Dipanggil lebih dulu: sesi yang lewat toleransi ditutup di sini.
        $sesiAktif = $service->activeSession($user);

        $riwayat = SesiShiftOperator::query()
            ->milik((int) $user->id_user)
            ->where('status', SesiShiftOperator::STATUS_SELESAI)
            ->with([
                'shift',
                // Mesin yang sudah diarsipkan tetap punya riwayat penggunaan.
                'mesin' => fn ($q) => $q->withTrashed(),
            ])
            ->withCount('dataMesin')
            ->withSum('dataMesin as total_produksi', 'jumlah_produksi')
            ->withSum('dataMesin as total_reject', 'jumlah_reject')
            ->orderByDesc('check_in_at')
            ->orderByDesc('id_sesi')
            ->paginate(10)
            ->appends(['tab' => 'lalu']);

        return view('operator.machine-usage.index', [
            'sesi' => $sesiAktif,
            'riwayat' => $riwayat,
            'tab' => match (true) {
                in_array($request->query('tab'), ['ini', 'lalu'], true) => $request->query('tab'),
                $request->has('page') => 'lalu',
                default => $sesiAktif || $riwayat->isEmpty() ? 'ini' : 'lalu',
            },
            ...($sesiAktif ? $this->hasilSesi($sesiAktif, $service) : []),
        ]);
    }

    public function show(
        Request $request,
        SesiShiftOperator $sesi,
        OperatorShiftService $service
    ) {
        $user = $request->user();

        abort_unless(
            (int) $sesi->id_user === (int) $user->id_user,
            403,
            'Sesi ini bukan milik Anda.'
        );

        $service->closeExpired($user);

        return view('operator.machine-usage.show', [
            'sesi' => $sesi->refresh(),
            ...$this->hasilSesi($sesi, $service),
        ]);
    }

    private function hasilSesi(
        SesiShiftOperator $sesi,
        OperatorShiftService $service
    ): array {
        $sesi->load([
            'shift',
            'mesin' => fn ($q) => $q->withTrashed()->with('line'),
            'dataMesin',
        ]);

        $data = $sesi->dataMesin;
        $produksi = (int) $data->sum('jumlah_produksi');
        $reject = (int) $data->sum('jumlah_reject');

        return [
            'slots' => $service->hourSlots($sesi),
            'dataPerJam' => $data->keyBy('jam_ke'),
            'bisaUbah' => $service->canInputData($sesi),
            'ringkasan' => [
                'jam_terisi' => $data->count(),
                'produksi' => $produksi,
                'reject' => $reject,
                'reject_rate' => $produksi > 0
                    ? round(($reject / $produksi) * 100, 2)
                    : 0.0,
            ],
            'perubahan' => RiwayatPerubahanProduksi::query()
                ->with([
                    'dataMesin',
                    'user' => fn ($q) => $q->withTrashed(),
                ])
                ->whereIn('id_data_mesin', $data->modelKeys())
                ->orderByDesc('id_riwayat')
                ->get(),
        ];
    }
}
