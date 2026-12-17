<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\User;

/*
| Realtime hanya diterima pemilik akun yang bersangkutan. Penerima event
| ditentukan di App\Events\LaporanUpdated::broadcastOn() berdasarkan
| kepemilikan/penempatan aktif laporan dan permission pengguna.
*/
Broadcast::channel('laporin.user.{id}', function (User $user, $id) {
    return $user->status_aktif === true && (int) $user->id_user === (int) $id;
});
