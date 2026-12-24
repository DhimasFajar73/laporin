/* ============================================================ */
/* DASHBOARD: grafik dan sisa waktu shift                       */
/* Data grafik dibaca dari atribut data-* pada <canvas>.        */
/* ============================================================ */
import Chart from 'chart.js/auto';

const tooltip = { backgroundColor: '#0f172a', padding: 12, cornerRadius: 12, boxPadding: 6, usePointStyle: true };
const parse = (canvas, key) => JSON.parse(canvas.dataset[key] ?? '[]');

function drawDonut(canvas, animation) {
    return new Chart(canvas, {
        type: 'doughnut',
        data: {
            labels: parse(canvas, 'labels'),
            datasets: [{
                data: parse(canvas, 'values'),
                backgroundColor: parse(canvas, 'colors'),
                borderWidth: 4,
                borderColor: '#ffffff',
                borderRadius: 10,
                hoverOffset: 6,
            }],
        },
        options: {
            maintainAspectRatio: false,
            cutout: '72%',
            layout: { padding: 4 },
            animation,
            plugins: { legend: { display: false }, tooltip },
        },
    });
}

function drawLine(canvas) {
    const values = parse(canvas, 'values');
    const gradient = canvas.getContext('2d').createLinearGradient(0, 0, 0, canvas.parentElement.offsetHeight - 30);
    gradient.addColorStop(0, '#bef264b3');
    gradient.addColorStop(1, '#bef26400');

    return new Chart(canvas, {
        type: 'line',
        data: {
            labels: parse(canvas, 'labels'),
            datasets: [{
                label: canvas.dataset.label,
                data: values,
                borderColor: '#65a30d',
                borderWidth: 2.5,
                backgroundColor: gradient,
                fill: true,
                cubicInterpolationMode: 'monotone',
                pointRadius: values.length === 1 ? 4 : 0,
                pointHoverRadius: 5,
                pointBackgroundColor: '#0f172a',
            }],
        },
        options: {
            maintainAspectRatio: false,
            animation: false,
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { display: false }, tooltip: { ...tooltip, displayColors: false } },
            scales: {
                x: { border: { display: false }, grid: { display: false }, ticks: { maxTicksLimit: 7, maxRotation: 0, color: '#64748b' } },
                y: { beginAtZero: true, border: { display: false }, grid: { color: '#f1f5f9' }, ticks: { precision: 0, maxTicksLimit: 5, color: '#64748b' } },
            },
        },
    });
}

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

    Chart.defaults.font.family = "'Inter', sans-serif";
    const animation = window.matchMedia('(prefers-reduced-motion: reduce)').matches
        ? false
        : { duration: 1200, easing: 'easeOutQuart' };

    dashboard.querySelectorAll('canvas[data-chart="donut"]').forEach((canvas) => drawDonut(canvas, animation));
    dashboard.querySelectorAll('canvas[data-chart="line"]').forEach(drawLine);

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
