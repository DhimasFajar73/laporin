<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index()
    {
        // Mengambil semua notifikasi user yang login, diurutkan dari terbaru, dengan paginasi 10 per halaman
        $notifications = auth()->user()->notifications()->paginate(10);
        
        // (Opsional) Tandai semua notifikasi sebagai dibaca saat halaman ini dibuka
        // Hapus tanda komentar di bawah jika ingin notifikasi otomatis hilang tanda "belum dibaca" saat halaman dibuka.
        
        // auth()->user()->unreadNotifications->markAsRead();

        return view('notifications.index', compact('notifications'));
    }
}