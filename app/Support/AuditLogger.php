<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Services\AuditLogService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuditLogger
{
    /**
     * API utama untuk pencatatan audit terstruktur.
     */
    public static function record(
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
        return app(AuditLogService::class)->record(
            action: $action,
            module: $module,
            description: $description,
            subjectType: $subjectType,
            subjectId: $subjectId,
            old: $old,
            new: $new,
            metadata: $metadata,
            status: $status,
            actorType: $actorType,
            actorId: $actorId,
            actorName: $actorName,
            actorRole: $actorRole,
            request: $request,
        );
    }

    /**
     * API lama tetap didukung agar modul yang sudah berjalan tidak rusak.
     */
    public static function write(
        string $aksi,
        ?string $tabel = null,
        mixed $recordId = null,
        mixed $before = null,
        mixed $after = null,
        mixed $idUser = null,
        array $metadata = [],
        ?string $status = null
    ): AuditLog {
        return app(AuditLogService::class)->write(
            aksi: $aksi,
            tabel: $tabel,
            recordId: $recordId,
            before: $before,
            after: $after,
            idUser: $idUser,
            metadata: $metadata,
            status: $status,
        );
    }

    public static function snapshot(?Model $model): ?array
    {
        return app(AuditLogService::class)->modelSnapshot($model);
    }
}
