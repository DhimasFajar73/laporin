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

window.Echo.private('laporin').listen('.laporan.updated', (event) => {
    const title = event?.laporan?.nomor_tiket ?? 'Laporan';
    const status = event?.laporan?.status_label ?? event?.laporan?.status ?? '';
    const root = document.getElementById('toast-root');
    if (root) {
        const el = document.createElement('div');
        el.className = 'toast';
        el.innerHTML = `<strong>Update Laporan</strong><div>${title} · ${status}</div>`;
        root.appendChild(el);
        setTimeout(() => el.remove(), 4500);
    }
    if (document.querySelector('[data-realtime-dashboard]')) {
        fetch('/dashboard/realtime', { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
            .then(r => r.json()).then(data => {
                const s = data.stats ?? {};
                ['total','menunggu','proses','selesai','mesin'].forEach(k => { 
                    const el = document.getElementById('stat-'+k); 
                    if (el) el.textContent = s[k === 'total' ? 'total_laporan' : k] ?? 0; 
                });
            }).catch(() => {});
    }
});