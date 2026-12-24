/* ============================================================ */
/* KERANGKA APLIKASI: sidebar desktop dan menu ponsel/tablet    */
/* Gaya untuk setiap keadaan ada di resources/css/shell.css.    */
/* ============================================================ */
const root = document.documentElement;

export function initShell() {
    const rail = document.querySelector('.sb-rail');
    const toggle = document.getElementById('sb-toggle');
    const menuButton = document.getElementById('tabbar-menu');
    if (!rail || !toggle || !menuButton) return;

    const main = document.querySelector('.app-main');
    const tabbar = document.querySelector('.tabbar');
    const small = window.matchMedia('(max-width: 1023px)');
    const isCollapsed = () => root.dataset.sb === 'collapsed' && !small.matches;
    const isOpen = () => root.classList.contains('sb-open');

    // Label tombol, dan nama menu sebagai tooltip selama hanya ikon yang tampak.
    const syncLabels = () => {
        const iconsOnly = isCollapsed() && !root.classList.contains('sb-peek');

        toggle.setAttribute('aria-label', small.matches ? 'Tutup menu' : (isCollapsed() ? 'Lebarkan sidebar' : 'Ciutkan sidebar'));
        rail.querySelectorAll('.sb-link').forEach((link) => {
            if (iconsOnly) link.title = link.querySelector('span')?.textContent.trim() ?? '';
            else link.removeAttribute('title');
        });
    };

    /* ---------- Desktop: buka sementara saat didekati ---------- */
    let timer = null;
    let wantsPeek = false;
    // Setelah ditutup lewat tombol, kursor harus pergi dulu sebelum bisa membuka lagi.
    let hold = false;

    const peek = (open, delay) => {
        wantsPeek = open;
        clearTimeout(timer);
        timer = setTimeout(() => {
            root.classList.toggle('sb-peek', open && isCollapsed());
            syncLabels();
        }, delay);
    };

    ['pointerenter', 'pointermove'].forEach((type) => rail.addEventListener(type, (event) => {
        if (event.pointerType === 'mouse' && !hold && !wantsPeek) peek(true, 60);
    }));
    rail.addEventListener('pointerleave', (event) => {
        if (event.pointerType !== 'mouse') return;
        hold = false;
        peek(false, 160);
    });
    rail.addEventListener('focusin', (event) => {
        if (event.target.matches(':focus-visible')) peek(true, 0);
    });
    rail.addEventListener('focusout', (event) => {
        if (!rail.contains(event.relatedTarget) && !rail.matches(':hover')) peek(false, 0);
    });

    const setCollapsed = (collapsed) => {
        hold = collapsed && rail.matches(':hover');
        wantsPeek = false;
        clearTimeout(timer);
        root.classList.remove('sb-peek');

        if (collapsed) root.dataset.sb = 'collapsed';
        else delete root.dataset.sb;

        try {
            localStorage.setItem('sidebar-collapsed', collapsed ? '1' : '0');
        } catch {
            // Penyimpanan diblokir browser: pilihan hanya berlaku di halaman ini.
        }

        syncLabels();
    };

    /* ---------- Ponsel dan tablet: menu dari bawah ---------- */
    const setOpen = (open) => {
        root.classList.toggle('sb-open', open);
        menuButton.setAttribute('aria-expanded', String(open));
        main.inert = open;
        tabbar.inert = open;

        // Halaman lama memakai Lenis untuk scroll halus.
        if (open) window.lenis?.stop();
        else window.lenis?.start();

        if (open) rail.querySelector('.sb-link')?.focus();
        else if (small.matches) menuButton.focus();
    };

    toggle.addEventListener('click', () => (small.matches ? setOpen(false) : setCollapsed(!isCollapsed())));
    menuButton.addEventListener('click', () => setOpen(true));
    document.querySelector('.sb-backdrop')?.addEventListener('click', () => setOpen(false));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isOpen()) setOpen(false);
    });
    small.addEventListener('change', () => {
        if (isOpen()) setOpen(false);
        root.classList.remove('sb-peek');
        syncLabels();
    });

    syncLabels();
}
