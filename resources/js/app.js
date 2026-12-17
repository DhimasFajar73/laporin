import Chart from 'chart.js/auto';
window.Chart = Chart;

import './bootstrap';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

const meta = document.querySelector('meta[name="csrf-token"]');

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
            setTimeout(() => el.remove(), 4500);
        }

        if (document.querySelector('[data-realtime-dashboard]')) {
            refreshStatsDebounced();
        }
    });
}