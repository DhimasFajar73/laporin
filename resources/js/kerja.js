/* ============================================================ */
/* HALAMAN KERJA: hitung mundur, isian data mesin, pemilih dan  */
/* pemindai mesin, tab, serta grafik produksi. Pemeriksaan form */
/* dan dialog konfirmasi ada di js/laporan.js.                  */
/* ============================================================ */
import { $, $$, icon, openPanel, chosenMachine, machineGroups, matchMachines } from './laporan';
import { readToken, startCamera } from './pemindai';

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
            await active?.stop();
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

        const result = await startCamera('pembaca-qr', found, 'pilih mesin dari daftar', open);
        if (!result.stop) {
            if (!open()) return;
            say(result.message, true);
            retry.hidden = !result.retry;

            return;
        }

        scanner = result;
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

/** Tanggal satunya mengikuti bila urutannya terbalik atau rentangnya melewati batas halaman. */
function fitRange(field) {
    const { dari: from, sampai: to } = field.form.elements;
    const limit = Number(field.form.dataset.maksHari);
    if (!limit || !from?.value || !to?.value || (field !== from && field !== to)) return;

    const days = (Date.parse(to.value) - Date.parse(from.value)) / 864e5;
    if (days >= 0 && days < limit) return;

    const shift = days < 0 ? 0 : limit - 1;
    const other = new Date(Date.parse(field.value) + (field === from ? shift : -shift) * 864e5);
    (field === from ? to : from).value = other.toISOString().slice(0, 10);
}

function initAutoSubmit() {
    $$('[data-kirim-otomatis]').forEach((field) => field.addEventListener('change', () => {
        // Tanggal yang dikosongkan belum menunjukkan pilihan apa pun.
        if (field.type === 'date' && !field.value) return;
        fitRange(field);
        field.form.requestSubmit();
    }));
}

export function initKerja() {
    initClock();
    initDataForm();
    initCheckIn();
    initTabs();
    initAutoSubmit();
}
