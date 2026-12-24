<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\AuditLogPresenter;
use App\Support\DaftarLaporan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    /** Pilihan waktu dalam hari; "x" memakai start_date dan end_date. */
    private const WAKTU = ['1' => 'Hari ini', '7' => '7 hari terakhir', '30' => '30 hari terakhir', 'x' => 'Pilih tanggal'];

    public function index(Request $request)
    {
        $filters = $this->filters($request);

        $jumlah = $this->filteredQuery(['status' => ''] + $filters)
            ->setEagerLoads([])
            ->selectRaw('status, COUNT(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        return view('system.audit-log.index', [
            'logs' => $this->filteredQuery($filters)
                ->orderByDesc('created_at')
                ->orderByDesc('id_log')
                ->paginate(25)
                ->withQueryString(),
            'tab' => [
                'param' => 'status',
                'label' => 'Hasil',
                'aktif' => $filters['status'],
                'bawaan' => '',
                'opsi' => [
                    ['nilai' => '', 'label' => 'Semua', 'jumlah' => $jumlah->sum()],
                    ['nilai' => 'success', 'label' => 'Berhasil', 'warna' => '#10b981', 'jumlah' => $jumlah['success'] ?? 0],
                    ['nilai' => 'failed', 'label' => 'Gagal', 'warna' => '#ef4444', 'jumlah' => $jumlah['failed'] ?? 0],
                ],
            ],
            'filter' => $this->pilihan($filters),
            'tanggal' => [$filters['startDate'], $filters['endDate']],
        ]);
    }

    /** Filter untuk <x-laporan.saringan>; isinya hanya yang pernah tercatat. */
    private function pilihan(array $filters): array
    {
        $tercatat = fn (string $kolom, callable $label) => AuditLog::query()
            ->whereNotNull($kolom)
            ->distinct()
            ->pluck($kolom)
            ->mapWithKeys(fn ($nilai) => [$nilai => $label($nilai)])
            ->sort();

        $orang = User::withTrashed()
            ->orderBy('nama_user')
            ->get(['id_user', 'nama_user', 'nik'])
            ->mapWithKeys(fn ($user) => [$user->id_user => "{$user->nama_user} ({$user->nik})"])
            ->put('sistem', 'Sistem');

        $waktu = DaftarLaporan::filter('Waktu', 'Semua waktu', self::WAKTU, $filters['waktu']);

        if ($filters['waktu'] === 'x') {
            $waktu['teks'] = AuditLogPresenter::rentang($filters['startDate'], $filters['endDate']);
        }

        return [
            'waktu' => $waktu,
            'module' => DaftarLaporan::filter('Bagian', 'Semua bagian', $tercatat('module', AuditLogPresenter::moduleLabel(...)), $filters['module']),
            'action' => DaftarLaporan::filter('Aktivitas', 'Semua aktivitas', $tercatat('action', AuditLogPresenter::actionLabel(...)), $filters['action']),
            'role' => DaftarLaporan::filter('Role', 'Semua role', $tercatat('actor_role', fn ($role) => $role), $filters['role']),
            'user_id' => DaftarLaporan::filter('Orang', 'Semua orang', $orang, $filters['userId']),
        ];
    }

    public function show(AuditLog $log)
    {
        $log->load(['user.role']);
        [$kata, $objek] = AuditLogPresenter::kalimat($log);

        return response()->json([
            'id_log' => $log->id_log,
            'waktu' => $log->created_at?->locale('id')->isoFormat('D MMM YYYY, HH:mm:ss'),
            'kata' => $kata,
            'objek' => $objek,
            'actor' => [
                'user_id' => $log->user_id,
                'sistem' => $log->actor_type === 'system',
                'name' => $log->actorName(),
                'nik' => $log->user?->nik,
                'role' => $log->actorRole(),
            ],
            'action' => $log->action,
            'module' => $log->module,
            'module_label' => $log->moduleLabel(),
            'description' => $log->description,
            'status' => $log->status,
            'ip_address' => $log->ip_address,
            'perangkat' => AuditLogPresenter::perangkat($log->user_agent),
            'jenis' => AuditLogPresenter::jenisPerubahan($log),
            'changes' => AuditLogPresenter::changes($log),
            'rincian' => AuditLogPresenter::rincian($log),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);

        $query = $this->filteredQuery($filters)
            ->reorder()
            ->orderBy('id_log');

        $filename = 'audit-log-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($query, $request, $filters) {
            $file = fopen('php://output', 'w');

            // BOM UTF-8 agar Excel bisa membaca karakter Indonesia.
            fwrite($file, "\xEF\xBB\xBF");

            fputcsv($file, [
                'Waktu',
                'Pengguna',
                'NIK',
                'Role',
                'Tipe Aktor',
                'Aksi',
                'Modul',
                'Objek',
                'Deskripsi',
                'Status',
                'IP Address',
                'User Agent',
                'Nilai Sebelum',
                'Nilai Sesudah',
                'Metadata',
            ]);

            $jumlah = 0;

            $query->chunkById(500, function ($logs) use ($file, &$jumlah) {
                foreach ($logs as $log) {
                    $objek = $log->subjectLabel();

                    if ($log->subject_id) {
                        $objek .= ' (#' . $log->subject_id . ')';
                    }

                    fputcsv($file, [
                        $this->csvValue($log->created_at?->format('Y-m-d H:i:s')),
                        $this->csvValue($log->actorName()),
                        $this->csvValue($log->user?->nik ?? '-'),
                        $this->csvValue($log->actorRole()),
                        $this->csvValue($log->actorTypeLabel()),
                        $this->csvValue($log->actionLabel()),
                        $this->csvValue($log->moduleLabel()),
                        $this->csvValue($objek),
                        $this->csvValue($log->description ?? '-'),
                        $this->csvValue($log->statusLabel()),
                        $this->csvValue($log->ip_address ?? '-'),
                        $this->csvValue($log->user_agent ?? '-'),
                        $this->csvValue($this->jsonValue($log->old_values)),
                        $this->csvValue($this->jsonValue($log->new_values)),
                        $this->csvValue($this->jsonValue($log->metadata)),
                    ]);

                    $jumlah++;
                }
            }, 'id_log');

            fclose($file);

            try {
                AuditLogger::record(
                    action: 'EXPORT',
                    module: 'AUDIT',
                    description: 'Mengekspor audit log ke CSV.',
                    metadata: [
                        'format' => 'csv',
                        'jumlah_baris' => $jumlah,
                        'filter' => [
                            'search' => $filters['search'] ?: null,
                            'action' => $filters['action'],
                            'module' => $filters['module'],
                            'user_id' => $filters['userId'],
                            'role' => $filters['role'],
                            'status' => $filters['status'],
                            'start_date' => $filters['startDate'],
                            'end_date' => $filters['endDate'],
                        ],
                    ],
                    request: $request,
                );
            } catch (\Throwable $e) {
                // Kegagalan mencatat aktivitas ekspor tidak boleh merusak file.
                \Illuminate\Support\Facades\Log::warning('Gagal mencatat audit ekspor CSV.', [
                    'message' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(Request $request): array
    {
        // ?status[]=a dan sejenisnya dianggap kosong.
        $input = fn (string $nama, ?string $lama = null) => $this->nullableString($request->input($nama, $lama ? $request->input($lama) : null));

        $status = $input('status') ?? '';

        if (!in_array($status, ['success', 'failed'], true)) {
            $status = '';
        }

        $waktu = $input('waktu') ?? '';
        [$mulai, $akhir] = match (true) {
            $waktu === 'x' => [$this->tanggal($request->input('start_date')), $this->tanggal($request->input('end_date'))],
            isset(self::WAKTU[$waktu]) => [today()->subDays((int) $waktu - 1)->toDateString(), null],
            default => [null, null],
        };

        return [
            'waktu' => isset(self::WAKTU[$waktu]) ? $waktu : '',
            'search' => $input('search') ?? '',
            'action' => $input('action', 'aksi'),
            'module' => $input('module', 'tabel'),
            'userId' => $input('user_id', 'id_user'),
            'role' => $input('role'),
            'status' => $status,
            'startDate' => $mulai,
            'endDate' => $akhir,
        ];
    }

    private function filteredQuery(array $filters): Builder
    {
        $search = $filters['search'];

        return AuditLog::query()
            ->with(['user.role'])
            ->when($search !== '', function (Builder $query) use ($search) {
                $like = '%' . $search . '%';

                $query->where(function (Builder $sub) use ($like) {
                    $sub->where('action', 'like', $like)
                        ->orWhere('module', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhere('actor_name', 'like', $like)
                        ->orWhere('actor_role', 'like', $like)
                        ->orWhere('subject_type', 'like', $like)
                        ->orWhere('subject_id', 'like', $like)
                        ->orWhere('ip_address', 'like', $like)
                        ->orWhereHas('user', function (Builder $user) use ($like) {
                            $user->where('nama_user', 'like', $like)
                                ->orWhere('nik', 'like', $like);
                        });
                });
            })
            ->when($filters['action'], fn (Builder $query, $value) => $query->where('action', $value))
            ->when($filters['module'], fn (Builder $query, $value) => $query->where('module', $value))
            ->when($filters['userId'], fn (Builder $query, $value) => $value === 'sistem'
                ? $query->where('actor_type', 'system')
                : $query->where('user_id', $value))
            ->when($filters['role'], fn (Builder $query, $value) => $query->where('actor_role', $value))
            ->when($filters['status'], fn (Builder $query, $value) => $query->where('status', $value))
            ->when($filters['startDate'], fn (Builder $query, $value) => $query->whereDate('created_at', '>=', $value))
            ->when($filters['endDate'], fn (Builder $query, $value) => $query->whereDate('created_at', '<=', $value));
    }

    private function tanggal(mixed $nilai): ?string
    {
        return is_string($nilai) && Carbon::hasFormat($nilai, 'Y-m-d') ? $nilai : null;
    }

    private function nullableString(mixed $value): ?string
    {
        if (!is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function jsonValue(mixed $value): string
    {
        if ($value === null || $value === []) {
            return '-';
        }

        if (is_string($value)) {
            return $value;
        }

        return (string) json_encode(
            $value,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
    }

    /**
     * Cegah formula injection saat CSV dibuka di spreadsheet.
     */
    private function csvValue(mixed $value): string
    {
        $value = $value === null ? '' : (string) $value;

        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }
}
