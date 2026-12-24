/* ============================================================ */
/* JADWAL: panel shift, form grup rotasi, pemilihan anggota,    */
/* dan kalender. Panel dan form memakai js/users.js dan         */
/* js/laporan.js.                                               */
/* ============================================================ */
import { $, $$, CONFIRMATIONS, esc, icon, RULES, text } from './laporan';

const DAY = 864e5;
// Tanggal dihitung dalam UTC supaya selisihnya selalu kelipatan satu hari.
const toDate = (iso) => new Date(`${iso}T00:00Z`);
const shiftDay = (iso, days) => new Date(toDate(iso).getTime() + days * DAY).toISOString().slice(0, 10);
const daysBetween = (from, to) => Math.round((toDate(to) - toDate(from)) / DAY);
const readable = (iso, options = { day: 'numeric', month: 'short', year: 'numeric' }) => toDate(iso).toLocaleDateString('id-ID', { ...options, timeZone: 'UTC' });

/* ---------- Shift ---------- */
const minutes = (time) => Number(time.slice(0, 2)) * 60 + Number(time.slice(3, 5));

function describeShift(form) {
    const box = $('[data-lihat-jam]', form);
    const start = text(form, 'jam_mulai');
    const end = text(form, 'jam_selesai');
    const complete = start && end && start !== end;
    const [from, to] = complete ? [minutes(start), minutes(end)] : [0, 0];
    const bar = (left, right, side = '') => `<i class="${side}" style="left:${left / 14.4}%;width:${(right - left) / 14.4}%"></i>`;
    const length = (to - from + 1440) % 1440;
    const overnight = to < from;

    $('.j-pita', box).style.setProperty('--c', form.elements.warna.value);
    $('.j-pita', box).innerHTML = !complete ? '' : overnight ? bar(0, to, 'kiri') + bar(from, 1440, 'kanan') : bar(from, to);
    $('p', box).textContent = complete
        ? `${Math.floor(length / 60)} jam${length % 60 ? ` ${length % 60} menit` : ''}${overnight ? `, selesai besoknya pukul ${end}` : ''}`
        : 'Isi jam mulai dan selesai.';
}

function useCustomColor(picker) {
    const box = picker.closest('.j-bebas');
    const radio = $('[type="radio"]', box);
    radio.value = picker.value;
    radio.checked = true;
    box.classList.add('ada');
    box.style.setProperty('--c', picker.value);
    $('span', box).textContent = picker.value.toUpperCase();
    describeShift(picker.form);
}

function initShifts() {
    document.addEventListener('input', ({ target }) => {
        if (target.matches('[data-warna-bebas]')) return useCustomColor(target);
        const form = target.closest('form[data-periksa="shift"]');
        if (form) describeShift(form);
    });

    // Warna sendiri yang sudah ada bisa dipilih lagi tanpa mengubah nilainya.
    document.addEventListener('click', ({ target }) => {
        const picker = target.closest('.j-bebas.ada')?.querySelector('[data-warna-bebas]');
        if (picker) useCustomColor(picker);
    });
}

/* ---------- Memilih orang ---------- */
function refreshPeople(form) {
    const panel = form.closest('dialog');
    const query = $('[data-cari-orang]', form).value.trim().toLowerCase();
    const rows = $$('[data-orang]', form);
    rows.forEach((row) => { row.hidden = !row.dataset.orang.includes(query); });

    const shown = rows.filter((row) => !row.hidden);
    const free = shown.filter((row) => !('terkunci' in row.dataset));
    const all = $('[data-baris-semua]', form);
    if (all) {
        all.hidden = free.length < 2;
        $('[data-jumlah-bebas]', all).textContent = free.length;
        $('input', all).checked = free.length > 0 && free.every((row) => $('input', row).checked);
    }
    const lockedTitle = $('[data-judul-terkunci]', form);
    if (lockedTitle) lockedTitle.hidden = shown.length === free.length;
    $('[data-orang-kosong]', form).hidden = shown.length > 0;

    const count = $$('[name="id_user[]"]:checked', form).length;
    const save = $('[data-simpan-orang]', panel);
    save.disabled = !count;
    save.textContent = count ? `Tambahkan ${count} orang` : 'Pilih orangnya dulu';
}

function followGroup(form) {
    const url = form.elements._grup?.selectedOptions[0]?.dataset.url;
    if (url) form.action = url;
}

function initPeople() {
    document.addEventListener('input', ({ target }) => {
        const form = target.closest('form[data-periksa="orang"]');
        if (!form) return;

        if (target.matches('[data-pilih-semua]')) {
            $$('[data-orang]:not([hidden]) [name="id_user[]"]', form).forEach((box) => { box.checked = target.checked; });
        }
        if (target.name === 'id_user[]' || target.matches('[data-pilih-semua]')) $('[data-galat="id_user"]', form).textContent = '';
        followGroup(form);
        refreshPeople(form);
    });

    // Enter di kolom cari jangan mengirim pilihan.
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && event.target.matches('[data-cari-orang]')) event.preventDefault();
    });

    const search = $('[data-cari-anggota]');
    search?.addEventListener('input', () => {
        const query = search.value.trim().toLowerCase();
        const rows = $$('[data-anggota]', search.closest('section'));
        rows.forEach((row) => { row.hidden = !row.dataset.anggota.includes(query); });
        const empty = rows.every((row) => row.hidden);
        $('[data-anggota-kosong]').hidden = !empty;
        $('.j-tabel').classList.toggle('kosong', empty);
    });
}

/* ---------- Form grup ---------- */
const DAY_OFF = 'libur';

/** Giliran pada satu tanggal, sama dengan ShiftRotationService::untukGrup(). */
function turnOn(plan, iso) {
    const day = daysBetween(plan.mulai, iso);
    if (day < 0 || !plan.aktif || !plan.urutan.length) return null;
    const cycle = plan.kerja + plan.libur;

    return day % cycle >= plan.kerja ? DAY_OFF : plan.urutan[Math.floor(day / cycle) % plan.urutan.length];
}

let groupForm = null;

function createGroupForm(form) {
    const data = JSON.parse(form.dataset.jadwal);
    const shifts = new Map(data.shifts.map((shift) => [shift.id, shift]));
    let order = data.urutan.filter((id) => shifts.has(id));

    const number = (name) => {
        const input = form.elements[name];

        return Math.min(60, Math.max(Number(input.min), Math.floor(Number(input.value)) || 0));
    };
    const plan = () => ({
        kerja: number('interval_hari'),
        libur: number('jumlah_hari_libur'),
        urutan: order,
        mulai: text(form, 'tanggal_mulai') || data.hariIni,
        aktif: (form.elements.status_aktif?.value ?? '1') === '1',
    });
    const say = (value) => (value === null ? 'tanpa jadwal' : value === DAY_OFF ? 'libur' : shifts.get(value)?.nama ?? 'tanpa jadwal');

    /** [sebelum, sesudah] bila giliran anggota hari ini berubah. */
    const change = () => {
        if (!data.lama || !data.anggota || !order.length) return null;
        const pair = [say(turnOn(data.lama, data.hariIni)), say(turnOn(plan(), data.hariIni))];

        return pair[0] === pair[1] ? null : pair;
    };

    const orderItem = (id, index) => {
        const { nama, jam, warna, aktif } = shifts.get(id);
        const button = (attribute, enabled, label, name) => `<button type="button" class="l-x" ${attribute} ${enabled ? '' : 'disabled'} aria-label="${label} ${esc(nama)}">${icon(name)}</button>`;

        return `<li style="--c:${esc(warna)}"><input type="hidden" name="urutan_shift[]" value="${id}"><span>${esc(nama)}<small>${esc(jam)}${aktif ? '' : ', nonaktif'}</small></span>${button(`data-tukar="${index}"`, index > 0, 'Naikkan', 'arrow-up')}${button(`data-tukar="${index + 1}"`, index < order.length - 1, 'Turunkan', 'arrow-down')}${button(`data-lepas="${id}"`, true, 'Lepas', 'x')}</li>`;
    };

    const calendar = (current, first) => {
        const days = Array.from({ length: 28 }, (_, index) => shiftDay(first, index));
        const cell = (iso) => {
            const turn = turnOn(current, iso);
            const shift = shifts.get(turn);
            const kind = shift ? '' : turn ? 'off' : 'lewat';

            return `<div class="${kind}${iso === data.hariIni ? ' hari' : ''}" ${shift ? `style="--c:${esc(shift.warna)}"` : ''} title="${readable(iso, { weekday: 'long', day: 'numeric', month: 'long' })}"><b>${Number(iso.slice(8))}</b><span>${shift ? esc(shift.pendek) : turn ? 'Libur' : '-'}</span></div>`;
        };

        return `<div class="j-tgl">${days.slice(0, 7).map((iso) => `<small>${readable(iso, { weekday: 'short' })}</small>`).join('')}${days.map(cell).join('')}</div>`;
    };

    const result = (current) => {
        if (!order.length) return '<div class="l-empty"><b>Pilih shift dulu</b>Contoh jadwalnya muncul di sini.</div>';

        const moved = change();
        const warning = moved ? `<div class="u-kena awas">${icon('warning')}<span><b>Jadwal hari ini berubah.</b> ${data.anggota} anggota pindah dari ${esc(moved[0])} ke ${esc(moved[1])} begitu disimpan.</span></div>` : '';
        if (!current.aktif) return `${warning}<div class="l-empty"><b>Grup nonaktif</b>Anggotanya tidak punya jadwal sampai grup diaktifkan lagi.</div>`;

        const first = current.mulai > data.hariIni ? current.mulai : data.hariIni;
        const name = esc(shifts.get(order[0]).nama);
        const rest = current.libur ? `, libur ${current.libur} hari` : ' tanpa libur';
        const next = order.length > 1 ? `, lalu ganti shift. Kembali ke ${name} setiap ${(current.kerja + current.libur) * order.length} hari.` : `, selalu di ${name}.`;

        return `${warning}<p class="j-kalimat">Masuk ${current.kerja} hari${rest}${next}</p>${calendar(current, first)}<p class="l-help">${readable(first)} sampai ${readable(shiftDay(first, 27))}</p>`;
    };

    const render = () => {
        const current = plan();
        $('[data-urutan]', form).innerHTML = order.map(orderItem).join('');
        $('[data-pilihan-shift]', form).innerHTML = data.shifts.filter((shift) => shift.aktif && !order.includes(shift.id))
            .map((shift) => `<button type="button" class="l-btn" data-pakai="${shift.id}">${icon('plus')}<i class="j-dot" style="--c:${esc(shift.warna)}"></i>${esc(shift.nama)}</button>`).join('');
        $$('[data-pola]', form).forEach((button) => button.setAttribute('aria-pressed', button.dataset.pola === `${current.kerja},${current.libur}`));
        $('[data-hasil]', form).innerHTML = result(current);
    };

    const setNumber = (name, value) => {
        const input = form.elements[name];
        input.value = Math.min(Number(input.max), Math.max(Number(input.min), value));
        $(`[data-galat="${name}"]`, form).textContent = '';
        input.removeAttribute('aria-invalid');
    };

    form.addEventListener('click', ({ target }) => {
        const button = target.closest('button');
        if (!button) return;
        const { pakai, lepas, tukar, ubah, n, pola } = button.dataset;

        if (pakai) order = [...order, Number(pakai)];
        else if (lepas) order = order.filter((id) => id !== Number(lepas));
        else if (tukar) [order[tukar - 1], order[tukar]] = [order[tukar], order[tukar - 1]];
        else if (ubah) setNumber(ubah, number(ubah) + Number(n));
        else if (pola) pola.split(',').forEach((value, index) => setNumber(['interval_hari', 'jumlah_hari_libur'][index], Number(value)));
        else return;

        if (pakai || lepas || tukar) $('[data-galat="urutan_shift"]', form).textContent = '';
        render();
        // Tombol yang ditekan ikut digambar ulang, jadi fokusnya dikembalikan.
        if (tukar) $(`[data-tukar="${tukar}"]:not(:disabled)`, form)?.focus();
        else if (pakai || lepas) ($('[data-pakai]', form) ?? $('[data-lepas]', form))?.focus();
    });
    form.addEventListener('input', render);
    render();

    return { order: () => order, change, count: data.anggota };
}

/* ---------- Pemeriksaan isian ---------- */
const outOfRange = (form, name) => {
    const { value, min, max } = form.elements[name];

    return !/^\d+$/.test(value) || Number(value) < Number(min) || Number(value) > Number(max) ? `Isi ${min} sampai ${max} hari.` : '';
};

Object.assign(RULES, {
    shift: (form) => {
        const name = text(form, 'nama_shift');
        const start = text(form, 'jam_mulai');
        const end = text(form, 'jam_selesai');
        const taken = JSON.parse(form.dataset.namaLain).includes(name.toLowerCase());
        const used = form.elements.status_aktif.value === '0' && form.dataset.grup;

        return [
            ['nama_shift', !name ? 'Nama shift wajib diisi.' : taken ? 'Nama ini sudah dipakai shift lain.' : ''],
            ['jam_mulai', start ? '' : 'Isi jam mulai.'],
            ['jam_selesai', !end ? 'Isi jam selesai.' : start === end ? 'Jam selesai tidak boleh sama dengan jam mulai.' : ''],
            ['status_aktif', used ? `Masih dipakai di ${used}. Keluarkan dulu dari urutan shift grup itu.` : ''],
        ];
    },
    grup: (form) => [
        ['nama_jadwal', text(form, 'nama_jadwal') ? '' : 'Nama grup wajib diisi.'],
        ['urutan_shift', groupForm.order().length ? '' : 'Pilih minimal satu shift.', $('[data-pakai]', form)],
        ['interval_hari', outOfRange(form, 'interval_hari')],
        ['jumlah_hari_libur', outOfRange(form, 'jumlah_hari_libur')],
        ['tanggal_mulai', text(form, 'tanggal_mulai') ? '' : 'Isi tanggalnya.'],
    ],
    orang: (form) => [
        ['tanggal_mulai_rotasi', text(form, 'tanggal_mulai_rotasi') ? '' : 'Isi tanggal mulai ikut jadwal.'],
        ['id_user', $('[name="id_user[]"]:checked', form) ? '' : 'Pilih orangnya dulu.', $('[name="id_user[]"]', form)],
    ],
});

Object.assign(CONFIRMATIONS, {
    'hapus-shift': (form) => ({
        title: 'Hapus shift ini?',
        body: `${form.dataset.nama} hilang dari pilihan shift.`,
        button: 'Hapus',
        danger: true,
    }),
    grup: (form) => (groupForm.change() ? {
        title: 'Ubah jadwal hari ini?',
        body: `Shift ${groupForm.count} anggota ${text(form, 'nama_jadwal')} hari ini ikut berubah. Beri tahu mereka setelah disimpan.`,
        button: 'Simpan jadwal',
    } : null),
    'keluarkan-anggota': (form) => ({
        title: `Keluarkan ${form.dataset.nama}?`,
        body: `Jadwalnya di ${form.dataset.grup} berhenti hari ini juga.${form.dataset.operator === '1' ? ' Ia tidak bisa check in sampai masuk grup lain.' : ''}`,
        button: 'Keluarkan',
        danger: true,
    }),
    'hapus-grup': (form) => ({
        title: 'Hapus grup ini?',
        body: `${form.dataset.nama}${Number(form.dataset.anggota) ? ` dan jadwal ${form.dataset.anggota} anggotanya` : ''} hilang. Ini tidak bisa dikembalikan.`,
        button: 'Hapus grup',
        danger: true,
    }),
});

/* ---------- Kalender ---------- */
// Tanggal yang disembunyikan di form pencarian memicu partials/live-search,
// sehingga pindah hari atau minggu tidak memuat ulang halaman.
function initCalendar() {
    if (!$('[data-kalender]')) return;
    let focus = null;

    document.addEventListener('click', (event) => {
        const link = event.target.closest('[data-kalender] a[data-tanggal]');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey) return;

        event.preventDefault();
        focus = link.dataset.fokus ?? '';
        const { mulai, tanggal } = $('[data-kalender] form').elements;
        mulai.value = link.dataset.mulai;
        tanggal.value = link.dataset.tanggal;
        tanggal.dispatchEvent(new Event('change', { bubbles: true }));
    });

    document.addEventListener('live-search:updated', () => {
        if (focus) $(`[data-kalender] [data-fokus="${focus}"]`)?.focus({ preventScroll: true });
        focus = null;
    });
}

export function initJadwal() {
    initShifts();
    initPeople();
    initCalendar();

    // Dikirim js/users.js setiap kali panel dibuka.
    document.addEventListener('panel:dibuka', ({ target }) => {
        const shift = $('form[data-periksa="shift"]', target);
        const people = $('form[data-periksa="orang"]', target);
        if (shift) describeShift(shift);
        if (people) {
            followGroup(people);
            refreshPeople(people);
        }
    });

    const form = $('form[data-periksa="grup"]');
    if (form) groupForm = createGroupForm(form);
}
