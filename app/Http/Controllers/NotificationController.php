<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $filter = $request->input('filter', 'semua');

        $query = $user->notifications()->latest();

        if ($filter === 'belum') {
            $query->whereNull('read_at');
        } elseif ($filter === 'sudah') {
            $query->whereNotNull('read_at');
        }

        $notifications = $query->paginate(10)->withQueryString();
        $unreadCount = $user->unreadNotifications()->count();

        return view('notifications.index', compact('notifications', 'filter', 'unreadCount'));
    }

    public function markAllRead(Request $request)
    {
        $user = $request->user();
        $user->unreadNotifications()->update(['read_at' => now()]);

        // Invalidate cache
        Cache::forget("notif.list.{$user->id_user}");
        Cache::forget("notif.unread.{$user->id_user}");

        return back()->with('success', 'Semua notifikasi telah ditandai sebagai dibaca.');
    }
}