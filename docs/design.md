# Design Document — LaporIN

**Sistem Monitoring & Pelaporan Kerusakan Infrastruktur Industri**

| Properti | Nilai |
|---|---|
| Versi dokumen | 1.1 |
| Tanggal | 24 Desember 2026 |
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

Setiap status laporan memiliki satu warna sendiri, dan status yang sama selalu berwarna sama pada badge maupun grafik (lihat 4.4).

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
| Ikon | Phosphor untuk kerangka aplikasi dan dashboard (`<x-ph>`, tersimpan di proyek); Lucide dari CDN untuk halaman lain |
| Font | Inter |

Logo horizontal dipakai di sidebar, login, QR, dan footer. Saat sidebar menciut, hanya bagian ikon dari logo horizontal yang terlihat. `Logo.png` dipakai di header ponsel dan tablet.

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

- **Menu aktif (sidebar dan navbar bawah):** latar `brand-300`, teks `slate-900`.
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

Sumber: `App\Support\Formatter::statusLaporanBadge()`. Setiap status punya satu warna sendiri; kolom Dot juga dipakai grafik melalui nilai `hex`.

| Status | Warna | Latar | Teks | Dot dan grafik |
|---|---|---|---|---|
| `menunggu_verifikasi_leader` | Amber | `#fef3c7` | `#92400e` | `#f59e0b` |
| `disetujui_leader` | Biru | `#dbeafe` | `#1e40af` | `#3b82f6` |
| `ditolak_leader` | Merah | `#fee2e2` | `#991b1b` | `#ef4444` |
| `diambil_teknisi` | Limau | `#ecfccb` | `#3f6212` | `#84cc16` |
| `dalam_pengecekan` | Indigo | `#e0e7ff` | `#3730a3` | `#6366f1` |
| `menunggu_sparepart` | Pink | `#fce7f3` | `#9d174d` | `#ec4899` |
| `sedang_diperbaiki` | Ungu | `#ede9fe` | `#5b21b6` | `#8b5cf6` |
| `selesai_perbaikan` | Teal | `#ccfbf1` | `#115e59` | `#14b8a6` |
| `menunggu_verifikasi_selesai` | Biru langit | `#e0f2fe` | `#075985` | `#0ea5e9` |
| `perbaikan_ulang` | Oranye | `#ffedd5` | `#9a3412` | `#f97316` |
| `selesai` | Hijau | `#d1fae5` | `#065f46` | `#10b981` |

Status baru wajib diberi warna yang belum dipakai; keunikan warna diperiksa oleh `RedesignDashboardTest`. Dashboard dan semua halaman laporan memakai `Formatter`.

Warna role (`Formatter::roleBadge()`): Operator hijau, Leader Area amber, Teknisi biru, Maintenance Support ungu, Data Entry pink, CEO slate.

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
| Kartu dashboard | Putih, radius 24 px (ponsel 20 px), tanpa border dan shadow |
| Sidebar | Tanpa shadow; `0 20px 50px #0f172a4d` saat terbuka sementara |
| Navbar bawah | `0 12px 32px #0f172a4d` |
| Dropdown notifikasi | `0 20px 50px #0f172a26` |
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

Tipe grafik yang dipakai: **line** (tren), **bar** (distribusi/peringkat), **doughnut** (proporsi). Digambar sendiri sebagai HTML dan SVG oleh `resources/js/grafik.js`, tanpa pustaka.

---

## 5. Layout dan Grid

### 5.1 App shell (halaman kerja)

```text
Desktop (≥ 1024 px)                          Ponsel dan tablet (< 1024 px)
┌──────────┐  Halo, Nama    jam  lonceng     ┌──────────────────────────┐
│ Sidebar  │  ┌──────────────────────────┐   │ logo      jam  lonceng  │
│ 256 px   │  │ Konten halaman           │   │ Halo, Nama               │
│ atau     │  │                          │   │ Konten halaman           │
│ 80 px    │  │                          │   │                          │
│ Keluar   │  │                          │   │ [navbar bawah mengapung] │
└──────────┘  └──────────────────────────┘   └──────────────────────────┘
```

Spesifikasi (`resources/css/shell.css`, `resources/js/shell.js`):

- Kerangka selalu selebar layar tanpa batas maksimal, sehingga sidebar tetap di tepi kiri saat zoom dikecilkan. Padding `16px`, jarak sidebar ke konten `28px`.
- Sidebar desktop: `256px`, sticky, tinggi `calc(100vh - 32px)`, radius 24 px, latar `slate-900`.
- Sidebar menciut: `80px`, hanya ikon. Grup dipisah garis pendek dan badge menjadi titik.
- Pilihan lebar atau ciut disimpan di `localStorage` dengan key `sidebar-collapsed` dan diterapkan sebelum render untuk mencegah kedip.
- Saat menciut, sidebar terbuka sementara ketika kursor mendekat atau fokus keyboard masuk. Sidebar menimpa konten sehingga halaman tidak bergeser.
- Ponsel dan tablet: navbar bawah mengapung, dan sidebar menjadi menu yang naik dari bawah dengan backdrop.
- Header menyatu dengan latar: sapaan atau judul, jam WIB, notifikasi, profil. Header tidak sticky.
- Halaman tertentu membatasi lebar sendiri (QR `max-w-4xl`, QR info `max-w-2xl`).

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
| default | < 640 px | Satu kolom, navbar bawah, judul pindah ke baris kedua header, tanggal disembunyikan |
| `sm` | ≥ 640 px | Dua kolom statistik, tombol sejajar, jam desktop muncul |
| `md` | ≥ 768 px | Form dua kolom, navigasi landing horizontal |
| `lg` | ≥ 1024 px | Sidebar permanen menggantikan navbar bawah, grid 3–4 kolom |
| `xl` | ≥ 1280 px | Toolbar filter satu baris |
| dashboard | ≥ 1360 px | Kartu angka empat kolom dan grid dashboard dua kolom |

### 5.4 Landing page

- Latar putih, teks `slate-900`.
- Navbar fixed dengan kapsul gelap transparan dan blur; berubah lebih pekat saat scroll (`scrolled`).
- Hero gelap `slate-900` dengan grid halus, blob `brand-300` dan biru, ilustrasi dashboard HTML (bukan gambar).
- Bagian: `#fitur` (bento), `#alur` (4 langkah), `#peran` (6 kartu role), `#faq` (`<details>`), CTA gelap, footer gelap.
- Container `max-w-6xl`, padding `px-4 sm:px-6`.
- Section padding `py-20 sm:py-28`.

### 5.5 Login, lupa password, dan password sementara

- Ketiganya memakai `<x-masuk>`: foto pabrik dan satu kartu kaca (`.mk-kartu`) dengan cahaya lime di belakangnya.
- Mulai `lg`: foto membulat di kiri (54%) dengan keterangan di atas kaca gelap, form di kanan. Latar bercahaya membentang di belakang keduanya, tanpa garis pemisah. Logo dan foto diam saat halaman digulir.
- Di bawah `lg`: foto memenuhi layar; logo, tagline, dan kartu berada di tengah. Saat keyboard terbuka (tinggi ≤ 520 px), logo, penjelasan, dan kaki disembunyikan supaya isian dan tombol muat.
- Laptop dengan tinggi ≤ 820 px memakai jarak yang lebih rapat supaya form password sementara tidak perlu digulir.
- Isian tetap hampir putih supaya terbaca di atas kaca. Dengan `prefers-reduced-transparency` kartunya putih penuh.
- Foto: `public/images/masuk-pabrik.webp`, dan versi 48 px untuk cahaya latar (`masuk-pabrik-kecil.webp`). Ini foto sementara berlisensi CC0 (rawpixel.com/image/3303789), bukan pabrik perusahaan. Ganti kedua berkas bila foto perusahaan sudah ada: mendatar, lebar minimal 1920 px.

### 5.5.1 Password sementara (`/profile/password`)

- Hanya untuk user yang wajib mengganti password dari Data Entry. Kerangkanya sama dengan login, ditambah kartu akun dan tombol Keluar.
- User lain yang membuka alamat ini diarahkan ke Profil dengan popup ganti password terbuka.

### 5.6 Halaman QR

- Layout mandiri `layouts.qr`: tanpa sidebar dan header, dipakai hasil scan, Scan QR, dan cetak stiker.
- Latar `slate-100`, satu kolom selebar maksimal 480 px (`.q`), logo di kiri atas dan nama pengguna di kanan.
- Kartu mesin gelap `slate-900` dengan kode mesin 40 px, lalu tombol besar per tindakan (`<x-mesin.pilihan>`). Tindakan utama berwarna lime.
- Halaman cetak mengganti section `kelas` menjadi `m-cetak` (lebar 900 px, tanpa baris logo).

---

## 6. Arsitektur Informasi dan Navigasi

### 6.1 Urutan menu

Seluruh menu didefinisikan di `App\Support\Navigation` dan disaring menurut permission.

| Grup | Menu |
|---|---|
| (tanpa judul) | Dashboard, Jadwal Saya, Pesan |
| Operator | Check In (`operator.checkin`), Data Mesin dan Penggunaan Mesin (`operator.machine_data`) |
| Laporan | Laporan & Analitik dan Riwayat Laporan (khusus role `ceo`); Buat Laporan (`laporan.create`); Verifikasi, Riwayat Verifikasi, Pengalihan Teknisi, Hasil Produksi (`laporan.verify`); Antrean Teknisi (`laporan.queue`); Riwayat Laporan (`laporan.history`, disembunyikan untuk `leader_area`) |
| Mesin | Mesin, Riwayat Kerusakan, Arsip Mesin (`mesin.read`) |
| Master Data | Users, Arsip User, Pengaturan NIK, Role & Hak Akses, Gedung, Line Produksi, Shift, Rotasi Shift, Kalender Jadwal |
| Sistem & Keamanan | Audit Log (`audit.read`) |

Tombol **Keluar** berada di dasar sidebar. Profil dibuka dari header.

Isi navbar bawah adalah Dashboard, paling banyak tiga menu terpenting, lalu tombol **Menu**:

| Role | Menu tengah |
|---|---|
| Operator | Check In, Data Mesin, Lapor |
| Leader Area | Verifikasi, Riwayat, Pesan |
| Teknisi | Antrean, Riwayat, Pesan |
| Maintenance Support | Mesin, Kerusakan, Pesan |
| Data Entry | Users, Jadwal, Pesan |
| CEO | Analitik, Riwayat, Pesan |

### 6.2 Perilaku navigasi

- Item aktif memakai latar `brand-300`, teks `slate-900`, dan ikon Phosphor varian `fill`.
- Item nonaktif memakai teks `slate-300` dan hover `slate-800`.
- Badge angka tampil pada Verifikasi, Antrean Teknisi, dan Pesan.
- Judul grup memakai teks 12,5 px `slate-400`, huruf biasa.
- Menu ponsel ditutup dengan tombol panah, ketukan di luar menu, atau `Escape`. Konten di belakangnya dibuat `inert` dan fokus kembali ke tombol Menu.
- Halaman yang memakai hero sendiri menyembunyikan header (`@section('hide_header', '1')`); navbar bawah tetap tampil.
- Breadcrumb tidak dipakai; konteks dikembalikan lewat tombol **Kembali** yang menghitung URL asal (`from=history`, `from=index`, role).

### 6.3 Pola halaman daftar

1. Hero: badge konteks + judul + deskripsi.
2. Kartu utama: toolbar filter (search + select + sort + reset).
3. Tabel responsif atau kartu.
4. Empty state.
5. Pagination.

**Daftar laporan** (Operator, Leader, Teknisi, CEO) memakai komponen `<x-laporan.daftar>`:

- Tab tahap dengan jumlah laporan, lalu pencarian dan filter. Tab aktif `slate-900` berteks putih dengan jumlah berwarna lime. Di bawah 1200 px tab disembunyikan: pilihan dan jumlahnya pindah ke panel Filter, tanpa geser kanan kiri. Pilihan pendek seperti periode (kelas `.tetap`) tetap tampil dan dibagi rata selebar layar.
- Mulai 1200 px berupa tabel; di bawahnya berupa kartu, dan filter dibuka lewat panel dari bawah. Filter aktif tampil sebagai chip yang bisa dihapus. Di panel, pilihan disusun dua kolom sama lebar dengan jumlah rata kanan; lebih dari 8 pilihan menjadi dropdown.
- Di bawah 1440 px kolom pelengkap (kelas `.opt`) disembunyikan agar tabel tidak meluber.
- Jika pemuatan lebih dari 350 ms, kerangka baris menggantikan isi daftar.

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

**Varian warna blob:** biru/emerald (umum), ungu (dashboard tertentu). Dashboard, halaman laporan, dan halaman kerja Operator tidak memakai hero ini.

### 7.2 Kartu statistik

**Dashboard** (`x-hot-card`, `x-stat-card`):

- Satu kartu utama gelap berisi angka terpenting untuk peran itu dan satu tombol `brand-300`.
- Tiga kartu putih berisi label, angka 38 px, keterangan satu baris, dan ikon duotone dalam kotak 44 px berwarna lembut.
- Tidak ada efek hover karena kartu bukan tautan.

**Halaman lain:**

- Wadah: `rounded-3xl border border-slate-200/70 bg-white p-4 sm:p-6 shadow-sm`.
- Ikon dalam kotak `h-12 w-12 rounded-2xl` dengan latar warna lembut dan ikon warna kuat.
- Angka 24–30 px `font-bold`, animasi count-up dengan `data-count`.
- Hover: naik 4 px dan shadow lebih besar.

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

**Tombol legacy (`app.css`):** `.btn`, `.btn-primary`, `.btn-success`, `.btn-danger`, `.btn-ghost`, `.btn-sm`, `.btn-block`. Masih dipakai pada sebagian tampilan lama.

**Aturan:**

- Satu aksi primer per panel.
- Aksi destruktif memakai konfirmasi native (`confirm()`).
- Tombol yang tidak diizinkan tidak dirender, bukan sekadar disabled.

### 7.4 Badge dan chip

- Bentuk pil `rounded-full`, padding `px-3 py-1.5`, teks 10–12 px, `font-semibold`.
- Varian dengan dot: `<span class="h-1.5 w-1.5 rounded-full bg-*"></span>`.
- Badge status/urgensi/kondisi mengikuti token di bagian 4. Di dashboard gunakan `<x-status-tag :badge="Formatter::...">`.
- Chip filter dan chip konteks memakai border `slate-200` + latar putih/transparan.
- Notifikasi belum dibaca ditandai titik merah pada lonceng; jumlahnya disebut di `aria-label`.

### 7.5 Kartu dan section

- Kartu utama: `rounded-3xl border border-slate-200/70 bg-white shadow-sm overflow-hidden`.
- Header kartu: `border-b border-slate-100 bg-slate-50/50 px-4 py-4 sm:px-6`.
- Ikon header: kotak `h-10 w-10 rounded-xl bg-slate-900` dengan ikon `brand-300`.
- Judul 18 px bold, subjudul 13–14 px `slate-500`.
- Isi: `p-4 sm:p-6`.
- Kartu gelap untuk highlight: `bg-slate-900 text-white` dengan blob `brand-300/20`.
- Kartu statistik memakai `hover:-translate-y-1`; kartu form tidak.

**Gaya kaca** (`resources/css/kaca.css`): kartu semi-transparan di atas latar bergradasi lembut, untuk semua halaman di dalam aplikasi. Tanpa `backdrop-filter` pada kartu supaya ringan digulir. Di ponsel, daftar tidak memakai kartu pembungkus, jadi antar-kartu ada jarak.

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

- Pilih mesin lewat panel dengan pencarian, gedung, dan line. Mesin yang masih punya laporan aktif tampil nonaktif beserta alasannya.
- Deskripsi 10–2000 karakter dengan penghitung.
- Urgensi berupa pilihan kartu/radio.
- Lampiran maksimal 10 file, 5 MB per file, `jpg/jpeg/png/pdf/webp`.
- Mode edit hanya untuk laporan `ditolak_leader`.

**Form perbaikan teknisi:**

- Status pekerjaan, tindakan (wajib jika Selesai), sparepart, waktu mulai/selesai, catatan. Waktu mulai terisi sejak laporan diambil, atau sejak Leader meminta perbaikan ulang.
- Peringatan visual untuk status `pending` (lihat catatan implementasi).

### 7.7 Tabel

Daftar laporan, mesin, dan user tidak memakai `.table-standard`, melainkan `.l-table` di `resources/css/laporan.css` (lihat 6.3).

- Pembungkus `overflow-x-auto`; pada mobile tabel boleh `min-w-[800px]`.
- Tabel di halaman yang belum didesain ulang memakai kelas `.table-standard` (didefinisikan di `resources/css/app.css`).
- Header: latar `slate-50/80`, teks 10 px uppercase `slate-500`, `tracking-wider`, padding `py-3 px-4`; sel pertama/terakhir `px-6`.
- Baris: garis pemisah `slate-100` antar baris, hover `bg-slate-50/70`.
- Sel: 14 px, padding `py-3.5 px-4`, `whitespace-nowrap` untuk kolom pendek.
- Kolom aksi rata kanan; header aksi memakai `text-right`.
- Empty state di dalam `<td colspan>` berupa ikon + teks + CTA.
- Pagination: lihat 7.15.
- Daftar bisa ditampilkan sebagai Tabel atau Kartu. Pilihannya diingat di perangkat; di HP selalu kartu.

### 7.8 Alert

| Varian | Warna | Pemakaian |
|---|---|---|
| Sukses | `bg-emerald-50 text-emerald-700 border-emerald-200` | Berhasil simpan |
| Error | `bg-red-50 text-red-700 border-red-200` | Validasi, 403, lockout |
| Peringatan | `bg-amber-50 text-amber-700 border-amber-200` | Peringatan status, arsip |
| Info | `bg-blue-50 text-blue-700 border-blue-200` | Informasi umum |

Alert validasi dapat berisi daftar error. Alert lockout login memiliki bar yang menyusut dan hitung mundur di tombol.

### 7.9 Dropdown notifikasi

- Dipicu tombol lonceng di header.
- Desktop: panel `360px` di bawah tombol, radius 20 px.
- Ponsel: panel fixed dengan margin 14 px di kiri dan kanan.
- Judul panel disertai jumlah notifikasi baru, misalnya “1 Baru”.
- Daftar maksimal 10 item; item belum dibaca memakai titik hijau di samping judul.
- Setiap item: ikon berwarna, judul pendek, pesan, dan waktu relatif. Judul, ikon, dan nadanya dari `App\Support\KabarNotifikasi`.
- Footer: tautan **Lihat semua notifikasi**.
- Empty state: “Belum ada notifikasi.”
- Tertutup dengan klik di luar panel atau `Escape`.

### 7.10 Toast realtime

- Semua notifikasi melayang berada dalam satu tumpukan `.toast-stack` di tengah atas, lebar maksimal 400 px (mobile: selebar layar dengan margin), agar tidak menutup status dan tombol di kanan.
- Latar gelap `#0f172a`, teks putih, radius 12 px, shadow besar.
- Varian sukses/error/warning mengubah latar.
- Masuk dari atas 0,9 detik dan keluar 0,5 detik (`gerak.css`); hilang otomatis setelah 4,5 detik.
- Dipakai untuk event `LaporanUpdated` melalui Echo dan pesan masuk (`js/chat.js`).

### 7.11 Timeline

- Dipakai pada detail laporan.
- Dua jenis entri: verifikasi dan perbaikan.
- Setiap entri: ikon, judul, aktor, waktu, catatan, dan detail tindakan/sparepart.
- Garis vertikal menghubungkan entri.
- Halaman laporan memakai `<x-laporan.riwayat>`, yang juga memuat pengalihan teknisi.
- Warna ikon mengikuti jenis (verifikasi amber/biru, perbaikan ungu/hijau).

### 7.11.1 Kartu sesi operator

Komponen `<x-kerja.sesi>`, dipakai di Check In, Data Mesin, dan Penggunaan Mesin.

- Kartu gelap `slate-900` berisi nama mesin, kode dan line, shift (titik memakai kolom `warna` shift), serta sisa waktu. Setelah shift selesai, sisa waktu berwarna `amber-300` dan menghitung ke penutupan otomatis.
- **Strip jam** (`<x-kerja.jam>`): satu kotak per jam shift. `brand-300` sudah diisi dan memuat angka produksi, garis amber berarti terlewat, abu-abu dengan garis progres berarti sedang berjalan. Keterangan warna selalu tampil di bawahnya. Di ponsel empat kolom.
- Di Data Mesin, kotak yang sudah mulai menjadi tautan ke isian jam itu; jam terpilih diberi garis luar putih.
- Halaman memuat ulang sendiri saat jam berikutnya mulai, kecuali ada isian yang belum disimpan atau dialog yang terbuka.
- Tombol: isi data mesin (`brand-300`) dan check out (`slate-800`). Konfirmasi check out menyebut jumlah jam yang belum diisi.

### 7.12 Avatar

Komponen `x-avatar`:

- Menampilkan foto profil jika ada.
- Fallback inisial nama dengan latar warna.
- Ukuran `sm` dan default.
- Tooltip berisi nama dan line penempatan.
- Dipakai di header dan daftar user.

### 7.13 Grafik

- Grafik dibuat `resources/js/grafik.js` dari atribut `data-*` pada `<div>`; gayanya di `resources/css/grafik.css`.
- Grafik proporsi di dashboard berbentuk donat dengan total di tengah dan legenda teks berisi jumlah serta persentase.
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
- Halaman daftar memakai `components/laporan/halaman`: panah, paling banyak lima nomor di sekitar halaman yang terbuka, dan isian "Ke halaman". Navigasi disembunyikan jika hanya ada satu halaman.
- Partial lama `pagination.simple` (tombol `‹`/`›`) sudah tidak dipakai dan dihapus saat perapian.

### 7.16 Panel QR dan scanner

**Stiker mesin** (`<x-mesin.stiker>`) tampil sama di halaman kelola, panel QR, pratinjau, dan kertas: logo, QR, kode, nama, lalu line dan gedung.

- Gambar QR dirender `qrcodejs` dari CDN; jika gagal dimuat, stiker menampilkan pesan.
- Daftar mesin membuka stiker lewat panel dengan tombol **Unduh** dan **Cetak stiker**.
- **Buat QR baru** memakai dialog konfirmasi merah karena stiker lama langsung tidak berlaku.
- Cetak: enam stiker per lembar A4. Cetak satu mesin langsung membuka dialog cetak, kecuali APP_URL hanya bisa dibuka dari komputer ini; peringatannya tampil merah.

**Scanner:**

- Halaman `/scan` memakai kamera belakang dengan satu tombol **Nyalakan/Matikan kamera**.
- Isian kode mesin selalu tersedia di bawah kamera.
- Kamera dan pesan galatnya (izin, HTTPS/localhost, kamera dipakai aplikasi lain) ada di `resources/js/pemindai.js`, dipakai bersama halaman Check In.

### 7.17 Dialog konfirmasi

Semua halaman di dalam aplikasi memakai `<dialog>` bergaya aplikasi (`confirmDialog` di `resources/js/laporan.js`), bukan `window.confirm()`. Isinya menyebut akibat tindakan, misalnya hapus chat menyebut bahwa hanya daftar sendiri yang berubah.

#### Konfirmasi dengan password

Tindakan berisiko meminta password di dialog yang sama, supaya komputer yang ditinggal dalam keadaan login tidak bisa disalahgunakan.

- **Yang dijaga:** tambah dan impor user (termasuk melengkapi baris), reset password, ganti role, nonaktifkan, dan arsipkan user, serta tambah role, hapus role, dan ubah izinnya. Pekerjaan harian tidak ditanya.
- **Isi:** ikon perisai lime, judul dan akibat tindakan, isian "Password Anda" dengan nama akun yang login, dan tombol dengan nama tindakannya. Isian form di belakangnya tidak hilang saat Batal.
- **Berlaku 15 menit** (`RequirePassword::BERLAKU`). Selama itu hanya muncul konfirmasi biasa.
- **Salah tiga kali** mengunci isian 60 detik dengan hitung mundur di tombol.
- Isian memakai `autocomplete="new-password"` supaya browser tidak mengisi password tersimpan.
- **Menambah tindakan baru:** pasang middleware `password.confirm` di rute, `<x-konfirmasi-sandi />` di halamannya, dan jenis formnya di `BERISIKO` (`resources/js/sandi.js`).

### 7.18 Halaman error

- **Kode:** 403, 404, 419, 429, 500, 503, ditambah `4xx` dan `5xx` untuk kode lainnya. Robot maskot 3D dengan ekspresi berbeda per kode, angka 3D, dan pemandangan pabrik.
- **Warna:** biru 404 dan 503, kuning 403, 419, dan 429, merah 500. Hijau saat hitung mundur 429 selesai.
- **Di dalam aplikasi** (sidebar dan header tetap ada): 403 dan 404 bagi user aktif yang sudah login. Selain itu berdiri sendiri lewat `layouts/error`.
- **Tanpa database dan tanpa build:** 419, 429, 500, 503, `4xx`, dan `5xx` tidak boleh menyentuh database atau Vite. CSS dan JS-nya ditanam langsung di halaman dari `resources/css/error.css` dan `resources/js/error.js`.
- **Pesan khusus** dari `abort(403, '...')` dan `abort(404, '...')` ditampilkan. Pesan teknis framework disembunyikan.
- **Coba lagi** setelah mengirim form kembali ke halaman formnya, tidak mengirim ulang isian.
- 429 menghitung mundur sesuai `Retry-After`; 503 mengecek ulang tiap 30 detik; 500 menampilkan waktu kejadian dalam WIB.
- **Animasi robot** hanya pada pembungkus `<div>`. `translate`, `rotate`, atau `scale` langsung pada `<svg>` dihitung CPU dan membuat HP berat.

---

### 7.19 Panel Tampilan

Tiap orang bisa mengatur tampilannya sendiri lewat tab di tepi kanan (desktop) atau Menu (HP). Pilihan disimpan di perangkat dengan kunci `laporin:*`, bukan di akun.

| Pilihan | Isi | Bawaan |
|---|---|---|
| Tema | Terang, Gelap, Ikuti perangkat | Terang |
| Ukuran teks | Normal, Besar, Terbesar | Normal |
| Latar halaman | Gradasi, Arsir, Polos | Gradasi |
| Animasi | Nyala, Kurangi | Nyala |
| Bahasa | Indonesia, English | Indonesia |
| Jam dunia | Satu kota di samping WIB | Tidak ada |

- **Mode gelap** dihitung saat build oleh `vite-gelap.js` dari warna mode terang, jadi tulis gaya seperti biasa. Bila hasilnya kurang pas, tambahkan pengecualian di `tampilan.css`. Saat dicetak, halaman selalu terang.
- **Bahasa Inggris** menerjemahkan teks di browser memakai `kamus-en.json`. Teks baru di aplikasi perlu ditambahkan ke kamus itu; `{}` mewakili angka atau nama. Beri `data-asli` pada elemen yang berisi ketikan pengguna. Excel, PDF, dan notifikasi di luar aplikasi tetap berbahasa Indonesia.
- Laporan dan shift selalu memakai WIB, apa pun jam dunia yang dipilih.

## 8. Motion dan Micro-interaction

### 8.1 Library

- **Halaman bergaya baru** memakai satu lapisan sendiri: `resources/css/gerak.css` dan `resources/js/gerak.js`, tanpa GSAP. Hanya `opacity`, `transform`, dan `clip-path` yang dianimasikan (kecuali tinggi `<details>`).
- **Kecepatan** diatur di satu tempat, `--k` di `gerak.css`. Nilainya 2 (makin besar makin lambat). `--kj` ikut dihitung dari `--k` dan melambat separuhnya untuk jeda, tombol, tab, dan pindah halaman.
- **GSAP 3.12.5** + **ScrollTrigger** dari CDN.
- **Lenis 1.1.20** untuk scroll halus, 1,15 detik. Di dalam aplikasi dibundel lewat npm dan dijalankan `gerak.js`; panel, dialog, dan kotak yang bergulir sendiri memakai scroll bawaan. Putaran `requestAnimationFrame`-nya hanya berjalan selama bergulir; jangan dibuat berjalan terus, karena setiap frame akan dihitung ulang walau halaman diam.
- GSAP dan Lenis dari CDN dimuat melalui `resources/views/partials/motion.blade.php` pada landing dan halaman bergaya lama.
- Landing page memakai partial yang sama dan menambahkan skrip scroll halus ke anchor.

- **Pegas** (`--pegas` di `gerak.css`): easing `linear()` yang lewat sedikit lalu kembali. Dipakai tombol saat dilepas, tab, popup di desktop, toast, dan tanda berhasil. Panel dari bawah di ponsel tetap memakai `--halus` supaya tepinya tidak terangkat.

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

- **Pindah halaman:** isi berganti halus dan tanda menu aktif bergeser (View Transitions). `@view-transition` ditulis langsung di `<head>` `layouts/app`, karena dari berkas CSS terbaca terlambat dan transisinya batal. Browser yang belum mendukung berpindah seperti biasa.
- **Kartu dan baris:** muncul bertahap saat dibuka dan saat digulir; batang terisi dari kiri dan angka kartu statistik bergulir per digit (`js/angka.js`). Selama bergulir hanya `transform` yang bergerak, lalu isinya kembali menjadi teks biasa. Isi disembunyikan sampai skrip siap, paling lama 1,5 detik.
- **Tab:** latar gelap bergeser ke tab yang dipilih. Teks tab aktif selalu putih dengan angka lime.
- **Daftar yang berkurang atau disaring:** item yang dibuang memudar (`pudar()`), sisanya bergeser ke tempat barunya (`geser()` di `gerak.js`), tidak melompat.
- **Daftar ke detail:** baris atau kartu ber-`data-href` yang ditekan membesar menjadi `.l-hero` di halaman detailnya. Satu halaman hanya boleh punya satu `.l-hero`; dua akan membatalkan transisinya.
- **Panel dan dialog:** masuk dan keluar halus; di ponsel panel naik dari bawah.
- **Pindah halaman dari menu:** posisi gulir sidebar dipertahankan; di ponsel menu bawah turun, dan tanda menu aktif di navbar hanya bergeser bila menu itu sedang tertutup.
- **Sidebar collapse:** transisi lebar 0,24 detik; ikon panah berputar 180°. Terbuka 60 ms setelah kursor mendekat, tertutup 160 ms setelah pergi.
- **Menu ponsel:** naik dari bawah 0,95 detik + backdrop; body `overflow: hidden`.
- **Kartu statistik:** hover naik 4 px, ikon membesar (`scale-110`), shadow naik.
- **Tombol:** hover translate/naik, ikon panah bergeser.
- **Jam realtime:** teks `tabular-nums`, selalu WIB.
- **Toast:** slide-in dari atas.
- **Landing:** float card 7–8 detik, blob parallax, grid mask.
- **Realtime stats:** belum aktif. `resources/js/app.js` memanggil `/dashboard/realtime`, tetapi route itu belum ada.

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
- Header ponsel menampilkan logo, jam, notifikasi, dan profil; judul berada di baris berikutnya.
- Di bawah 1024 px sidebar diganti navbar bawah dan menu yang naik dari bawah.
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
- Grafik memerlukan ringkasan teks alternatif bila data penting.

---

## 10. Bahasa dan Pola Konten

### 10.1 Gaya bahasa

- Bahasa Indonesia, sapaan “Anda”. Sebagian halaman yang belum didesain ulang masih memakai “kamu”.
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
- Halaman error memakai bahasa santai, menjelaskan sebabnya, dan selalu memberi satu langkah berikutnya.
- Lockout login menyebut waktu tunggu.
- Konfirmasi destruktif menjelaskan konsekuensi, bukan hanya “Yakin?”.

### 10.4 Ikon

- Kerangka dan dashboard memakai Phosphor: `<x-ph name="wrench" weight="regular|fill|duotone" />`. Regular untuk menu, fill untuk menu aktif, duotone untuk kartu. Ikon yang tersedia ada di `resources/icons/phosphor.php`.
- Halaman lain memakai ikon Lucide, dipilih berdasarkan makna:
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

### 11.2 Login (`/login`) dan lupa password (`/lupa-password`)

- Login: NIK (otomatis huruf besar), password dengan tombol mata dan tanda Caps Lock, **Ingat saya**, tautan “Lupa password?”, tombol Masuk, dan “Belum punya akun? Hubungi Data Entry.”
- Isian kosong diberi pesan di bawah isiannya. Jawaban server (password salah, akun nonaktif) tampil sebagai kartu merah di atas form.
- Terlalu banyak percobaan: kartu merah dengan bar yang menyusut, isian terkunci, dan hitung mundur di tombol. Form terbuka sendiri setelah waktunya habis.
- Lupa password: isi NIK, lalu tampil tiga langkah (temui Data Entry, terima password sementara, masuk dan buat password baru). Kalimatnya sama untuk semua NIK supaya akun terdaftar tidak bisa ditebak.

### 11.3 Dashboard dinamis

Susunan mengikuti permission. Header menampilkan “Halo, [nama depan]” dan cakupan data.

| Role | Kartu utama | Isi lain |
|---|---|---|
| Operator | Keadaan shift: sisa waktu, waktunya check out, belum check in, shift berikutnya, atau tanpa jadwal | Aksi cepat, laporan miliknya, proporsi laporan |
| Leader Area | Menunggu verifikasi Anda | Aktivitas verifikasi 7 hari, proporsi laporan, laporan terbaru, perlu segera diverifikasi, waktu verifikasi, aksi cepat |
| Teknisi | Siap Anda ambil | Laporan terbaru, proporsi laporan, antrean (line sendiri didahulukan), aksi cepat |
| Maintenance Support | Mesin perlu perhatian (rusak ringan dan berat) | Aksi cepat, daftar mesin, kondisi mesin |
| Data Entry | Total pengguna | Aksi cepat, user per role, status pengguna, user baru, kondisi mesin |
| CEO | Laporan aktif | Tren dengan filter tanggal, laporan per status, mesin dan line terbanyak, laporan terbaru |

- Kartu shift Operator menghitung mundur di browser. Dashboard hanya membaca data dan tidak menutup sesi.
- Baris laporan hanya menjadi tautan jika pengguna boleh membuka detailnya (policy `view`).
- Realtime: toast muncul saat laporan berubah. Angka kartu diperbarui ketika halaman dimuat ulang.

### 11.4 Buat/Edit Laporan

- Ponsel dan tablet: tiga langkah (mesin, kerusakan, foto dan kirim) dengan tombol tetap di bawah. Desktop: satu halaman dengan ringkasan di samping.
- Isian disimpan sebagai draf di perangkat (`localStorage`). Berkas tidak ikut tersimpan dan harus dipilih lagi.
- Saat koneksi putus, banner muncul dan pengiriman ditahan tanpa menghapus isian.
- Pratinjau foto memakai `data:` karena CSP tidak mengizinkan gambar `blob:`.
- Edit hanya untuk status `ditolak_leader`; catatan penolakan tampil di atas form.
- Mesin yang masih punya laporan aktif lain tidak bisa dipilih.

### 11.5 Riwayat Laporan

- Tab tahap, pencarian, filter gedung, line, status, urgensi, dan urutan sesuai role.
- Laporan yang ditolak punya tombol untuk memperbaiki dan mengirim ulang.
- Pagination.

### 11.6 Detail Laporan

- Hero gelap: judul kerusakan, tiket, urgensi, status, dan lima tahap laporan (`App\Support\TahapLaporan`).
- Informasi laporan, lampiran, hasil perbaikan, dan riwayat proses.
- Panel aksi sesuai hak akses dan status: ambil laporan dengan password, update perbaikan, verifikasi awal/akhir beserta urgensi, dan tautan alihkan teknisi.

### 11.7 Verifikasi Leader

- Tab tahap beserta jumlahnya; laporan yang menunggu keputusan punya tombol Verifikasi.
- Filter search, gedung, line, status, sort (prioritas/status/urgensi/terbaru).
- Tabel laporan line Leader.
- Detail dengan form setujui/tolak dan catatan.
- Verifikasi akhir dari status `menunggu_verifikasi_selesai`; form tampil hanya untuk Leader yang berhak (`LaporanKerusakan::bisaDiverifikasiAkhirOleh`).

### 11.8 Riwayat Verifikasi

- Hanya laporan yang pernah diverifikasi Leader login.
- Filter search, gedung, line, status, jenis verifikasi.
- Tabel dan detail.

### 11.9 Pengalihan Teknisi

- Daftar laporan yang memenuhi syarat handover.
- Pilih teknisi pengganti dan alasan.
- Konfirmasi dan notifikasi.

### 11.10 Antrean Teknisi

- Judul menyebut jumlah laporan siap diambil.
- Filter search, gedung, line, status, sort.
- Tiket prioritas line/gedung/shift.
- Tabel dengan badge urgensi/status.
- Detail dan form ambil/update.

### 11.11 Mesin

- Daftar: tab kondisi dengan jumlah (mengikuti pencarian dan gedung), pencarian, dan filter gedung. Kartu di bawah 1200 px.
- Kolom: mesin (nama dan kode), line dan gedung, kondisi, tanggal dipasang, tombol QR dan Riwayat.
- Kelola mesin: kartu gelap dengan stiker, form data, tiga kerusakan terakhir, ganti QR, dan arsip. Tombol arsip hanya jika punya `mesin.delete`.
- Tambah mesin: form dengan pratinjau stiker yang mengikuti isian. Line dikelompokkan per gedung.
- Arsip: daftar dengan tombol **Kembalikan**.
- Import (`<x-impor>`, sama dengan import user): pilih file atau tempel data dari Excel/Google Sheets, cocokkan kolom bila judulnya tidak dikenali, periksa, lalu simpan. Baris yang kurang diperbaiki di halaman itu juga; nilai salah yang sama di banyak baris cukup dipilih sekali. PDF ditolak karena susunan kolomnya tidak bisa dipercaya.
- Kode yang sudah terdaftar memperbarui mesinnya. Isian kosong tidak menghapus nilai lama, dan kondisi tidak berubah selama laporan kerusakannya masih berjalan.
- Setelah import, stiker QR mesin baru bisa langsung dicetak. Export mengikuti filter dan hasilnya bisa di-import lagi.
- Riwayat kerusakan: tiga kartu ringkasan, tab periode, dan batang pembanding jumlah kerusakan. Laporan yang ditolak Leader tidak dihitung.

### 11.12 Master Data

- **Users:** tab Semua, Aktif, Belum ditempatkan, dan Nonaktif dengan jumlahnya, pencarian, dan filter role. Line sekarang tampil di daftar; user aktif yang belum punya line ditandai. Export mengikuti filter yang sedang dipakai.
- **Tambah user:** NIK otomatis atau diisi sendiri. Password memakai bar syarat (`<x-user.sandi>`) dari merah ke hijau. Setelah disimpan, halaman user itu terbuka supaya bisa langsung ditempatkan.
- **Satu user:** data pribadi (hanya dibaca), penempatan dan riwayatnya, role dan masa kerja, reset password, arsip. Tempatkan dan Pindahkan line memakai panel yang menjelaskan akibatnya sebelum disimpan. Hapus penempatan hanya untuk salah input dan selalu bertanya dulu.
- **Import Excel:** cukup kolom Nama dan Role. Baris yang benar langsung masuk; baris yang kosong atau salah disimpan (terenkripsi) dan dilengkapi di halaman yang sama tanpa import ulang. Hanya pengimpornya yang bisa melihat baris itu.
- **Arsip User:** menu sendiri, dengan pencarian, filter role, dan tombol Kembalikan.
- **Pengaturan NIK:** awalan dan jumlah angka, dengan pratinjau tiga NIK berikutnya saat diketik.
- **Role & Hak Akses:** kartu per role berisi bagian yang bisa dibuka dan jumlah user. Formnya berisi profil siap pakai, izin per bagian, dan ringkasan "Role ini bisa membuka". Izin dari profil bergembok; menyalakan Tambah, Ubah, atau Hapus ikut menyalakan Lihat (`HakAkses::lengkapi`). Saat mengubah role, izin yang ditambah dan dicabut disebutkan beserta jumlah user yang terkena, dan mencabut izin meminta konfirmasi. Role tanpa izin Dashboard diberi peringatan. Role sendiri hanya bisa dilihat; role yang dipakai, termasuk oleh user di arsip, tidak bisa dihapus.
- **Gedung:** kartu per gedung berisi line dan jumlah mesinnya; tambah dan ubah lewat panel.
- **Line Produksi:** tabel (kartu di layar kecil) dengan filter gedung; panel ubah menampilkan jumlah mesin dan orang. Line yang masih punya mesin atau orang, atau sudah punya riwayat, tidak bisa dihapus.
- **Shift:** satu halaman; tambah dan ubah lewat panel. Tiap shift digambar sebagai pita 24 jam dengan garis jam sekarang; shift malam terbelah di pukul 00:00. Warnanya delapan pilihan atau bebas lewat **Pilih sendiri**. Shift yang dipakai grup aktif tidak bisa dinonaktifkan; yang dipakai grup mana pun atau sudah punya riwayat tidak bisa dihapus.
- **Rotasi Shift:** kartu per grup berisi shift hari ini, pergantian berikutnya, dan satu putaran penuh (`<x-jadwal.siklus>`). Operator yang belum punya jadwal disebut di atasnya karena tidak bisa check in.
- **Satu grup:** anggota, empat minggu ke depan, dan hapus grup. Anggota mengikuti giliran grup sejak tanggal mulai ikutnya. Satu orang hanya boleh ada di satu grup aktif.
- **Buat grup / Ubah jadwal:** urutan shift, pola kerja dan libur, dan hari pertama giliran, dengan pratinjau 28 hari. Bila giliran anggota hari ini ikut berubah, peringatan merah muncul dan simpan meminta konfirmasi.
- **Kalender Jadwal:** grup per tujuh hari, bisa digeser per minggu. Memilih hari menampilkan siapa yang masuk di tiap shift; mencari orang menampilkan jadwal orang itu.
- **Audit Log:** kalimat "siapa melakukan apa" yang dikelompokkan per hari, selalu terbaru dulu. Tab Semua, Berhasil, dan Gagal; filter waktu, bagian, aktivitas, role, dan orang. Detail memakai panel berisi nilai sebelum dan sesudah, perangkat, dan tombol ke aktivitas sebelum atau sesudahnya. Export CSV mengikuti filter.

### 11.13 Notifikasi

- Tab Semua, Belum dibaca, dan Sudah dibaca beserta jumlahnya; di ponsel pindah ke panel Filter. Pencarian nomor tiket atau isi kabar.
- Dikelompokkan per hari. Tiap baris: ikon berwarna, judul pendek, isi, status laporan, dan jam.
- Titik hijau berarti belum dibaca; saat didekati menjadi tombol tandai dibaca tanpa membuka laporan. Ada juga Tandai semua dibaca.
- 20 per halaman.

### 11.14 Profil

- Kartu gelap: foto atau inisial, nama, role, NIK, tanggal bergabung, dan jumlah line.
- **Data diri:** email, telepon, tanggal lahir, kota lahir. Simpan aktif hanya bila ada perubahan. Nama, NIK, role, dan penempatan diubah oleh Data Entry.
- **Kabar laporan:** di aplikasi (selalu aktif), Telegram, dan browser. Kanal yang belum dinyalakan admin diberi label "Belum tersedia".
- **Popup:** foto (pratinjau sebelum disimpan), ganti password, dan hubungkan Telegram. Galat dari server membuka lagi popup yang sama.
- Penempatan hanya menampilkan yang berlaku atau akan datang.

### 11.14.1 Pesan

- Desktop: daftar chat di kiri, percakapan di kanan. Ponsel (<768px): daftar dulu, lalu percakapan memenuhi layar tanpa header dan navbar; tombol kembali peramban kembali ke daftar.
- Keyboard ponsel: semua layout memakai `interactive-widget=resizes-content`, jadi browser mengecilkan halaman dan isian menempel di atas keyboard. Jangan dihapus: tanpa itu Chrome Android menyisakan ruang kosong. Navbar disembunyikan selama keyboard terbuka (kelas `papan-ketik`). Untuk Safari iPhone, tinggi percakapan diatur `initKeyboard` di `pesan.js`.
- Tab Semua, Belum dibaca, Grup. Pencarian nama langsung, pencarian isi pesan pada 2.000 pesan terbaru.
- Tekan lama, klik kanan, atau tombol titik tiga: sematkan chat (maksimal 5), bisukan chat, dan hapus chat. Hapus chat hanya mengosongkan daftar sendiri.
- Gelembung sendiri `slate-900`, orang lain putih. Satu centang terkirim, dua centang lime dibaca. Pesan baru dipisah garis lime.
- Lampiran: foto, kamera (perangkat sentuh), dokumen, dan nomor tiket laporan. Paling banyak 5 berkas, masing-masing 5 MB.
- Emoji: tombol di sebelah Kirim membuka pemilih berisi pencarian, kelompok, dan yang terakhir dipakai (`js/emoji.js`, dimuat saat dibuka, memakai emoji bawaan perangkat). Di desktop melayang di atas isian; di ponsel menempati tempat keyboard. Pesan berisi satu sampai tiga emoji saja tampil besar.
- Saat koneksi putus, pesan tetap tampil sebagai belum terkirim dengan pilihan kirim lagi atau hapus. Tulisan yang belum dikirim disimpan sebagai draf per chat selama halaman terbuka.
- Pesan masuk memunculkan toast di halaman lain dan notifikasi browser bagi yang menyalakan "Browser ini" di Profil. Notifikasi hanya menyebut pengirim atau nama grup dan jumlah pesan, tidak pernah isinya. Chat yang dibisukan (ikon lonceng dicoret) tidak memunculkan keduanya, tetapi angka belum dibaca tetap bertambah. Pesan tidak masuk ke lonceng.
- Waktu selalu WIB.

### 11.15 Jadwal Saya

- Kartu gelap shift hari ini beserta pergantian atau libur berikutnya, dan kartu grup rotasi (interval, tanggal mulai, hari libur, status).
- Tujuh hari ke depan sebagai tujuh kotak; di ponsel menjadi daftar. Hari ini berlatar gelap.
- Bila pengguna berada di beberapa grup, susunan ini diulang per grup.
- Keadaan khusus: belum punya jadwal, jadwal nonaktif, akun nonaktif.
- Warna shift mengikuti kolom `warna` shift.

### 11.15.1 Operator — Check In & Data Mesin

- **Check In** menampilkan satu keadaan: siap check in, sesi berjalan, shift sudah ditutup, batas check in terlewat, atau belum ada shift. Di sampingnya selalu ada shift berikutnya, di bawahnya riwayat sesi.
- Mesin dipilih lewat panel daftar mesin di line penempatan atau dengan memindai QR. Token QR hanya berlaku untuk mesin yang dipindai dan dikosongkan bila mesin diganti manual.
- Shift tidak dapat dipilih karena diambil dari rotasi. Mesin terkunci pada sesi setelah check in.
- **Data Mesin** membuka jam paling awal yang masih kosong. Mengisi dan mengubah data memakai formulir yang sama; rute edit membuka halaman ini dengan jam terkait terpilih.
- Angka produksi dan reject memakai isian besar dengan tombol kurang dan tambah (`.k-num`). Hasil baik dan reject rate dihitung langsung.
- Kondisi rusak ringan atau rusak berat memunculkan tautan ke Buat Laporan dengan mesin yang sudah terpilih.
- **Penggunaan Mesin** memakai tab Sesi ini dan Sesi sebelumnya; detail sesi memuat ringkasan, hasil per jam, dan perubahan data.

### 11.15.2 Leader — Hasil Produksi

- Pintasan periode (Hari ini, Kemarin, 7 hari, 30 hari), rentang tanggal, dan line.
- Export ke Excel: semua data, atau hanya per hari/jam, per mesin, atau mesin dan operator. Mengikuti periode dan line yang dipilih.
- Empat kartu angka, grafik produksi, garis reject rate, kartu per mesin, lalu rincian mesin dan operator.
- Kartu per mesin diwarnai menurut reject rate: Aman di bawah 2%, Perlu dipantau 2 sampai 5%, Tinggi di atas 5%. Tingkatnya selalu ditulis, tidak hanya warna.
- Warna grafik: hasil baik `#3b82f6`, reject `#ef4444`.
- **Import data** (tombol di kartu filter): hasil produksi harian yang sudah dimiliki perusahaan, dari file atau tempelan, hanya untuk mesin di line Leader. Kolomnya mesin, tanggal, jumlah produksi, jumlah reject, dan shift (boleh kosong).
- Data import selalu bertanda "Data import" (`#e0e7ff`/`#3730a3`, ikon `upload-simple`). Mesin dan tanggal yang sudah diisi operator memakai data operator, jadi tidak dihitung dua kali.
- Data import tidak punya jam: pada periode satu hari ia masuk ke total dan kartu mesin, tetapi tidak ke grafik per jam.
- Data yang sudah di-import tidak ditimpa. Riwayat import di halaman yang sama bisa membatalkan satu kali import sekaligus; hanya Leader yang memegang semua line di import itu yang melihatnya.
- Di bawah 1200px tabel mesin dan operator menjadi kartu, dua kolom bila cukup lebar.

### 11.16 CEO — Laporan & Analitik

- Filter periode, gedung, line, status, urgensi, search.
- Kartu statistik total/proses/selesai/ditolak.
- Tabel laporan dengan pagination.
- Detail laporan lengkap.
- Tombol export PDF (A4 landscape) dan Excel.

### 11.17 CEO — Riwayat Laporan

- Hanya status `selesai` dan `ditolak_leader`.
- Filter tahun (termasuk semua tahun), bulan, gedung, line, search.
- Statistik mengikuti filter yang dipilih.
- Tabel dan detail.

### 11.18 QR publik dan scanner

- Kartu gelap: kode mesin, nama, line, gedung, dan kondisi.
- Operator di line sendiri: **Check in di mesin ini** (utama, saat check in terbuka) dan **Laporkan kerusakan**. Pemegang mesin mendapat **Isi data mesin**.
- Mesin yang sudah dilaporkan menampilkan kotak kuning berisi waktu dan status; tautan laporan hanya untuk yang berhak.
- Operator dari line lain mendapat penjelasan, bukan tombol.
- **Kelola mesin** jika punya `mesin.update`, **Riwayat kerusakan** jika punya `mesin.read`.
- Tamu melihat **Masuk ke LaporIN** dan kembali ke mesin yang sama setelah login. Isi laporan tidak ditampilkan.
- QR tidak dikenal: penjelasan, **Scan ulang**, dan **Ke Dashboard**.
- Semua scan dan lookup dicatat.

### 11.19 Error

- Lihat 7.18. Alamat yang tidak dikenal ditangkap `Route::fallback` di `routes/web.php`, supaya 404 tampil di dalam aplikasi.
- Kode lain memakai `errors/4xx.blade.php` (kalimat khusus untuk 405, 409, 413, dan 422) dan `errors/5xx.blade.php`.

---

## 12. Pemetaan Desain ke Kode

| Kebutuhan | Lokasi |
|---|---|
| Token warna, font, komponen legacy | `resources/css/app.css` |
| Entry point Vite | `resources/css/app.css`, `resources/js/app.js` |
| App shell, sidebar, header, navbar bawah, notifikasi, jam | `resources/views/layouts/app.blade.php`, `resources/css/shell.css`, `resources/js/shell.js` |
| Isi menu dan navbar bawah | `app/Support/Navigation.php` |
| Ikon Phosphor | `resources/icons/phosphor.php`, `app/Support/Phosphor.php`, `resources/views/components/ph.blade.php` |
| Layout login | `resources/views/layouts/guest.blade.php` |
| Layout QR | `resources/views/layouts/qr.blade.php` |
| Gaya kaca | `resources/css/kaca.css` |
| Import (mesin, user, dan hasil produksi) | `resources/views/components/impor.blade.php`, `resources/js/impor.js`, `resources/css/impor.css`, `app/Support/{ImporMesin,ImporUser,ImporRekapProduksi,BacaTabel,TanggalImpor,BukuExcel}.php` |
| Animasi dan scroll halus | `resources/css/gerak.css`, `resources/js/gerak.js`, `resources/js/angka.js`; landing dan halaman lama: `resources/views/partials/motion.blade.php` |
| Toast realtime dan refresh statistik | `resources/js/app.js` |
| Komponen avatar | `resources/views/components/avatar.blade.php` |
| Nomor halaman | `resources/views/components/laporan/halaman.blade.php`, `resources/css/bentuk.css` |
| Grafik | `resources/js/grafik.js`, `resources/css/grafik.css` |
| Kalender, pemilih jam, dan jam dunia | `resources/js/pemilih.js`, `resources/js/jam-dunia.js`, `resources/css/pemilih.css` |
| Panel Tampilan | `resources/js/tampilan.js`, `resources/css/tampilan.css`, `resources/views/partials/tampilan.blade.php` |
| Mode gelap | `vite-gelap.js`; pengecualian di `resources/css/tampilan.css`; halaman error di `resources/css/error.css` |
| Bahasa Inggris | `resources/js/bahasa.js`, `resources/js/kamus-en.json`; halaman error di `resources/js/error.js` |
| Komponen kartu dan label dashboard | `resources/views/components/{hot-card,stat-card,status-tag}.blade.php` |
| Warna status/kondisi/urgensi/role | `app/Support/Formatter.php` |
| Dashboard | `resources/views/dashboard/dynamic.blade.php`, `resources/views/dashboard/partials/*`, `resources/css/dashboard.css`, `resources/js/dashboard.js` |
| Data kartu dashboard | `app/Http/Controllers/DashboardController.php`, `app/Services/DashboardInsightService.php` |
| Landing | `resources/views/landing.blade.php` |
| Login, lupa password, dan password sementara | `resources/views/auth/{login,forgot-password}.blade.php`, `resources/views/profile/password.blade.php`, `resources/views/components/masuk.blade.php`, `resources/views/components/masuk/*`, `resources/css/masuk.css`, `resources/js/masuk.js` |
| Halaman laporan | `resources/views/laporan/*`, `resources/views/components/laporan/*`, `resources/css/laporan.css`, `resources/js/laporan.js` |
| Halaman kerja Operator, jadwal, dan hasil produksi | `resources/views/operator/*`, `resources/views/master/shift-rotation/jadwal-saya.blade.php`, `resources/views/leader/produksi/*`, `resources/views/components/kerja/*`, `resources/css/kerja.css`, `resources/js/kerja.js` |
| Tab, filter, dan tahap laporan | `app/Support/DaftarLaporan.php`, `app/Support/TahapLaporan.php` |
| Halaman leader | `resources/views/leader/*` |
| Halaman teknisi | `resources/views/teknisi/*` |
| Halaman mesin dan QR | `resources/views/mesin/*`, `resources/views/qr/*`, `resources/views/components/mesin/*`, `resources/css/mesin.css`, `resources/js/mesin.js`, `resources/js/pemindai.js` |
| Halaman user dan Pengaturan NIK | `resources/views/master/users/*`, `resources/views/master/pengaturan-nik/*`, `resources/views/components/user/*`, `resources/css/users.css`, `resources/js/users.js` |
| Shift, rotasi, dan kalender jadwal | `resources/views/master/{shifts,shift-rotation,kalender-jadwal}/*`, `resources/views/components/jadwal/*`, `resources/css/jadwal.css`, `resources/js/jadwal.js`, `app/Support/GiliranGrup.php`, `app/Services/ShiftRotationService.php` |
| Tab, pencarian, dan filter daftar | `resources/views/components/laporan/saringan.blade.php` |
| Gedung, line, dan role | `resources/views/master/{gedung,line,roles}/*`, `resources/views/components/master/*`, `resources/css/master.css`, `resources/js/master.js`, `app/Support/HakAkses.php` |
| Profil, password, notifikasi, dan pesan | `resources/views/{profile,notifications,chat}/*`, `resources/views/components/akun/*`, `resources/css/akun.css`, `resources/js/akun.js`, `resources/js/pesan.js`, `app/Support/KabarNotifikasi.php`, `app/Support/Perangkat.php` |
| CEO | `resources/views/ceo/*` |
| Audit log | `resources/views/system/audit-log/*`, `app/Support/AuditLogPresenter.php`, `resources/css/master.css`, `resources/js/master.js` |
| Halaman error | `resources/views/errors/*`, `resources/views/layouts/error.blade.php`, `resources/views/components/error/*`, `resources/icons/robot.php`, `resources/css/error.css`, `resources/js/error.js`, `app/Support/HalamanError.php` |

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
2. **Warna status harus dari `Formatter`.** Dashboard dan halaman laporan sudah memakainya; jangan menulis warna status langsung di view.
3. **Warna kondisi mesin** diambil dari `Formatter::kondisiMesinBadge()`, termasuk indigo untuk `maintenance` di halaman QR.
4. **Dashboard memakai satu view dinamis.** `DashboardController` selalu mengembalikan `dashboard.dynamic`; tidak ada view dashboard terpisah per role. Variasi tampilan ditangani oleh kondisi permission dan flag `isLeader` di dalam view tersebut. View dashboard lama sudah dihapus saat perapian.
5. **Landing masih memakai GSAP.** ScrollTrigger tetap berputar walau halaman diam, jadi landing lebih berat daripada halaman aplikasi. Kandidat untuk dilepas saat landing didesain ulang.
6. **Pagination belum konsisten.** Daftar laporan dan notifikasi sudah menampilkan navigasi halaman; periksa halaman daftar lain yang memakai `paginate()`.
7. **Konfirmasi** di dalam aplikasi memakai `<dialog>`; jangan menambah `window.confirm()` baru.
8. **Judul halaman memakai dua pola.** Sebagian halaman memakai header (`@yield('heading')`), sebagian menyembunyikan header dan memakai hero sendiri (`hide_header`). Pastikan halaman baru memilih salah satu dengan sadar.
9. **`data-split` menyembunyikan judul sebelum GSAP siap.** Jika GSAP gagal dimuat (CDN diblokir), judul bisa tetap tersembunyi. Perlu fallback `visibility` berbasis `no-js` atau timeout.
10. **Ketergantungan CDN.** Alpine, Lucide, GSAP, font Inter, dan library QR/scanner dimuat dari CDN. Ikon Phosphor dan Lenis untuk halaman aplikasi sudah tersimpan di proyek; landing masih memuat Lenis dari CDN. Untuk lingkungan pabrik dengan internet terbatas, pertimbangkan bundling lokal.
11. **Aksesibilitas grafik.** Donat dashboard sudah disertai legenda angka, tetapi grafik lain belum memiliki deskripsi tekstual alternatif; tambahkan ringkasan atau tabel data jika grafik menjadi sumber informasi utama.
12. **Dua gaya dan dua set ikon.** Kerangka, dashboard, halaman laporan, halaman kerja Operator (termasuk Jadwal Saya dan Hasil Produksi), halaman mesin dan QR, halaman user dan Pengaturan NIK, halaman shift dan jadwal, gedung, line, role, audit log, Profil, Notifikasi, Pesan, login, dan lupa password memakai gaya baru dengan Phosphor; halaman error juga bergaya baru; hanya landing yang masih bergaya lama.
13. **Kontras teks sekunder.** `slate-400` pada latar putih sebaiknya dibatasi untuk metadata, bukan paragraf penting.

---

## Penutup

Design system LaporIN sudah cukup konsisten untuk skala aplikasi operasional: satu shell, satu pola halaman daftar/detail, satu bahasa status, dan satu set komponen dasar. Prioritas perbaikan berikutnya bukan menambah variasi visual, melainkan **menyatukan sumber warna status, merapikan halaman legacy, dan mengurangi ketergantungan pada CDN** agar tampilan tetap dapat diandalkan di lingkungan pabrik.
