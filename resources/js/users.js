/* ============================================================ */
/* USERS: password, penempatan line, import Excel, dan          */
/* Pengaturan NIK. Pengiriman form memakai js/laporan.js.       */
/* ============================================================ */
import { $, $$, confirmDialog, CONFIRMATIONS, esc, openPanel, RULES, text, toast } from './laporan';
import { BERISIKO } from './sandi';

const pad = (number) => String(number).padStart(2, '0');
const toIso = (date) => `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
const today = () => toIso(new Date());
const shiftDay = (iso, days) => {
    const date = new Date(`${iso}T00:00`);
    date.setDate(date.getDate() + days);

    return toIso(date);
};
const readable = (iso) => new Date(`${iso}T00:00`).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });

/* ---------- Pemeriksaan isian ---------- */
// Sama dengan App\Rules\StrongPassword; batas 72 karakter dijaga maxlength.
const PASSWORD = {
    length: (value) => value.length >= 8,
    upper: (value) => /[A-Z]/.test(value),
    lower: (value) => /[a-z]/.test(value),
    number: (value) => /\d/.test(value),
};

export const passwordChecks = (form, name) => {
    const value = form.elements[name].value;

    return [
        [name, Object.values(PASSWORD).every((test) => test(value)) ? '' : 'Password belum memenuhi syarat di atas.'],
        [`${name}_confirmation`, value === form.elements[`${name}_confirmation`].value ? '' : 'Password tidak sama.'],
    ];
};

const active = (form) => form.elements.status_aktif.value === '1';

const workChecks = (form) => {
    const start = text(form, 'tanggal_join');
    const end = text(form, 'tanggal_berakhir_join');
    let message = '';
    if (start && end && end < start) message = 'Tanggal keluar tidak boleh sebelum tanggal masuk.';
    else if (active(form) && end && end <= today()) message = 'Tanggal keluar sudah lewat. Kosongkan atau ubah dulu sebelum mengaktifkan user.';

    return [
        ['tanggal_berakhir_join', message],
        ['alasan_nonaktif', active(form) || text(form, 'alasan_nonaktif') ? '' : 'Tulis alasan user dinonaktifkan.'],
    ];
};

export const validEmail = (value) => /^[^@\s]+@[^@\s]+\.[a-z0-9-]{2,}$/i.test(value);

export function phoneMessage(value) {
    if (!value) return '';
    if (!/^\+?[0-9\s\-().]+$/.test(value)) return 'Nomor telepon hanya boleh berisi angka, spasi, tanda hubung, atau awalan +.';
    const digits = value.replace(/\D/g, '').length;

    return digits < 10 || digits > 15 ? 'Nomor telepon harus 10 sampai 15 angka.' : '';
}

const chosenLine = (form) => $('[name="id_line_produksi"]:checked', form);
const placementDates = (form) => [text(form, 'tanggal_bergabung') || today(), text(form, 'tanggal_berakhir')];
const history = (form) => JSON.parse(form.dataset.riwayat);

Object.assign(RULES, {
    user: (form) => {
        const email = text(form, 'email');

        return [
            ['nik', form.elements.nik_cara.value === 'sendiri' && !text(form, 'nik') ? 'Isi NIK, atau pilih nomor otomatis.' : ''],
            ['nama_user', text(form, 'nama_user') ? '' : 'Nama wajib diisi.'],
            ['email', email && !validEmail(email) ? 'Format email belum benar. Contoh: nama@gmail.com.' : ''],
            ['nomor_telepon', phoneMessage(text(form, 'nomor_telepon'))],
            ...workChecks(form),
            ['id_role', text(form, 'id_role') ? '' : 'Pilih role.'],
            ...passwordChecks(form, 'password'),
        ];
    },
    kerja: (form) => [['id_role', text(form, 'id_role') || form.elements.id_role.disabled ? '' : 'Pilih role.'], ...workChecks(form)],
    'reset-sandi': (form) => passwordChecks(form, 'password_baru'),
    tempat: (form) => {
        const [start, end] = placementDates(form);
        const clash = history(form).find((item) => item.mulai >= start && (!end || item.mulai <= end));

        return [
            ['id_line_produksi', chosenLine(form) ? '' : 'Pilih line produksi.'],
            ['tanggal_berakhir', end && end < start ? 'Tanggal berakhir tidak boleh sebelum tanggal mulai.' : ''],
            ['penempatan', clash ? `Bentrok dengan penempatan di ${clash.line} mulai ${readable(clash.mulai)}. Ubah tanggalnya atau hapus penempatan itu dulu.` : '', form.elements.tanggal_bergabung],
        ];
    },
    'impor-user': (form) => [['file', form.elements.file.files.length ? '' : 'Pilih file dulu.']],
    'format-nik': (form) => {
        const prefix = text(form, 'prefix');
        const digits = Number(text(form, 'jumlah_digit'));

        return [
            ['prefix', prefix ? '' : 'Awalan wajib diisi.'],
            ['jumlah_digit', !Number.isInteger(digits) || digits < 1 ? 'Isi jumlah angka, minimal 1.'
                : prefix.length + digits > 20 ? `Paling banyak ${20 - prefix.length} angka untuk awalan ini.` : ''],
        ];
    },
});

Object.assign(CONFIRMATIONS, {
    kerja: (form) => (form.dataset.aktif === '1' && !active(form) ? {
        title: `Nonaktifkan ${form.dataset.nama}?`,
        body: 'User tidak bisa login lagi, dan dikeluarkan dari line serta jadwal shift.',
        button: 'Nonaktifkan',
        danger: true,
    } : null),
    'reset-sandi': (form) => ({
        title: 'Reset password?',
        body: `Password lama ${form.dataset.nama} langsung tidak berlaku.`,
        button: 'Reset password',
    }),
    'hapus-tempat': (form) => ({
        title: 'Hapus penempatan ini?',
        body: `Pakai hanya kalau salah input. Catatan ${form.dataset.nama} di ${form.dataset.line} hilang dari riwayat. Untuk pindah line, pakai tombol Pindahkan line.`,
        button: 'Hapus',
        danger: true,
    }),
    'arsip-user': (form) => ({
        title: 'Arsipkan user ini?',
        body: `${form.dataset.nama} hilang dari daftar. Bisa dikembalikan dari Arsip User.`,
        button: 'Arsipkan',
    }),
    'kembalikan-user': (form) => ({
        title: 'Kembalikan user ini?',
        body: `${form.dataset.nama} muncul lagi di daftar dengan status Nonaktif. Aktifkan akunnya supaya bisa login.`,
        button: 'Kembalikan',
    }),
    'hapus-sandi': () => ({
        title: 'Hapus daftar password?',
        body: 'Password tidak bisa dilihat lagi. Akun user tetap ada.',
        button: 'Hapus daftar',
        danger: true,
    }),
});

// Tindakan yang meminta password; penjaga di server ada di routes/web.php dan UserController::update().
Object.assign(BERISIKO, {
    user: (form) => ({
        title: `Tambah ${text(form, 'nama_user')}?`,
        body: `Akun baru dengan role ${form.elements.id_role.selectedOptions[0].text}.${active(form) ? ' Bisa langsung dipakai login.' : ''}`,
        button: 'Tambah user',
    }),
    kerja: (form) => {
        if (CONFIRMATIONS.kerja(form)) return {};
        const role = form.elements.id_role;

        return role.disabled || role.value === form.dataset.role ? null : {
            title: `Ganti role ${form.dataset.nama}?`,
            body: `Menjadi ${role.selectedOptions[0].text}. Menu dan izinnya langsung berubah. Kalau tugasnya berbeda, penempatan line yang sekarang ditutup.`,
            button: 'Ganti role',
        };
    },
    'reset-sandi': () => ({}),
    'arsip-user': () => ({}),
    'impor-user': (form) => ({
        title: 'Import file ini?',
        body: `User di ${form.elements.file.files[0].name} akan ditambahkan atau diperbarui, termasuk rolenya.`,
        button: 'Import sekarang',
    }),
    lengkapi: () => ({
        title: 'Simpan baris ini?',
        body: 'Baris yang sudah lengkap langsung menjadi akun user.',
        button: 'Simpan yang lengkap',
    }),
});

/* ---------- Password ---------- */
function updateBar(list) {
    const { value } = document.getElementById(list.dataset.passwordRequirements);
    const bar = list.previousElementSibling;
    const passed = $$('[data-rule]', list).map((item) => {
        const ok = PASSWORD[item.dataset.rule](value);
        item.classList.toggle('ok', ok);

        return ok;
    });
    const missing = passed.filter((ok) => !ok).length;

    // Panjang mengisi bar sedikit demi sedikit, tiga syarat lain seperempat sekaligus.
    const quarters = Math.min(value.length, 8) / 8 + passed.slice(1).filter(Boolean).length;
    $('i', bar).style.width = `${value ? quarters * 25 : 0}%`;
    bar.dataset.n = value ? Math.max(1, 4 - missing) : 0;
    let label = 'Belum diisi';
    if (value) label = missing ? `Kurang ${missing} syarat lagi` : 'Sudah memenuhi syarat';
    $('small', bar).textContent = label;
}

function initPasswords() {
    $$('.u-syarat').forEach((list) => {
        document.getElementById(list.dataset.passwordRequirements).addEventListener('input', () => updateBar(list));
        updateBar(list);
    });

    document.addEventListener('click', (event) => {
        const toggle = event.target.closest('[data-lihat-sandi]');
        if (!toggle) return;

        const show = toggle.getAttribute('aria-pressed') !== 'true';
        toggle.setAttribute('aria-pressed', show);
        toggle.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
        // Password baru dan pengulangannya selalu tampil bersama; password lama berdiri sendiri.
        const own = toggle.previousElementSibling;
        const inputs = own.autocomplete === 'new-password' ? $$('input[autocomplete="new-password"]', toggle.closest('form')) : [own];
        inputs.forEach((input) => { input.type = show ? 'text' : 'password'; });
    });
}

/* ---------- Status akun dan NIK ---------- */
function initChoices() {
    document.addEventListener('change', ({ target }) => {
        if (target.name === 'status_aktif') {
            const reason = $('[data-saat-nonaktif]', target.form);
            if (reason) reason.hidden = active(target.form);
        } else if (target.name === 'nik_cara') {
            const box = $('[data-nik-sendiri]', target.form);
            box.hidden = target.value !== 'sendiri';
            if (!box.hidden) $('input', box).focus();
        }
    });
}

/* ---------- Panel: password sementara dan pindah line ---------- */
function describePlacement(form) {
    const box = $('[data-akibat]', form);
    const line = chosenLine(form);
    box.hidden = !line;
    if (!line) return;

    const [start] = placementDates(form);
    const before = history(form).find((item) => item.mulai < start && (!item.akhir || item.akhir >= start));
    const bold = (value) => Object.assign(document.createElement('b'), { textContent: value });
    $('span', box).replaceChildren(...(before
        ? ['Di ', bold(before.line), ` sampai ${readable(shiftDay(start, -1))}, lalu di `, bold(line.dataset.line), ` mulai ${readable(start)}. Riwayatnya tetap tersimpan.`]
        : [`Mulai ${readable(start)} di `, bold(line.dataset.line), `, ${line.dataset.gedung}.`]));
}

function showPanel(template) {
    const [body, footer] = template.content.children;
    const panel = openPanel(template.dataset.judul, body.outerHTML, footer.innerHTML, 'tinggi' in template.dataset);
    const form = $('[data-periksa="tempat"]', panel);
    if (form) describePlacement(form);
    // Isi panel halaman lain disiapkan di berkasnya sendiri, misalnya js/jadwal.js.
    panel.dispatchEvent(new Event('panel:dibuka', { bubbles: true }));
}

/** Sel tabel untuk Excel, Word, dan email. mso-number-format menjaga NIK tetap teks di Excel. */
const cell = (value, tag = 'td') => `<${tag} style="border:1px solid #cbd5e1;padding:6px 12px;text-align:left;mso-number-format:'\\@'${tag === 'th' ? ';background:#0f172a;color:#ffffff' : ''}">${esc(value)}</${tag}>`;

/** Salin sebagai tabel sekaligus teks berlabel; aplikasi tujuan memilih bentuk yang didukungnya. */
async function copyTable(columns, rows, heading) {
    const html = `<table style="border-collapse:collapse;font-family:Arial,sans-serif;font-size:11pt">${heading ? `<tr>${columns.map((name) => cell(name, 'th')).join('')}</tr>` : ''}${rows.map((row) => `<tr>${row.map((value) => cell(value)).join('')}</tr>`).join('')}</table>`;
    const text = rows.map((row) => row.map((value, i) => `${columns[i]}: ${value}`).join('\n')).join('\n\n');

    try {
        await navigator.clipboard.write([new ClipboardItem({
            'text/html': new Blob([html], { type: 'text/html' }),
            'text/plain': new Blob([text], { type: 'text/plain' }),
        })]);

        return true;
    } catch { /* Clipboard API hanya ada di HTTPS dan localhost. */ }

    let copied = false;
    const fill = (event) => {
        event.preventDefault();
        event.stopImmediatePropagation();
        event.clipboardData.setData('text/html', html);
        event.clipboardData.setData('text/plain', text);
        copied = true;
    };
    document.addEventListener('copy', fill, true);
    document.execCommand('copy');
    document.removeEventListener('copy', fill, true);

    return copied;
}

async function copyPasswords(button) {
    const one = button.dataset.salinSandi === 'satu';
    const rows = one ? [button.closest('tr')] : $$('[data-sandi]', button.closest('dialog'));
    const copied = await copyTable(['NIK', 'Nama', 'Password'], rows.map((row) => JSON.parse(row.dataset.sandi)), !one);
    if (!copied) return toast('Tidak bisa menyalin', 'Browser memblokir. Tandai teksnya lalu salin manual.');

    const label = $('span', button);
    button.dataset.label ??= label.textContent;
    label.textContent = 'Tersalin';
    button.classList.add('u-tersalin');
    clearTimeout(button.resetTimer);
    button.resetTimer = setTimeout(() => {
        label.textContent = button.dataset.label;
        button.classList.remove('u-tersalin');
    }, 1800);
}

function initPanels() {
    document.addEventListener('click', (event) => {
        const open = event.target.closest('[data-buka-panel]');
        const copyButton = event.target.closest('[data-salin-sandi]');
        if (open) showPanel(document.getElementById(open.dataset.bukaPanel));
        else if (copyButton) copyPasswords(copyButton);
    });

    document.addEventListener('input', ({ target }) => {
        const form = target.closest('form[data-periksa="tempat"]');
        if (!form) return;
        $('[data-galat="penempatan"]', form).textContent = '';
        describePlacement(form);
    });

    // Setelah ditolak server, panel dibuka lagi beserta pesannya.
    const failed = $('template[data-langsung]');
    if (failed) showPanel(failed);
}

/* ---------- Import: berkas dan baris yang perlu dilengkapi ---------- */
function initImport() {
    const upload = $('form[data-periksa="impor-user"]');
    if (!upload) return;

    const zone = $('.l-drop', upload);
    upload.elements.file.addEventListener('change', ({ target }) => {
        $('[data-nama-file]', zone).textContent = target.files[0]?.name ?? 'Pilih atau tarik file ke sini';
    });
    ['dragenter', 'dragover'].forEach((type) => zone.addEventListener(type, () => zone.classList.add('over')));
    ['dragleave', 'drop'].forEach((type) => zone.addEventListener(type, () => zone.classList.remove('over')));

    const form = document.getElementById('lengkapi');
    if (!form) return;

    const save = $('[data-simpan-lengkap]', form);
    const refresh = () => {
        const ready = $$('[data-baris]', form).filter((row) => {
            const ok = $$('[data-galat]', row).every((message) => !message.textContent);
            row.classList.toggle('siap', ok);
            $('[data-nama-baris]', row).textContent = $('[data-kunci="nama_user"]', row).value.trim() || 'Tanpa nama';

            return ok;
        }).length;
        save.disabled = !ready;
        save.textContent = ready ? `Simpan ${ready} user` : 'Lengkapi dulu datanya';
        delete save.dataset.isi;
    };
    // Galat dari server hilang begitu isian diubah; pemeriksaan akhir tetap di server.
    const check = (field) => {
        const value = field.value.trim();
        let message = value ? '' : field.dataset.harus ?? '';
        if (value && field.dataset.kunci === 'email' && !validEmail(value)) message = 'Format email tidak valid.';
        if (value && field.dataset.kunci === 'password' && value.length < 8) message = 'Password minimal 8 karakter.';
        document.getElementById(`galat-${field.id}`).textContent = message;
        if (message) field.setAttribute('aria-invalid', 'true');
        else field.removeAttribute('aria-invalid');
    };

    form.addEventListener('input', ({ target }) => {
        if (target.id === 'role-semua') {
            $$('select[data-kunci="role"][data-harus]', form).filter((select) => !select.value).forEach((select) => {
                select.value = target.value;
                check(select);
            });
        } else if (target.dataset.kunci) {
            check(target);
        }
        refresh();
    });

    form.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-buang]');
        if (!button) return;

        const row = button.closest('[data-baris]');
        const name = $('[data-nama-baris]', row).textContent;
        const sure = await confirmDialog({ title: 'Buang baris ini?', body: `${name} tidak akan ditambahkan atau diperbarui dari Excel.`, button: 'Buang', danger: true });
        if (!sure) return;

        try {
            const response = await fetch(button.dataset.buang, { method: 'DELETE', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').content } });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            const { sisa } = await response.json();
            row.remove();
            $$('[data-jumlah-tertunda]').forEach((count) => { count.textContent = sisa; });
            if ($('[data-baris]', form)) refresh();
            else location.reload();
        } catch {
            toast('Belum terbuang', 'Periksa koneksi, lalu coba lagi.');
        }
    });

    refresh();
}

/* ---------- Pengaturan NIK ---------- */
function initNik() {
    const form = $('[data-pratinjau-nik]');
    if (!form) return;

    const { prefix, jumlah_digit: digits } = form.elements;
    let timer = null;
    let request = null;

    const preview = async () => {
        request?.abort();
        request = new AbortController();
        const { signal } = request;

        try {
            const query = new URLSearchParams({ prefix: prefix.value, jumlah_digit: digits.value });
            const response = await fetch(`${form.dataset.pratinjauNik}?${query}`, { headers: { Accept: 'application/json' }, signal });
            if (!response.ok) return;
            (await response.json()).forEach((nik, index) => { $(`[data-nik-ke="${index}"]`).textContent = nik; });
        } catch { /* Permintaan diganti yang lebih baru, atau koneksi terputus. */ }
    };

    form.addEventListener('input', () => {
        const caret = prefix.selectionStart;
        const clean = prefix.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
        if (clean !== prefix.value) {
            prefix.value = clean;
            prefix.setSelectionRange(caret, caret);
        }
        digits.max = Math.min(19, 20 - prefix.value.length);
        clearTimeout(timer);
        if (prefix.value && digits.checkValidity() && digits.value) timer = setTimeout(preview, 250);
    });
}

export function initUsers() {
    initPasswords();
    initChoices();
    initPanels();
    initImport();
    initNik();
}
