import Chart from 'chart.js/auto';
window.Chart = Chart;

import './bootstrap';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
import { initChat } from './chat';
import { initShell } from './shell';
import { initDashboard } from './dashboard';
import { initLaporan } from './laporan';
import { initKerja } from './kerja';
import { initMesin } from './mesin';
import { initUsers } from './users';
import { initJadwal } from './jadwal';
import { initMaster } from './master';
import { initGerak, lepasToast } from './gerak';

window.Pusher = Pusher;

const meta = document.querySelector('meta[name="csrf-token"]');

// Didahulukan supaya menu tetap jalan walau koneksi realtime bermasalah.
initShell();
initDashboard();
initLaporan();
initKerja();
initMesin();
// Sebelum initUsers(), yang bisa langsung membuka panel.
initJadwal();
initUsers();
initMaster();
initGerak();

window.Echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST,
    wsPort: Number(import.meta.env.VITE_REVERB_PORT ?? 8080),
    wssPort: Number(import.meta.env.VITE_REVERB_PORT ?? 8080),
    forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'http') === 'https',
    enabledTransports: ['ws', 'wss'],
    authEndpoint: '/broadcasting/auth',
    auth: { headers: { 'X-CSRF-TOKEN': meta?.content ?? '' } },
});

/* ============================================================ */
/* HELPER: Escape HTML (cegah XSS dari event realtime)          */
/* ============================================================ */
function escapeHtml(str) {
    const span = document.createElement('span');
    span.textContent = str ?? '';
    return span.innerHTML;
}

/* ============================================================ */
/* REALTIME STATS REFRESH — debounce                            */
/* Agar event storm tidak membanjiri server                     */
/* ============================================================ */
let realtimeTimer = null;

function refreshStatsDebounced() {
    clearTimeout(realtimeTimer);

    realtimeTimer = setTimeout(() => {
        fetch('/dashboard/realtime', {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
        })
            .then((r) => r.json())
            .then((data) => {
                const s = data.stats ?? {};
                const map = {
                    total:    'total_laporan',
                    menunggu: 'menunggu',
                    proses:   'proses',
                    selesai:  'selesai',
                    mesin:    'mesin',
                };

                Object.entries(map).forEach(([key, statKey]) => {
                    const el = document.getElementById('stat-' + key);
                    if (el) el.textContent = s[statKey] ?? 0;
                });
            })
            .catch(() => {});
    }, 400);
}

/* ============================================================ */
/* SUBSCRIBE KE CHANNEL PRIVAT (guard dobel)                    */
/* ============================================================ */
const currentUserId = document.querySelector('meta[name="user-id"]')?.content;

if (currentUserId && !window.__laporinSubscribed) {
    window.__laporinSubscribed = true;

    window.Echo.private(`laporin.user.${currentUserId}`).listen('.laporan.updated', (event) => {
        const title  = event?.laporan?.nomor_tiket ?? 'Laporan';
        const status = event?.laporan?.status_label ?? event?.laporan?.status ?? '';

        const root = document.getElementById('toast-root');
        if (root) {
            const el = document.createElement('div');
            el.className = 'toast';
            el.innerHTML = `
                <div>
                    <strong>Update Laporan</strong>
                    <div>${escapeHtml(title)} · ${escapeHtml(status)}</div>
                </div>
            `;
            root.appendChild(el);
            setTimeout(() => lepasToast(el), 4500);
        }

        if (document.querySelector('[data-realtime-dashboard]')) {
            refreshStatsDebounced();
        }
    });
}

initChat();

/* ============================================================ */
/* WEB PUSH BROWSER (tanpa auto-prompt izin)                    */
/* ============================================================ */
(function initWebPushSettings() {
    const section = document.getElementById('notification-channels');

    if (!section || section.dataset.webpushEnabled !== '1') {
        return;
    }

    const statusEl = document.getElementById('webpush-status');
    const enableBtn = document.getElementById('webpush-enable-btn');
    const csrfToken = meta?.content ?? '';
    const publicKey = section.dataset.vapidPublicKey || '';
    const subscribeUrl = section.dataset.webpushSubscribeUrl || '';
    const supported = 'serviceWorker' in navigator
        && 'PushManager' in window
        && 'Notification' in window;

    const setStatus = (message, tone = 'info') => {
        if (!statusEl) return;

        statusEl.textContent = message;
        statusEl.className = 'mt-3 text-xs font-medium ' + (
            tone === 'success' ? 'text-emerald-600'
                : tone === 'error' ? 'text-red-600'
                    : tone === 'warning' ? 'text-amber-600'
                        : 'text-slate-500'
        );
    };

    const urlBase64ToUint8Array = (base64String) => {
        const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
        const base64 = (base64String + padding)
            .replace(/-/g, '+')
            .replace(/_/g, '/');
        const raw = window.atob(base64);
        const output = new Uint8Array(raw.length);

        for (let i = 0; i < raw.length; i += 1) {
            output[i] = raw.charCodeAt(i);
        }

        return output;
    };

    // Sama dengan endpoint_hash di server; dipakai mencocokkan browser ini
    // dengan daftar perangkat milik akun yang sedang masuk.
    const endpointHash = async (endpoint) => {
        const digest = await window.crypto.subtle.digest('SHA-256', new TextEncoder().encode(endpoint));

        return Array.from(new Uint8Array(digest))
            .map((byte) => byte.toString(16).padStart(2, '0'))
            .join('');
    };

    const registeredHashes = Array.from(document.querySelectorAll('.js-webpush-delete'))
        .map((button) => button.dataset.endpointHash);

    const registerWorker = () => navigator.serviceWorker.register('/sw.js', { scope: '/' });

    if (!supported) {
        if (enableBtn) enableBtn.disabled = true;
        setStatus('Browser ini belum mendukung Web Push. Notifikasi database tetap tersedia.', 'warning');
        return;
    }

    // Registrasi service worker tidak meminta izin notifikasi.
    registerWorker().catch(() => {});

    // Tampilkan status izin/perangkat tanpa memicu prompt otomatis.
    const showExistingStatus = () => {
        if (Notification.permission === 'denied') {
            setStatus('Izin notifikasi browser sedang ditolak. Aktifkan dari pengaturan situs lalu muat ulang halaman.', 'warning');
            return;
        }

        if (Notification.permission === 'default') {
            setStatus('Izin notifikasi belum diberikan. Tekan tombol Aktifkan untuk meminta izin.', 'info');
            return;
        }

        navigator.serviceWorker.getRegistration('/')
            .then(async (registration) => {
                const subscription = await registration?.pushManager?.getSubscription?.();

                if (subscription && registeredHashes.includes(await endpointHash(subscription.endpoint))) {
                    setStatus('Browser ini sudah berlangganan Web Push. Notifikasi dapat diterima saat situs tertutup.', 'success');
                } else {
                    setStatus('Izin browser sudah diberikan, tetapi notifikasi untuk akun Anda belum aktif di perangkat ini. Tekan tombol Aktifkan.', 'info');
                }
            })
            .catch(() => {
                setStatus('Izin browser sudah diberikan. Tekan tombol Aktifkan untuk mendaftarkan perangkat ini.', 'info');
            });
    };

    showExistingStatus();

    if (enableBtn) {
        enableBtn.addEventListener('click', async () => {
            enableBtn.disabled = true;
            setStatus('Meminta izin notifikasi...', 'info');

            try {
                if (!publicKey) {
                    throw new Error('Kunci VAPID publik belum tersedia.');
                }

                let permission = Notification.permission;

                if (permission === 'default') {
                    permission = await Notification.requestPermission();
                }

                if (permission !== 'granted') {
                    setStatus('Izin notifikasi ditolak atau belum diberikan. Notifikasi database tetap tersedia.', 'error');
                    enableBtn.disabled = false;
                    return;
                }

                await registerWorker();
                const registration = await navigator.serviceWorker.ready;
                let subscription = await registration.pushManager.getSubscription();

                if (!subscription) {
                    subscription = await registration.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: urlBase64ToUint8Array(publicKey),
                    });
                }

                const json = subscription.toJSON();
                const contentEncoding = (window.PushManager?.supportedContentEncodings?.[0]) || 'aes128gcm';

                const response = await fetch(subscribeUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        endpoint: json.endpoint,
                        keys: {
                            p256dh: json.keys?.p256dh,
                            auth: json.keys?.auth,
                        },
                        contentEncoding: contentEncoding,
                    }),
                });

                const data = await response.json().catch(() => ({}));

                if (!response.ok) {
                    throw new Error(data.message || 'Gagal menyimpan subscription Web Push.');
                }

                setStatus('Web Push aktif di browser ini. Memuat ulang...', 'success');
                window.location.reload();
            } catch (error) {
                setStatus(error?.message || 'Gagal mengaktifkan Web Push di browser ini.', 'error');
                enableBtn.disabled = false;
            }
        });
    }

    document.querySelectorAll('.js-webpush-delete').forEach((button) => {
        button.addEventListener('click', async () => {
            const url = button.dataset.url;

            if (!url) return;

            button.disabled = true;

            try {
                // Jika perangkat yang dihapus adalah browser ini, lepaskan juga
                // subscription lokal berdasarkan pencocokan hash endpoint.
                try {
                    const registration = await navigator.serviceWorker.getRegistration('/');
                    const subscription = await registration?.pushManager?.getSubscription?.();

                    if (subscription && button.dataset.endpointHash && window.crypto?.subtle) {
                        if (await endpointHash(subscription.endpoint) === button.dataset.endpointHash) {
                            await subscription.unsubscribe().catch(() => {});
                        }
                    }
                } catch (error) {
                    // Pembersihan lokal opsional; penghapusan server tetap dijalankan.
                }

                const response = await fetch(url, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                const data = await response.json().catch(() => ({}));

                if (!response.ok) {
                    throw new Error(data.message || 'Gagal menghapus perangkat Web Push.');
                }

                window.location.reload();
            } catch (error) {
                setStatus(error?.message || 'Gagal menghapus perangkat Web Push.', 'error');
                button.disabled = false;
            }
        });
    });
})();