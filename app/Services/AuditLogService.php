<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuditLogService
{
    public function record(
        string $action,
        string $module,
        ?string $description = null,
        ?string $subjectType = null,
        mixed $subjectId = null,
        ?array $old = null,
        ?array $new = null,
        array $metadata = [],
        string $status = 'success',
        ?string $actorType = null,
        ?int $actorId = null,
        ?string $actorName = null,
        ?string $actorRole = null,
        ?Request $request = null
    ): AuditLog {
        $request ??= request();

        $actorType = $actorType === 'system' ? 'system' : 'user';

        $actor = null;

        if ($actorType === 'user') {
            $actor = $this->resolveActor($actorId);
            // Hindari FK gagal jika id aktor tidak valid.
            $actorId = $actor?->id_user;
        } else {
            $actorId = null;
        }

        $actorName = $actorType === 'system'
            ? ($actorName ?: 'Sistem')
            : ($actorName ?: $actor?->nama_user ?: 'Tamu');

        $actorRole = $actorType === 'system'
            ? ($actorRole ?: 'Sistem')
            : ($actorRole ?: $actor?->role?->nama_role ?: null);

        $metadata = $this->sanitize($metadata) ?? [];

        if ($actorType === 'system' && !isset($metadata['process'])) {
            $metadata['process'] = 'system';
        }

        if ($request instanceof Request) {
            $metadata['request_method'] = $request->method();

            $routeName = $request->route()?->getName();

            if ($routeName) {
                $metadata['route'] = $routeName;
            }
        }

        return AuditLog::create([
            'user_id' => $actorId,
            'actor_type' => $actorType,
            'actor_name' => mb_substr($actorName, 0, 120),
            'actor_role' => $actorRole
                ? mb_substr($actorRole, 0, 100)
                : null,
            'action' => mb_strtoupper(mb_substr($action, 0, 50)),
            'module' => mb_strtoupper(mb_substr($module, 0, 50)),
            'description' => $description
                ? mb_substr($description, 0, 500)
                : null,
            'subject_type' => $subjectType
                ? mb_substr($subjectType, 0, 80)
                : null,
            'subject_id' => is_numeric($subjectId)
                ? (int) $subjectId
                : null,
            'old_values' => $this->sanitize($old),
            'new_values' => $this->sanitize($new),
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'status' => $status === 'failed' ? 'failed' : 'success',
            'metadata' => $metadata === [] ? null : $metadata,
        ]);
    }

    /**
     * Kompatibilitas untuk pemanggil AuditLogger lama.
     */
    public function write(
        string $aksi,
        ?string $tabel = null,
        mixed $recordId = null,
        mixed $before = null,
        mixed $after = null,
        mixed $idUser = null,
        array $metadata = [],
        ?string $status = null
    ): AuditLog {
        $before = is_array($before) ? $before : null;
        $after = is_array($after) ? $after : null;

        $actorType = $this->legacyActorType($aksi);

        $description = $this->legacyDescription($aksi);

        $module = $this->legacyModule((string) $tabel, $aksi);

        $subjectType = $tabel;

        if ($tabel === 'auth' && $recordId) {
            $subjectType = 'users';
        }

        return $this->record(
            action: $this->legacyAction($aksi, $after),
            module: $module,
            description: $description,
            subjectType: $subjectType,
            subjectId: $recordId,
            old: $before,
            new: $after,
            metadata: $metadata,
            status: $status ?: $this->legacyStatus($aksi),
            actorType: $actorType,
            actorId: $actorType === 'system' ? null : (is_numeric($idUser) ? (int) $idUser : null)
        );
    }

    /**
     * Catat snapshot model tanpa menyalin atribut sensitif.
     */
    public function modelSnapshot(?Model $model): ?array
    {
        if (!$model) {
            return null;
        }

        return $this->sanitize($model->toArray());
    }

    public function sanitize(mixed $value, int $depth = 0): mixed
    {
        if ($depth > 10 || !is_array($value)) {
            return $value;
        }

        $clean = [];

        foreach ($value as $key => $item) {
            $normalizedKey = mb_strtolower((string) $key);

            if (in_array($normalizedKey, [
                'ip',
                'ua',
                'user_agent',
                'ip_address',
                '_token',
            ], true)) {
                continue;
            }

            if ($this->isSensitiveKey($normalizedKey)) {
                $clean[$key] = '[REDACTED]';
                continue;
            }

            $clean[$key] = $this->sanitize($item, $depth + 1);
        }

        return $clean;
    }

    public function legacyAction(string $description, ?array $after = null): string
    {
        $text = mb_strtolower($description);

        if (str_contains($text, 'regenerasi qr')) {
            return 'REGENERATE_QR';
        }

        if (str_contains($text, 'check_in')) {
            return 'CHECK_IN';
        }

        if (str_contains($text, 'check_out')) {
            return 'CHECK_OUT';
        }

        if (str_contains($text, 'input_data_mesin')) {
            return 'CREATE';
        }

        if (str_contains($text, 'ubah_data_mesin')) {
            return 'UPDATE';
        }

        if (str_contains($text, 'verifikasi')) {
            $status = (string) ($after['status_laporan'] ?? '');

            return in_array($status, ['ditolak_leader', 'perbaikan_ulang'], true)
                ? 'REJECT'
                : 'APPROVE';
        }

        if (str_contains($text, 'mengalihkan teknisi')) {
            return 'HANDOVER';
        }

        if (str_contains($text, 'mengambil laporan')) {
            return 'ASSIGN';
        }

        if (str_contains($text, 'konfirmasi password gagal')) {
            return 'PASSWORD_CONFIRM_FAILED';
        }

        if (str_contains($text, 'konfirmasi password berhasil')) {
            return 'PASSWORD_CONFIRM';
        }

        if (str_contains($text, 'login diblokir')) {
            return 'ACCOUNT_LOCKED';
        }

        if (str_contains($text, 'login gagal') || str_contains($text, 'login ditolak')) {
            return 'LOGIN_FAILED';
        }

        if (str_contains($text, 'login berhasil')) {
            return 'LOGIN';
        }

        if (str_contains($text, 'logout')) {
            return 'LOGOUT';
        }

        if (str_contains($text, 'import') || str_contains($text, 'impor')) {
            return 'IMPORT';
        }

        if (str_contains($text, 'export') || str_contains($text, 'ekspor')) {
            return 'EXPORT';
        }

        if (str_contains($text, 'pemindaian') || str_contains($text, 'scan qr')) {
            return 'SCAN_QR';
        }

        if (str_contains($text, 'pencarian mesin')) {
            return 'LOOKUP';
        }

        if (str_contains($text, 'mengarsipkan')) {
            return 'ARCHIVE';
        }

        if (str_contains($text, 'memulihkan')) {
            return 'RESTORE';
        }

        if (str_contains($text, 'menghapus')) {
            return 'DELETE';
        }

        if (
            str_contains($text, 'menambah')
            || str_contains($text, 'membuat')
        ) {
            return 'CREATE';
        }

        if (str_contains($text, 'export') || str_contains($text, 'ekspor')) {
            return 'EXPORT';
        }

        return 'UPDATE';
    }

    public function legacyModule(string $table, string $description): string
    {
        $text = mb_strtolower($description);

        if (str_contains($text, 'mengalihkan teknisi')) {
            return 'HANDOVER';
        }

        if (str_contains($text, 'mengambil laporan') || str_contains($text, 'perbaikan')) {
            return 'TEKNISI';
        }

        if (str_contains($text, 'verifikasi')) {
            return 'VERIFIKASI';
        }

        if (str_contains($text, 'data_mesin')) {
            return 'DATA_MESIN';
        }

        if (str_contains($text, 'check_in') || str_contains($text, 'check_out')) {
            return 'CHECK_IN';
        }

        return match ($table) {
            'auth' => 'AUTH',
            'users' => 'USER',
            'roles' => 'ROLE',
            'gedung' => 'GEDUNG',
            'line_produksi' => 'LINE',
            'shifts' => 'SHIFT',
            'jadwal_rotasi_shift', 'anggota_jadwal_rotasi' => 'ROTASI_SHIFT',
            'mesin' => 'MESIN',
            'pengaturan_nik' => 'USER',
            'laporan_kerusakan' => 'LAPORAN',
            'sesi_shift_operator' => 'CHECK_IN',
            'data_mesin_per_jam' => 'DATA_MESIN',
            'teknisi_lines', 'operator_lines', 'leader_lines',
            'maintenance_support_lines', 'data_entry_lines' => 'USER',
            default => $table !== '' ? mb_strtoupper($table) : 'SYSTEM',
        };
    }

    public function legacyActorType(string $description): string
    {
        return str_contains(mb_strtolower($description), 'otomatis')
            ? 'system'
            : 'user';
    }

    public function legacyStatus(string $description): string
    {
        $text = mb_strtolower($description);

        return (
            str_contains($text, 'gagal')
            || str_contains($text, 'diblokir')
            || str_contains($text, 'login ditolak')
        ) ? 'failed' : 'success';
    }

    public function legacyDescription(string $description): string
    {
        return match ($description) {
            'check_in_operator' => 'Operator melakukan Check In.',
            'check_out_manual' => 'Operator melakukan Check Out.',
            'check_out_otomatis' => 'Sistem melakukan Check Out otomatis.',
            'input_data_mesin_per_jam' => 'Operator mengisi data mesin per jam.',
            'ubah_data_mesin_per_jam' => 'Operator mengubah data mesin per jam.',
            default => $description,
        };
    }

    private function resolveActor(?int $actorId): ?User
    {
        $actorId = $actorId ?? Auth::id();

        if (!$actorId) {
            return null;
        }

        return User::withTrashed()
            ->with('role')
            ->where('id_user', $actorId)
            ->first();
    }

    private function isSensitiveKey(string $key): bool
    {
        if (in_array($key, ['token', 'secret'], true)) {
            return true;
        }

        return str_contains($key, 'password')
            || str_contains($key, 'session')
            || str_ends_with($key, '_token')
            || str_contains($key, 'remember_token')
            || str_contains($key, 'api_token');
    }
}
