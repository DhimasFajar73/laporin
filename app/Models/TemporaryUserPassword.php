<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TemporaryUserPassword extends Model
{
    protected $table = 'temporary_user_passwords';

    protected $fillable = [
        'id_user',
        'created_by',
        'password_encrypted',
    ];

    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'id_user',
            'id_user'
        );
    }

    public function importer(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by',
            'id_user'
        );
    }
}