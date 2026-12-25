/* ============================================================ */
/* DASHBOARD: rentang tanggal dan sisa waktu shift.             */
/* Grafiknya ada di js/grafik.js.                               */
/* ============================================================ */
// Format sama dengan App\Support\Formatter::durasi().
function initShiftCountdown() {
    const el = document.querySelector('[data-shift-end]');
    if (!el) return;

    const end = new Date(el.dataset.shiftEnd).getTime();
    const update = () => {
        const left = Math.ceil((end - Date.now()) / 60000);

        // Shift selesai: muat ulang supaya kartu mengajak check out.
        if (left <= 0) {
            window.location.reload();
            return;
        }

        el.textContent = left >= 60 ? `${Math.floor(left / 60)}j ${left % 60}m` : `${left}m`;
        setTimeout(update, 15000);
    };

    // Jam perangkat yang jauh meleset tidak boleh memicu muat ulang berulang.
    if (end > Date.now()) update();
}

export function initDashboard() {
    const dashboard = document.querySelector('.dash');
    if (!dashboard) return;

    // Tanggal awal dan akhir saling membatasi.
    const [from, to] = ['start_date', 'end_date'].map((name) => dashboard.querySelector(`input[name="${name}"]`));
    if (from && to) {
        const limit = () => {
            from.max = to.value;
            to.min = from.value;
        };
        from.addEventListener('change', limit);
        to.addEventListener('change', limit);
        limit();
    }

    initShiftCountdown();
}
