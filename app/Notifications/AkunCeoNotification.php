<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** Tanpa antrean, supaya CEO tetap dikabari walaupun queue worker sedang tidak berjalan. */
class AkunCeoNotification extends Notification
{
    public function __construct(
        public string $pesan
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['akun_ceo' => true, 'pesan' => $this->pesan];
    }
}
