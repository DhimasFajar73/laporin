/* ============================================================ */
/* PESAN: badge sidebar, toast, dan sinyal realtime             */
/* Halaman /pesan mendengarkan event window `chat:updated`.     */
/* ============================================================ */
const userId = Number(document.querySelector('meta[name="user-id"]')?.content || 0);
const badges = document.querySelectorAll('[data-chat-badge]');

function refreshBadge() {
    if (!badges.length || document.hidden) return;

    fetch('/pesan/belum-dibaca', {
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
    })
        .then((r) => (r.ok ? r.json() : Promise.reject()))
        .then(({ total }) => {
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
    link.className = 'fixed bottom-28 right-4 z-[120] lg:bottom-4 block w-80 max-w-[calc(100vw-2rem)] rounded-2xl border border-slate-200 bg-white p-4 shadow-xl';

    // textContent: isi pesan berasal dari user lain, jangan dirender sebagai HTML.
    const name = document.createElement('strong');
    name.className = 'block truncate text-sm text-slate-900';
    name.textContent = event.actor_name ?? 'Pesan baru';

    const preview = document.createElement('span');
    preview.className = 'block truncate text-xs text-slate-500';
    preview.textContent = event.preview ?? '';

    link.append(name, preview);
    document.querySelector('[data-chat-toast]')?.remove();
    link.dataset.chatToast = '';
    document.body.appendChild(link);
    setTimeout(() => link.remove(), 6000);
}

export function initChat() {
    if (!userId) return;

    refreshBadge();
    setInterval(refreshBadge, 30000);
    document.addEventListener('visibilitychange', refreshBadge);
    window.addEventListener('chat:badge', refreshBadge);

    window.Echo.private(`laporin.user.${userId}`).listen('.chat.updated', (event) => {
        window.dispatchEvent(new CustomEvent('chat:updated', { detail: event }));
        refreshBadge();

        if (['message', 'conversation'].includes(event.aksi) && event.actor_id !== userId && window.location.pathname !== '/pesan') {
            showToast(event);
        }
    });
}
