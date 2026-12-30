<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Standarkan tabel audit lama tanpa membuat tabel audit kedua.
     *
     * Kolom lama dipertahankan datanya melalui rename, lalu dilengkapi
     * snapshot aktor, status, metadata, dan modul/aksi yang konsisten.
     */
    public function up(): void
    {
        if (Schema::hasColumn('audit_logs', 'id_user')) {
            Schema::table('audit_logs', function (Blueprint $table) {
                $table->renameColumn('id_user', 'user_id');
                $table->renameColumn('aksi', 'action');
                $table->renameColumn('tabel', 'module');
                $table->renameColumn('record_id', 'subject_id');
                $table->renameColumn('nilai_sebelum', 'old_values');
                $table->renameColumn('nilai_sesudah', 'new_values');
            });
        }

        Schema::table('audit_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('audit_logs', 'actor_type')) {
                $table->string('actor_type', 20)->default('user')->after('user_id');
            }
            if (!Schema::hasColumn('audit_logs', 'actor_name')) {
                $table->string('actor_name', 120)->nullable()->after('actor_type');
            }
            if (!Schema::hasColumn('audit_logs', 'actor_role')) {
                $table->string('actor_role', 100)->nullable()->after('actor_name');
            }
            if (!Schema::hasColumn('audit_logs', 'description')) {
                $table->string('description', 500)->nullable()->after('action');
            }
            if (!Schema::hasColumn('audit_logs', 'subject_type')) {
                $table->string('subject_type', 80)->nullable()->after('subject_id');
            }
            if (!Schema::hasColumn('audit_logs', 'status')) {
                $table->string('status', 20)->default('success')->after('user_agent');
            }
            if (!Schema::hasColumn('audit_logs', 'metadata')) {
                $table->json('metadata')->nullable()->after('status');
            }

            if (!Schema::hasIndex('audit_logs', 'idx_audit_created_at')) {
                $table->index('created_at', 'idx_audit_created_at');
            }
            if (!Schema::hasIndex('audit_logs', 'idx_audit_status_time')) {
                $table->index(['status', 'created_at'], 'idx_audit_status_time');
            }
            if (!Schema::hasIndex('audit_logs', 'idx_audit_subject')) {
                $table->index(['subject_type', 'subject_id'], 'idx_audit_subject');
            }
        });

        $users = DB::table('users')
            ->leftJoin('roles', 'roles.id_role', '=', 'users.id_role')
            ->get([
                'users.id_user',
                'users.nama_user',
                'roles.nama_role',
            ])
            ->keyBy('id_user');

        // Hanya baris yang belum pernah distandarkan (actor_name masih null)
        // agar migrasi aman dijalankan ulang setelah kegagalan sebagian.
        DB::table('audit_logs')
            ->whereNull('actor_name')
            ->chunkById(200, function ($rows) use ($users) {
                foreach ($rows as $row) {
                    $old = $this->decodeJson($row->old_values);
                    $new = $this->decodeJson($row->new_values);

                    $old = $this->scrub($old);
                    $new = $this->scrub($new);

                    $legacyAction = (string) ($row->action ?? '');
                    $legacyModule = (string) ($row->module ?? '');

                    $status = $this->legacyStatus($legacyAction);
                    $actorType = $this->legacyActorType($legacyAction);
                    $action = $this->legacyActionCode($legacyAction, $new);
                    $module = $this->legacyModuleCode($legacyModule, $legacyAction);
                    $description = $this->legacyDescription($legacyAction);

                    $user = $row->user_id
                        ? $users->get((int) $row->user_id)
                        : null;

                    $actorName = $actorType === 'system'
                        ? 'Sistem'
                        : ($user?->nama_user ?? ($legacyModule === 'auth' ? 'Tamu' : null));

                    $actorRole = $actorType === 'system'
                        ? 'Sistem'
                        : ($user?->nama_role ?? ($legacyModule === 'auth' ? 'Tamu' : null));

                    $subjectType = $row->subject_id
                        ? ($legacyModule === 'auth' ? 'users' : $row->module)
                        : null;

                    $metadata = [];

                    if ($actorType === 'system') {
                        $metadata['process'] = $legacyAction === 'check_out_otomatis'
                            ? 'auto_checkout'
                            : 'system';
                    }

                    DB::table('audit_logs')
                        ->where('id_log', $row->id_log)
                        ->update([
                            'actor_type' => $actorType,
                            'actor_name' => $actorName,
                            'actor_role' => $actorRole,
                            'action' => $action,
                            'module' => $module,
                            'description' => $description,
                            'subject_type' => $subjectType,
                            'status' => $status,
                            'old_values' => $this->encodeJson($old),
                            'new_values' => $this->encodeJson($new),
                            'metadata' => $metadata === []
                                ? null
                                : $this->encodeJson($metadata),
                        ]);
                }
            }, 'id_log');
    }

    public function down(): void
    {
        DB::table('audit_logs')->update([
            'action' => DB::raw('COALESCE(description, action)'),
        ]);

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropIndex('idx_audit_created_at');
            $table->dropIndex('idx_audit_status_time');
            $table->dropIndex('idx_audit_subject');
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropColumn([
                'actor_type',
                'actor_name',
                'actor_role',
                'description',
                'subject_type',
                'status',
                'metadata',
            ]);
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->renameColumn('user_id', 'id_user');
            $table->renameColumn('action', 'aksi');
            $table->renameColumn('module', 'tabel');
            $table->renameColumn('subject_id', 'record_id');
            $table->renameColumn('old_values', 'nilai_sebelum');
            $table->renameColumn('new_values', 'nilai_sesudah');
        });
    }

    private function legacyActionCode(string $description, array $new): string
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
            $status = (string) ($new['status_laporan'] ?? '');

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

        if (str_contains($text, 'regenerasi')) {
            return 'REGENERATE_QR';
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
            || str_contains($text, 'memberikan')
        ) {
            return str_contains($text, 'memberikan role') ? 'UPDATE' : 'CREATE';
        }

        if (
            str_contains($text, 'mengubah')
            || str_contains($text, 'memperbarui')
            || str_contains($text, 'mengaktifkan')
            || str_contains($text, 'menonaktifkan')
            || str_contains($text, 'menutup')
            || str_contains($text, 'sinkronisasi')
        ) {
            return 'UPDATE';
        }

        return 'UPDATE';
    }

    private function legacyModuleCode(string $table, string $description): string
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

    private function legacyActorType(string $description): string
    {
        $text = mb_strtolower($description);

        return str_contains($text, 'otomatis') ? 'system' : 'user';
    }

    private function legacyStatus(string $description): string
    {
        $text = mb_strtolower($description);

        return (
            str_contains($text, 'gagal')
            || str_contains($text, 'diblokir')
            || str_contains($text, 'login ditolak')
            || str_contains($text, 'konfirmasi password gagal')
        ) ? 'failed' : 'success';
    }

    private function legacyDescription(string $description): string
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

    private function decodeJson(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (!is_string($value) || trim($value) === '') {
            return [];
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : [];
    }

    private function encodeJson(mixed $value): ?string
    {
        if ($value === null || $value === []) {
            return null;
        }

        return json_encode(
            $value,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
    }

    private function scrub(mixed $value, int $depth = 0): mixed
    {
        if ($depth > 8 || !is_array($value)) {
            return $value;
        }

        $clean = [];

        foreach ($value as $key => $item) {
            $normalizedKey = mb_strtolower((string) $key);

            if ($this->isSensitiveKey($normalizedKey)) {
                $clean[$key] = '[REDACTED]';
                continue;
            }

            if (in_array($normalizedKey, ['ip', 'ua', 'user_agent', 'ip_address'], true)) {
                continue;
            }

            $clean[$key] = $this->scrub($item, $depth + 1);
        }

        return $clean;
    }

    private function isSensitiveKey(string $key): bool
    {
        if (
            $key === 'token'
            || $key === '_token'
            || $key === 'session_id'
            || $key === 'secret'
        ) {
            return true;
        }

        return str_contains($key, 'password')
            || str_ends_with($key, '_token')
            || str_contains($key, 'remember_token')
            || str_contains($key, 'api_token');
    }
};
