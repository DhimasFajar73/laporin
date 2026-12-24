/* ============================================================ */
/* HALAMAN KERJA: hitung mundur, isian data mesin, pemilih dan  */
/* pemindai mesin, tab, serta grafik produksi. Pemeriksaan form */
/* dan dialog konfirmasi ada di js/laporan.js.                  */
/* ============================================================ */
import { $, $$, icon, openPanel, chosenMachine, machineGroups, matchMachines } from './laporan';

const number = new Intl.NumberFormat('id-ID');
const percent = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });

/* ---------- Hitung mundur dan muat ulang ---------- */
// Format sama dengan App\Support\Formatter::sisaWaktu().
function remaining(ms) {
    const minutes = Math.max(0, Math.ceil(ms / 60000));

    return minutes >= 60 ? `${Math.floor(minutes / 60)} jam ${minutes % 60} menit` : `${minutes} menit`;
}

function initClock() {
    const timers = $$('[data-sisa]');
    const refresh = $('[data-segarkan]')?.dataset.segarkan;
    if (!timers.length && !refresh) return;

    let edited = false;
    document.addEventListener('input', (event) => { if (event.target.closest('.k-data, .k-form')) edited = true; });

    const refreshAt = refresh ? new Date(refresh).getTime() + 2000 : Infinity;
    // Jam perangkat yang jauh meleset tidak boleh memicu muat ulang berulang.
    const mayRefresh = refreshAt > Date.now();

    const tick = () => {
        timers.forEach((el) => { el.textContent = remaining(new Date(el.dataset.sisa) - Date.now()); });
        // Isian yang belum disimpan dan dialog yang terbuka tidak boleh hilang.
        if (mayRefresh && Date.now() >= refreshAt && !edited && !$('dialog[open]') && !$('[data-mengirim]')) {
            clearInterval(timer);
            location.reload();
        }
    };
    const timer = setInterval(tick, 5000);
    tick();
}

/* ---------- Data mesin per jam ---------- */
function initDataForm() {
    const form = $('.k-data');
    if (!form) return;

    const { jumlah_produksi: production, jumlah_reject: reject } = form.elements;
    const live = $('.k-live', form);

    const update = () => {
        const total = Number(production.value) || 0;
        const bad = Math.min(Number(reject.value) || 0, total);
        live.hidden = false;
        $('[data-baik]', live).textContent = number.format(total - bad);
        $('[data-rate]', live).textContent = `${percent.format(total ? (bad / total) * 100 : 0)}%`;
    };

    form.addEventListener('click', (event) => {
        const button = event.target.closest('[data-langkah]');
        if (!button) return;

        const input = $('input', button.parentElement);
        input.value = Math.min(1000000, Math.max(0, Math.round(Number(input.value) || 0) + Number(button.dataset.langkah)));
        input.dispatchEvent(new Event('input', { bubbles: true }));
    });
    form.addEventListener('input', update);
    update();

    const invalid = $('[aria-invalid="true"]', form);
    if (invalid) {
        invalid.focus();
    } else if (form.hasAttribute('data-dipilih') && innerWidth < 1280) {
        form.scrollIntoView({ block: 'start' });
    }
}

/* ---------- Check in: pilih mesin atau pindai QR ---------- */
const TOKEN = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;

/** QR mesin berisi alamat /qr/{token}; token saja juga diterima. */
function readToken(value) {
    const raw = String(value ?? '').trim();
    if (TOKEN.test(raw)) return raw;

    try {
        return new URL(raw, location.href).pathname.match(/^\/qr\/([A-Za-z0-9-]{1,64})\/?$/)?.[1] ?? null;
    } catch {
        return null;
    }
}

// html5-qrcode kadang menolak dengan teks, bukan objek Error.
const errorName = (error) => error?.name ?? String(error).match(/\b(\w+Error)\b/)?.[1];

function cameraMessage(error) {
    switch (errorName(error)) {
        case 'NotAllowedError':
        case 'SecurityError':
            return 'Izin kamera ditolak. Izinkan kamera di pengaturan browser, atau pilih mesin dari daftar.';
        case 'NotFoundError':
        case 'OverconstrainedError':
            return 'Kamera tidak ditemukan di perangkat ini. Pilih mesin dari daftar.';
        case 'NotReadableError':
        case 'AbortError':
            return 'Kamera sedang dipakai aplikasi lain. Tutup aplikasi itu, lalu coba lagi.';
        default:
            return 'Kamera tidak bisa dibuka. Coba lagi, atau pilih mesin dari daftar.';
    }
}

function initCheckIn() {
    const form = $('.k-form');
    if (!form) return;

    const { id_mesin: machine, qr_token: token } = form.elements;
    const machines = [...machine.options].filter((option) => option.value);
    const picker = $('[data-mesin-kerja]', form);

    const render = () => {
        picker.innerHTML = machine.value
            ? chosenMachine(machine.selectedOptions[0])
            : `<button type="button" class="l-choose" data-buka-mesin>${icon('magnifying-glass')}<span><b>Pilih mesin</b><small>${machines.length} mesin di line Anda</small></span>${icon('caret-right')}</button>`;
    };

    // Token hanya sah untuk mesin yang dipindai; pilihan manual mengosongkannya.
    const choose = (id, scanned = '') => {
        machine.value = id;
        token.value = scanned;
        machine.dispatchEvent(new Event('input', { bubbles: true }));
        render();
        $('[data-buka-mesin]', form).focus({ preventScroll: true });
    };

    const openList = () => {
        const panel = openPanel('Pilih mesin', `<div class="l-mtop"><div class="l-search">${icon('magnifying-glass')}<input class="l-in" type="search" placeholder="Cari nama atau kode mesin" aria-label="Cari mesin" autocomplete="off"></div></div><div data-daftar></div>`,
            `<button type="button" class="l-btn k-penuh" data-scan>${icon('qr-code')}Scan QR mesin</button>`, true);
        const search = $('input', panel);
        const list = () => {
            $('[data-daftar]', panel).innerHTML = machineGroups(matchMachines(machines, search.value), machine.value)
                || '<div class="l-empty"><b>Mesin tidak ditemukan</b>Periksa nama atau kode mesin.</div>';
        };
        search.addEventListener('input', list);
        list();
    };

    const openScanner = async () => {
        const panel = openPanel('Scan QR mesin', `<div class="k-cam">${icon('camera')}<div id="pembaca-qr"></div></div><p role="status">Meminta izin kamera.</p>`,
            '<button type="button" class="l-btn" data-buka-mesin>Pilih dari daftar</button><button type="button" class="l-btn dark" data-scan hidden>Coba lagi</button>');
        const area = $('.k-cam', panel);
        const status = $('p', panel);
        const retry = $('footer [data-scan]', panel);
        // Panel dipakai bersama: berhenti bila ditutup atau isinya sudah diganti.
        const open = () => panel.open && area.isConnected;
        let scanner = null;
        let busy = false;

        const say = (message, failed = false) => {
            status.textContent = message;
            status.classList.toggle('salah', failed);
            retry.hidden = !failed;
        };
        const stop = async () => {
            const active = scanner;
            scanner = null;
            try { await active?.stop(); } catch { /* sudah berhenti */ }
            try { active?.clear(); } catch { /* elemen sudah dilepas */ }
        };

        const found = async (text) => {
            if (busy) return;
            const scanned = readToken(text);
            if (!scanned) {
                status.textContent = 'QR ini bukan milik mesin LaporIN. Arahkan ke QR yang menempel di mesin.';
                status.classList.add('salah');

                return;
            }

            busy = true;
            say('Memeriksa mesin.');
            await stop();

            try {
                const response = await fetch(form.dataset.lookup.replace('__TOKEN__', encodeURIComponent(scanned)), {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                const data = await response.json().catch(() => ({}));
                if (!open()) return;
                if (!response.ok) return say(data.message || 'QR Code tidak valid atau mesin tidak ditemukan.', true);
                if (!machines.some((option) => option.value === String(data.id_mesin))) return say('Mesin ini tidak dapat digunakan untuk Check In.', true);

                panel.close();
                choose(String(data.id_mesin), scanned);
            } catch {
                if (open()) say('QR belum bisa diperiksa. Periksa koneksi, lalu coba lagi.', true);
            }
        };

        // Kamera dimatikan begitu panel ditutup atau berganti isi.
        const watch = setInterval(() => {
            if (open()) return;
            clearInterval(watch);
            stop();
        }, 300);

        if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
            say('Kamera hanya bisa dipakai lewat alamat HTTPS atau localhost. Pilih mesin dari daftar.', true);
            retry.hidden = true;

            return;
        }
        if (typeof window.Html5Qrcode === 'undefined') {
            say('Pemindai gagal dimuat. Periksa koneksi, lalu muat ulang halaman.', true);
            retry.hidden = true;

            return;
        }

        const config = { fps: 10, qrbox: { width: 220, height: 220 }, aspectRatio: 1 };
        const reader = new window.Html5Qrcode('pembaca-qr', { verbose: false });
        let failure = null;
        for (const camera of [{ facingMode: { exact: 'environment' } }, { facingMode: 'environment' }, { facingMode: 'user' }]) {
            try {
                await reader.start(camera, config, found, () => {});
                failure = null;
                break;
            } catch (error) {
                failure = error;
                if (errorName(error) === 'NotAllowedError' || !open()) break;
            }
        }

        if (failure) {
            if (open()) say(cameraMessage(failure), true);

            return;
        }

        scanner = reader;
        if (open()) say('Arahkan kamera ke QR yang menempel di mesin.');
        else stop();
    };

    document.addEventListener('click', (event) => {
        const target = event.target;
        const choice = target.closest('.l-sheet [data-mesin]');
        if (choice) {
            choice.closest('dialog').close();
            choose(choice.dataset.mesin);
        } else if (target.closest('[data-buka-mesin]')) {
            openList();
        } else if (target.closest('[data-scan]')) {
            openScanner();
        }
    });

    render();
}

/* ---------- Penggunaan mesin: tab dan baris ---------- */
function initTabs() {
    const tabs = $('.k-tabs');
    tabs?.addEventListener('click', (event) => {
        const link = event.target.closest('[data-tab]');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey) return;

        event.preventDefault();
        $$('[data-tab]', tabs).forEach((item) => {
            if (item === link) item.setAttribute('aria-current', 'true');
            else item.removeAttribute('aria-current');
        });
        $$('[data-isi-tab]').forEach((pane) => { pane.hidden = pane.dataset.isiTab !== link.dataset.tab; });
        history.replaceState(null, '', link.href);
    });

    document.addEventListener('click', (event) => {
        const row = event.target.closest('.k-tbl [data-href], .k-card[data-href]');
        if (!row || event.target.closest('a, button') || String(getSelection())) return;
        if (event.ctrlKey || event.metaKey) window.open(row.dataset.href, '_blank', 'noopener');
        else location.assign(row.dataset.href);
    });
}

/* ---------- Grafik hasil produksi ---------- */
function drawChart(canvas) {
    const data = JSON.parse(canvas.dataset.grafik);
    const sideways = canvas.hasAttribute('data-mendatar');
    const [valueAxis, nameAxis] = sideways ? ['x', 'y'] : ['y', 'x'];
    const series = (label, values, color) => ({ label, data: values, backgroundColor: color, borderRadius: 5, maxBarThickness: 26 });

    window.Chart.defaults.font.family = 'Inter';
    new window.Chart(canvas, {
        type: 'bar',
        data: { labels: data.labels, datasets: [series('Hasil baik', data.baik, '#3b82f6'), series('Reject', data.reject, '#ef4444')] },
        options: {
            indexAxis: nameAxis,
            maintainAspectRatio: false,
            animation: matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 500 },
            interaction: { mode: 'index', axis: nameAxis, intersect: false },
            scales: {
                [valueAxis]: { stacked: true, beginAtZero: true, border: { display: false }, grid: { color: '#f1f5f9' }, ticks: { precision: 0, maxTicksLimit: 5, color: '#64748b', callback: (value) => number.format(value) } },
                [nameAxis]: { stacked: true, border: { display: false }, grid: { display: false }, ticks: { color: '#64748b' } },
            },
            plugins: {
                legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, boxHeight: 8, padding: 16, color: '#475569' } },
                tooltip: {
                    callbacks: {
                        title: ([item]) => [].concat(data.labels[item.dataIndex]).join(' '),
                        label: (item) => `${item.dataset.label}: ${number.format(item.raw)}`,
                        footer: (items) => `Total: ${number.format(items.reduce((total, item) => total + item.raw, 0))}`,
                    },
                },
            },
        },
    });
}

export function initKerja() {
    initClock();
    initDataForm();
    initCheckIn();
    initTabs();
    $$('[data-grafik]').forEach(drawChart);
    $$('[data-kirim-otomatis]').forEach((select) => select.addEventListener('change', () => select.form.requestSubmit()));
}
