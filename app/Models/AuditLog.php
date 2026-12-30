<?php

namespace App\Models;

use App\Support\AuditLogPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class AuditLog extends Model
{
    protected $table = 'audit_logs';

    protected $primaryKey = 'id_log';

    protected $fillable = [
        'user_id',
        'actor_type',
        'actor_name',
        'actor_role',
        'action',
        'module',
        'description',
        'subject_type',
        'subject_id',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
        'status',
        'metadata',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'metadata' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Audit log bersifat append-only dan tidak boleh diubah.');
        });

        static::deleting(function (): never {
            throw new LogicException('Audit log bersifat append-only dan tidak boleh dihapus.');
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id_user')
            ->withTrashed();
    }

    public function scopeSuccess(Builder $query): Builder
    {
        return $query->where('status', 'success');
    }

    public function scopeFailed(Builder $query): Builder
    {
        return $query->where('status', 'failed');
    }

    public function actionLabel(): string
    {
        return AuditLogPresenter::actionLabel($this->action);
    }

    public function moduleLabel(): string
    {
        return AuditLogPresenter::moduleLabel($this->module);
    }

    public function statusLabel(): string
    {
        return AuditLogPresenter::statusLabel($this->status);
    }

    public function actorTypeLabel(): string
    {
        return AuditLogPresenter::actorTypeLabel($this->actor_type);
    }

    public function subjectLabel(): string
    {
        return AuditLogPresenter::subjectLabel($this);
    }

    public function actorName(): string
    {
        return $this->actor_name
            ?: ($this->user?->nama_user ?? 'Sistem');
    }

    public function actorRole(): string
    {
        return $this->actor_role
            ?: ($this->user?->role?->nama_role ?? '-');
    }
}
