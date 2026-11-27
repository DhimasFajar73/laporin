<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $search    = trim($request->input('search', ''));
        $aksi      = $request->input('aksi');
        $tabel     = $request->input('tabel');
        $userId    = $request->input('id_user');
        $startDate = $request->input('start_date');
        $endDate   = $request->input('end_date');

        $query = AuditLog::with('user')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('aksi', 'like', "%{$search}%")
                        ->orWhere('tabel', 'like', "%{$search}%")
                        ->orWhere('record_id', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('nama_user', 'like', "%{$search}%"));
                });
            })
            ->when($aksi, fn ($q) => $q->where('aksi', $aksi))
            ->when($tabel, fn ($q) => $q->where('tabel', $tabel))
            ->when($userId, fn ($q) => $q->where('id_user', $userId))
            ->when($startDate, fn ($q) => $q->whereDate('created_at', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('created_at', '<=', $endDate));

        $logs = $query->latest('created_at')->paginate(50)->withQueryString();

        // Data untuk dropdown filter
        $daftarAksi = AuditLog::select('aksi')
            ->distinct()
            ->orderBy('aksi')
            ->pluck('aksi');

        $daftarTabel = AuditLog::select('tabel')
            ->whereNotNull('tabel')
            ->distinct()
            ->orderBy('tabel')
            ->pluck('tabel');

        $daftarUser = User::orderBy('nama_user')
            ->get(['id_user', 'nama_user']);

        return view('system.audit-log.index', compact(
            'logs', 'search', 'aksi', 'tabel', 'userId',
            'startDate', 'endDate',
            'daftarAksi', 'daftarTabel', 'daftarUser'
        ));
    }

    public function show(AuditLog $log)
    {
        $log->load('user');

        return response()->json([
            'id_log'         => $log->id_log,
            'created_at'     => $log->created_at?->format('Y-m-d H:i:s'),
            'user'           => $log->user ? [
                'nama_user' => $log->user->nama_user,
                'nik'       => $log->user->nik,
            ] : null,
            'aksi'           => $log->aksi,
            'tabel'          => $log->tabel,
            'record_id'      => $log->record_id,
            'ip_address'     => $log->ip_address,
            'user_agent'     => $log->user_agent,
            'nilai_sebelum'  => $log->nilai_sebelum,
            'nilai_sesudah'  => $log->nilai_sesudah,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $search    = trim($request->input('search', ''));
        $aksi      = $request->input('aksi');
        $tabel     = $request->input('tabel');
        $userId    = $request->input('id_user');
        $startDate = $request->input('start_date');
        $endDate   = $request->input('end_date');

        $query = AuditLog::with('user')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('aksi', 'like', "%{$search}%")
                        ->orWhere('tabel', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('nama_user', 'like', "%{$search}%"));
                });
            })
            ->when($aksi, fn ($q) => $q->where('aksi', $aksi))
            ->when($tabel, fn ($q) => $q->where('tabel', $tabel))
            ->when($userId, fn ($q) => $q->where('id_user', $userId))
            ->when($startDate, fn ($q) => $q->whereDate('created_at', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('created_at', '<=', $endDate))
            ->latest('created_at');

        $filename = 'audit-log-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $file = fopen('php://output', 'w');

            // BOM UTF-8 agar Excel bisa baca karakter Indonesia
            fwrite($file, "\xEF\xBB\xBF");

            fputcsv($file, [
                'Waktu',
                'User',
                'NIK',
                'Aksi',
                'Tabel',
                'Record ID',
                'IP Address',
                'User Agent',
                'Nilai Sebelum',
                'Nilai Sesudah',
            ]);

            $query->chunk(500, function ($logs) use ($file) {
                foreach ($logs as $log) {
                    fputcsv($file, [
                        $log->created_at?->format('Y-m-d H:i:s'),
                        $log->user?->nama_user ?? 'System',
                        $log->user?->nik ?? '-',
                        $log->aksi,
                        $log->tabel ?? '-',
                        $log->record_id ?? '-',
                        $log->ip_address ?? '-',
                        $log->user_agent ?? '-',
                        is_array($log->nilai_sebelum) ? json_encode($log->nilai_sebelum) : ($log->nilai_sebelum ?? '-'),
                        is_array($log->nilai_sesudah) ? json_encode($log->nilai_sesudah) : ($log->nilai_sesudah ?? '-'),
                    ]);
                }
            });

            fclose($file);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}