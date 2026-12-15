<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\AuditLogPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    private const SORTABLE = [
        'created_at',
        'action',
        'module',
        'status',
        'actor_name',
        'actor_role',
    ];

    public function index(Request $request)
    {
        $filters = $this->filters($request);

        $query = $this->filteredQuery($filters);

        $summaryRow = (clone $query)
            ->setEagerLoads([])
            ->reorder()
            ->selectRaw(
                'COUNT(*) as total,
                 SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as berhasil,
                 SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as gagal,
                 SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as hari_ini,
                 COUNT(DISTINCT user_id) as pengguna_aktif',
                ['success', 'failed', now()->startOfDay()]
            )
            ->first();

        $summary = [
            'total' => (int) ($summaryRow->total ?? 0),
            'berhasil' => (int) ($summaryRow->berhasil ?? 0),
            'gagal' => (int) ($summaryRow->gagal ?? 0),
            'hari_ini' => (int) ($summaryRow->hari_ini ?? 0),
            'pengguna_aktif' => (int) ($summaryRow->pengguna_aktif ?? 0),
        ];

        $logs = $this->applySorting($query, $filters)
            ->paginate(50)
            ->withQueryString();

        $daftarAksi = AuditLog::query()
            ->select('action')
            ->whereNotNull('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        $daftarModul = AuditLog::query()
            ->select('module')
            ->whereNotNull('module')
            ->distinct()
            ->orderBy('module')
            ->pluck('module');

        $daftarRole = AuditLog::query()
            ->select('actor_role')
            ->whereNotNull('actor_role')
            ->distinct()
            ->orderBy('actor_role')
            ->pluck('actor_role');

        $daftarUser = User::withTrashed()
            ->orderBy('nama_user')
            ->get(['id_user', 'nama_user', 'nik']);

        $canExport = $request->user()?->hasPermission('audit.export') ?? false;

        return view('system.audit-log.index', array_merge($filters, [
            'logs' => $logs,
            'summary' => $summary,
            'daftarAksi' => $daftarAksi,
            'daftarModul' => $daftarModul,
            'daftarRole' => $daftarRole,
            'daftarUser' => $daftarUser,
            'canExport' => $canExport,
        ]));
    }

    public function show(AuditLog $log)
    {
        $log->load(['user.role']);

        $actorName = $log->actorName();
        $actorRole = $log->actorRole();

        return response()->json([
            'id_log' => $log->id_log,
            'created_at' => $log->created_at?->format('Y-m-d H:i:s'),
            'actor' => [
                'type' => $log->actor_type,
                'type_label' => $log->actorTypeLabel(),
                'user_id' => $log->user_id,
                'name' => $actorName,
                'nik' => $log->user?->nik,
                'role' => $actorRole,
            ],
            // Bentuk lama tetap disertakan untuk kompatibilitas.
            'user' => $log->user ? [
                'nama_user' => $log->user->nama_user,
                'nik' => $log->user->nik,
            ] : null,
            'action' => $log->action,
            'action_label' => $log->actionLabel(),
            'module' => $log->module,
            'module_label' => $log->moduleLabel(),
            'description' => $log->description ?: $log->actionLabel(),
            'subject' => [
                'type' => $log->subject_type,
                'id' => $log->subject_id,
                'label' => $log->subjectLabel(),
            ],
            'status' => $log->status,
            'status_label' => $log->statusLabel(),
            'ip_address' => $log->ip_address,
            'user_agent' => $log->user_agent,
            'changes' => AuditLogPresenter::changes($log),
            'old_values' => $log->old_values,
            'new_values' => $log->new_values,
            'metadata' => $log->metadata,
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
        $sort = (string) $request->input('sort', 'created_at');
        $direction = strtolower((string) $request->input('direction', 'desc'));
        $status = (string) $request->input('status', '');

        if (!in_array($sort, self::SORTABLE, true)) {
            $sort = 'created_at';
        }

        if (!in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'desc';
        }

        if (!in_array($status, ['success', 'failed'], true)) {
            $status = '';
        }

        return [
            'search' => trim((string) $request->input('search', '')),
            'action' => $this->nullableString($request->input('action', $request->input('aksi'))),
            'module' => $this->nullableString($request->input('module', $request->input('tabel'))),
            'userId' => $this->nullableString($request->input('user_id', $request->input('id_user'))),
            'role' => $this->nullableString($request->input('role')),
            'status' => $status,
            'startDate' => $this->nullableString($request->input('start_date')),
            'endDate' => $this->nullableString($request->input('end_date')),
            'sort' => $sort,
            'direction' => $direction,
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
            ->when($filters['userId'], fn (Builder $query, $value) => $query->where('user_id', $value))
            ->when($filters['role'], fn (Builder $query, $value) => $query->where('actor_role', $value))
            ->when($filters['status'], fn (Builder $query, $value) => $query->where('status', $value))
            ->when($filters['startDate'], fn (Builder $query, $value) => $query->whereDate('created_at', '>=', $value))
            ->when($filters['endDate'], fn (Builder $query, $value) => $query->whereDate('created_at', '<=', $value));
    }

    private function applySorting(Builder $query, array $filters): Builder
    {
        $query->orderBy($filters['sort'], $filters['direction']);

        if ($filters['sort'] !== 'created_at') {
            $query->orderBy('created_at', 'desc');
        }

        return $query->orderBy('id_log', $filters['direction']);
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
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
