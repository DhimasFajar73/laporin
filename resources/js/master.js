/* ============================================================ */
/* MASTER: gedung, line, role, dan rincian audit log. Panel dan */
/* form memakai js/users.js dan js/laporan.js.                  */
/* ============================================================ */
import { $, $$, CONFIRMATIONS, esc, icon, openPanel, RULES, text } from './laporan';
import { BERISIKO } from './sandi';

/* ---------- Role: izin yang menyala dan yang berubah ---------- */
const boxes = (form) => $$('[data-izin]', form);
const permissions = (form) => boxes(form).filter((box) => box.checked).map((box) => box.value);
const before = (form) => JSON.parse(form.dataset.awal ?? 'null');

function difference(form) {
    const old = before(form);
    if (!old) return [[], []];
    const now = permissions(form);

    return [now.filter((name) => !old.includes(name)), old.filter((name) => !now.includes(name))];
}

Object.assign(RULES, {
    gedung: (form) => [
        ['nama_gedung', text(form, 'nama_gedung') ? '' : 'Nama gedung wajib diisi.'],
        ['kode_gedung', text(form, 'kode_gedung') ? '' : 'Kode gedung wajib diisi.'],
    ],
    line: (form) => [
        ['id_gedung', text(form, 'id_gedung') ? '' : 'Pilih gedungnya.'],
        ['nama_line_produksi', text(form, 'nama_line_produksi') ? '' : 'Nama line wajib diisi.'],
        ['kode_line', text(form, 'kode_line') ? '' : 'Kode line wajib diisi.'],
    ],
    role: (form) => [
        ['nama_role', text(form, 'nama_role') ? '' : 'Nama role wajib diisi.'],
        ['hak_akses', permissions(form).length ? '' : 'Pilih minimal satu profil atau izin.', $('[data-profil]', form)],
    ],
});

const remove = (what, body) => (form) => ({
    title: `Hapus ${what} ini?`,
    body: `${form.dataset.nama} ${body} Ini tidak bisa dikembalikan.`,
    button: `Hapus ${what}`,
    danger: true,
});

Object.assign(CONFIRMATIONS, {
    'hapus-gedung': remove('gedung', 'hilang dari daftar.'),
    'hapus-line': remove('line', 'hilang dari daftar.'),
    'hapus-role': remove('role', 'hilang dari pilihan role.'),
    role: (form) => {
        const [, removed] = difference(form);
        const users = Number(form.dataset.user);

        return removed.length && users ? {
            title: `Cabut ${removed.length} izin?`,
            body: `${users} user dengan role ${text(form, 'nama_role')} langsung kehilangan izin itu, termasuk yang sedang login.`,
            button: 'Simpan role',
        } : null;
    },
});

// Tindakan yang meminta password; penjaga di server ada di routes/web.php dan RoleController::update().
Object.assign(BERISIKO, {
    'hapus-role': () => ({}),
    role: (form) => {
        const nama = text(form, 'nama_role');
        if (!before(form)) return { title: `Tambah role ${nama}?`, body: `Berisi ${permissions(form).length} izin dan bisa langsung dipilih di form user.`, button: 'Tambah role' };

        const [added, removed] = difference(form);
        if (!added.length && !removed.length) return null;
        const users = Number(form.dataset.user);
        const parts = [added.length && `beri ${added.length} izin`, removed.length && `cabut ${removed.length} izin`].filter(Boolean).join(' dan ');

        return {
            title: `${parts[0].toUpperCase()}${parts.slice(1)}?`,
            body: users ? `Berlaku untuk ${users} user dengan role ${nama}, termasuk yang sedang login.` : `Role ${nama} belum dipakai user.`,
            button: 'Simpan role',
        };
    },
});

const MAX_CHANGES = 6;

function renderRole(form) {
    const fromProfile = new Set($$('[data-profil]:checked', form).flatMap((box) => JSON.parse(box.dataset.profil)));
    const readOnly = $('[data-profil]', form).disabled;

    boxes(form).forEach((box) => {
        const locked = fromProfile.has(box.value);
        box.checked = locked || 'sendiri' in box.dataset;
        box.disabled = locked || readOnly;
        box.parentElement.classList.toggle('kunci', locked);
    });

    const open = $$('[data-bagian]', form).filter((group) => {
        const all = $$('[data-izin]', group);
        const on = all.filter((box) => box.checked).length;
        group.classList.toggle('ada', on > 0);
        $('[data-jumlah]', group).textContent = on ? `${on} dari ${all.length}` : 'Tidak bisa dibuka';

        return on > 0;
    });

    const list = open.map((group) => {
        const names = $$('[data-izin]:checked', group).map((box) => box.dataset.pendek);
        const detail = group.dataset.bagian === 'dashboard' ? `${names.length} bagian` : names.map((name, i) => (i ? name.toLowerCase() : name)).join(', ');

        return `<li>${$('.d-ic', group).outerHTML}<span><b>${esc(group.dataset.sebutan)}</b><small>${esc(detail)}</small></span></li>`;
    });

    const describe = (label, names) => {
        if (!names.length) return '';
        const items = names.slice(0, MAX_CHANGES).map((name) => {
            const box = $(`[data-izin][value="${CSS.escape(name)}"]`, form);

            return `<li>${esc(box ? `${box.closest('[data-bagian]').dataset.sebutan}: ${box.dataset.pendek.toLowerCase()}` : name)}</li>`;
        });
        if (names.length > MAX_CHANGES) items.push(`<li>dan ${names.length - MAX_CHANGES} lainnya</li>`);

        return `<i>${label}</i><ul>${items.join('')}</ul>`;
    };
    const [added, removed] = difference(form);
    const users = Number(form.dataset.user);
    const noDashboard = open.length && !$('[data-izin][value="dashboard.view"]', form).checked;

    $('[data-hasil]', form).innerHTML = [
        list.length ? `<ul class="r-daftar">${list.join('')}</ul>` : '<div class="l-empty"><b>Belum ada izin</b>Pilih profil atau izin dulu.</div>',
        noDashboard ? `<div class="u-kena awas">${icon('warning')}<span><b>Dashboard mati.</b> Itu halaman pertama setelah login, jadi user role ini langsung melihat halaman ditolak.</span></div>` : '',
        added.length || removed.length ? `<div class="u-kena r-beda">${icon('info')}<span><b>${users ? `Langsung berlaku untuk ${users} user` : 'Perubahan'}</b>${describe('Ditambah', added)}${describe('Dicabut', removed)}</span></div>` : '',
    ].join('');
}

function initRole() {
    const form = document.getElementById('form-role');
    if (!form) return;

    const find = (name) => boxes(form).find((box) => box.value === name);
    // Izin induk ikut menyala; mematikannya ikut mematikan izin yang bergantung padanya.
    const turnOn = (box) => {
        for (let next = box; next; next = find(next.dataset.induk)) next.dataset.sendiri = '';
    };
    const turnOff = (box) => {
        delete box.dataset.sendiri;
        boxes(form).filter((child) => child.dataset.induk === box.value).forEach(turnOff);
    };

    form.addEventListener('change', ({ target }) => {
        if ('izin' in target.dataset) (target.checked ? turnOn : turnOff)(target);
        else if (!('profil' in target.dataset)) return;

        $('[data-galat="hak_akses"]', form).textContent = '';
        renderRole(form);
    });
    renderRole(form);
}

/* ---------- Gedung: line baru langsung di gedung yang diklik ---------- */
function initGedung() {
    document.addEventListener('click', ({ target }) => {
        const button = target.closest('[data-gedung][data-buka-panel]');
        const select = button && $('dialog[open] [name="id_gedung"]');
        if (select) select.value = button.dataset.gedung;
    });
}

/* ---------- Audit log: rincian satu aktivitas ---------- */
const value = (item) => {
    if (item === 'Kosong') return '<span class="u-abu">Kosong</span>';
    if (item !== null && typeof item === 'object') return esc(Array.isArray(item) && item.every((x) => typeof x !== 'object') ? item.join(', ') : JSON.stringify(item));

    return esc(item);
};
const row = (label, content, note = '') => `<div><dt>${esc(label)}</dt><dd>${content}${note ? `<small>${esc(note)}</small>` : ''}</dd></div>`;

function changeList({ jenis, changes }) {
    if (!changes.length) return '';
    const heading = { baru: 'Data yang dicatat', hapus: 'Data yang dihapus', ubah: 'Yang berubah' }[jenis];
    const items = changes.map((change) => {
        if (jenis !== 'ubah') return row(change.label, value(jenis === 'baru' ? change.new : change.old));

        return `<div><dt>${esc(change.label)}</dt><dd class="lama"><small>Sebelum</small>${value(change.old)}</dd><dd class="baru"><small>Sesudah</small>${value(change.new)}</dd></div>`;
    });

    return `<h3 class="a-jd">${heading}</h3><dl class="a-beda${jenis === 'ubah' ? '' : ' satu'}">${items.join('')}</dl>`;
}

function logBody(log, tile) {
    const { actor } = log;
    const who = actor.sistem ? 'Dijalankan otomatis' : [actor.nik, actor.role].filter((part) => part && part !== '-').join(', ');

    return `<div class="a-kepala">${tile}<div><p><b>${esc(actor.name)}</b> ${esc(log.kata)}${log.objek ? ` <b>${esc(log.objek)}</b>` : ''}</p><small>${esc(log.waktu)}${log.status === 'failed' ? ', <b class="gagal">gagal</b>' : ''}</small></div></div>
        ${changeList(log)}
        <h3 class="a-jd">Dari mana</h3>
        <dl class="a-info">${[
        row('Orang', esc(actor.name), who),
        row('Bagian', esc(log.module_label)),
        log.description ? row('Catatan', esc(log.description)) : '',
        ...log.rincian.map((item) => row(item.label, value(item.nilai))),
        log.ip_address && !actor.sistem ? row('Perangkat', esc(log.perangkat ?? 'Tidak dikenal'), `IP ${log.ip_address}`) : '',
        row('Nomor catatan', esc(log.id_log)),
    ].join('')}</dl>`;
}

function initAudit() {
    if (!$('.a-daftar')) return;
    let request = null;

    const open = async (button) => {
        request?.abort();
        request = new AbortController();
        const { signal } = request;
        const rows = $$('.a-daftar [data-log]');
        const index = rows.indexOf(button);
        const step = (offset, name, label) => `<button type="button" class="l-btn a-nav" data-log-ke="${index + offset}" ${rows[index + offset] ? '' : 'disabled'} aria-label="${label}">${icon(name)}</button>`;
        const arrows = step(-1, 'caret-left', 'Aktivitas yang lebih baru') + step(1, 'caret-right', 'Aktivitas yang lebih lama');
        const show = (body, extra = '') => openPanel('Detail aktivitas', body, arrows + extra, true);

        // Kerangka hanya bila panel belum terbuka, supaya berpindah aktivitas tidak berkedip.
        if (!$('dialog.l-sheet[open]')) show(`<div aria-busy="true"><span class="sr-only">Memuat data</span>${'<span class="sk" style="width:80%;height:18px;margin-top:18px"></span>'.repeat(4)}</div>`);

        try {
            const response = await fetch(button.dataset.log, { headers: { Accept: 'application/json' }, signal });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            const log = await response.json();
            if (!$('dialog.l-sheet[open]')) return;

            const person = log.actor.sistem ? 'sistem' : log.actor.user_id;
            show(logBody(log, $('.d-ic', button).outerHTML), person ? `<a class="l-btn" href="${esc(`${location.pathname}?user_id=${person}`)}">${log.actor.sistem ? 'Aktivitas otomatis lain' : 'Aktivitas lain orang ini'}</a>` : '');
        } catch (error) {
            if (error.name !== 'AbortError') show('<div class="l-empty"><b>Detail belum bisa dimuat</b>Periksa koneksi, lalu buka lagi.</div>');
        }
    };

    document.addEventListener('click', ({ target }) => {
        const button = target.closest('.a-daftar [data-log]');
        const step = target.closest('[data-log-ke]');
        if (button) open(button);
        else if (step) open($$('.a-daftar [data-log]')[Number(step.dataset.logKe)]);
    });
}

export function initMaster() {
    initRole();
    initGedung();
    initAudit();
}
