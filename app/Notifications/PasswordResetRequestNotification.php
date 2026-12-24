<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * Sengaja tidak memakai antrean: permintaan harus tetap sampai
 * walaupun queue worker sedang tidak berjalan.
 */
class PasswordResetRequestNotification extends Notification
{
    public function __construct(
        public User $pemohon
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'reset_user_id' => $this->pemohon->id_user,
            'pesan' => "{$this->pemohon->nama_user} ({$this->pemohon->nik}) meminta reset password. "
                . 'Pastikan identitasnya sebelum memberikan password sementara.',
        ];
    }
}
