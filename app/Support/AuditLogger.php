<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Request;

class AuditLogger
{
    public static function write(string $aksi, ?string $tabel = null, $recordId = null, $before = null, $after = null): AuditLog
    {
        return AuditLog::create([
            'id_user' => auth()->id(),
            'aksi' => $aksi,
            'tabel' => $tabel,
            'record_id' => $recordId,
            'nilai_sebelum' => $before,
            'nilai_sesudah' => $after,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
    }
}
