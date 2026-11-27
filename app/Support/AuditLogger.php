<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Request;

class AuditLogger
{
    public static function write(
        string $aksi, 
        ?string $tabel = null, 
        $recordId = null, 
        $before = null, 
        $after = null,
        $idUser = null // Tambahkan parameter opsional ini
    ): AuditLog {
        
        // Tentukan ID User (dari parameter, atau dari session auth)
        $userId = $idUser ?? auth()->id();

        // PENGAMAN: Pastikan user benar-benar ada di database
        // (Termasuk mengecek user yang sudah di-soft delete)
        if ($userId !== null) {
            $userExists = User::withTrashed()->where('id_user', $userId)->exists();
            if (!$userExists) {
                $userId = null; // Cegah error FK dengan mengubahnya ke null
            }
        }

        return AuditLog::create([
            'id_user' => $userId,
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