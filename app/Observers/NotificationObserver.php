<?php

namespace App\Observers;

use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Cache;

class NotificationObserver
{
    public function created(DatabaseNotification $notification): void
    {
        $this->invalidate($notification);
    }

    public function updated(DatabaseNotification $notification): void
    {
        $this->invalidate($notification);
    }

    public function deleted(DatabaseNotification $notification): void
    {
        $this->invalidate($notification);
    }

    protected function invalidate(DatabaseNotification $notification): void
    {
        $userId = $notification->notifiable_id;
        Cache::forget("notif.list.{$userId}");
        Cache::forget("notif.unread.{$userId}");
    }
}