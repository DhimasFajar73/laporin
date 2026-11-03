<?php
namespace App\Http\Controllers;
use App\Models\LaporanKerusakan;
use App\Models\Mesin;
use Illuminate\Support\Facades\DB;
class RealtimeDashboardController extends Controller {
    public function __invoke(){
        abort_unless(auth()->user()->hasPermission('dashboard.analytics'),403);
        $stats=[
            'total_laporan'=>LaporanKerusakan::count(),
            'menunggu'=>LaporanKerusakan::whereIn('status_laporan',['menunggu_verifikasi_leader','ditolak_leader'])->count(),
            'proses'=>LaporanKerusakan::whereIn('status_laporan',['disetujui_leader','diambil_teknisi','dalam_pengecekan','menunggu_sparepart','sedang_diperbaiki','perbaikan_ulang','menunggu_verifikasi_selesai'])->count(),
            'selesai'=>LaporanKerusakan::where('status_laporan','selesai')->count(),
            'mesin'=>Mesin::count(),
        ];
        return response()->json(['stats'=>$stats,'statusCounts'=>LaporanKerusakan::query()->select('status_laporan',DB::raw('count(*) total'))->groupBy('status_laporan')->pluck('total','status_laporan')]);
    }
}
