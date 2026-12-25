/* ============================================================ */
/* KERANGKA APLIKASI: sidebar desktop dan menu ponsel/tablet    */
/* Gaya untuk setiap keadaan ada di resources/css/shell.css.    */
/* ============================================================ */
const root = document.documentElement;

/** Menandai keyboard HP yang terbuka. Dilihat dari tinggi layar karena fokus tetap ada setelah keyboard ditutup. */
function initKeyboard() {
    if (!window.matchMedia('(pointer: coarse)').matches) return;
    const layar = window.visualViewport;
    let lebar = window.innerWidth;
    let penuh = window.innerHeight;
    const periksa = () => {
        if (layar && layar.scale > 1.05) return;
        if (window.innerWidth !== lebar) {
            lebar = window.innerWidth;
            penuh = window.innerHeight;
        }
        penuh = Math.max(penuh, window.innerHeight);
        const terlihat = Math.min(window.innerHeight, layar?.height ?? Infinity);
        document.documentElement.classList.toggle('papan-ketik', penuh - terlihat > 150);
    };
    window.addEventListener('resize', periksa);
    layar?.addEventListener('resize', periksa);
}

export function initShell() {
    initKeyboard();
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

        // Halaman di belakang menu tidak ikut bergulir.
        if (open) window.lenis?.stop();
        else window.lenis?.start();

        // Posisi gulir menu dibiarkan di tempat terakhir.
        if (open) (rail.querySelector('.sb-link[aria-current]') ?? rail.querySelector('.sb-link'))?.focus({ preventScroll: true });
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

    /* ---------- Pindah halaman ---------- */
    window.addEventListener('pagehide', () => {
        try {
            sessionStorage.setItem('sidebar-gulir', rail.querySelector('.sb-nav').scrollTop);
        } catch {
            // Penyimpanan diblokir browser: menu mulai dari atas.
        }
    });
    // Tombol kembali memulihkan halaman apa adanya, termasuk menu yang tadi terbuka.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted && isOpen()) setOpen(false);
    });

    syncLabels();
}
