/* ============================================================ */
/* PESAN: badge sidebar, toast, dan sinyal realtime             */
/* Halaman /pesan mendengarkan event window `chat:updated`.     */
/* ============================================================ */
import { lepasToast } from './gerak';

const userId = Number(document.querySelector('meta[name="user-id"]')?.content || 0);
const badges = document.querySelectorAll('[data-chat-badge]');

let bisu = [];

async function refreshBadge() {
    if (!badges.length || document.hidden) return;

    await fetch('/pesan/belum-dibaca', {
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
    })
        .then((r) => (r.ok ? r.json() : Promise.reject()))
        .then(({ total, bisu: dibisukan }) => {
            bisu = dibisukan;
            badges.forEach((badge) => {
                badge.textContent = total > 99 ? '99+' : total;
                badge.classList.toggle('hidden', !total);
            });
        })
        .catch(() => {});
}

function showToast(event) {
    const link = document.createElement('a');
    link.href = '/pesan?c=' + Number(event.conversation_id);
    link.className = 'toast toast-pesan';

    // textContent: isi pesan berasal dari user lain, jangan dirender sebagai HTML.
    const name = document.createElement('strong');
    name.textContent = event.actor_name ?? 'Pesan baru';

    const preview = document.createElement('span');
    preview.textContent = event.preview ?? '';

    const isi = document.createElement('div');
    isi.append(name, preview);
    link.append(isi);
    document.querySelector('[data-chat-toast]')?.remove();
    link.dataset.chatToast = '';
    document.getElementById('toast-root')?.append(link);
    setTimeout(() => lepasToast(link), 6000);
}

export function initChat() {
    if (!userId) return;

    refreshBadge();
    setInterval(refreshBadge, 30000);
    document.addEventListener('visibilitychange', refreshBadge);
    window.addEventListener('chat:badge', refreshBadge);

    window.Echo?.private(`laporin.user.${userId}`).listen('.chat.updated', async (event) => {
        window.dispatchEvent(new CustomEvent('chat:updated', { detail: event }));
        if (event.aksi === 'typing') return;
        await refreshBadge();

        if (bisu.includes(Number(event.conversation_id))) return;
        if (['message', 'conversation'].includes(event.aksi) && event.actor_id !== userId && window.location.pathname !== '/pesan') {
            showToast(event);
        }
    });
}
