<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Menampilkan daftar semua notifikasi milik user yang sedang login.
     */
    public function index()
    {
        // Mengambil notifikasi dengan paginasi (10 per halaman)
        $notifications = auth()->user()->notifications()->paginate(10);

        // (Opsional) Jika Anda ingin semua notifikasi otomatis bertanda "sudah dibaca" 
        // saat halaman ini dibuka, hapus komentar di bawah ini:
        // auth()->user()->unreadNotifications->markAsRead();

        return view('notifications.index', compact('notifications'));
    }
}