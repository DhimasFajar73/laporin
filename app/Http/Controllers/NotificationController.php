<?php

namespace App\Http\Controllers;

use App\Models\LaporanKerusakan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $aktif = in_array($request->input('filter'), ['belum', 'sudah'], true) ? $request->input('filter') : '';
        $cari = $request->input('search');
        $cari = is_string($cari) ? mb_strtolower(trim($cari)) : '';

        $dasar = fn () => $user->notifications()->when($cari !== '', function ($query) use ($cari) {
            // JSON di MySQL membedakan huruf besar dan kecil.
            $kolom = $query->getQuery()->getGrammar()->wrap('data->pesan');
            $tiket = $query->getQuery()->getGrammar()->wrap('data->nomor_tiket');

            $query->where(fn ($q) => $q
                ->whereRaw("LOWER({$kolom}) LIKE ?", ["%{$cari}%"])
                ->orWhereRaw("LOWER({$tiket}) LIKE ?", ["%{$cari}%"]));
        });

        $notifications = $dasar()
            ->when($aktif === 'belum', fn ($q) => $q->whereNull('read_at'))
            ->when($aktif === 'sudah', fn ($q) => $q->whereNotNull('read_at'))
            ->paginate(20)
            ->withQueryString();

        $semua = $dasar()->count();
        $belum = $dasar()->whereNull('read_at')->count();

        return view('notifications.index', [
            'daftar' => $notifications,
            'belum' => $user->unreadNotifications()->count(),
            'tab' => [
                'param' => 'filter',
                'label' => 'Notifikasi',
                'aktif' => $aktif,
                'bawaan' => '',
                'opsi' => [
                    ['nilai' => '', 'label' => 'Semua', 'jumlah' => $semua],
                    ['nilai' => 'belum', 'label' => 'Belum dibaca', 'jumlah' => $belum],
                    ['nilai' => 'sudah', 'label' => 'Sudah dibaca', 'jumlah' => $semua - $belum],
                ],
            ],
        ]);
    }

    /**
     * Menandai satu notifikasi tanpa membukanya.
     */
    public function markRead(Request $request, string $id): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $user->notifications()->findOrFail($id)->markAsRead();

        return $request->expectsJson()
            ? response()->json(['belum' => $user->unreadNotifications()->count()])
            : back();
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $user = $request->user();
        $user->unreadNotifications()->update(['read_at' => now()]);

        // Update massal tidak memicu NotificationObserver, jadi cache lonceng
        // harus dibersihkan di sini.
        Cache::forget("notif.list.{$user->id_user}");
        Cache::forget("notif.unread.{$user->id_user}");

        return back()->with('success', 'Semua notifikasi telah ditandai sebagai dibaca.');
    }

    /**
     * Membuka satu notifikasi dari lonceng atau halaman notifikasi.
     */
    public function read(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        $resetUserId = $notification->data['reset_user_id'] ?? null;

        if ($resetUserId) {
            return $this->redirectToPasswordReset($request, (int) $resetUserId);
        }

        if (!empty($notification->data['akun_ceo']) && $request->user()->hasPermission('audit.read')) {
            return redirect()->route('system.audit-log.index');
        }

        $laporanId = $notification->data['laporan_id'] ?? null;

        return $laporanId
            ? $this->redirectToLaporan($request, (int) $laporanId)
            : redirect()->route('notifications.index');
    }

    /**
     * Tujuan tautan dari Telegram dan Web Push, yang hanya mengenal laporannya.
     */
    public function laporan(Request $request, int $laporan): RedirectResponse
    {
        $request->user()
            ->unreadNotifications()
            ->where('data->laporan_id', $laporan)
            ->get()
            ->each
            ->markAsRead();

        return $this->redirectToLaporan($request, $laporan);
    }

    private function redirectToPasswordReset(Request $request, int $userId): RedirectResponse
    {
        $pemohon = User::find($userId);

        if ($pemohon && $request->user()->hasPermission('user.update')) {
            return redirect()->to(route('master.users.edit', $pemohon) . '#reset-password');
        }

        return redirect()->route('notifications.index')->with(
            'warning',
            'Data pengguna ini sudah tidak dapat Anda buka.'
        );
    }

    /**
     * Akses ke laporan bisa berubah setelah notifikasi dikirim, misalnya tiket
     * sudah diambil atau dialihkan ke teknisi lain. Pengguna diberi penjelasan,
     * bukan halaman 403/404.
     */
    private function redirectToLaporan(Request $request, int $laporanId): RedirectResponse
    {
        $user = $request->user();
        $laporan = LaporanKerusakan::find($laporanId);

        // Daftar permission ini mengikuti middleware route `laporan.show`.
        $bolehDibuka = $laporan
            && $user->hasAnyPermission([
                'laporan.history',
                'laporan.verify',
                'laporan.queue',
                'dashboard.analytics',
            ])
            && $user->can('view', $laporan);

        if ($bolehDibuka) {
            return redirect()->route('laporan.show', $laporanId);
        }

        return redirect()->route('notifications.index')->with(
            'warning',
            'Laporan ini sudah tidak dapat Anda buka. Kemungkinan laporan sudah ditangani atau dialihkan ke teknisi lain.'
        );
    }
}
