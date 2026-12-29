import './bootstrap';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
import { confirmDialog, toast } from './laporan';
import { initChat } from './chat';
import { initShell } from './shell';
import { initDashboard } from './dashboard';
import { initLaporan } from './laporan';
import { initKerja } from './kerja';
import { initMesin } from './mesin';
import { initProduksi } from './produksi';
import { initImpor } from './impor';
import { initUsers } from './users';
import { initJadwal } from './jadwal';
import { initMaster } from './master';
import { initAkun } from './akun';
import { initPesan } from './pesan';
import { initMasuk } from './masuk';
import { initGerak, lepasToast } from './gerak';
import { initGrafik } from './grafik';
import { initJamDunia } from './jam-dunia';
import { initPemilih } from './pemilih';
import { initTampilan } from './tampilan';

window.Pusher = Pusher;

const meta = document.querySelector('meta[name="csrf-token"]');

// Didahulukan supaya menu tetap jalan walau koneksi realtime bermasalah.
initShell();
initTampilan();
initJamDunia();
initDashboard();
initGrafik();
initLaporan();
initKerja();
initMesin();
initProduksi();
initImpor();
// Sebelum initUsers(), yang bisa langsung membuka panel.
initJadwal();
initUsers();
initMaster();
initAkun();
initMasuk();
initPemilih();
initGerak();

// Halaman dibuka lewat proxy HTTPS sedangkan Reverb tanpa TLS (`php artisan https:lokal`): realtime lewat alamat yang sama.
const lewatProxy = location.protocol === 'https:' && import.meta.env.VITE_REVERB_SCHEME !== 'https';
const portReverb = lewatProxy ? Number(location.port || 443) : Number(import.meta.env.VITE_REVERB_PORT ?? 8080);

// Hanya untuk yang sudah masuk dan bila server realtime dipakai; selain itu halaman memeriksa pembaruan berkala.
if (document.querySelector('meta[name="realtime"]')) window.Echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: lewatProxy ? location.hostname : import.meta.env.VITE_REVERB_HOST,
    wsPort: portReverb,
    wssPort: portReverb,
    forceTLS: lewatProxy || (import.meta.env.VITE_REVERB_SCHEME ?? 'http') === 'https',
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

    window.Echo?.private(`laporin.user.${currentUserId}`).listen('.laporan.updated', (event) => {
        const title  = event?.laporan?.nomor_tiket ?? 'Laporan';
        const status = event?.laporan?.status_label ?? event?.laporan?.status ?? '';

        // Pelakunya sendiri sudah mendapat pesan "Berhasil!" setelah halaman dimuat ulang.
        const sendiri = String(event?.id_pelaku ?? '') === currentUserId;
        const root = document.getElementById('toast-root');
        if (root && !sendiri) {
            const el = document.createElement('div');
            el.className = 'toast';
            el.innerHTML = `
                <div>
                    <strong>Update Laporan</strong>
                    <div>${escapeHtml(title)} · ${escapeHtml(status)}</div>
                </div>
            `;
            root.appendChild(el);
            setTimeout(() => lepasToast(el), 6000);
        }

        if (document.querySelector('[data-realtime-dashboard]')) {
            refreshStatsDebounced();
        }
    });
}

initChat();
initPesan();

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
    const others = document.getElementById('webpush-lain');
    const publicKey = section.dataset.vapidPublicKey || '';
    const subscribeUrl = section.dataset.webpushSubscribeUrl || '';
    const supported = 'serviceWorker' in navigator
        && 'PushManager' in window
        && 'Notification' in window;

    // Alamat hapus milik browser ini; null berarti belum terdaftar untuk akun ini.
    let ownUrl = null;

    const setStatus = (message, isError = false) => {
        statusEl.textContent = message;
        statusEl.classList.toggle('awas', isError);
    };

    const show = (message = null, isError = false) => {
        enableBtn.checked = ownUrl !== null;
        setStatus(message ?? (ownUrl
            ? 'Kabar dan pesan baru muncul walau LaporIN sedang tidak dibuka.'
            : 'Nyalakan supaya kabar dan pesan baru muncul walau LaporIN tidak dibuka.'), isError);
    };

    const request = async (url, method, body) => {
        const response = await fetch(url, {
            method,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': meta?.content ?? '',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: body && JSON.stringify(body),
        });
        const data = await response.json().catch(() => ({}));

        // 404 saat menghapus berarti perangkatnya memang sudah tidak terdaftar.
        if (!response.ok && !(method === 'DELETE' && response.status === 404)) {
            throw new Error(data.message || 'Belum tersimpan. Coba lagi.');
        }

        return data;
    };

    const urlBase64ToUint8Array = (base64String) => {
        const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
        const raw = window.atob((base64String + padding).replace(/-/g, '+').replace(/_/g, '/'));

        return Uint8Array.from(raw, (char) => char.charCodeAt(0));
    };

    // Sama dengan endpoint_hash di server; dipakai mencocokkan browser ini
    // dengan daftar perangkat milik akun yang sedang masuk.
    const endpointHash = async (endpoint) => {
        const digest = await window.crypto.subtle.digest('SHA-256', new TextEncoder().encode(endpoint));

        return Array.from(new Uint8Array(digest))
            .map((byte) => byte.toString(16).padStart(2, '0'))
            .join('');
    };

    const removeRow = (row) => {
        row.remove();
        if (!others.querySelector('li')) others.remove();
    };

    section.querySelectorAll('.js-webpush-delete').forEach((button) => {
        button.addEventListener('click', async () => {
            const row = button.closest('li');
            const name = row.querySelector('b').textContent;
            const sure = await confirmDialog({ title: `Hentikan kabar ke ${name}?`, body: 'Bisa dinyalakan lagi dari perangkat itu.', button: 'Hentikan', danger: true });
            if (!sure) return;

            button.disabled = true;
            try {
                await request(row.dataset.url, 'DELETE');
                removeRow(row);
            } catch (error) {
                button.disabled = false;
                toast('Belum dihentikan', error.message);
            }
        });
    });

    if (!supported) {
        setStatus('Browser ini belum mendukung kabar di luar aplikasi.');
        return;
    }

    const registerWorker = () => navigator.serviceWorker.register('/sw.js', { scope: '/' });

    // Registrasi service worker tidak meminta izin notifikasi.
    registerWorker().catch(() => {});

    const currentSubscription = async () => {
        const registration = await navigator.serviceWorker.getRegistration('/');

        return registration?.pushManager?.getSubscription?.();
    };

    const DENIED = 'Izin notifikasi ditolak di browser ini. Izinkan lewat pengaturan situs, lalu muat ulang halaman.';

    (async () => {
        const subscription = await currentSubscription().catch(() => null);

        if (subscription) {
            const hash = await endpointHash(subscription.endpoint).catch(() => '');
            const row = others?.querySelector(`[data-endpoint-hash="${hash}"]`);

            if (row) {
                ownUrl = row.dataset.url;
                removeRow(row);
            }
        }

        if (Notification.permission === 'denied') {
            show(DENIED, true);
            // Yang sudah terdaftar tetap bisa dimatikan.
            enableBtn.disabled = ownUrl === null;
        } else {
            show();
            enableBtn.disabled = false;
        }
    })();

    const turnOn = async () => {
        if (!publicKey) throw new Error('Kunci notifikasi belum disiapkan admin.');

        if (Notification.permission === 'default') await Notification.requestPermission();
        if (Notification.permission !== 'granted') {
            throw new Error(Notification.permission === 'denied' ? DENIED : 'Izin notifikasi belum diberikan.');
        }

        await registerWorker();
        const registration = await navigator.serviceWorker.ready;
        const subscription = await registration.pushManager.getSubscription()
            ?? await registration.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: urlBase64ToUint8Array(publicKey),
            });
        const json = subscription.toJSON();
        const { id } = await request(subscribeUrl, 'POST', {
            endpoint: json.endpoint,
            keys: { p256dh: json.keys?.p256dh, auth: json.keys?.auth },
            contentEncoding: window.PushManager?.supportedContentEncodings?.[0] || 'aes128gcm',
        });

        ownUrl = `${subscribeUrl}/${id}`;
    };

    const turnOff = async () => {
        await request(ownUrl, 'DELETE');
        ownUrl = null;
        // Server sudah tidak mengirim lagi; pelepasan lokal hanya merapikan browser.
        await currentSubscription().then((subscription) => subscription?.unsubscribe()).catch(() => {});
    };

    enableBtn.addEventListener('click', async () => {
        const on = enableBtn.checked;
        enableBtn.disabled = true;
        setStatus(on ? 'Menyalakan' : 'Mematikan');

        try {
            await (on ? turnOn() : turnOff());
            show();
            toast(on ? 'Browser ini aktif' : 'Browser ini dimatikan', on ? 'Kabar laporan dan pesan baru akan muncul di sini.' : 'Kabar tetap ada di dalam aplikasi.', 'success');
        } catch (error) {
            show(error?.message || 'Belum berhasil. Coba lagi.', true);
        }
        enableBtn.disabled = Notification.permission === 'denied' && ownUrl === null;
    });
})();
