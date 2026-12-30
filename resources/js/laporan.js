/* ============================================================ */
/* LAPORAN KERUSAKAN: filter, formulir bertahap, konfirmasi,    */
/* draf, dan keadaan jaringan. Gaya ada di css/laporan.css.     */
/* ============================================================ */
import { lepasToast, setelahKeluar } from './gerak';
import { setujui } from './sandi';

export const $ = (selector, root = document) => root.querySelector(selector);
export const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];

const ESCAPE = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
export const esc = (text) => String(text ?? '').replace(/[&<>"']/g, (char) => ESCAPE[char]);
export const icon = (name) => $('#ikon-laporan')?.content.querySelector(`[data-ikon="${name}"]`)?.outerHTML ?? '';

const CLOSE = '<svg class="ph" viewBox="0 0 256 256" fill="none" stroke="currentColor" stroke-width="20" stroke-linecap="round" aria-hidden="true"><path d="M200 56 56 200M200 200 56 56"/></svg>';

export function toast(title, message, tone = 'error') {
    const root = document.getElementById('toast-root');
    if (!root) return;

    const el = document.createElement('div');
    el.className = `toast toast-${tone}`;
    el.innerHTML = `<div><strong>${esc(title)}</strong><div>${esc(message)}</div></div>`;
    root.append(el);
    setTimeout(() => lepasToast(el), 5000);
}

/* ---------- Panel dan dialog konfirmasi ---------- */
let panel = null;

export function openPanel(title, body, footer = '', tall = false) {
    if (!panel) {
        panel = document.createElement('dialog');
        panel.setAttribute('aria-labelledby', 'judul-panel');
        panel.addEventListener('click', (event) => {
            if (event.target === panel || event.target.closest('[data-tutup]')) panel.close();
        });
        document.body.append(panel);
    }

    panel.className = `l-sheet${tall ? ' tall' : ''}`;
    panel.innerHTML = `<header><h2 id="judul-panel">${esc(title)}</h2><button type="button" class="l-x" data-tutup aria-label="Tutup">${CLOSE}</button></header>
        <div class="l-sheet-b">${body}</div>${footer ? `<footer>${footer}</footer>` : ''}`;
    if (!panel.open) panel.showModal();

    return panel;
}

/* ---------- Mesin: kotak kode, pilihan, dan daftar per line ---------- */
const machinePlace = (option) => [option.dataset.line, option.dataset.gedung].filter(Boolean).join(', ');
const machineTile = (option) => `<span class="d-ic l-code ${esc(option.dataset.nada)}" aria-hidden="true">${esc(option.dataset.awalan)}</span>`;

export const chosenMachine = (option) => `<div class="l-chosen">${machineTile(option)}<span><b>${esc(option.dataset.nama)}</b><small>${esc([option.dataset.kode, machinePlace(option)].filter(Boolean).join(', '))}</small></span><button type="button" class="l-btn sm" data-buka-mesin>Ganti</button></div>`;

export const matchMachines = (options, query) => options.filter((option) => `${option.dataset.kode} ${option.dataset.nama} ${machinePlace(option)}`.toLowerCase().includes(query.trim().toLowerCase()));

export function machineGroups(options, current, caption) {
    const groups = options.reduce((map, option) => map.set(machinePlace(option), [...(map.get(machinePlace(option)) ?? []), option]), new Map());

    return [...groups.values()].map((items) => {
        const rows = [...items.filter((option) => !option.disabled), ...items.filter((option) => option.disabled)].map((option) => {
            const chosen = option.value === current;

            return `<button type="button" data-mesin="${esc(option.value)}" ${option.disabled ? 'disabled' : ''} ${chosen ? 'aria-current="true"' : ''}>${machineTile(option)}<span><b>${esc(option.dataset.nama)}</b><small>${option.dataset.dipakai ? `Dipakai ${esc(option.dataset.dipakai)}` : option.disabled ? 'Masih ada laporan aktif' : esc(option.dataset.kode)}</small></span>${chosen ? icon('check-circle') : ''}</button>`;
        });

        return `<section class="l-mgroup"><h3>${esc(items[0].dataset.line || 'Tanpa line')}<span>${esc([items[0].dataset.gedung, caption?.(items)].filter(Boolean).join(', '))}</span></h3><div>${rows.join('')}</div></section>`;
    }).join('');
}

export function confirmDialog({ title, body, button, danger = false }) {
    return new Promise((resolve) => {
        const dialog = document.createElement('dialog');
        dialog.className = 'l-dialog';
        dialog.setAttribute('aria-labelledby', 'judul-konfirmasi');
        dialog.innerHTML = `<h2 id="judul-konfirmasi">${esc(title)}</h2><p>${esc(body)}</p>
            <div><button type="button" class="l-btn" value="">Batal</button><button type="button" class="l-btn ${danger ? 'red' : 'dark'}" value="ya">${esc(button)}</button></div>`;
        dialog.addEventListener('click', (event) => {
            const choice = event.target.closest('button');
            if (choice) dialog.close(choice.value);
        });
        dialog.addEventListener('close', () => {
            setelahKeluar(() => dialog.remove());
            resolve(dialog.returnValue === 'ya');
        });
        document.body.append(dialog);
        dialog.showModal();
    });
}

/* ---------- Daftar: tab, filter, baris, dan halaman ---------- */
const filterForm = () => $('.l-daftar .l-filter');

// Mengubah <select> memicu partials/live-search untuk memuat ulang daftar.
function setFilters(changes) {
    const form = filterForm();
    let last = null;

    Object.entries(changes).forEach(([name, value]) => {
        const select = form?.elements[name];
        if (select && select.value !== value) {
            select.value = value;
            last = select;
        }
    });
    last?.dispatchEvent(new Event('change', { bubbles: true }));
}

// Selama tab terlihat (desktop), "Hapus semua" hanya mengosongkan filter, bukan tab.
const tabsShown = () => Boolean($('.l-daftar .l-tabs')?.offsetParent);
const defaultFilters = () => Object.fromEntries($$('[data-filter]', filterForm()).filter((select) => !select.hidden || !tabsShown()).map((select) => [select.name, select.dataset.bawaan]));

// Lebih dari ini, pilihan di panel menjadi dropdown agar panel tidak panjang.
const MAX_CHIPS = 8;

// Pilihan waktu "x" membuka isian tanggal sendiri.
function dateFields(value) {
    const fields = $$('[data-tanggal]', filterForm()).map((input) => `<label class="l-field"><span class="l-label">${esc(input.dataset.tanggal)}</span><input class="l-in" type="date" data-panel="${esc(input.name)}" value="${esc(input.value)}" max="${esc(input.max)}"></label>`);

    return fields.length ? `<div class="l-fields a-tgl" data-panel-tanggal ${value === 'x' ? '' : 'hidden'}>${fields.join('')}</div>` : '';
}

function openFilterPanel() {
    const groups = $$('[data-filter]', filterForm()).map((select) => {
        const label = esc(select.getAttribute('aria-label'));

        if (select.options.length > MAX_CHIPS) {
            const options = [...select.options].map((option) => `<option value="${esc(option.value)}" ${option.selected ? 'selected' : ''}>${esc(option.text)}</option>`);

            return `<fieldset><legend>${label}</legend><select class="l-in" data-panel="${esc(select.name)}" aria-label="${label}">${options.join('')}</select></fieldset>`;
        }

        const chips = [...select.options].map((option) => `<label><input type="radio" name="panel-${esc(select.name)}" data-panel="${esc(select.name)}" value="${esc(option.value)}" ${option.selected ? 'checked' : ''}><span>${option.dataset.warna ? `<i style="background:${esc(option.dataset.warna)}"></i>` : ''}${esc(option.text)}${option.dataset.jumlah ? `<small>${esc(option.dataset.jumlah)}</small>` : ''}</span></label>`);

        return `<fieldset><legend>${label}</legend><div class="l-chips${select.options[select.options.length - 1].text === 'Semua' ? ' semua-akhir' : ''}">${chips.join('')}</div>${select.name === 'waktu' ? dateFields(select.value) : ''}</fieldset>`;
    });

    openPanel('Filter', groups.join(''), '<button type="button" class="l-btn" data-panel-hapus>Hapus</button><button type="button" class="l-btn dark" data-tutup data-panel-jumlah></button>');
    updatePanelCount();
}

function updatePanelCount() {
    const button = panel?.open && $('[data-panel-jumlah]', panel);
    if (!button) return;

    const { total, satuan = 'laporan' } = $('.l-daftar').dataset;
    button.textContent = Number(total) ? `Tampilkan ${total} ${satuan}` : 'Tidak ada yang cocok';

    // Jumlah per tab ikut berubah saat filter lain diganti.
    $$('input[type="radio"][data-panel]', panel).forEach((radio) => {
        const count = $('small', radio.nextElementSibling);
        const option = count && [...(filterForm()?.elements[radio.dataset.panel]?.options ?? [])].find(({ value }) => value === radio.value);
        if (option) count.textContent = option.dataset.jumlah;
    });
}

function revealActiveTab() {
    const tabs = $('.l-daftar .l-tabs');
    const active = tabs && $('[aria-current]', tabs);
    if (!active) return;

    const left = active.offsetLeft - tabs.offsetLeft;
    if (left < tabs.scrollLeft || left + active.offsetWidth > tabs.scrollLeft + tabs.clientWidth) tabs.scrollLeft = left - 24;
}

function initList() {
    const list = $('.l-daftar');
    if (!list) return;

    document.addEventListener('click', (event) => {
        const plain = !event.ctrlKey && !event.metaKey && !event.shiftKey;
        const setter = event.target.closest('.l-daftar [data-atur]');

        if (setter && plain) {
            event.preventDefault();
            setFilters({ [setter.dataset.atur]: setter.dataset.nilai });
        } else if (event.target.closest('.l-daftar [data-hapus-filter]') && plain) {
            event.preventDefault();
            setFilters(defaultFilters());
        } else if (event.target.closest('[data-buka-filter]')) {
            openFilterPanel();
        } else if (event.target.closest('[data-panel-hapus]')) {
            const defaults = defaultFilters();
            $$('[data-panel]', panel).forEach((field) => {
                if (field.type === 'radio') field.checked = field.value === defaults[field.dataset.panel];
                else field.value = defaults[field.dataset.panel] ?? '';
            });
            $('[data-panel-tanggal]', panel)?.toggleAttribute('hidden', true);
            setFilters(defaults);
        } else {
            const row = event.target.closest('.l-daftar [data-href]');
            if (row && !event.target.closest('a, button') && !String(getSelection())) {
                if (plain) location.assign(row.dataset.href);
                else window.open(row.dataset.href, '_blank', 'noopener');
            }
        }
    });

    document.addEventListener('change', (event) => {
        const { panel: name } = event.target.dataset;
        if (!name) return;
        if (name === 'waktu') $('[data-panel-tanggal]', panel)?.toggleAttribute('hidden', event.target.value !== 'x');
        setFilters({ [name]: event.target.value });
    });

    document.addEventListener('live-search:updated', () => {
        const incoming = $('.l-daftar [data-total-baru]');
        if (incoming) list.dataset.total = incoming.dataset.totalBaru;
        updatePanelCount();
        revealActiveTab();
    });

    // Kerangka muat hanya muncul bila data belum datang setelah 350 ms.
    let timer = null;
    new MutationObserver(() => {
        clearTimeout(timer);
        if (list.getAttribute('aria-busy') === 'true') timer = setTimeout(() => list.classList.add('lambat'), 350);
        else list.classList.remove('lambat');
    }).observe(list, { attributes: true, attributeFilter: ['aria-busy'] });

    revealActiveTab();
}

/* ---------- Pemeriksaan isian ---------- */
function setError(form, name, message) {
    const el = $(`[data-galat="${name}"]`, form);
    if (el) el.textContent = message;
    const inputs = $$(`:is(.l-in, .k-num input)[name="${name}"]`, form);
    inputs.forEach((input) => input.toggleAttribute('aria-invalid', false));
    if (message) inputs[0]?.setAttribute('aria-invalid', 'true');
}

/** Tampilkan pesan untuk [nama, pesan, elemen fokus]; true bila semua kosong. */
function report(form, checks) {
    checks.forEach(([name, message]) => setError(form, name, message));

    const failed = checks.find(([, message]) => message);
    if (!failed) return true;

    const target = failed[2] ?? $(`[name="${failed[0]}"]`, form);
    target?.focus({ preventScroll: true });
    (target?.closest('.l-field, .l-card') ?? target)?.scrollIntoView({ block: 'center' });

    return false;
}

export const text = (form, name) => form.elements[name]?.value.trim() ?? '';

// Batasnya sama dengan aturan di OperatorMachineDataController.
const invalidCount = (value) => !/^\d+$/.test(value) || Number(value) > 1000000;

// Halaman lain menambahkan aturan dan konfirmasinya sendiri (js/users.js).
export const RULES = {
    mesin: (form) => [
        ['kode_mesin', text(form, 'kode_mesin') ? '' : 'Kode mesin wajib diisi.'],
        ['nama_mesin', text(form, 'nama_mesin') ? '' : 'Nama mesin wajib diisi.'],
        ['id_line_produksi', text(form, 'id_line_produksi') ? '' : 'Pilih line produksi.'],
    ],
    'cari-mesin': (form) => [['kode_mesin', text(form, 'kode_mesin') ? '' : 'Ketik kode mesin dulu.']],
    ambil: (form) => [['password', form.elements.password.value ? '' : 'Masukkan password akun Anda.']],
    verifikasi: (form) => [
        ['hasil_verifikasi', text(form, 'hasil_verifikasi') ? '' : 'Pilih setujui atau tolak.'],
        ['catatan_verifikasi', text(form, 'hasil_verifikasi') === 'ditolak' && !text(form, 'catatan_verifikasi') ? 'Tulis alasan penolakan.' : ''],
    ],
    perbaikan: (form) => {
        const start = text(form, 'waktu_mulai');
        const end = text(form, 'waktu_selesai');

        return [
            ['status_pekerjaan', text(form, 'status_pekerjaan') ? '' : 'Pilih status pekerjaan.'],
            ['tindakan', text(form, 'status_pekerjaan') === 'selesai' && !text(form, 'tindakan') ? 'Tulis tindakan yang dilakukan sebelum menyelesaikan perbaikan.' : ''],
            ['waktu_mulai', end && !start ? 'Isi waktu mulai lebih dulu.' : ''],
            ['waktu_selesai', start && end && end < start ? 'Waktu selesai harus setelah waktu mulai.' : ''],
        ];
    },
    alihkan: (form) => [
        ['id_teknisi_baru', text(form, 'id_teknisi_baru') ? '' : 'Pilih teknisi pengganti.'],
        ['alasan', text(form, 'alasan') ? '' : 'Tulis alasan pengalihan.'],
    ],
    checkin: (form) => [['id_mesin', text(form, 'id_mesin') ? '' : 'Pilih mesin dulu.', $('[data-buka-mesin]', form)]],
    'data-mesin': (form) => {
        const production = text(form, 'jumlah_produksi');
        const reject = form.elements.jumlah_reject;
        if (production && !reject.value && !reject.validity.badInput) reject.value = 0;

        return [
            ['jumlah_produksi', invalidCount(production) ? 'Isi jumlah produksi dengan angka bulat. Tulis 0 jika tidak ada.' : ''],
            ['jumlah_reject', production && invalidCount(reject.value) ? 'Isi reject dengan angka bulat, 0 atau lebih.'
                : Number(reject.value) > Number(production) ? 'Reject tidak boleh lebih dari produksi.' : ''],
        ];
    },
};

/** Isi dialog per jenis form; null berarti langsung dikirim. */
export const CONFIRMATIONS = {
    'ganti-qr': (form) => ({
        title: 'Buat QR baru?',
        body: `Stiker lama di ${form.dataset.nama} langsung tidak berlaku. Siapkan untuk mencetak dan menempel stiker baru.`,
        button: 'Buat QR baru',
        danger: true,
    }),
    'arsip-mesin': (form) => ({
        title: 'Arsipkan mesin ini?',
        body: `${form.dataset.nama} hilang dari daftar. Riwayat kerusakannya tetap tersimpan.`,
        button: 'Arsipkan',
    }),
    'kembalikan-mesin': (form) => ({
        title: 'Kembalikan mesin ini?',
        body: `${form.dataset.nama} muncul lagi di daftar mesin dan QR-nya berlaku kembali.`,
        button: 'Kembalikan',
    }),
    verifikasi: (form) => {
        const approve = text(form, 'hasil_verifikasi') === 'disetujui';
        const first = form.dataset.jenis === 'awal';
        let body = first ? 'Laporan dikembalikan ke Operator beserta catatan Anda.' : 'Laporan dikembalikan ke Teknisi untuk diperbaiki ulang.';
        if (approve) body = first ? 'Laporan akan masuk antrean Teknisi.' : 'Laporan akan ditutup sebagai selesai.';

        return { title: approve ? 'Setujui laporan ini?' : 'Tolak laporan ini?', body, button: approve ? 'Setujui' : 'Tolak', danger: !approve };
    },
    alihkan: (form) => ({
        title: 'Alihkan teknisi?',
        body: `${form.elements.id_teknisi_baru.selectedOptions[0].text} akan menggantikan ${form.dataset.lama} sebagai penanggung jawab.`,
        button: 'Alihkan',
    }),
    checkout: (form) => ({
        title: 'Check out sekarang?',
        body: `${Number(form.dataset.belum) ? `${form.dataset.belum} jam belum diisi. ` : ''}Setelah check out, data mesin shift ini tidak bisa diisi atau diubah lagi.`,
        button: 'Check out',
    }),
};

function setSending(form, sending) {
    form.toggleAttribute('data-mengirim', sending);
    $$('button[type="submit"]', form).forEach((button) => {
        button.dataset.isi ??= button.innerHTML;
        button.innerHTML = sending ? (button.dataset.proses ?? 'Mengirim') : button.dataset.isi;
        if (sending) button.setAttribute('aria-busy', 'true');
        else button.removeAttribute('aria-busy');
    });
}

/** Server masih terjangkau? Hanya diperiksa bila peramban melaporkan terputus. */
async function serverReachable() {
    if (navigator.onLine) return true;

    try {
        await fetch('/favicon.ico', { method: 'HEAD', cache: 'no-store', signal: AbortSignal.timeout(4000) });

        return true;
    } catch {
        return false;
    }
}

function initForms() {
    $$('form[data-periksa]').forEach((form) => { form.noValidate = true; });

    // Dipasang di document karena isi daftar bisa diganti live-search. Fase
    // capture mendahului pencegah kirim ganda di layout, yang tugasnya
    // diambil alih oleh setSending().
    document.addEventListener('submit', async (event) => {
        const form = event.target;
        const kind = form.dataset.periksa;
        if (!kind) return;

        event.stopImmediatePropagation();
        event.preventDefault();
        if (form.hasAttribute('data-mengirim')) return;
        if (!(kind === 'laporan' ? form.periksaLaporan() : report(form, RULES[kind]?.(form) ?? []))) return;
        if (!(await setujui(kind, form, CONFIRMATIONS[kind]?.(form)))) return;

        setSending(form, true);
        if (!(await serverReachable())) {
            setSending(form, false);
            toast(form.dataset.gagal ?? (form.dataset.draf ? 'Belum terkirim' : 'Belum tersimpan'), form.dataset.draf
                ? 'Isian Anda tersimpan sebagai draf di perangkat ini. Kirim lagi setelah koneksi kembali.'
                : 'Coba lagi setelah koneksi kembali.');

            return;
        }

        form.submit();
        setTimeout(() => setSending(form, false), 60000);
    }, true);

    // Pesan hilang begitu isian yang bersangkutan diperbaiki.
    document.addEventListener('input', ({ target }) => {
        const form = target.closest('form[data-periksa]');
        if (form && target.name && !target.name.endsWith('[]')) setError(form, target.name, '');
    });

    // Kembali lewat tombol peramban memulihkan halaman apa adanya.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) $$('form[data-mengirim]').forEach((form) => setSending(form, false));
    });

    const technician = document.getElementById('id_teknisi_baru');
    if (technician) {
        const show = () => {
            const option = technician.selectedOptions[0];
            $('[data-nama-baru]').textContent = technician.value ? option.text : 'Belum dipilih';
            $('[data-inisial-baru]').textContent = technician.value ? option.dataset.inisial : '?';
        };
        technician.addEventListener('change', show);
        show();
    }
}

/* ---------- Formulir laporan ---------- */
const STEPS = ['Mesin', 'Kerusakan', 'Foto dan kirim'];
const MAX_FILES = 10;
const MAX_SIZE = 5 * 1024 * 1024;

const readDraft = (key) => {
    try { return JSON.parse(localStorage.getItem(key)); } catch { return null; }
};
const dropDraft = (key) => {
    try { localStorage.removeItem(key); } catch { /* penyimpanan ditolak peramban */ }
};

function initReportForm() {
    const form = $('.l-form');
    if (!form) return;

    const machine = form.elements.id_mesin;
    const description = form.elements.deskripsi_kerusakan;
    const product = form.elements.produk;
    const fileInput = document.getElementById('lampiran');
    const picker = $('[data-pilih-mesin]', form);
    const draftKey = form.dataset.draf;
    const machines = [...machine.options].filter((option) => option.value);
    const previews = new Map();
    let files = [];

    const selected = () => (machine.value ? machine.selectedOptions[0] : null);

    /* Mesin */
    const renderMachine = () => {
        const option = selected();
        picker.innerHTML = option
            ? chosenMachine(option)
            : `<button type="button" class="l-choose" data-buka-mesin>${icon('magnifying-glass')}<span><b>Pilih mesin</b><small>Cari kode, nama, atau line</small></span>${icon('caret-right')}</button>`;
    };

    const openMachinePanel = () => {
        const unique = (key, list = machines) => [...new Set(list.map((option) => option.dataset[key]).filter(Boolean))].sort();
        const options = (list, all) => `<option value="">${all}</option>${list.map((name) => `<option>${esc(name)}</option>`).join('')}`;

        openPanel('Pilih mesin', `<div class="l-mtop">
            <div class="l-search">${icon('magnifying-glass')}<input class="l-in" type="search" data-cari-mesin placeholder="Cari kode, nama, atau line" aria-label="Cari mesin" autocomplete="off"></div>
            <div class="l-mfil"><select class="l-in" data-mesin-gedung aria-label="Gedung">${options(unique('gedung'), 'Semua gedung')}</select><select class="l-in" data-mesin-line aria-label="Line produksi"></select></div>
        </div><div data-daftar-mesin></div>`, '', true);

        const search = $('[data-cari-mesin]', panel);
        const building = $('[data-mesin-gedung]', panel);
        const line = $('[data-mesin-line]', panel);

        const render = () => {
            const found = matchMachines(machines, search.value).filter((option) => (!building.value || option.dataset.gedung === building.value)
                && (!line.value || option.dataset.line === line.value));
            const caption = (items) => `${items.filter((option) => !option.disabled).length} dari ${items.length} bisa dipilih`;

            $('[data-daftar-mesin]', panel).innerHTML = machineGroups(found, machine.value, caption) || (machines.length
                ? '<div class="l-empty"><b>Mesin tidak ditemukan</b>Periksa kode mesin atau ganti gedung dan line.</div>'
                : '<div class="l-empty"><b>Belum ada mesin</b>Anda belum ditempatkan di line yang memiliki mesin. Hubungi admin.</div>');
        };
        const fillLines = () => {
            line.innerHTML = options(unique('line', machines.filter((option) => !building.value || option.dataset.gedung === building.value)), 'Semua line');
        };

        search.addEventListener('input', render);
        building.addEventListener('change', () => { fillLines(); render(); });
        line.addEventListener('change', render);
        fillLines();
        render();
    };

    /* Berkas: input.files diisi ulang lewat DataTransfer agar pilihan bertambah. */
    const savedCount = () => $$('[name="lampiran_hapus[]"]:not(:checked)', form).length;

    // CSP hanya mengizinkan gambar dari situs sendiri dan data:, bukan blob:.
    const loadPreview = (file) => {
        previews.set(file, '');
        const reader = new FileReader();
        reader.addEventListener('load', () => {
            if (!files.includes(file)) return;
            previews.set(file, reader.result);
            renderFiles();
        });
        reader.readAsDataURL(file);
    };

    const renderFiles = () => {
        const transfer = new DataTransfer();
        files.forEach((file) => transfer.items.add(file));
        fileInput.files = transfer.files;

        $('[data-berkas]', form).innerHTML = files.map((file, index) => {
            const image = file.type.startsWith('image/');
            if (image && !previews.has(file)) loadPreview(file);
            const thumb = image ? (previews.get(file) ? `<img src="${previews.get(file)}" alt="">` : '<span class="d-ic netral"></span>') : `<span class="d-ic red">${icon('file-pdf')}</span>`;
            const size = file.size < 104858 ? `${Math.ceil(file.size / 1024)} KB` : `${(file.size / 1048576).toFixed(1).replace('.', ',')} MB`;

            return `<div class="l-file">${thumb}<span><b>${esc(file.name)}</b><small>${size}</small></span><button type="button" class="l-x" data-buang="${index}" aria-label="Hapus ${esc(file.name)}">${icon('trash')}</button></div>`;
        }).join('');
        renderSummary();
    };

    const addFiles = (incoming) => {
        const problems = [];

        for (const file of incoming) {
            if (files.some((known) => known.name === file.name && known.size === file.size && known.lastModified === file.lastModified)) continue;
            if (!/\.(jpe?g|png|webp|pdf)$/i.test(file.name)) problems.push(`${file.name}: format tidak didukung.`);
            else if (file.size > MAX_SIZE) problems.push(`${file.name}: lebih dari 5 MB.`);
            else if (savedCount() + files.length >= MAX_FILES) {
                problems.push('Paling banyak 10 berkas.');
                break;
            } else files.push(file);
        }
        renderFiles();
        setError(form, 'lampiran', problems.join(' '));
    };

    /* Ringkasan */
    const renderSummary = () => {
        const option = selected();
        const length = description.value.trim().length;
        const count = savedCount() + files.length;
        const urgency = $('[name="tingkat_urgensi"]:checked', form);

        $('[data-hitung]', form).textContent = `${description.value.length} / 2000`;
        $('[data-ringkasan]', form).innerHTML = [
            ['Mesin', option ? `${option.dataset.nama} (${option.dataset.kode})` : 'Belum dipilih', !!option],
            ['Urgensi', urgency?.closest('label').textContent.trim() ?? 'Belum dipilih', !!urgency],
            ['Deskripsi', length >= 10 ? 'Sudah diisi' : 'Minimal 10 karakter', length >= 10],
            ['Lampiran', count ? `${count} berkas` : 'Tidak ada', count > 0],
        ].map(([label, value, done]) => `<li class="${done ? 'ok' : ''}"><i>${icon('check')}</i><div><small>${label}</small><b>${esc(value)}</b></div></li>`).join('');
    };

    /* Langkah (hanya terlihat di <1024px) */
    const step = () => Number(form.dataset.step);
    const goTo = (number) => {
        form.dataset.step = number;
        $('[data-langkah-judul]', form).textContent = STEPS[number - 1];
        $('[data-langkah-ke]', form).textContent = `Langkah ${number} dari ${STEPS.length}`;
        $$('.l-wiz li', form).forEach((bar, index) => bar.classList.toggle('on', index < number));
        $('[data-langkah-mundur]', form).textContent = number === 1 ? 'Batal' : 'Kembali';
        $('[data-langkah-maju]', form).hidden = number === STEPS.length;
        $('[data-langkah-kirim]', form).hidden = number !== STEPS.length;
    };
    const checkMachine = () => ['id_mesin', machine.value ? '' : 'Pilih mesin yang rusak.', $('[data-buka-mesin]', form)];
    const checkDescription = () => ['deskripsi_kerusakan', description.value.trim().length < 10 ? 'Tulis minimal 10 karakter.' : ''];
    const checkFiles = () => ['lampiran', savedCount() + files.length > MAX_FILES ? 'Paling banyak 10 berkas, termasuk yang sudah tersimpan.' : '', fileInput];

    form.periksaLaporan = () => {
        const checks = [checkMachine(), checkDescription(), checkFiles()];
        const failed = checks.findIndex(([, message]) => message);
        if (failed >= 0) goTo(failed + 1);

        return report(form, checks);
    };

    /* Draf, hanya untuk laporan baru */
    const saveDraft = () => {
        if (!draftKey) return;
        const draft = { mesin: machine.value, deskripsi: description.value, produk: product.value, urgensi: form.elements.tingkat_urgensi.value, waktu: Date.now() };

        if (!draft.mesin && !draft.deskripsi && !draft.produk) return dropDraft(draftKey);
        try { localStorage.setItem(draftKey, JSON.stringify(draft)); } catch { /* penyimpanan penuh atau ditolak */ }
    };

    const restoreDraft = () => {
        const draft = draftKey && !form.hasAttribute('data-ada-galat') ? readDraft(draftKey) : null;
        if (!draft || (form.hasAttribute('data-dari-qr') && draft.mesin !== machine.value)) return;

        const option = machines.find((item) => item.value === draft.mesin);
        if (option && !option.disabled) machine.value = draft.mesin;
        description.value = draft.deskripsi ?? '';
        product.value = draft.produk ?? '';
        const urgency = $(`[name="tingkat_urgensi"][value="${CSS.escape(draft.urgensi ?? '')}"]`, form);
        if (urgency) urgency.checked = true;

        const when = new Date(draft.waktu).toLocaleString('id-ID', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
        const banner = document.createElement('div');
        banner.className = 'l-draft';
        banner.innerHTML = `${icon('clock-counter-clockwise')}<span>Melanjutkan draf ${esc(when)}. Foto perlu dipilih lagi.</span><button type="button">Hapus draf</button>`;
        $('button', banner).addEventListener('click', () => {
            dropDraft(draftKey);
            location.reload();
        });
        $('.l-two', form).before(banner);
    };

    /* Peristiwa */
    document.addEventListener('click', (event) => {
        const choice = event.target.closest('[data-mesin]');
        const removed = event.target.closest('[data-buang]');

        if (event.target.closest('[data-buka-mesin]')) openMachinePanel();
        else if (choice) {
            machine.value = choice.dataset.mesin;
            setError(form, 'id_mesin', '');
            renderMachine();
            renderSummary();
            saveDraft();
            panel.close();
            $('[data-buka-mesin]', form).focus();
        } else if (removed) {
            const [file] = files.splice(Number(removed.dataset.buang), 1);
            previews.delete(file);
            renderFiles();
            setError(form, 'lampiran', '');
        } else if (event.target.closest('[data-langkah-mundur]')) {
            if (step() === 1) location.assign(form.dataset.batal);
            else { goTo(step() - 1); scrollTo(0, 0); }
        } else if (event.target.closest('[data-langkah-maju]')) {
            if (report(form, [step() === 1 ? checkMachine() : checkDescription()])) { goTo(step() + 1); scrollTo(0, 0); }
        }
    });
    form.addEventListener('input', (event) => {
        if (event.target === fileInput) return;
        renderSummary();
        saveDraft();
    });
    fileInput.addEventListener('change', () => addFiles([...fileInput.files]));

    const drop = $('.l-drop', form);
    ['dragover', 'dragleave', 'drop'].forEach((type) => drop.addEventListener(type, () => drop.classList.toggle('over', type === 'dragover')));

    // Mesin dari QR atau isian lama bisa saja sedang punya laporan aktif.
    if (machine.selectedOptions[0]?.disabled) {
        const name = machine.selectedOptions[0].dataset.nama;
        machine.value = '';
        if (!$('[data-galat="id_mesin"]', form).textContent) setError(form, 'id_mesin', `${name} masih ada laporan aktif. Pilih mesin lain.`);
    }

    restoreDraft();
    renderMachine();
    renderSummary();
    goTo(step() || 1);
}

/* ---------- Jaringan ---------- */
function initNetwork(page) {
    const bar = document.createElement('div');
    bar.className = 'l-net';
    bar.setAttribute('role', 'status');
    bar.innerHTML = `<svg class="ph" viewBox="0 0 256 256" fill="none" stroke="currentColor" stroke-width="16" stroke-linecap="round" aria-hidden="true"><path d="M48 40l160 176M24 92a152 152 0 0 1 48-30M232 92a151 151 0 0 0-122-39M59 128a104 104 0 0 1 38-23M197 128a104 104 0 0 0-41-24M93 164a56 56 0 0 1 48-11"/><circle cx="128" cy="200" r="6" fill="currentColor"/></svg>
        <span><b>Koneksi terputus.</b> ${$('.l-form[data-draf]') ? 'Isian Anda disimpan sebagai draf di perangkat ini.' : 'Data yang tampil mungkin belum terbaru.'}</span>`;
    const sync = () => { bar.hidden = navigator.onLine; };
    page.prepend(bar);
    window.addEventListener('online', sync);
    window.addEventListener('offline', sync);
    sync();
}

/** Nomor halaman yang diketik langsung dibuka, dibatasi ke halaman yang ada. */
function initPager() {
    document.addEventListener('change', (event) => {
        const pager = event.target.closest('form[data-halaman]');
        if (!pager || !event.target.value) return;

        event.target.value = Math.min(Math.max(1, Math.round(Number(event.target.value)) || 1), Number(event.target.max));
        pager.submit();
    });
}

export function initLaporan() {
    const page = $('.lap');
    if (!page) return;

    // Draf dihapus hanya setelah server memastikan laporannya tersimpan.
    if (page.hasAttribute('data-laporan-terkirim')) {
        dropDraft(`laporin:draf-laporan:${$('meta[name="user-id"]')?.content}`);
    }

    initNetwork(page);
    initPager();
    initList();
    initForms();
    initReportForm();
}
