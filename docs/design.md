# Design Document — LaporIN

**Sistem Monitoring & Pelaporan Kerusakan Infrastruktur Industri**

| Properti | Nilai |
|---|---|
| Versi dokumen | 1.0 |
| Tanggal | 13 Desember 2026 |
| Status | Dokumentasi kondisi implementasi saat ini |
| Sumber acuan | `resources/views`, `resources/css/app.css`, `resources/js/app.js`, `vite.config.js`, komponen Blade |
| Bahasa UI | Indonesia |

Dokumen ini menjelaskan **design system, layout, komponen, pola interaksi, dan keputusan visual** yang sudah diterapkan pada aplikasi LaporIN. Isinya bukan rancangan baru, melainkan deskripsi dari antarmuka yang benar-benar ada di kode.

Dokumen terkait: [`README.md`](../README.md) untuk alur per role dan [`prd.md`](prd.md) untuk kebutuhan produk serta kriteria penerimaan.

---

## Daftar Isi

- [1. Ringkasan dan Tujuan](#1-ringkasan-dan-tujuan)
- [2. Prinsip Desain](#2-prinsip-desain)
- [3. Identitas Merek](#3-identitas-merek)
- [4. Design Token](#4-design-token)
- [5. Layout dan Grid](#5-layout-dan-grid)
- [6. Arsitektur Informasi dan Navigasi](#6-arsitektur-informasi-dan-navigasi)
- [7. Komponen UI](#7-komponen-ui)
- [8. Motion dan Micro-interaction](#8-motion-dan-micro-interaction)
- [9. Responsif dan Aksesibilitas](#9-responsif-dan-aksesibilitas)
- [10. Bahasa dan Pola Konten](#10-bahasa-dan-pola-konten)
- [11. Spesifikasi Halaman](#11-spesifikasi-halaman)
- [12. Pemetaan Desain ke Kode](#12-pemetaan-desain-ke-kode)
- [13. Inkonsistensi dan Catatan Teknis](#13-inkonsistensi-dan-catatan-teknis)

---

## 1. Ringkasan dan Tujuan

LaporIN adalah aplikasi operasional pabrik dengan enam peran: Operator, Leader Area, Teknisi, Maintenance Support, Data Entry, dan CEO/Supervisor. Antarmuka dirancang untuk dua konteks pemakaian yang berbeda:

1. **Lapangan** — cepat, besar, jelas, dan nyaman di HP. Operator dan Teknisi harus bisa bertindak dengan sedikit ketukan.
2. **Meja kerja** — padat informasi, mudah difilter, dan aman untuk audit. Leader, Data Entry, dan CEO bekerja dengan tabel, grafik, dan detail rekaman.

Karena itu desain memakai satu design system dengan dua ekspresi:

- **Landing page dan login** — ekspresif, gelap, ilustratif, dan animatif.
- **Dashboard dan halaman kerja** — tenang, terang, berlapis kartu, dan sangat bergantung pada permission.

Tujuan dokumen:

- Menjadi acuan visual saat menambah halaman atau komponen.
- Menjaga konsistensi istilah, warna status, dan pola aksi.
- Mendokumentasikan perilaku responsif, aksesibilitas, dan motion yang sudah ada.
- Menandai bagian yang belum konsisten agar tidak menyebar.

---

## 2. Prinsip Desain

### 2.1 Jelas sebelum dekoratif

Setiap halaman kerja diawali **hero ringkas** berisi konteks (role, jumlah data, atau judul), lalu **kartu konten** dengan border dan label yang tegas. Dekorasi dibatasi pada blob gradien dan animasi masuk yang halus.

### 2.2 Tindakan mengikuti hak akses

Tombol dan menu tidak hanya disembunyikan secara visual; route juga dilindungi middleware permission. Secara desain, pengguna hanya melihat aksi yang relevan dengan perannya. Contoh: tombol **Ambil Laporan** hanya muncul untuk teknisi pada status `disetujui_leader`; tombol **Setujui/Tolak** hanya untuk Leader pada status verifikasi yang sesuai.

### 2.3 Status harus terbaca tanpa membaca teks panjang

Status, urgensi, dan kondisi mesin selalu memakai **badge pil dengan dot warna**. Warna konsisten di seluruh aplikasi:

- Merah = kritis, ditolak, rusak berat.
- Oranye = tinggi.
- Amber = sedang, menunggu verifikasi.
- Hijau = rendah, selesai, baik.
- Biru = informasi, kondisi maintenance pada halaman QR.
- Indigo/ungu = pekerjaan berjalan atau komponen teknis.

### 2.4 Satu layar, satu tugas

Halaman daftar memakai pola yang sama: hero, toolbar filter, tabel/kartu, pagination. Halaman detail memakai pola: hero tiket + badge, kartu informasi, kartu timeline, lalu panel aksi. Pengguna tidak perlu mempelajari ulang tata letak di setiap modul.

### 2.5 Progresif, bukan penuh sekaligus

Informasi berat (permission, riwayat, audit) dibuka bertahap lewat halaman detail, filter, dropdown, atau elemen `<details>`. Form panjang dipecah menjadi beberapa kartu berjudul.

### 2.6 Motion hanya untuk memperjelas

Animasi dipakai untuk memperlihatkan masuknya konten, angka yang berubah, dan notifikasi realtime. Semua animasi menghormati `prefers-reduced-motion`.

---

## 3. Identitas Merek

| Elemen | Keterangan |
|---|---|
| Nama | LaporIN |
| Tagline aplikasi | Sistem Monitoring dan Pelaporan Kerusakan Infrastruktur Industri |
| Nada visual | Profesional, bersih, industrial, sedikit futuristik |
| Warna utama | Hijau limau (`brand-300` / `#bef264`) di atas biru gelap (`slate-900`) |
| Logo | `public/images/long.svg` (logo horizontal) dan `public/images/Logo.png` (ikon ringkas) |
| Favicon | `public/favicon.ico`, `public/apple-touch-icon.png` |
| Ikon | Lucide, dimuat dari CDN dan dirender dengan `lucide.createIcons()` |
| Font | Inter |

Logo horizontal dipakai di sidebar, login, QR, dan footer. Logo ikon dipakai saat sidebar dalam mode ringkas.

---

## 4. Design Token

Token utama didefinisikan di `resources/css/app.css` melalui `@theme` Tailwind CSS v4. Sebagian halaman juga memakai utility Tailwind langsung (`slate`, `emerald`, `amber`, `red`, `blue`, `indigo`, `purple`).

### 4.1 Warna brand

| Token | Hex | Pemakaian |
|---|---|---|
| `brand-50` | `#f7fee7` | Latar sangat muda |
| `brand-100` | `#ecfccb` | Latar chip |
| `brand-200` | `#d9f99d` | Aksen muda |
| `brand-300` | `#bef264` | CTA utama, menu aktif, aksen ikon |
| `brand-400` | `#a3e635` | Gradien dekoratif |
| `brand-500` | `#84cc16` | Aksen kuat |
| `brand-600` | `#65a30d` | Teks aksen di latar terang |
| `brand-700` | `#4d7c0f` | Teks aksen gelap |

Penggunaan paling penting:

- **Sidebar aktif:** latar `brand-300`, teks `slate-900`, shadow `brand-300/20`.
- **CTA landing/hero:** latar `brand-300`, teks `slate-900`.
- **Ikon pada kartu gelap:** `brand-300`.
- **Seleksi teks:** latar `#bef264`, teks `#0f172a`.

### 4.2 Warna netral

| Peran | Nilai umum |
|---|---|
| Latar aplikasi | `#f1f5f9` (`slate-100`) |
| Latar kartu | `#ffffff` |
| Teks utama | `#0f172a` (`slate-900`) |
| Teks sekunder | `#64748b` (`slate-500`) / `#94a3b8` (`slate-400`) |
| Border kartu | `#e2e8f0` (`slate-200`) atau `slate-200/70` |
| Permukaan gelap | `#0f172a` (`slate-900`) |
| Permukaan gelap sekunder | `#1e293b` (`slate-800`) |

### 4.3 Warna semantik

| Makna | Kelas umum | Contoh |
|---|---|---|
| Sukses / selesai / baik | `bg-emerald-100 text-emerald-700`, `bg-green-50 text-green-700` | Badge selesai, kondisi baik |
| Menunggu / peringatan | `bg-amber-100 text-amber-700`, `bg-amber-50 text-amber-700` | Menunggu verifikasi |
| Bahaya / kritis / ditolak | `bg-red-100 text-red-700`, `bg-red-50 text-red-700` | Kritis, ditolak leader |
| Informasi | `bg-blue-100 text-blue-700` | Chip informasi, kondisi maintenance di QR |
| Pekerjaan / teknis | `bg-violet-100 text-violet-700`, `bg-indigo-100 text-indigo-700` | Antrean teknisi, rotasi shift |
| Netral | `bg-slate-100 text-slate-700` | Status tidak dikenal |

### 4.4 Warna status laporan

Sumber utama: `App\Support\Formatter::statusLaporanBadge()`.

| Status | Kelas badge | Dot |
|---|---|---|
| `selesai` | `bg-green-50 text-green-700` | `bg-green-500` |
| `ditolak_leader` | `bg-red-50 text-red-700` | `bg-red-500` |
| `menunggu_verifikasi_leader` | `bg-amber-50 text-amber-700` | `bg-amber-500` |
| `menunggu_verifikasi_selesai` | `bg-amber-50 text-amber-700` | `bg-amber-500` |
| Status proses lainnya | `bg-slate-100 text-slate-700` | `bg-slate-400` |

Halaman detail laporan menambahkan satu aturan lokal: `perbaikan_ulang` memakai merah. Status proses lain memakai biru (`bg-blue-50 text-blue-700`).

### 4.5 Warna urgensi

Sumber: `App\Support\Formatter::urgensiBadge()`.

| Urgensi | Badge | Dot |
|---|---|---|
| `kritis` | `bg-red-50 text-red-700 border-red-200` | `bg-red-500` |
| `tinggi` | `bg-orange-50 text-orange-700 border-orange-200` | `bg-orange-500` |
| `sedang` | `bg-amber-50 text-amber-700 border-amber-200` | `bg-amber-500` |
| `rendah` | `bg-green-50 text-green-700 border-green-200` | `bg-green-500` |

Kelas legacy di `app.css` juga menyediakan `.badge.urgency-*` dengan palet setara.

### 4.6 Warna kondisi mesin

Sumber: `App\Support\Formatter::kondisiMesinBadge()`.

| Kondisi | Badge | Dot |
|---|---|---|
| `baik` | `bg-green-50 text-green-700` | `bg-green-500` |
| `rusak_ringan` | `bg-amber-50 text-amber-700` | `bg-amber-500` |
| `rusak_berat` | `bg-red-50 text-red-700` | `bg-red-500` |
| `maintenance` | `bg-indigo-50 text-indigo-700` | `bg-indigo-500` |

Halaman QR publik memakai biru untuk `maintenance`, bukan indigo.

### 4.7 Tipografi

| Peran | Spesifikasi |
|---|---|
| Font family | `Inter`, fallback `ui-sans-serif`, `system-ui`, `-apple-system`, `BlinkMacSystemFont`, `Segoe UI`, sans-serif |
| Bobot yang dimuat | 400, 500, 600, 700, 800 |
| Body | 14–16 px, `line-height` 1.5 |
| Paragraf sekunder | 12–14 px, `text-slate-500` |
| Judul halaman | 20–30 px, `font-extrabold`, `tracking-tight` |
| Judul hero | 24–48 px (mobile→desktop), `font-extrabold`, `leading-tight` |
| Judul kartu | 16–20 px, `font-bold` |
| Label form | 10–12 px, `font-semibold`, uppercase, `tracking-wider` |
| Label tabel | 10–11 px, uppercase, `tracking-wider`, `text-slate-500` |
| Angka statistik | 24–36 px, `font-bold`, sering `tabular-nums` |
| Kode tiket/mesin | `font-mono`, tebal |

Judul besar pada landing memakai `data-split` sehingga dipecah per kata oleh GSAP. Jam dan angka dinamis memakai `tabular-nums` agar tidak bergeser.

### 4.8 Radius

| Skala | Nilai | Pemakaian |
|---|---|---|
| `rounded-lg` | 8 px | Ikon kecil, chip lama |
| `rounded-xl` | 12 px | Input, tombol, item notifikasi |
| `rounded-2xl` | 16 px | Tombol besar, dropdown, kartu kecil |
| `rounded-3xl` | 24 px | Kartu utama, hero, sidebar desktop |
| `rounded-full` | 999 px | Badge, avatar, dot, pagination |

### 4.9 Spacing

- Container halaman: `p-2 sm:p-3`, lalu konten `space-y-4 sm:space-y-5 lg:space-y-6`.
- Kartu: `p-4 sm:p-6`, hero `p-5 sm:p-8 lg:p-10`.
- Grid: `gap-3` pada statistik mobile, `gap-4 sm:gap-5 lg:gap-6` pada konten.
- Tabel: sel `px-4 py-3.5`; sel pertama dan terakhir `pl-6`/`pr-6`.

### 4.10 Elevasi dan border

| Elemen | Gaya |
|---|---|
| Kartu kerja | `border border-slate-200/70 bg-white shadow-sm` |
| Kartu legacy | `border 1px #e2e8f0`, `shadow 0 1px 3px rgba(15,23,42,.04)` |
| Toast | `shadow 0 10px 30px rgba(15,23,42,.25)` |
| Sidebar | `shadow-xl shadow-slate-900/10` |
| Dropdown notifikasi | `shadow-2xl shadow-slate-900/10` |
| Hover kartu statistik | `hover:-translate-y-1 hover:shadow-lg` |

### 4.11 Warna grafik

Palet grafik konsisten untuk kategori:

```text
#10b981  emerald
#3b82f6  blue
#f59e0b  amber
#8b5cf6  violet
#ec4899  pink
#64748b  slate
#0ea5e9  sky
```

Tipe grafik yang dipakai: **line** (tren), **bar** (distribusi/peringkat), **doughnut** (proporsi). Library: Chart.js 4.

---

## 5. Layout dan Grid

### 5.1 App shell (halaman kerja)

```text
┌─────────────────────────────────────────────────────────────┐
│ body: bg-slate-100, p-2 sm:p-3                              │
│ ┌───────────────┐  ┌──────────────────────────────────────┐ │
│ │ Sidebar       │  │ Topbar (sticky, opsional)            │ │
│ │ 260 px        │  ├──────────────────────────────────────┤ │
│ │ gelap         │  │ Konten halaman                       │ │
│ │ rounded-3xl   │  │ - hero                               │ │
│ │               │  │ - kartu statistik                    │ │
│ │ navigasi      │  │ - tabel / grafik / form              │ │
│ │ profil+logout │  │ - pagination                         │ │
│ └───────────────┘  └──────────────────────────────────────┘ │
│                    gap-2 sm:gap-3                            │
└─────────────────────────────────────────────────────────────┘
```

Spesifikasi:

- Sidebar desktop: lebar `260px`, tinggi `calc(100vh - 24px)`, sticky `top-3`, `rounded-3xl`, latar `slate-900`.
- Sidebar mobile: lebar `280px` (sm: `260px`), drawer dari kiri, backdrop `slate-900/70`, body dikunci dengan `.no-scroll`.
- Mode ringkas desktop: lebar `84px`, label dan logo penuh disembunyikan, logo ikon tampil, item menu menjadi center.
- Status ringkas disimpan di `localStorage` dengan key `sidebar-collapsed` dan diterapkan sebelum render untuk mencegah kedip.
- Topbar: sticky, `rounded-2xl sm:rounded-3xl`, gradien putih ke `slate-50`, berisi judul, jam realtime, notifikasi, profil.
- Konten memakai lebar penuh (fluid), bukan `max-w` global. Halaman tertentu membatasi lebar sendiri (QR `max-w-4xl`, QR info `max-w-2xl`).

### 5.2 Grid konten

| Pola | Kelas | Contoh |
|---|---|---|
| Statistik | `grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 lg:gap-6` | Dashboard |
| Dua kolom | `grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-5` | Detail laporan |
| Tiga kolom | `grid grid-cols-1 lg:grid-cols-3` | Dashboard (chart 1/3 + aksi 2/3) |
| Empat kolom legacy | `.stats-grid` | Halaman legacy |
| Form dua kolom | `grid grid-cols-1 md:grid-cols-2 gap-6` | Role, user, mesin |
| Tabel lebar | `overflow-x-auto`, `min-w-[800px]` pada mobile | Dashboard |

### 5.3 Breakpoint

Tailwind default yang dipakai:

| Breakpoint | Lebar | Perubahan utama |
|---|---|---|
| default | < 640 px | Satu kolom, sidebar drawer, topbar ringkas, jam pindah ke bawah judul |
| `sm` | ≥ 640 px | Dua kolom statistik, tombol sejajar, jam desktop muncul |
| `md` | ≥ 768 px | Form dua kolom, navigasi landing horizontal |
| `lg` | ≥ 1024 px | Sidebar permanen, grid 3–4 kolom |
| `xl` | ≥ 1280 px | Toolbar filter satu baris, grid dashboard lebih lebar |

### 5.4 Landing page

- Latar putih, teks `slate-900`.
- Navbar fixed dengan kapsul gelap transparan dan blur; berubah lebih pekat saat scroll (`scrolled`).
- Hero gelap `slate-900` dengan grid halus, blob `brand-300` dan biru, ilustrasi dashboard HTML (bukan gambar).
- Bagian: `#fitur` (bento), `#alur` (4 langkah), `#peran` (6 kartu role), `#faq` (`<details>`), CTA gelap, footer gelap.
- Container `max-w-6xl`, padding `px-4 sm:px-6`.
- Section padding `py-20 sm:py-28`.

### 5.5 Login

- Dua panel: kiri 45% gelap untuk branding, kanan 55% putih untuk form.
- Di bawah `lg`, panel branding disembunyikan dan logo tampil di atas form.
- Form `max-w-md`, input dengan ikon di kiri, tombol mata untuk password, dan opsi **Ingat saya**.
- Alert lockout memakai kartu merah dengan timer.
- Footer hak cipta di panel gelap.

### 5.6 Halaman QR

- Layout mandiri `layouts.qr`: tanpa sidebar dan topbar.
- Latar `slate-100`, konten di tengah, logo di atas.
- Lebar `max-w-4xl` untuk scanner dan `max-w-2xl` untuk informasi mesin.
- Kartu mesin memakai header gradien `slate-900` ke `slate-700`.

---

## 6. Arsitektur Informasi dan Navigasi

### 6.1 Urutan menu sidebar

1. Dashboard
2. Jadwal Saya (selalu tampil untuk semua user login)
3. Check In (`operator.checkin`)
4. Data Mesin per Jam (`operator.machine_data`), Penggunaan Mesin (`operator.machine_data`)
5. Menu CEO (khusus role `ceo`): Laporan & Analitik, Riwayat Laporan
6. Buat Laporan (`laporan.create`)
7. Riwayat Laporan (`laporan.history`, disembunyikan untuk `leader_area`)
8. Menu Leader (`laporan.verify`): Verifikasi, Riwayat Verifikasi, Pengalihan Teknisi
9. Menu Teknisi (`laporan.queue`): Antrean Teknisi
10. Mesin (`mesin.read`), Arsip Mesin (`mesin.read`)
11. Master Data (jika punya salah satu permission): Users, Pengaturan NIK, Role & Hak Akses, Gedung, Line Produksi, Shift, Rotasi Shift, Kalender Jadwal
12. Sistem & Keamanan: Audit Log (`audit.read`)
13. Profil pengguna dan tombol Keluar

### 6.2 Perilaku navigasi

- Item aktif memakai latar `brand-300` dan teks `slate-900`.
- Item nonaktif memakai teks `slate-300` dan hover `slate-800`.
- Role badge di atas navigasi menampilkan nama role.
- Subjudul grup memakai teks 11 px uppercase `slate-500`.
- Menu digating dengan directive `@access('permission')`.
- Halaman detail dapat menyembunyikan topbar (`@section('hide_header', '1')`) dan menampilkan tombol hamburger mengambang di mobile.
- Breadcrumb tidak dipakai; konteks dikembalikan lewat tombol **Kembali** yang menghitung URL asal (`from=history`, `from=index`, role).

### 6.3 Pola halaman daftar

1. Hero: badge konteks + judul + deskripsi.
2. Kartu utama: toolbar filter (search + select + sort + reset).
3. Tabel responsif atau kartu.
4. Empty state.
5. Pagination.

### 6.4 Pola halaman detail

1. Hero tiket: nomor tiket `font-mono`, badge urgensi, badge status, tombol kembali.
2. Grid informasi dan timeline.
3. Panel aksi sesuai permission dan status.
4. Lampiran dan riwayat.

---

## 7. Komponen UI

### 7.1 Hero halaman

**Bentuk:** kartu `rounded-3xl` dengan gradien `from-white via-slate-50 to-blue-50/60`, border tipis, shadow-sm, dan 2–3 blob blur (biru, emerald, ungu) yang bergerak dengan `data-parallax`.

**Isi:**

- Chip kaca (`glass-chip`) berisi ikon + label konteks.
- Judul `data-split` 24–48 px.
- Deskripsi `text-slate-500`.
- Slot kanan untuk filter tanggal, jam, atau tombol utama.

**Varian warna blob:** biru/emerald (umum), indigo/emerald/amber (Jadwal Saya), ungu (dashboard tertentu).

### 7.2 Kartu statistik

- Wadah: `rounded-3xl border border-slate-200/70 bg-white p-4 sm:p-6 shadow-sm`.
- Ikon dalam kotak `h-12 w-12 rounded-2xl` dengan latar warna lembut dan ikon warna kuat.
- Label 12–14 px `text-slate-500`.
- Angka 24–30 px `font-bold`, animasi count-up dengan `data-count`.
- Hover: naik 4 px dan shadow lebih besar.
- Di dashboard, angka utama juga punya `id="stat-*"` agar bisa diperbarui realtime.

### 7.3 Tombol

**Tombol modern (Tailwind):**

| Varian | Gaya | Contoh |
|---|---|---|
| Primer gelap | `bg-slate-900 text-white hover:bg-slate-800` | Simpan, Terapkan, Export |
| Brand | `bg-brand-300 text-slate-900 hover:brightness-110` | CTA landing, Buka Dashboard |
| Biru aksi | `bg-blue-600 text-white hover:bg-blue-700` | Ambil Laporan |
| Outline | `border border-slate-200 bg-white text-slate-700 hover:bg-slate-50` | Kembali, Reset |
| Danger | `bg-red-600 text-white` atau `text-red-600` | Tolak, Hapus |
| Ghost | `text-slate-600 hover:bg-slate-100` | Aksi sekunder |
| Link | `text-blue-700 hover:underline` | Alamat QR |

Ukuran umum: `px-4 py-2 text-xs`, `px-5 py-3 text-sm`, atau `px-6 py-3.5 text-sm font-bold`. Semua memakai `rounded-xl` atau `rounded-2xl`, `gap-2`, dan ikon Lucide 16–20 px.

**Tombol legacy (`app.css`):** `.btn`, `.btn-primary`, `.btn-success`, `.btn-danger`, `.btn-ghost`, `.btn-sm`, `.btn-block`. Masih dipakai pada halaman error dan sebagian tampilan lama.

**Aturan:**

- Satu aksi primer per panel.
- Aksi destruktif memakai konfirmasi native (`confirm()`).
- Tombol yang tidak diizinkan tidak dirender, bukan sekadar disabled.

### 7.4 Badge dan chip

- Bentuk pil `rounded-full`, padding `px-3 py-1.5`, teks 10–12 px, `font-semibold`.
- Varian dengan dot: `<span class="h-1.5 w-1.5 rounded-full bg-*"></span>`.
- Badge status/urgensi/kondisi mengikuti token di bagian 4.
- Chip filter dan chip konteks memakai border `slate-200` + latar putih/transparan.
- Badge jumlah notifikasi: lingkaran merah `h-5 min-w-5`, teks 10 px, `ring-2 ring-white`, dengan ping animation.

### 7.5 Kartu dan section

- Kartu utama: `rounded-3xl border border-slate-200/70 bg-white shadow-sm overflow-hidden`.
- Header kartu: `border-b border-slate-100 bg-slate-50/50 px-4 py-4 sm:px-6`.
- Ikon header: kotak `h-10 w-10 rounded-xl bg-slate-900` dengan ikon `brand-300`.
- Judul 18 px bold, subjudul 13–14 px `slate-500`.
- Isi: `p-4 sm:p-6`.
- Kartu gelap untuk highlight: `bg-slate-900 text-white` dengan blob `brand-300/20`.
- Kartu statistik memakai `hover:-translate-y-1`; kartu form tidak.

### 7.6 Form

**Struktur field:**

```text
Label uppercase 10–12 px
[ input / select / textarea ]  rounded-xl, border slate-200
Pesan error 12 px merah
Hints 12 px slate-500
```

**Spesifikasi:**

- Input: `w-full rounded-xl border border-slate-200 bg-white py-2.5–3 px-3–4 text-sm`.
- Fokus: `focus:border-slate-900 focus:ring-1 focus:ring-slate-900`.
- Select memakai `appearance-none` + ikon chevron absolut di kanan.
- Search memakai ikon kaca pembesar di kiri dan padding kiri.
- Semua form GET dengan `input[name="search"]` memakai **live search**: mengetik (debounce 300 ms) atau mengubah filter langsung memuat hasil lewat `fetch`, lalu memperbarui `<section>` yang memuat toolbar, tabel, dan pagination tanpa reload. Fokus dan posisi kursor dipertahankan. Implementasi: `resources/views/partials/live-search.blade.php`.
- Textarea: `min-h`, `resize-y`, placeholder deskriptif.
- Checkbox dan radio: baris sejajar, teks 13 px.
- Upload file: area dashed atau tombol file, daftar file terpilih, batas format dan ukuran ditulis eksplisit.
- Wajib isi ditandai `*` merah.
- Error ringkasan di atas form memakai alert merah.
- Form panjang dipecah menjadi kartu berjudul (Informasi Role, Permission, dll.).
- Tombol simpan di kanan bawah, batal di kiri.

**Form laporan:**

- Pilih mesin (searchable select), line otomatis mengikuti mesin.
- Deskripsi 10–2000 karakter dengan penghitung.
- Urgensi berupa pilihan kartu/radio.
- Lampiran maksimal 10 file, 5 MB per file, `jpg/jpeg/png/pdf/webp`.
- Mode edit hanya untuk laporan `ditolak_leader`.

**Form perbaikan teknisi:**

- Status pekerjaan, tindakan, sparepart, waktu mulai/selesai, catatan.
- Peringatan visual untuk status `pending` (lihat catatan implementasi).

### 7.7 Tabel

- Pembungkus `overflow-x-auto`; pada mobile tabel boleh `min-w-[800px]`.
- Semua tabel data memakai kelas `.table-standard` (didefinisikan di `resources/css/app.css`) sebagai standar tunggal, mengacu pada tabel **Master Users**.
- Header: latar `slate-50/80`, teks 10 px uppercase `slate-500`, `tracking-wider`, padding `py-3 px-4`; sel pertama/terakhir `px-6`.
- Baris: garis pemisah `slate-100` antar baris, hover `bg-slate-50/70`.
- Sel: 14 px, padding `py-3.5 px-4`, `whitespace-nowrap` untuk kolom pendek.
- Kolom aksi rata kanan; header aksi memakai `text-right`.
- Empty state di dalam `<td colspan>` berupa ikon + teks + CTA.
- Pagination: tombol halaman `rounded-xl`, halaman aktif gelap; halaman nonaktif `disabled`.
- Halaman mesin menyediakan **go-to-page**.
- Notifikasi memakai pagination bawaan Laravel.

### 7.8 Alert

| Varian | Warna | Pemakaian |
|---|---|---|
| Sukses | `bg-emerald-50 text-emerald-700 border-emerald-200` | Berhasil simpan |
| Error | `bg-red-50 text-red-700 border-red-200` | Validasi, 403, lockout |
| Peringatan | `bg-amber-50 text-amber-700 border-amber-200` | Peringatan status, arsip |
| Info | `bg-blue-50 text-blue-700 border-blue-200` | Informasi umum |

Alert validasi dapat berisi daftar error. Alert lockout login memiliki timer hitung mundur dan ikon `alert-circle`.

### 7.9 Dropdown notifikasi

- Dipicu tombol lonceng di topbar.
- Desktop: panel `w-96` di bawah tombol, `rounded-2xl`, shadow besar.
- Mobile: panel fixed `inset-x-3 top-[76px]`, hampir selebar layar.
- Header: judul + badge jumlah baru.
- Daftar maksimal 10 item; item belum dibaca memakai latar `bg-blue-50/30` dan teks lebih tebal.
- Setiap item: ikon bulat, pesan, waktu relatif, dot biru jika belum dibaca.
- Footer: tautan **Lihat Semua Notifikasi**.
- Empty state: ikon lonceng mati + “Belum ada notifikasi.”

### 7.10 Toast realtime

- Muncul dari kanan atas (mobile: selebar layar dengan margin).
- Latar gelap `#0f172a`, teks putih, radius 12 px, shadow besar.
- Varian sukses/error/warning mengubah latar.
- Animasi masuk `toast-slide-in` 0,3 detik; hilang otomatis setelah 4,5 detik.
- Dipakai untuk event `LaporanUpdated` melalui Echo.

### 7.11 Timeline

- Dipakai pada detail laporan.
- Dua jenis entri: verifikasi dan perbaikan.
- Setiap entri: ikon, judul, aktor, waktu, catatan, dan detail tindakan/sparepart.
- Garis vertikal menghubungkan entri.
- Warna ikon mengikuti jenis (verifikasi amber/biru, perbaikan ungu/hijau).

### 7.11.1 Kartu sesi operator

- Kartu status utama memakai gradien warna shift (fallback `#6366f1`) dengan teks putih.
- Menampilkan nama shift, rentang jam, tanggal shift, dan batas check out otomatis.
- Batas check out dilengkapi hitung mundur (`data-countdown`) yang diperbarui tiap detik.
- Status memakai badge: **Aktif** (emerald), **Siap Check In** (indigo), **Sesi Ditutup** (slate), **Belum Ada Jadwal** (slate).
- Sebelum check in, kartu menampilkan dropdown **Mesin Tanggung Jawab** yang hanya berisi mesin pada line penempatan aktif operator; bila kosong, tampil alert amber yang mengarahkan ke Data Entry.
- Tombol utama check in memakai `slate-900`; check out manual memakai `rose-600` dengan dialog konfirmasi.
- Ringkasan sesi memakai tiga kartu kecil: check in, durasi, dan toleransi.
- Tabel riwayat memakai `.table-standard` dengan kolom mesin dan badge jenis check out (manual/otomatis), serta pagination go-to-page seperti halaman mesin.

### 7.12 Avatar

Komponen `x-avatar`:

- Menampilkan foto profil jika ada.
- Fallback inisial nama dengan latar warna.
- Ukuran `sm` dan default.
- Tooltip berisi nama dan line penempatan.
- Dipakai di sidebar, topbar, dan daftar user.

### 7.13 Grafik

- Chart.js dimuat global lewat `resources/js/app.js`.
- Canvas berada dalam container dengan tinggi tetap (250–300 px).
- Sumbu dan grid memakai warna slate muda.
- Legend di bawah atau kanan.
- Angka pada grafik memakai format singkat.
- Doughnut sering diberi teks total di tengah.
- Grafik top mesin/line memakai bar horizontal.
- Dashboard memiliki filter tanggal `start_date`/`end_date`; tren dibatasi maksimal 31 hari.

### 7.14 Empty state

- Ikon besar `h-10 w-10` dalam kotak `rounded-3xl bg-slate-50`.
- Judul 18–20 px.
- Deskripsi `max-w-md` di tengah.
- CTA opsional.
- Contoh: “Belum Ada Jadwal”, “Belum ada notifikasi”, “Belum ada laporan”.

### 7.15 Pagination

- Halaman notifikasi memakai pagination bawaan Laravel (`$notifications->links()`), sehingga tampil dengan gaya Tailwind default.
- Sebagian besar halaman daftar memakai pagination kustom: tombol sebelumnya/berikutnya dan input lompat halaman; Master Users memakai deretan nomor halaman.
- Partial lama `pagination.simple` (tombol `‹`/`›`) sudah tidak dipakai dan dihapus saat perapian.

### 7.16 Panel QR dan scanner

**Panel QR (edit mesin):**

- Kartu dengan header gelap dan ikon QR.
- Alamat QR ditampilkan sebagai link biru yang bisa diputus.
- Gambar QR dirender dengan `qrcodejs` dari CDN.
- Tombol **Unduh PNG** dan **Cetak QR**.
- Tombol **Regenerasi QR Code** dengan konfirmasinative.
- Catatan keamanan: QR bukan pengganti autentikasi.

**Scanner:**

- Halaman `/scan` memakai kamera belakang, tombol mulai/berhenti, dan area video.
- Tombol retry muncul jika kamera gagal.
- Input manual selalu tersedia sebagai fallback.
- Pesan error menjelaskan kebutuhan HTTPS/localhost.
- Library scanner dimuat dari CDN; jika gagal, arahkan ke pencarian manual.

### 7.17 Dialog konfirmasi

Tidak ada sistem modal kustom. Konfirmasi memakai `window.confirm()` native untuk:

- Ambil laporan.
- Simpan verifikasi.
- Regenerasi QR.
- Arsipkan/pulihkan mesin.
- Hapus foto profil.

### 7.18 Halaman error 403

- Halaman sederhana dengan kode besar “403”.
- Pesan “Anda tidak memiliki hak akses ke halaman ini.”
- Penjelasan bahwa akses ditentukan role dan kolom `hak_akses`.
- Tombol kembali ke dashboard.

---

## 8. Motion dan Micro-interaction

### 8.1 Library

- **GSAP 3.12.5** + **ScrollTrigger** dari CDN.
- **Lenis 1.1.20** untuk smooth scroll.
- Dimuat melalui `resources/views/partials/motion.blade.php` pada landing, dashboard, laporan, leader, teknisi, mesin, notifikasi, dan profil.
- Landing page memakai partial yang sama dan menambahkan skrip scroll halus ke anchor.

### 8.2 Atribut animasi

| Atribut | Efek |
|---|---|
| `data-split` | Judul muncul per kata saat masuk viewport |
| `data-reveal` | Fade-up bertahap |
| `data-count="N"` | Angka count-up ke N |
| `data-bar` | Bar terisi dari 0 |
| `data-parallax="px"` | Elemen bergerak halus saat scroll |

Aturan penting: elemen `data-split` disembunyikan (`visibility: hidden`) sampai GSAP memprosesnya, lalu diberi class `is-split` agar tidak berkedip.

### 8.3 Interaksi lain

- **Sidebar collapse:** transisi width/transform 0,3 detik; ikon chevron berputar 180°.
- **Sidebar mobile:** drawer + backdrop; body `overflow: hidden`.
- **Kartu statistik:** hover naik 4 px, ikon membesar (`scale-110`), shadow naik.
- **Tombol:** hover translate/naik, ikon panah bergeser.
- **Jam realtime:** titik hijau dengan `animate-ping`; teks `tabular-nums`.
- **Notifikasi:** badge berdenyut halus.
- **Toast:** slide-in dari atas.
- **Landing:** float card 7–8 detik, blob parallax, grid mask.
- **Realtime stats:** refresh dashboard di-debounce 400 ms setelah event.

### 8.4 Reduced motion

`@media (prefers-reduced-motion: reduce)` mematikan:

- Semua animasi dan transisi global (durasi 0,01 ms).
- Float card landing.
- Ping animation.
- Transisi sidebar.

Lenis dan GSAP juga diberi guard agar tidak aktif saat preferensi reduced motion.

---

## 9. Responsif dan Aksesibilitas

### 9.1 Responsif

- Mobile-first; semua grid dimulai satu kolom.
- Tabel lebar dapat di-scroll horizontal, bukan dipaksa mengecil.
- Toolbar filter berubah dari susunan vertikal menjadi satu baris pada `xl`.
- Dropdown notifikasi berubah dari panel fixed penuh menjadi popover kanan.
- Topbar mobile menampilkan jam ringkas di bawah judul dan menyembunyikan jam besar.
- Sidebar berubah menjadi drawer dengan backdrop.
- Halaman detail tetap dua kolom di desktop, satu kolom di mobile.
- QR dan scanner memakai lebar terbatas dan padding nyaman di layar kecil.
- Tombol aksi utama tetap terlihat tanpa harus scroll horizontal.

### 9.2 Aksesibilitas

Yang sudah diterapkan:

- `:focus-visible` outline 2 px `#0f172a` dengan offset 2 px.
- `aria-label` pada tombol ikon (menu, notifikasi, ciutkan sidebar, tutup).
- `aria-expanded` pada tombol dropdown dan menu mobile.
- `aria-live="polite"` pada status QR.
- `role="status"` pada status QR.
- `nav` dengan `aria-label`.
- Tabel memakai `thead`, `th`, `tbody`.
- Form memakai `label for` yang terhubung ke input.
- Teks alternatif pada logo dan ikon dekoratif.
- `x-cloak` mencegah kedip sebelum Alpine siap.
- Preferensi reduced motion dihormati.
- Kontras utama: teks `slate-900` di putih, teks putih di `slate-900`, tombol brand dengan teks gelap.
- Jam memakai `aria-live="off"` agar tidak dibacakan terus-menerus.

Yang perlu diperhatikan:

- Sebagian teks sekunder `slate-400` di atas putih berpotensi rendah kontras untuk body text; sebaiknya hanya untuk metadata.
- Konfirmasi native tidak dapat diberi gaya, tetapi tetap accessible.
- Beberapa tombol ikon di tabel mengandalkan tooltip `title`; pastikan tetap memiliki label.
- Grafik Chart.js memerlukan ringkasan teks alternatif bila data penting.

---

## 10. Bahasa dan Pola Konten

### 10.1 Gaya bahasa

- Bahasa Indonesia, sapaan “Anda” pada UI formal dan “kamu” pada beberapa halaman personal (Jadwal Saya).
- Kalimat pendek, langsung, dan berorientasi aksi.
- Hindari istilah teknis internal di UI pengguna.
- Nama status ditampilkan dalam Title Case (contoh: “Menunggu Verifikasi Leader”).
- Nama tombol berupa kata kerja: **Buat Laporan**, **Ambil Laporan**, **Simpan**, **Setujui**, **Tolak**, **Kembali**.

### 10.2 Format data

| Data | Format |
|---|---|
| Tanggal | `d-m-Y H:i` pada detail laporan; `d M Y` pada kartu |
| Tanggal panjang | `l, d F Y` (translatedFormat) |
| Waktu | `H:i:s`, zona `WIB` |
| Nomor tiket | `LPN-YYYYMMDDHHmmss-XXX` |
| Kode mesin | uppercase, `font-mono` |
| NIK | uppercase, tidak peka huruf besar/kecil saat login |
| Durasi | `Xj Ym` atau `Ym` |
| Angka | `tabular-nums` untuk jam dan statistik |

### 10.3 Empty state dan error

- Empty state menjelaskan **mengapa** kosong dan **apa langkah berikutnya**.
- Error validasi menyebut nama field dan batasannya.
- Error 403 menjelaskan bahwa akses ditentukan role.
- Lockout login menyebut waktu tunggu.
- Konfirmasi destruktif menjelaskan konsekuensi, bukan hanya “Yakin?”.

### 10.4 Ikon

- Ikon Lucide dipilih berdasarkan makna:
  - `file-plus-2` laporan baru
  - `shield-check` verifikasi
  - `wrench` perbaikan
  - `list-checks` antrean
  - `cpu` mesin
  - `qr-code` QR
  - `calendar-days`/`calendar-clock` jadwal
  - `key-round` akses/password
  - `bar-chart-3` analitik
  - `scroll-text` audit
  - `users` user
  - `building-2` gedung
  - `git-branch` line
- Ikon selalu disertai teks kecuali tombol ikon yang memiliki `aria-label`.

---

## 11. Spesifikasi Halaman

### 11.1 Landing (`/`)

- Navbar fixed, kapsul gelap, blur, menu Fitur/Alur Kerja/Peran/FAQ, CTA Masuk atau Buka Dashboard.
- Hero gelap dengan grid, blob, judul besar, dua CTA, tiga checklist, dan mockup dashboard.
- Mockup berisi tiga contoh laporan, kartu “Kondisi Baik 78%”, dan kartu “Shift 1 · 07:00–15:00”.
- Bento fitur enam kartu: buat laporan, verifikasi berjenjang, antrean teknisi, analitik, rotasi shift, hak akses.
- Alur kerja empat langkah dengan garis penghubung horizontal di desktop.
- Bagian peran berisi enam kartu: Operator, Leader Area, Teknisi, Maintenance Support, Data Entry, CEO/Pimpinan.
- FAQ memakai `<details>` dengan ikon plus/minus.
- CTA gelap dan footer gelap.

### 11.2 Login (`/login`)

- Panel kiri gelap: logo, headline, tiga benefit, copyright.
- Panel kanan: “Selamat Datang”, penjelasan NIK, form NIK + password, opsi **Ingat saya**, tombol masuk, dan catatan “Belum punya akun? Hubungi administrator sistem.”
- Lockout alert dengan timer.
- Error validasi di atas form.
- Catatan “Belum punya akun? Hubungi administrator sistem.” serta tautan “Lupa password?” ke `/lupa-password` yang meneruskan permintaan ke Data Entry.

### 11.3 Dashboard dinamis

- Hero: sapaan “Halo/Selamat datang”, role chip, filter tanggal (jika punya akses tren/status).
- Statistik laporan sesuai permission dan cakupan:
  - Operator: laporan miliknya.
  - Leader: laporan line-nya.
  - Teknisi: laporan line penempatannya.
  - CEO: seluruh laporan.
  - Data Entry: statistik master.
  - Maintenance Support: statistik mesin.
- Leader extra: line yang dibina, alert prioritas Tinggi/Kritis, aktivitas verifikasi 7 hari, rata-rata waktu verifikasi.
- Grafik: tren, status, top mesin, top line, user per role, kondisi mesin.
- Aksi cepat: tambah user/role/gedung/line/shift/mesin, buat laporan, riwayat, verifikasi, antrean, daftar mesin, analitik.
- Tabel laporan terbaru 5–8 baris.
- Realtime: angka statistik diperbarui dan toast muncul.

### 11.4 Buat/Edit Laporan

- Hero “Buat Laporan” / “Revisi Laporan”.
- Kartu form: mesin, line (readonly/otomatis), deskripsi, urgensi, lampiran.
- Info box aturan lampiran.
- Tombol simpan dan batal.
- Edit hanya untuk status `ditolak_leader`.
- Pesan error jika mesin masih punya laporan aktif.

### 11.5 Riwayat Laporan

- Hero dengan jumlah laporan.
- Filter search, gedung, line, status, sort.
- Tabel: tiket, mesin, line, urgensi, status, tanggal, aksi.
- Aksi detail dan edit (jika ditolak).
- Pagination.

### 11.6 Detail Laporan

- Hero tiket + urgensi + status + kembali.
- Kartu informasi: pelapor, mesin, line, tanggal, deskripsi, lampiran.
- Kartu timeline: verifikasi dan perbaikan.
- Panel aksi:
  - Ambil laporan (teknisi, status disetujui).
  - Form ambil dengan password.
  - Form update perbaikan (teknisi pemegang tiket).
  - Form verifikasi awal/akhir (Leader).
  - Form ubah urgensi.
- Panel riwayat pengalihan teknisi.

### 11.7 Verifikasi Leader

- Hero jumlah laporan ditinjau.
- Filter search, gedung, line, status, sort (prioritas/status/urgensi/terbaru).
- Tabel laporan line Leader.
- Detail dengan form setujui/tolak dan catatan.
- Verifikasi akhir dari status `menunggu_verifikasi_selesai`.

### 11.8 Riwayat Verifikasi

- Hanya laporan yang pernah diverifikasi Leader login.
- Filter search, gedung, line, status, jenis verifikasi.
- Tabel dan detail.

### 11.9 Pengalihan Teknisi

- Daftar laporan yang memenuhi syarat handover.
- Pilih teknisi pengganti dan alasan.
- Konfirmasi dan notifikasi.

### 11.10 Antrean Teknisi

- Hero jumlah tiket.
- Filter search, gedung, line, status, sort.
- Tiket prioritas line/gedung/shift.
- Tabel dengan badge urgensi/status.
- Detail dan form ambil/update.

### 11.11 Mesin

- Daftar mesin dengan filter search, gedung, line, kondisi.
- Tabel: kode, nama, line, kondisi, tanggal instalasi, aksi.
- Form tambah/edit.
- Panel QR di halaman edit.
- Arsip mesin dengan tombol pulihkan.
- Tombol arsip hanya jika punya `mesin.delete`.

### 11.12 Master Data

- **Users:** filter search/role/status, tabel user, tambah/edit, reset password, import/export, arsip, penempatan.
- **Pengaturan NIK:** prefix dan jumlah digit, preview NIK.
- **Role & Hak Akses:** daftar role, form nama/deskripsi, pilihan profil dan permission, counter token, serta penanda terkunci untuk role milik akun yang sedang login.
- **Gedung/Line/Shift:** daftar dan form CRUD.
- **Rotasi Shift:** daftar jadwal, form interval/hari libur/urutan shift/tanggal mulai/status, anggota.
- **Kalender Jadwal:** 7 hari ke depan, filter jadwal.
- **Audit Log:** filter search/aksi/tabel/user/tanggal, tabel, detail before/after, export CSV.

### 11.13 Notifikasi

- Filter Semua / Belum dibaca / Sudah dibaca.
- Daftar item dengan ikon, pesan, waktu, status baca.
- Tandai semua dibaca.
- Pagination.

### 11.14 Profil

- Kartu identitas: avatar, nama, NIK, role, line.
- Form data pribadi: email, telepon, tanggal lahir, kota lahir.
- Upload/hapus foto.
- Ganti password dengan password lama.
- Catatan bahwa nama/NIK/role/penempatan tidak dapat diubah sendiri.

### 11.15 Jadwal Saya

- Hero dengan jam realtime.
- Empty state jika belum terdaftar rotasi.
- Kartu per grup rotasi: nama jadwal, interval, tanggal mulai, status aktif.
- Shift hari ini, statistik 7 hari, timeline visual.
- Warna shift mengikuti kolom `warna` shift.

### 11.15.1 Operator — Check In & Data Mesin

- Halaman **Check In** memakai hero gradien shift, kartu status sesi, ringkasan jendela check in, dan tabel riwayat.
- Form check in berisi satu dropdown mesin; shift tidak dapat dipilih manual karena diambil dari rotasi.
- Mesin yang sudah dipilih terkunci pada sesi dan ditampilkan di kartu sesi aktif, halaman data mesin, serta riwayat.
- Halaman **Data Mesin** menampilkan kartu mesin sesi, form input jam slot, ringkasan produksi/reject, dan tabel data per jam.
- Form input tidak lagi memuat dropdown mesin; mesin mengikuti sesi check in.
- Slot yang belum dimulai ditandai nonaktif pada pilihan jam.

### 11.16 CEO — Laporan & Analitik

- Filter periode, gedung, line, status, urgensi, search.
- Kartu statistik total/proses/selesai/ditolak.
- Tabel laporan dengan pagination.
- Detail laporan lengkap.
- Tombol export PDF (A4 landscape) dan Excel.

### 11.17 CEO — Riwayat Laporan

- Hanya status `selesai` dan `ditolak_leader`.
- Filter tahun, bulan, gedung, line, search.
- Statistik selesai, bulan ini, tahun ini, ditolak.
- Tabel dan detail.

### 11.18 QR publik dan scanner

- QR publik: kartu mesin dengan header gelap, kode mesin, nama, line, gedung, kondisi, tanggal instalasi.
- Tombol **Laporkan Kerusakan Mesin Ini** jika punya `laporan.create`.
- Tombol **Edit Data Mesin** jika punya `mesin.update`.
- Guest diarahkan login.
- Scanner: area kamera, kontrol mulai/berhenti, retry, input manual.
- Semua scan dan lookup dicatat.

### 11.19 Error

- 403: kode besar, pesan akses, tombol dashboard.
- 404/500 mengikuti halaman error Laravel/default bila belum dikustomisasi.

---

## 12. Pemetaan Desain ke Kode

| Kebutuhan | Lokasi |
|---|---|
| Token warna, font, komponen legacy | `resources/css/app.css` |
| Entry point Vite | `resources/css/app.css`, `resources/js/app.js` |
| App shell, sidebar, topbar, notifikasi, jam | `resources/views/layouts/app.blade.php` |
| Layout login | `resources/views/layouts/guest.blade.php` |
| Layout QR | `resources/views/layouts/qr.blade.php` |
| Animasi GSAP/Lenis | `resources/views/partials/motion.blade.php` |
| Toast realtime dan refresh statistik | `resources/js/app.js` |
| Komponen avatar | `resources/views/components/avatar.blade.php` |
| Pagination sederhana | `resources/views/pagination/simple.blade.php` |
| Warna status/kondisi/urgensi | `app/Support/Formatter.php` |
| Dashboard per role | `resources/views/dashboard/dynamic.blade.php` dan partial role |
| Landing | `resources/views/landing.blade.php` |
| Login | `resources/views/auth/login.blade.php` |
| Halaman laporan | `resources/views/laporan/*` |
| Halaman leader | `resources/views/leader/*` |
| Halaman teknisi | `resources/views/teknisi/*` |
| Halaman mesin | `resources/views/mesin/*` |
| Master data | `resources/views/master/*` |
| CEO | `resources/views/ceo/*` |
| QR | `resources/views/qr/*` |
| Audit log | `resources/views/system/audit-log/*` |
| Error 403 | `resources/views/errors/403.blade.php` |

Konvensi kelas yang dipakai berulang:

```text
$card = 'rounded-3xl border border-slate-200/70 bg-white shadow-sm';
$in   = 'w-full rounded-xl border border-slate-200 bg-white py-2.5 text-sm ...';
$th   = 'px-3 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500';
```

---

## 13. Inkonsistensi dan Catatan Teknis

Bagian ini penting agar perubahan berikutnya tidak menambah variasi baru.

1. **Dua lapis styling hidup berdampingan.** Utility Tailwind modern dan class legacy (`.btn`, `.card`, `.badge`, `.alert`, `.stats-grid`) sama-sama ada. Halaman baru sebaiknya memakai utility Tailwind dan token `brand`, bukan class legacy.
2. **Warna status tidak sepenuhnya terpusat.** `Formatter` menjadi sumber utama, tetapi `laporan/show.blade.php` menduplikasi logika warna dan menambahkan biru untuk status proses serta merah untuk `perbaikan_ulang`. Sebaiknya semua memakai `Formatter` agar konsisten.
3. **Warna `maintenance` berbeda.** `Formatter` memakai indigo; halaman QR memakai biru. Pilih satu acuan.
4. **Dashboard memakai satu view dinamis.** `DashboardController` selalu mengembalikan `dashboard.dynamic`; tidak ada view dashboard terpisah per role. Variasi tampilan ditangani oleh kondisi permission dan flag `isLeader` di dalam view tersebut. View dashboard lama sudah dihapus saat perapian.
5. **Halaman error 403 memakai class legacy.** Tampilannya berbeda dari halaman kerja modern. Kandidat untuk diseragamkan.
6. **Pagination belum konsisten.** Hanya halaman notifikasi yang merender kontrol pagination bawaan Laravel; banyak halaman daftar memakai `paginate()` di controller tetapi belum menampilkan navigasi halaman.
7. **Tidak ada modal kustom.** Semua konfirmasi memakai `window.confirm()`. Jika ingin pengalaman yang lebih halus, perlu komponen modal Alpine yang konsisten.
8. **Judul halaman memakai dua pola.** Sebagian halaman memakai topbar (`@yield('heading')`), sebagian menyembunyikan topbar dan memakai hero sendiri (`hide_header`). Pastikan halaman baru memilih salah satu dengan sadar.
9. **`data-split` menyembunyikan judul sebelum GSAP siap.** Jika GSAP gagal dimuat (CDN diblokir), judul bisa tetap tersembunyi. Perlu fallback `visibility` berbasis `no-js` atau timeout.
10. **Ketergantungan CDN.** Lucide, Alpine, GSAP, Lenis, dan library QR/scanner dimuat dari CDN. Untuk lingkungan pabrik dengan internet terbatas, pertimbangkan bundling lokal.
11. **Aksesibilitas grafik.** Chart.js belum memiliki deskripsi tekstual alternatif; tambahkan ringkasan atau tabel data jika grafik menjadi sumber informasi utama.
12. **Kontras teks sekunder.** `slate-400` pada latar putih sebaiknya dibatasi untuk metadata, bukan paragraf penting.

---

## Penutup

Design system LaporIN sudah cukup konsisten untuk skala aplikasi operasional: satu shell, satu pola halaman daftar/detail, satu bahasa status, dan satu set komponen dasar. Prioritas perbaikan berikutnya bukan menambah variasi visual, melainkan **menyatukan sumber warna status, merapikan halaman legacy, dan mengurangi ketergantungan pada CDN** agar tampilan tetap dapat diandalkan di lingkungan pabrik.
