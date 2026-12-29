# LaporIN

**Sistem Pelaporan & Monitoring Kerusakan Mesin**

LaporIN adalah aplikasi web berbasis Laravel untuk mencatat kerusakan mesin, memverifikasi laporan secara berjenjang, mengelola antrean perbaikan teknisi, serta memantau performa perbaikan melalui dashboard dan analitik.

Dokumen ini menjelaskan **seluruh alur dan skenario per role** yang saat ini tersedia di aplikasi, termasuk aturan status, batasan akses, notifikasi, dan route utama.

Dokumen pendukung:

- [`docs/design.md`](docs/design.md) — design system, komponen UI, motion, dan pola visual yang dipakai.
- [`docs/prd.md`](docs/prd.md) — kebutuhan produk *as-built*, aturan bisnis, hak akses, dan kriteria penerimaan.
- [`docs/agile-scrum.md`](docs/agile-scrum.md) — product backlog, sprint backlog, acceptance criteria, dan definition of done.

---

## Daftar Isi

- [Ringkasan Fitur](#ringkasan-fitur)
- [Teknologi](#teknologi)
- [Menjalankan Aplikasi](#menjalankan-aplikasi)
- [Akun Demo](#akun-demo)
- [Role dan Hak Akses](#role-dan-hak-akses)
- [Siklus Status Laporan](#siklus-status-laporan)
- [Aturan Bisnis Penting](#aturan-bisnis-penting)
- [Alur Umum Semua Role](#alur-umum-semua-role)
- [Skenario per Role](#skenario-per-role)
  - [Operator](#1-operator)
  - [Leader Area](#2-leader-area)
  - [Teknisi](#3-teknisi)
  - [Maintenance Support](#4-maintenance-support)
  - [Data Entry](#5-data-entry)
  - [CEO / Supervisor](#6-ceo--supervisor)
- [Alur QR Code](#alur-qr-code)
- [Notifikasi dan Realtime](#notifikasi-dan-realtime)
- [Audit Log](#audit-log)
- [Peta Route Penting](#peta-route-penting)
- [Catatan Implementasi](#catatan-implementasi)
- [Struktur Proyek Singkat](#struktur-proyek-singkat)

---

## Ringkasan Fitur

- Login menggunakan **NIK** dan password.
- Enam role bawaan: Operator, Leader Area, Teknisi, Maintenance Support, Data Entry, dan CEO/Supervisor.
- Pelaporan kerusakan mesin dengan lampiran foto/PDF.
- Verifikasi awal dan verifikasi akhir oleh Leader Area.
- Antrean teknisi, pengambilan tiket dengan konfirmasi password, dan riwayat perbaikan.
- Pengalihan teknisi oleh Leader Area.
- QR Code per mesin untuk membuka informasi mesin dan membuat laporan.
- Manajemen user, role, gedung, line produksi, shift, dan rotasi shift.
- Manajemen mesin, QR Code, dan arsip mesin.
- Dashboard dan analitik dengan filter, export PDF/Excel.
- Check In / Check Out shift operator berbasis rotasi, dengan pemilihan mesin saat check in, toleransi 30 menit, dan check out otomatis.
- Input data mesin per jam (produksi, reject, kondisi, catatan) untuk mesin yang dipilih saat check in selama sesi shift aktif.
- Pencarian langsung (live search) pada tabel: hasil muncul saat mengetik tanpa menekan tombol Cari.
- Tampilan tabel data diseragamkan mengikuti pola Master Users.
- Notifikasi in-app dan event realtime melalui Laravel Reverb.
- Audit log untuk aktivitas penting.

---

## Teknologi

| Komponen | Keterangan |
|---|---|
| Framework | Laravel 12 |
| Bahasa | PHP 8.2+ |
| Database | MySQL / MariaDB (beberapa query memakai fungsi khas MySQL) |
| Frontend | Blade, Tailwind CSS 4, Vite, Alpine.js |
| Grafik | HTML dan SVG sendiri, tanpa pustaka |
| PDF | barryvdh/laravel-dompdf |
| Excel | maatwebsite/excel |
| Realtime | Laravel Reverb + Laravel Echo |

---

## Menjalankan Aplikasi

### Prasyarat

- PHP 8.2 atau lebih baru
- Composer
- Node.js dan npm
- MySQL atau MariaDB

### Instalasi

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Sesuaikan koneksi database di `.env`. Contoh:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laporin
DB_USERNAME=root
DB_PASSWORD=
```

> **Catatan:** walaupun `.env.example` memakai SQLite, beberapa halaman memakai query khas MySQL (`FIELD()`, `TIMESTAMPDIFF()`, `TIME()`, `YEAR()`). Gunakan MySQL/MariaDB agar seluruh fitur berjalan tanpa error.

```bash
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Untuk pengembangan frontend:

```bash
npm run dev
```

Untuk menjalankan queue (notifikasi/pekerjaan latar):

```bash
php artisan queue:work
```

Jika `QUEUE_CONNECTION=database`, worker di atas harus berjalan. Tanpa worker, notifikasi hanya menumpuk di tabel `jobs` dan tidak terkirim. Jika `QUEUE_CONNECTION=sync`, notifikasi diproses langsung tanpa worker.

Untuk menautkan akun Telegram tanpa alamat publik, jalankan:

```bash
php artisan telegram:poll
```

Perintah ini mengambil pesan **Start** dari Telegram dan cukup berjalan saat ada pengguna yang menautkan akun dari halaman Profil. Jalankan satu proses saja. Pengiriman notifikasi tidak bergantung pada perintah ini, tetapi pada queue worker.

- `--once`: proses pesan yang sudah menunggu, lalu berhenti.
- `--delete-webhook`: hapus webhook yang masih terpasang di bot. Polling tidak bisa berjalan selama webhook aktif.

Jika aplikasi sudah memakai domain HTTPS, webhook `POST /telegram/webhook` dapat dipakai sebagai gantinya dengan mengisi `TELEGRAM_WEBHOOK_SECRET`.

Untuk check out otomatis operator, jalankan scheduler Laravel setiap menit:

```bash
php artisan schedule:work
```

Pada server produksi, gunakan cron:

```cron
* * * * * cd /path/to/laporin && php artisan schedule:run >> /dev/null 2>&1
```

Tiap jam scheduler juga menjalankan `php artisan user:nonaktifkan-keluar`, yang menonaktifkan user yang tanggal keluarnya sudah tiba. Tanpa scheduler, hal yang sama terjadi saat daftar Users atau dashboard Data Entry dibuka.

Check out otomatis dijalankan oleh `php artisan operator:auto-checkout` (tersedia juga opsi `--dry-run`). Aplikasi tetap menutup sesi yang melewati toleransi secara *lazy* saat halaman operator diakses, sehingga akses data mesin tidak bergantung sepenuhnya pada scheduler.

Untuk realtime dengan Reverb:

```bash
php artisan reverb:start
```

Aktifkan konfigurasi broadcasting Reverb di `.env` (`BROADCAST_CONNECTION=reverb`) dan jalankan `npm run dev` atau `npm run build`.

### Mencoba kamera dari HP

Browser hanya memberi izin kamera lewat HTTPS. Dengan `php artisan serve --host=0.0.0.0` dan `php artisan reverb:start` tetap berjalan, buka satu terminal lagi:

```bash
php artisan https:lokal
```

Buka alamat yang ditampilkannya di HP yang memakai jaringan yang sama. Browser memperingatkan sertifikatnya karena dibuat sendiri; pilih Lanjutan, lalu lanjutkan. Perintah ini hanya untuk Windows dengan Laragon dan `APP_ENV=local`. Notifikasi browser tetap butuh sertifikat sungguhan.

### Halaman depan dan demo

| Isi `.env` | Kegunaan |
|---|---|
| `SITUS_DEMO` | Kosong: demo hanya menyala saat `APP_ENV=local`. Isi `true` untuk menyalakannya di hosting publik, `false` untuk mematikannya |
| `SITUS_SANDI` | Password halaman `/tim`. Selama kosong, halaman itu tidak bisa dibuka |
| `SITUS_MAKS_RUANG` | Batas ruang demo yang terbuka bersamaan (bawaan 200) |
| `APP_URL` | Dipakai alamat di `/sitemap.xml` dan pratinjau tautan, jadi isi dengan domain asli |

Setiap pengunjung demo bekerja di database SQLite sendiri (`storage/app/demo`), terpisah dari database perusahaan, dan dihapus setelah dua jam tidak dipakai. Perintah `situs:bersihkan` dijalankan scheduler tiap jam untuk menyiapkan data demo, menghapus ruang lama, dan menghapus permintaan demo serta masukan yang lebih dari 12 bulan.

### Di server yang dipakai banyak orang

```bash
php artisan migrate --force
npm run build
php artisan optimize
```

- Ulangi `php artisan optimize` setiap kali kode atau `.env` berubah. Selama mengembangkan di komputer sendiri, hapus dengan `php artisan optimize:clear`.
- Di Windows dengan Apache (Laragon), langkah ini wajib. Tanpa cache konfigurasi, permintaan yang datang bersamaan bisa saling mengosongkan isi `.env` dan sesekali gagal dengan "No application encryption key has been specified".
- Aktifkan OPcache di `php.ini` (`zend_extension=opcache`), dan pakai `memory_limit` minimal 256M karena ekspor Excel ribuan laporan memerlukannya.
- Isi `APP_ENV=production` dan `APP_DEBUG=false`.

---

## Akun Demo

Seeder membuat akun berikut dengan password yang sama: **`password`**.

| Role | NIK | Email | Nama |
|---|---|---|---|
| Data Entry | `DE00001` | `dataentry@laporin.local` | Data Entry Demo |
| Operator | `OP00001` | `operator@laporin.local` | Operator Produksi |
| Leader Area | `LE00001` | `leader@laporin.local` | Leader Area |
| Teknisi | `TK00001` | `teknisi@laporin.local` | Teknisi Utama |
| Maintenance Support | `MS00001` | `maintenance@laporin.local` | Maintenance Support |
| CEO | `CE00001` | `supervisor@laporin.local` | CEO Supervisor |

> **Penting:** seeder belum membuat penempatan line untuk akun demo. Setelah login sebagai Data Entry, tetapkan penempatan line untuk Operator, Leader Area, dan Teknisi terlebih dahulu. Tanpa penempatan aktif:
> - Operator tidak dapat melihat/memilih mesin untuk dilaporkan.
> - Leader Area tetap dapat melakukan verifikasi awal, tetapi mendapat `403` saat mengalihkan teknisi atau mengubah urgensi.
> - Teknisi tetap dapat melihat antrean, tetapi tidak mendapat prioritas line dan tidak dapat menjadi target pengalihan teknisi.

Seeder juga membuat data awal:

- Gedung: `GDG-A` — Gedung A
- Line: `LN-AUT` — Line Automotive Sensor
- Mesin: `CNC-01` — Mesin CNC 01
- Shift: Pagi (06:00–14:00), Siang (14:00–22:00), Malam (22:00–06:00)

---

## Role dan Hak Akses

Role disimpan di tabel `roles`. Kolom `hak_akses` berisi **token** yang dapat berupa:

1. **Nama profile** (contoh: `operator`, `leader_area`, `teknisi`), yang otomatis diperluas menjadi sekumpulan permission dari `config/laporin.php`.
2. **Permission langsung** (contoh: `laporan.create`, `mesin.read`).
3. Kombinasi keduanya, dipisahkan tanda `|`.

Contoh:

```text
operator|laporan.history
```

### Ringkasan hak akses bawaan

| Kemampuan | Data Entry | Operator | Leader Area | Teknisi | Maintenance Support | CEO |
|---|:---:|:---:|:---:|:---:|:---:|:---:|
| Dashboard | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| Dashboard analitik global | — | — | — | — | — | ✅ |
| Statistik user/role/gedung/line/shift | ✅ | — | — | — | — | — |
| Statistik mesin | ✅ | — | — | — | ✅ | — |
| Daftar mesin perlu perhatian | — | — | — | — | ✅ | — |
| Statistik laporan | — | ✅ | ✅ | ✅ | — | ✅ |
| Tren/status/top mesin/top line | — | — | — | — | — | ✅ |
| Buat laporan | — | ✅ | — | — | — | — |
| Check in / check out shift | — | ✅ | — | — | — | — |
| Input data mesin per jam | — | ✅ | — | — | — | — |
| Riwayat laporan | — | ✅ | ✅ | ✅ | — | ✅* |
| Verifikasi awal | — | — | ✅ | — | — | — |
| Verifikasi akhir | — | — | ✅ | — | — | — |
| Antrean teknisi | — | — | — | ✅ | — | — |
| Proses perbaikan | — | — | — | ✅ | — | — |
| Lihat/tambah/ubah mesin | — | — | — | — | ✅ | — |
| Arsipkan mesin | — | — | — | — | —** | — |
| Preventive maintenance | — | — | — | — | ✅*** | — |
| User & role | ✅ | — | — | — | — | — |
| Gedung, line, shift, rotasi shift | ✅ | — | — | — | — | — |
| Audit log | ✅ | — | — | — | — | ✅ |

\* CEO memakai halaman **Riwayat Laporan** khusus di `/ceo/laporan/riwayat`.  
\** Profile `maintenance_support` memiliki `mesin.read`, `mesin.create`, dan `mesin.update`, tetapi **tidak** memiliki `mesin.delete`. Tombol **Arsipkan** tidak tampil dan route `mesin.destroy` menolak `403` kecuali role diberi permission `mesin.delete`. Memulihkan mesin dari arsip tetap bisa karena route `mesin.restore` memakai `mesin.update`.  
\*** Permission `maintenance.*` sudah tersedia di konfigurasi, tetapi saat ini belum ada menu/route preventive maintenance yang diekspos.

### Permission yang tersedia

<details>
<summary>Lihat daftar permission lengkap</summary>

| Grup | Permission |
|---|---|
| Dashboard | `dashboard.view`, `dashboard.analytics`, `dashboard.user_stats`, `dashboard.role_stats`, `dashboard.gedung_stats`, `dashboard.line_stats`, `dashboard.machine_stats`, `dashboard.shift_stats`, `dashboard.users_per_role`, `dashboard.recent_users`, `dashboard.report_stats`, `dashboard.recent_reports`, `dashboard.report_trend`, `dashboard.report_status`, `dashboard.top_machines`, `dashboard.top_lines`, `dashboard.machines_attention` |
| User | `user.read`, `user.create`, `user.update`, `user.delete` |
| Role | `role.read`, `role.create`, `role.update`, `role.delete` |
| Gedung | `gedung.read`, `gedung.create`, `gedung.update`, `gedung.delete` |
| Line Produksi | `line.read`, `line.create`, `line.update`, `line.delete` |
| Shift | `shift.read`, `shift.create`, `shift.update`, `shift.delete` |
| Rotasi Shift | `shift_rotation.read`, `shift_rotation.create`, `shift_rotation.update`, `shift_rotation.assign` |
| Mesin | `mesin.read`, `mesin.create`, `mesin.update`, `mesin.delete` |
| Preventive Maintenance | `maintenance.read`, `maintenance.create`, `maintenance.complete` |
| Laporan | `laporan.create`, `laporan.history`, `laporan.verify`, `laporan.final_verify`, `laporan.queue`, `laporan.repair` |
| Operator Shift | `operator.checkin`, `operator.machine_data` |
| Audit | `audit.read` |

</details>

### Role kustom

Melalui menu **Role & Hak Akses**, Data Entry dapat:

- Membuat role baru.
- Memilih profile siap pakai dan/atau permission granular.
- Mengubah nama, deskripsi, dan hak akses role.
- Menghapus role yang belum digunakan user.

Aturan:

- Role yang sedang digunakan akun sendiri **tidak dapat diubah atau dihapus**.
- Role yang masih memiliki user **tidak dapat dihapus**.
- Role kustom dapat menghasilkan kombinasi menu dan akses yang berbeda dari tabel di atas.

---

## Siklus Status Laporan

Status laporan didefinisikan di `config/laporin.php` pada `report_statuses`.

| Status | Arti | Aktor berikutnya |
|---|---|---|
| `menunggu_verifikasi_leader` | Laporan baru/revisi menunggu verifikasi awal | Leader Area |
| `disetujui_leader` | Laporan disetujui dan masuk antrean teknisi | Teknisi |
| `ditolak_leader` | Laporan ditolak; pelapor harus merevisi | Operator |
| `diambil_teknisi` | Tiket sudah diambil teknisi | Teknisi |
| `dalam_pengecekan` | Teknisi sedang mengecek | Teknisi |
| `menunggu_sparepart` | Perbaikan menunggu sparepart | Teknisi |
| `sedang_diperbaiki` | Perbaikan sedang berjalan | Teknisi |
| `menunggu_verifikasi_selesai` | Teknisi menandai selesai; menunggu verifikasi akhir | Leader Area |
| `perbaikan_ulang` | Verifikasi akhir ditolak; harus diperbaiki lagi | Teknisi |
| `selesai` | Laporan selesai dan ditutup | — |

```mermaid
flowchart TD
    A["Operator membuat laporan"] --> B["menunggu_verifikasi_leader"]
    B -->|"Leader setujui"| C["disetujui_leader"]
    B -->|"Leader tolak"| D["ditolak_leader"]
    D -->|"Operator revisi & kirim ulang"| B
    C -->|"Teknisi ambil tiket + password"| E["diambil_teknisi"]
    E --> F["dalam_pengecekan"]
    F --> G["menunggu_sparepart"]
    G --> H["sedang_diperbaiki"]
    E -->|"Update: Selesai"| I["menunggu_verifikasi_selesai"]
    F -->|"Update: Selesai"| I
    H -->|"Update: Selesai"| I
    I -->|"Leader setujui"| J["selesai"]
    I -->|"Leader tolak"| K["perbaikan_ulang"]
    K -->|"Teknisi update lagi"| I
```

Catatan:

- **Pengalihan teknisi tidak mengubah status laporan**, sehingga tidak digambarkan sebagai transisi. Hanya `id_teknisi_aktif` yang diganti.
- `selesai_perbaikan` tersedia di konfigurasi, tetapi alur service saat ini langsung memakai `menunggu_verifikasi_selesai` ketika teknisi memilih status **Selesai**.
- Status `ditolak_leader` tetap dihitung sebagai laporan aktif. Mesin yang memiliki laporan berstatus ini belum bisa dibuatkan laporan baru sampai laporan tersebut direvisi atau ditutup.
- Pengalihan teknisi tidak mengubah status laporan; hanya mengganti `id_teknisi_aktif`.

### Tingkat urgensi

| Nilai | Label |
|---|---|
| `rendah` | Rendah |
| `sedang` | Sedang |
| `tinggi` | Tinggi |
| `kritis` | Kritis |

Operator memilih urgensi saat membuat laporan. Leader Area dapat mengubahnya saat menyetujui verifikasi awal atau melalui aksi **Ubah Urgensi**. Jika laporan ditolak, urgensi tidak berubah.

### Kondisi mesin

| Nilai | Label |
|---|---|
| `baik` | Baik |
| `rusak_ringan` | Rusak Ringan |
| `rusak_berat` | Rusak Berat |
| `maintenance` | Maintenance |

Kondisi mesin mengikuti laporan kerusakan: saat Leader menyetujui laporan menjadi `rusak_berat` (urgensi tinggi/kritis) atau `rusak_ringan` (rendah/sedang), dan kembali `baik` saat laporan selesai. Maintenance Support tetap bisa mengubahnya manual.

---

## Aturan Bisnis Penting

1. **Login memakai NIK**, bukan email. NIK tidak peka huruf besar/kecil.
2. **Batas percobaan login:** 5 kali gagal untuk kombinasi NIK + IP dalam 60 detik akan memicu lockout sementara.
3. **Akun nonaktif** tidak dapat login. Akun dengan `tanggal_berakhir_join` yang sudah tiba otomatis dinonaktifkan.
4. **Satu mesin hanya boleh memiliki satu laporan aktif** (semua status selain `selesai`).
5. **Satu laporan hanya boleh diambil satu teknisi.** Proses ambil tiket memakai lock database.
6. **Teknisi wajib memasukkan password sendiri** saat mengambil tiket.
7. **Operator hanya dapat membuat laporan untuk mesin pada line penempatan aktifnya.**
8. **Leader Area dapat melakukan verifikasi awal untuk laporan dari semua line**, juga tanpa penempatan aktif. Pengalihan teknisi dan ubah urgensi tetap memerlukan penempatan aktif pada line laporan.
9. **Hanya teknisi penanggung jawab** yang dapat memperbarui perbaikan laporan tersebut.
10. **Pengalihan teknisi** hanya dapat dilakukan Leader Area pada line yang sama dan teknisi tujuan harus aktif, memiliki `laporan.repair`, serta memiliki penempatan aktif pada line laporan.
11. **Teknisi tujuan pengalihan tidak boleh sama** dengan teknisi yang sedang bertanggung jawab.
12. **Lampiran laporan** maksimal 10 file, masing-masing maksimal 5 MB, dengan format `jpg`, `jpeg`, `png`, `pdf`, atau `webp`.
13. **Password baru** minimal 8 karakter, maksimal 72 karakter, serta mengandung huruf besar, huruf kecil, dan angka.
14. **Penempatan line** memiliki tanggal mulai dan tanggal berakhir. Penempatan lama otomatis ditutup saat penempatan baru dibuat.
15. **Penonaktifan user** otomatis menutup seluruh penempatan aktifnya.

---

## Alur Umum Semua Role

### 1. Login dan Siklus Akun

1. Buka `/login`.
2. Masukkan NIK dan password.
3. Sistem memeriksa:
   - Rate limit login.
   - Keberadaan user.
   - Masa kerja (`tanggal_berakhir_join`).
   - Status aktif.
   - Kesesuaian password.
   - Ketersediaan role.
4. Jika berhasil:
   - Session diperbarui.
   - Audit log `Login berhasil` dicatat.
   - Jika `wajib_ganti_password` aktif, user diarahkan ke `/profile/password`.
   - Jika tidak, user diarahkan ke dashboard atau halaman yang sebelumnya dituju.
5. Jika akun nonaktif/kedaluwarsa, user ditolak dan diarahkan menghubungi Data Entry.

**Logout** tersedia di sidebar. Logout tetap dapat dilakukan meskipun akun baru saja dinonaktifkan.

### 2. Profil Saya

Semua user yang login dapat membuka **Profil**:

- Melihat nama, NIK, role, dan penempatan line.
- Mengubah email, nomor telepon, tanggal lahir, dan kota lahir.
- Mengunggah/menghapus foto profil (maksimal 2 MB).
- Mengganti password sendiri dengan memasukkan password lama.

Nama, NIK, role, status akun, dan penempatan line **tidak dapat diubah sendiri** dari halaman profil.

### 3. Jadwal Saya

Menu **Jadwal Saya** selalu tampil untuk semua role. Halaman ini menampilkan:

- Grup rotasi shift yang diikuti.
- Shift aktif hari ini.
- Status libur atau belum mulai.

Jika user belum terdaftar pada grup rotasi, halaman menampilkan keadaan kosong.

### 4. Notifikasi

Ikon lonceng di topbar menampilkan notifikasi terbaru dan jumlah belum dibaca.

Halaman `/notifications` menyediakan:

- Filter **Semua**, **Belum dibaca**, **Sudah dibaca**.
- Tandai semua sebagai dibaca.
- Klik notifikasi untuk menandai dibaca dan membuka detail laporan terkait.
- Jika laporan sudah tidak dapat dibuka (misalnya sudah diambil teknisi lain), pengguna kembali ke halaman notifikasi dengan penjelasan.

Tautan dari Telegram dan Web Push juga menandai notifikasi laporan tersebut sebagai dibaca.

Web Push berlaku per akun di setiap browser. Saat logout, push di browser itu dimatikan dan perlu diaktifkan lagi setelah login.

### Pesan (Chat)

- Menu **Pesan** (`/pesan`) tersedia untuk semua user aktif: percakapan pribadi, grup (maksimal 50 orang), lampiran, jumlah belum dibaca, dan tanda dibaca.
- Lampiran maksimal 5 berkas, 5 MB per berkas, disimpan privat, dan hanya dapat dibuka peserta percakapan.
- Isi pesan disimpan terenkripsi di database memakai `APP_KEY`. Jangan mengganti `APP_KEY` tanpa memindahkan kunci lama ke `APP_PREVIOUS_KEYS`; jika kunci hilang, pesan lama tidak dapat dibuka. Nama berkas, isi lampiran, nama grup, dan data pengirim/waktu tidak dienkripsi.
- Pengirim dapat mengedit atau menghapus pesannya sendiri. Admin grup dapat menambah/mengeluarkan anggota; anggota baru hanya melihat pesan sejak bergabung.
- Realtime memerlukan `php artisan reverb:start`. Jika Reverb mati, pesan tetap terkirim dan halaman Pesan menyinkronkan data berkala.

### 5. Pemindaian QR

Semua user yang login dapat membuka `/scan` untuk:

- Memindai QR Code mesin dengan kamera.
- Memasukkan kode mesin secara manual jika kamera tidak tersedia.

Guest juga dapat membuka halaman publik `/qr/{token}` dari QR yang ditempel pada mesin.

---

## Skenario per Role

## 1. Operator

**Tujuan:** melaporkan kerusakan mesin pada line produksi yang menjadi penempatannya.

**Menu utama:**

- Dashboard
- Jadwal Saya
- Check In
- Data Mesin
- Penggunaan Mesin
- Buat Laporan
- Riwayat Laporan

**Prasyarat:** akun aktif dan memiliki penempatan line aktif.

### Alur utama

1. **Login** menggunakan NIK dan password.
2. **Dashboard** menampilkan statistik laporan milik sendiri, daftar laporan terbaru, serta aksi cepat **Buat Laporan Baru** dan **Riwayat Laporan**.
3. Buka **Buat Laporan**.
4. Pilih **mesin** yang rusak. Daftar mesin hanya berisi mesin pada line penempatan aktif Operator.
5. Line produksi otomatis mengikuti mesin yang dipilih.
6. Isi **deskripsi kerusakan** (minimal 10 karakter, maksimal 2000 karakter).
7. Pilih **tingkat urgensi**: Rendah, Sedang, Tinggi, atau Kritis.
8. Lampirkan foto/PDF bila diperlukan (maksimal 10 file, 5 MB per file).
9. Kirim laporan.
10. Sistem membuat nomor tiket dengan format `LPN-YYYYMMDDHHmmss-XXX` dan status `menunggu_verifikasi_leader`.
11. Notifikasi dikirim ke Leader Area pada line terkait. Jika tidak ada Leader pada line tersebut, notifikasi dikirim ke seluruh Leader dengan permission `laporan.verify`.
12. Operator diarahkan ke **Riwayat Laporan** dan melihat nomor tiket.

### Alur lewat QR Code

1. Operator memindai QR mesin atau membuka `/scan`.
2. Halaman informasi mesin terbuka.
3. Tekan **Laporkan Kerusakan Mesin Ini**.
4. Form laporan terbuka dengan mesin sudah terpilih.
5. Lanjutkan pengisian seperti alur utama.

Jika mesin hasil scan tidak berada pada line penempatan Operator, form akan menolak dengan `404` karena mesin tidak dapat diakses.

### Check In / Check Out Shift

**Tujuan:** mencatat kehadiran operator pada shift yang sedang berjalan dan membuka akses input data mesin per jam.

1. Operator membuka menu **Check In**.
2. Sistem menghitung shift aktif dari grup rotasi (`ShiftRotationService::calculateForMember`). Shift **tidak dipilih manual** oleh operator.
3. Sistem menampilkan nama shift, jam mulai, jam selesai, tanggal shift, dan jendela check in. Jendela check in dibuka **60 menit sebelum** shift dimulai dan ditutup **60 menit setelah** shift dimulai (atau saat shift selesai, mana yang lebih dulu).
4. Operator memilih **mesin yang menjadi tanggung jawabnya** dari dropdown. Dropdown hanya berisi mesin pada line penempatan aktif operator.
5. Operator menekan **Check In Sekarang**. Sistem menyimpan waktu check in aktual, shift, tanggal shift, jadwal rotasi, dan mesin yang dipilih.
6. Setelah check in, operator diarahkan ke **Data Mesin** dan dapat mengisi data per jam untuk mesin tersebut.
7. Operator menekan **Check Out Sekarang** untuk menutup sesi secara manual.
8. Jika operator tidak check out, sistem memberi toleransi **30 menit** setelah shift selesai. Melewati batas tersebut, sesi ditutup otomatis (`check_out_jenis = otomatis`) dan input data mesin untuk sesi itu diblokir.

**Aturan penting:**

- Check in tidak dapat dilakukan bila operator belum memiliki penempatan line aktif, belum terdaftar pada rotasi aktif, atau tidak ada mesin pada line penempatannya.
- Satu operator hanya boleh memiliki satu sesi aktif pada satu waktu.
- Check in ganda untuk shift dan mesin yang sama bersifat idempoten (tidak membuat sesi baru).
- Shift yang melewati tengah malam (mis. 22:45–06:45) dihitung berakhir pada hari berikutnya.
- Sesi yang sudah selesai tidak dapat diaktifkan kembali; operator harus check in pada shift berikutnya sesuai rotasi.
- Check out otomatis dijalankan oleh scheduler `operator:auto-checkout` dan juga diperiksa secara lazy saat operator membuka halaman.

### Input Data Mesin per Jam

1. Buka menu **Data Mesin** (hanya bisa diakses saat sesi shift aktif).
2. Mesin sudah terkunci sesuai pilihan saat check in; operator tidak memilih mesin lagi di halaman ini.
3. Pilih **jam slot** shift. Slot dihitung dari jam mulai shift; slot yang belum dimulai tidak bisa dipilih.
4. Isi **jumlah produksi**, **jumlah reject** (tidak boleh melebihi produksi), **kondisi mesin**, dan **catatan** opsional.
5. Simpan. Satu kombinasi sesi + mesin + jam hanya boleh memiliki satu entri.
6. Data dapat diedit selama sesi masih aktif dan belum melewati batas toleransi. Setiap perubahan menyimpan nilai lama, nilai baru, pengedit, dan waktunya di `riwayat_perubahan_produksi`.

### Penggunaan Mesin

Menu **Penggunaan Mesin** menampilkan mesin dan shift yang sedang aktif, total produksi/reject, hasil tiap jam, riwayat perubahan data, serta riwayat sesi yang sudah selesai. Halaman ini membaca `sesi_shift_operator` dan `data_mesin_per_jam`, sehingga angkanya sama dengan rekap produksi Leader. Operator hanya dapat membuka sesi miliknya, dan halaman tetap bisa dibuka tanpa sesi aktif.

### Jika laporan ditolak Leader

1. Status laporan menjadi `ditolak_leader`.
2. Operator membuka **Riwayat Laporan**.
3. Buka detail laporan yang ditolak.
4. Pilih **Edit/Revisi**.
5. Ubah mesin, deskripsi, urgensi, dan/atau tambah lampiran.
6. Kirim ulang.
7. Status kembali menjadi `menunggu_verifikasi_leader`, `tanggal_lapor` diperbarui, dan Leader menerima notifikasi **Laporan revisi masuk**.

Operator tidak dapat membuat laporan baru untuk mesin yang sama selama laporan lama belum `selesai`.

### Batasan Operator

- Tidak dapat memverifikasi laporan.
- Tidak dapat melihat antrean teknisi atau memperbarui perbaikan.
- Hanya dapat melihat detail laporan miliknya sendiri.
- Tidak dapat mengubah laporan setelah status bukan `ditolak_leader`.
- Tidak dapat membuat laporan pada mesin di luar line penempatan aktif.
- Tidak dapat mengisi data mesin per jam tanpa sesi shift aktif.
- Data mesin hanya dapat diubah selama sesi aktif dan belum melewati batas toleransi check out.

---

## 2. Leader Area

**Tujuan:** memverifikasi laporan kerusakan, mengatur urgensi, memverifikasi hasil perbaikan, dan mengalihkan teknisi.

**Menu utama:**

- Dashboard
- Jadwal Saya
- Verifikasi
- Riwayat Verifikasi
- Pengalihan Teknisi

**Prasyarat:** akun aktif dan memiliki penempatan line aktif. Tanpa penempatan, halaman verifikasi, riwayat, dan pengalihan menghasilkan `403`.

### Alur verifikasi awal

1. **Login**.
2. **Dashboard** menampilkan ringkasan laporan pada line Leader, alert prioritas untuk laporan berurgensi Tinggi/Kritis yang menunggu verifikasi, tren dan distribusi status laporan line-nya, aktivitas verifikasi 7 hari terakhir, dan rata-rata waktu verifikasi.
3. Buka **Verifikasi**.
4. Daftar berisi laporan dari semua line yang menunggu verifikasi awal, laporan pada line penempatan Leader, dan laporan yang pernah ia verifikasi. Line penempatannya tampil lebih dulu.
5. Gunakan filter:
   - Pencarian nomor tiket, nama pelapor, atau nama mesin.
   - Gedung.
   - Line.
   - Status.
   - Urutan: prioritas, status, urgensi, atau terbaru.
6. Buka detail laporan.
7. Periksa deskripsi, mesin, line, urgensi, dan lampiran.
8. Pilih **Setujui** atau **Tolak**.

#### Jika disetujui

- Status menjadi `disetujui_leader`.
- Leader wajib memilih **tingkat urgensi** final.
- Pelapor menerima notifikasi.
- Seluruh user aktif dengan role bernama **Teknisi** menerima notifikasi antrean baru.
- Laporan masuk ke antrean teknisi.

#### Jika ditolak

- Status menjadi `ditolak_leader`.
- **Catatan verifikasi wajib diisi**.
- Tingkat urgensi tidak berubah.
- Pelapor menerima notifikasi dan dapat merevisi laporan.

### Alur verifikasi akhir

1. Teknisi menandai pekerjaan **Selesai**, sehingga status menjadi `menunggu_verifikasi_selesai`.
2. Leader yang menyetujui verifikasi awal membuka detail laporan dari menu **Verifikasi**. Bila ia sudah nonaktif, keluar, ganti role, atau pindah dari line itu, semua Leader di line laporan dapat menggantikannya.
3. Periksa riwayat perbaikan, tindakan, sparepart, waktu mulai/selesai, dan catatan teknisi.
4. Pilih **Setujui** atau **Tolak**.

#### Jika disetujui

- Status menjadi `selesai`.
- Laporan ditutup.
- Pelapor dan teknisi penanggung jawab menerima notifikasi.

#### Jika ditolak

- Status menjadi `perbaikan_ulang`.
- Catatan verifikasi wajib diisi.
- Pelapor menerima notifikasi.
- Teknisi penanggung jawab dapat memperbarui perbaikan lagi.

### Alur pengalihan teknisi

1. Buka **Pengalihan Teknisi**.
2. Halaman hanya menampilkan laporan pada line Leader yang:
   - Berstatus `diambil_teknisi`, `dalam_pengecekan`, `menunggu_sparepart`, `sedang_diperbaiki`, atau `perbaikan_ulang`.
   - Sudah memiliki teknisi aktif.
3. Pilih laporan.
4. Pilih teknisi pengganti. Daftar teknisi hanya berisi user yang:
   - Aktif.
   - Memiliki permission `laporan.repair`.
   - Memiliki penempatan aktif pada line laporan.
   - Berbeda dari teknisi saat ini.
5. Isi **alasan pengalihan** (wajib, maksimal 1000 karakter).
6. Simpan.
7. Sistem:
   - Mencatat riwayat pengalihan.
   - Mengganti `id_teknisi_aktif`.
   - Membuat riwayat perbaikan `pending` untuk teknisi baru.
   - Mengirim notifikasi ke teknisi baru, teknisi lama, dan pelapor.
   - Mencatat audit log.

Status laporan tidak berubah setelah pengalihan.

### Mengubah urgensi

Leader dapat mengubah urgensi laporan pada line-nya melalui aksi **Ubah Urgensi** di detail laporan. Perubahan ini:

- Berlaku untuk status apa pun selama laporan berada pada line Leader.
- Dicatat di audit log.
- Mengirim event realtime `leader_urgency_update`.

### Riwayat verifikasi

Menu **Riwayat Verifikasi** hanya menampilkan laporan yang pernah diverifikasi oleh Leader yang sedang login, dengan filter:

- Pencarian nomor tiket, pelapor, mesin, atau line.
- Gedung.
- Line.
- Status.
- Jenis verifikasi: awal atau akhir.

### Batasan Leader Area

- Tidak dapat membuat laporan.
- Tidak dapat mengambil tiket atau memperbarui perbaikan.
- Tidak dapat mengalihkan teknisi atau mengubah urgensi di luar line penempatan aktif.
- Tidak dapat mengalihkan laporan yang belum memiliki teknisi.
- Tidak dapat mengalihkan ke teknisi tanpa penempatan aktif pada line yang sama.

---

## 3. Teknisi

**Tujuan:** mengambil tiket yang disetujui Leader, mencatat progres perbaikan, dan menyerahkan hasil perbaikan untuk verifikasi akhir.

**Menu utama:**

- Dashboard
- Jadwal Saya
- Antrean Teknisi
- Riwayat Laporan
- Mesin (jika role juga memiliki `mesin.read`; profile Teknisi bawaan tidak memilikinya)

### Alur utama

1. **Login**.
2. **Dashboard** menampilkan statistik laporan pada line penempatan Teknisi, laporan terbaru, dan aksi cepat **Antrean Teknisi**.
3. Buka **Antrean Teknisi**.
4. Antrean berisi:
   - Semua tiket `disetujui_leader` yang belum diambil, dari seluruh line.
   - Tiket aktif yang menjadi tanggung jawab Teknisi yang login (`diambil_teknisi`, `dalam_pengecekan`, `menunggu_sparepart`, `sedang_diperbaiki`, `perbaikan_ulang`).
5. Tiket diprioritaskan berdasarkan:
   - Line penempatan aktif.
   - Gedung penempatan.
   - Shift penempatan (jika tersedia).
   - Nilai prioritas penempatan (jika diisi).
6. Filter yang tersedia:
   - Pencarian nomor tiket, mesin, atau pelapor.
   - Gedung.
   - Line.
   - Status: antrean, dikerjakan, perbaikan ulang.
   - Urutan: terbaru, terlama, prioritas.
7. Buka detail tiket.
8. Tekan **Ambil Laporan**.
9. Masukkan **password akun sendiri** untuk konfirmasi.
10. Jika berhasil:
    - Status menjadi `diambil_teknisi`.
    - `id_teknisi_aktif` diisi Teknisi tersebut.
    - Dibuat riwayat perbaikan awal berstatus `pending`.
    - Audit log dan event realtime `taken` dikirim.
11. Setelah tiket menjadi milik Teknisi, form **Update Status Perbaikan** muncul.

### Alur update perbaikan

1. Pilih **Status Pekerjaan**:
   - Pending
   - Dalam Pengecekan
   - Menunggu Sparepart
   - Sedang Diperbaiki
   - Selesai
2. Isi data pendukung:
   - Tindakan yang dilakukan.
   - Sparepart yang diganti.
   - Waktu mulai dan waktu selesai.
   - Catatan tambahan.
3. Simpan.
4. Status laporan mengikuti status pekerjaan, dengan pemetaan:
   - `pending` → `pending` (lihat peringatan di bawah)
   - `dalam_pengecekan` → `dalam_pengecekan`
   - `menunggu_sparepart` → `menunggu_sparepart`
   - `sedang_diperbaiki` → `sedang_diperbaiki`
   - `selesai` → `menunggu_verifikasi_selesai`
5. Setiap update membuat baris baru di riwayat perbaikan, sehingga timeline pekerjaan tetap utuh.
6. Jika memilih **Selesai**, laporan otomatis masuk ke verifikasi akhir Leader Area.

> **Peringatan:** memilih **Pending** saat update akan mengubah `status_laporan` menjadi `pending`, yang bukan bagian dari `report_statuses` dan tidak termasuk status yang diizinkan untuk update teknisi. Setelah itu form **Update Status Perbaikan** hilang dan laporan tidak dapat dilanjutkan lewat UI. Untuk alur normal, gunakan **Dalam Pengecekan**, **Menunggu Sparepart**, atau **Sedang Diperbaiki**, lalu **Selesai** untuk mengakhiri pekerjaan.

### Alur menerima pengalihan

1. Leader Area mengalihkan laporan kepada Teknisi.
2. Teknisi menerima notifikasi.
3. Laporan muncul di **Antrean Teknisi** pada bagian tiket yang menjadi tanggung jawabnya.
4. Teknisi melanjutkan update perbaikan tanpa perlu mengambil ulang tiket.

### Riwayat laporan

Menu **Riwayat Laporan** untuk Teknisi menampilkan laporan yang pernah memiliki riwayat perbaikan oleh Teknisi tersebut, bukan seluruh laporan sistem.

### Batasan Teknisi

- Tidak dapat memverifikasi laporan.
- Tidak dapat mengambil tiket yang sudah diambil teknisi lain.
- Tidak dapat memperbarui laporan yang bukan tanggung jawabnya (`403`).
- Tidak dapat mengubah laporan pada status `menunggu_verifikasi_selesai`, `selesai`, `ditolak_leader`, atau `menunggu_verifikasi_leader`.
- Waktu selesai tidak boleh lebih awal dari waktu mulai.
- Tanpa penempatan line, Teknisi tetap bisa mengambil tiket, tetapi tidak mendapat prioritas dan tidak dapat menjadi target pengalihan.

---

## 4. Maintenance Support

**Tujuan:** mengelola data mesin, kondisi mesin, dan QR Code mesin.

**Menu utama:**

- Dashboard
- Jadwal Saya
- Mesin
- Arsip Mesin

**Prasyarat:** akun aktif. Penempatan line bersifat informatif dan tidak membatasi pengelolaan data mesin.

### Alur utama

1. **Login**.
2. **Dashboard** menampilkan statistik kondisi mesin:
   - Total mesin.
   - Mesin baik.
   - Mesin rusak ringan/berat.
   - Mesin dalam maintenance.
   - Daftar mesin yang perlu perhatian.
3. Buka **Mesin**.
4. Gunakan filter pencarian, gedung, line, dan kondisi mesin.
5. Untuk menambah mesin:
   - Pilih line produksi.
   - Isi kode mesin (unik, maksimal 30 karakter).
   - Isi nama mesin.
   - Pilih kondisi awal.
   - Isi tanggal instalasi (opsional).
   - Simpan.
   - Sistem otomatis membuat `qr_token`.
6. Untuk mengubah mesin:
   - Buka detail/edit mesin.
   - Ubah line, kode, nama, kondisi, atau tanggal instalasi.
   - Simpan.
   - Perubahan kondisi dicatat di audit log.

### Alur QR Code

1. Buka halaman edit mesin.
2. Panel **QR Code Mesin** menampilkan:
   - Alamat QR (`/qr/{token}`).
   - Gambar QR.
   - Tombol unduh dan cetak.
3. Tempel QR pada mesin yang sesuai.
4. Jika QR perlu diganti:
   - Tekan **Regenerasi QR Code**.
   - QR lama otomatis tidak berlaku.
   - Cetak dan ganti QR fisik pada mesin.
   - Alamat QR selalu mengikuti `APP_URL`. Tetapkan alamat server sebelum mencetak; jika berubah, QR harus dicetak ulang.
   - **Cetak QR** pada daftar mesin mencetak semua mesin sesuai filter, 6 label per lembar A4.
5. QR hanya membuka informasi mesin. QR bukan pengganti autentikasi.

### Alur arsip mesin

1. Buka **Arsip Mesin** untuk melihat mesin yang di-soft-delete.
2. Mesin dapat dipulihkan dari arsip dengan tombol **Pulihkan** (route `mesin.restore` memakai permission `mesin.update`).
3. Untuk mengarsipkan mesin dari daftar utama, role memerlukan permission `mesin.delete`; tanpa permission itu tombol **Arsipkan** tidak ditampilkan. Mesin yang masih punya laporan belum selesai ditolak.

> **Catatan:** profile `maintenance_support` bawaan tidak memiliki `mesin.delete`. Agar Maintenance Support dapat mengarsipkan mesin, tambahkan permission tersebut melalui menu **Role & Hak Akses** atau buat role kustom.

### Alur scan QR

1. Maintenance Support memindai QR mesin.
2. Halaman informasi mesin menampilkan tombol **Edit Data Mesin** karena memiliki `mesin.update`.
3. Maintenance Support dapat langsung memperbarui kondisi mesin.

### Batasan Maintenance Support

- Tidak dapat melihat atau mengelola laporan kerusakan.
- Tidak dapat memverifikasi atau memperbaiki laporan.
- Tidak dapat mengelola user, role, gedung, line, atau shift.
- Tidak dapat mengarsipkan mesin dengan profile bawaan.
- Modul preventive maintenance belum memiliki menu/route, meskipun permission sudah tersedia.

---

## 5. Data Entry

**Tujuan:** mengelola data master, akun pengguna, role, penempatan, dan rotasi shift.

**Menu utama:**

- Dashboard
- Jadwal Saya
- Users
- Pengaturan NIK
- Role & Hak Akses
- Gedung
- Line Produksi
- Shift
- Rotasi Shift
- Kalender Jadwal
- Audit Log

**Prasyarat:** akun aktif. Data Entry tidak memerlukan penempatan line untuk mengakses menu master.

### Alur utama

1. **Login**.
2. **Dashboard** menampilkan statistik user, role, gedung, line, mesin, shift, distribusi user per role, dan user terbaru.
3. Lengkapi master data dengan urutan yang disarankan:
   1. **Gedung**
   2. **Line Produksi** (pilih gedung)
   3. **Shift**
   4. **Mesin** (dilakukan Maintenance Support)
   5. **User**
   6. **Role** (jika perlu role kustom)
   7. **Penempatan user**
   8. **Rotasi shift**

### Alur manajemen user

1. Buka **Users**.
2. Gunakan pencarian, filter role, dan filter status.
3. Tambah user:
   - NIK boleh dikosongkan; sistem akan membuat NIK otomatis berdasarkan **Pengaturan NIK**.
   - NIK `EPE` juga diperlakukan sebagai permintaan NIK otomatis.
   - Pilih role.
   - Isi nama, email, nomor telepon.
   - Tentukan password dan konfirmasi.
   - Atur status aktif/nonaktif.
   - Isi alasan jika nonaktif.
   - Atur tanggal join dan tanggal berakhir join.
   - Tentukan apakah user wajib mengganti password saat login pertama.
4. Sistem menolak NIK duplikat, termasuk NIK milik user yang sudah diarsipkan.
5. Setelah user dibuat, buka **Edit User** untuk mengatur penempatan.

### Alur penempatan line

1. Buka **Edit User**.
2. Pada bagian penempatan, pilih line produksi.
3. Isi tanggal bergabung dan tanggal berakhir (opsional).
4. Simpan.
5. Jika user sudah memiliki penempatan aktif, penempatan lama otomatis ditutup sehari sebelum penempatan baru dimulai.
6. Sistem menolak penempatan yang:
   - Melewati tanggal berakhir masa kerja user.
   - Berakhir sebelum tanggal mulai.
   - Berbenturan dengan riwayat penempatan lain.
7. User nonaktif atau yang masa kerjanya sudah berakhir tidak dapat diberi penempatan baru.

Penempatan tersedia untuk role: Leader Area, Teknisi, Maintenance Support, Operator, dan Data Entry.

### Alur status dan arsip user

1. Nonaktifkan user melalui **Edit User**:
   - Alasan nonaktif wajib diisi.
   - Tanggal nonaktif dicatat.
   - Seluruh penempatan aktif user otomatis ditutup.
2. User nonaktif dapat dipindahkan ke **Arsip**.
3. User yang sedang login tidak dapat mengarsipkan akunnya sendiri.
4. Hanya user nonaktif yang dapat diarsipkan.
5. User di arsip dapat dipulihkan melalui halaman arsip.
6. Mengaktifkan kembali user yang tanggal keluarnya sudah lewat akan ditolak; ubah tanggal keluar terlebih dahulu.

### Alur reset password

Pengguna yang lupa password mengisi NIK melalui tautan **Lupa password?** di halaman login (`/lupa-password`). Data Entry menerima notifikasi di lonceng, memastikan identitas pemohon, lalu mereset password. Aplikasi tidak mengirim password; Data Entry memberikannya langsung. Permintaan untuk akun yang sama diteruskan paling sering sekali per 15 menit, dan maksimal 10 permintaan per 10 menit dari satu alamat IP.

1. Klik notifikasi permintaan, atau buka **Edit User**.
2. Isi password baru dan konfirmasi.
3. Simpan reset.
4. Sistem menandai `wajib_ganti_password = true`.
5. User diarahkan mengganti password saat login berikutnya.

### Alur import/export user

1. **Export** menghasilkan file Excel sesuai filter pencarian, role, dan status.
2. **Import** menerima file `xlsx`, `xls`, atau `csv` maksimal 10 MB, atau data yang ditempel dari Excel/Google Sheets. Maksimal 2.000 baris sekali import. Baris yang belum lengkap disimpan sementara dan bisa dilengkapi kapan saja.
3. Import dapat menghasilkan password sementara.
4. Daftar password sementara ditampilkan setelah import dan dapat dibersihkan dari halaman users tanpa menghapus data user.

### Alur import/export mesin

1. Buka **Mesin > Import** (izin `mesin.create`), lalu pilih file atau tempel data. Contoh file bisa diunduh di halaman itu.
2. Periksa hasilnya. Baris yang kurang bisa diperbaiki langsung sebelum disimpan.
3. Kode mesin yang sudah terdaftar akan diperbarui, dan itu membutuhkan izin `mesin.update`.
4. Setelah disimpan, stiker QR untuk mesin baru bisa langsung dicetak.
5. **Export** menghasilkan file Excel sesuai filter dan bisa di-import lagi.

### Alur import hasil produksi

1. Leader membuka **Hasil Produksi > Import data** (izin `laporan.verify`), lalu memilih file atau menempel data. Hanya mesin di line penempatannya yang diterima.
2. Kolom yang dibaca: mesin, tanggal, jumlah produksi, jumlah reject, dan shift (boleh kosong). Satu baris untuk satu mesin per hari, atau per shift.
3. Datanya disimpan di tabel `rekap_produksi`, terpisah dari isian operator di `data_mesin_per_jam`. Kalau mesin dan tanggalnya sudah diisi operator, yang dihitung data operator.
4. Data yang sudah di-import tidak ditimpa. Kalau ada yang salah, batalkan import-nya di **Riwayat import**, lalu import lagi.

### Alur pengaturan NIK

1. Buka **Pengaturan NIK**.
2. Atur prefix (huruf/angka, maksimal 10 karakter).
3. Atur jumlah digit (1–19).
4. Total panjang prefix + digit tidak boleh lebih dari 20 karakter.
5. Pengaturan berlaku untuk pembuatan NIK otomatis berikutnya, bukan mengubah NIK lama.

### Alur role dan hak akses

1. Buka **Role & Hak Akses**.
2. Tambah role baru:
   - Nama role unik.
   - Pilih profile siap pakai dan/atau permission granular.
   - Isi deskripsi opsional.
3. Edit role:
   - Role milik akun sendiri tidak dapat diubah.
   - Perubahan hak akses langsung memengaruhi menu dan route yang dapat diakses user terkait.
4. Hapus role:
   - Role milik akun sendiri tidak dapat dihapus.
   - Role yang masih digunakan user tidak dapat dihapus.

### Alur master gedung, line, dan shift

- **Gedung** dapat dihapus jika belum memiliki line produksi.
- **Line Produksi** dapat dihapus jika belum memiliki mesin dan belum digunakan pada laporan.
- **Shift** dapat dihapus jika belum digunakan pada penugasan.

### Alur rotasi shift

1. Buka **Rotasi Shift**.
2. Buat jadwal baru:
   - Nama jadwal.
   - Interval kerja (hari).
   - Jumlah hari libur.
   - Urutan shift (pilih satu atau lebih shift aktif).
   - Tanggal mulai.
   - Status aktif.
3. Buka pengaturan anggota jadwal.
4. Tambahkan user aktif.
5. Aturan:
   - Satu user hanya boleh berada pada satu grup rotasi aktif.
   - Anggota baru mengikuti posisi siklus grup berdasarkan tanggal ditambahkan.
   - Anggota dapat dihapus dari grup.
6. Siklus dihitung:
   - `interval_hari` hari kerja.
   - `jumlah_hari_libur` hari libur.
   - Shift berganti mengikuti `urutan_shift` setiap siklus selesai.
7. Buka **Kalender Jadwal** untuk melihat jadwal 7 hari ke depan, dengan filter jadwal.
8. Setiap user dapat melihat shift aktifnya di **Jadwal Saya**.

### Alur audit log

1. Buka **Audit Log**.
2. Lihat daftar aktivitas sistem.
3. Buka detail untuk melihat nilai sebelum/sesudah.
4. Export audit log ke CSV.

### Batasan Data Entry

- Tidak dapat membuat laporan kerusakan.
- Tidak dapat memverifikasi atau memperbaiki laporan.
- Tidak dapat mengelola data mesin (hanya melihat statistik mesin di dashboard).
- Tidak memiliki `user.delete`, tetapi route arsip user memakai permission `user.update`, sehingga Data Entry tetap dapat mengarsipkan user nonaktif.
- Permission `maintenance.*` tidak diberikan ke Data Entry.

---

## 6. CEO / Supervisor

**Tujuan:** memantau seluruh laporan, menganalisis performa, dan mengaudit aktivitas sistem.

**Menu utama:**

- Dashboard
- Jadwal Saya
- Laporan & Analitik
- Riwayat Laporan
- Audit Log

**Prasyarat:** akun aktif dengan permission `dashboard.analytics` dan `audit.read`.

### Alur dashboard

1. **Login**.
2. Dashboard menampilkan komponen global:
   - Total laporan.
   - Laporan sedang proses.
   - Laporan selesai.
   - Laporan ditolak.
   - Tren laporan.
   - Distribusi status.
   - Top mesin.
   - Top line.
   - Laporan terbaru.
3. Filter tanggal awal dan akhir tersedia untuk komponen laporan.

### Alur Laporan & Analitik

1. Buka **Laporan & Analitik**.
2. Gunakan filter:
   - Periode: hari ini, minggu ini, bulan ini, tahun ini, semua.
   - Gedung.
   - Line produksi.
   - Status laporan.
   - Tingkat urgensi.
   - Pencarian nomor tiket atau deskripsi.
3. Kartu statistik menampilkan total laporan, sedang proses, selesai, dan ditolak.
4. Buka detail laporan untuk melihat:
   - Informasi mesin, line, dan gedung.
   - Pelapor.
   - Riwayat verifikasi.
   - Riwayat perbaikan.
   - Lampiran.
5. Export data sesuai filter:
   - **PDF** (A4 landscape).
   - **Excel** (`.xlsx`).

### Alur Riwayat Laporan

1. Buka **Riwayat Laporan**.
2. Halaman ini hanya menampilkan laporan berstatus:
   - `selesai`
   - `ditolak_leader`
3. Filter:
   - Tahun.
   - Bulan.
   - Gedung.
   - Line.
   - Pencarian nomor tiket/deskripsi.
4. Statistik:
   - Total selesai.
   - Selesai bulan ini.
   - Selesai tahun ini.
   - Total ditolak.
5. Buka detail untuk melihat jejak verifikasi dan perbaikan.

### Alur audit

1. Buka **Audit Log**.
2. Filter dan cari aktivitas.
3. Lihat detail perubahan data.
4. Export CSV.

### Batasan CEO

- Tidak dapat membuat laporan.
- Tidak dapat memverifikasi laporan.
- Tidak dapat mengambil tiket atau memperbarui perbaikan.
- Tidak dapat mengelola user, role, atau master data.
- Hanya dapat melihat data dan mengekspor laporan.

---

## Alur QR Code

### Untuk guest

1. Pindai QR pada mesin.
2. Halaman `/qr/{token}` terbuka tanpa login.
3. Guest melihat:
   - Kode mesin.
   - Nama mesin.
   - Line produksi.
   - Gedung.
   - Kondisi mesin.
   - Tanggal instalasi.
   - Status dan waktu laporan yang masih berjalan, jika ada. Nomor tiket, pelapor, teknisi, dan isi laporan tidak ditampilkan.
4. Guest diarahkan login untuk melakukan tindakan lebih lanjut.
5. Setelah login, user dikembalikan ke halaman QR tersebut.

### Untuk user login

Halaman QR menyesuaikan tombol berdasarkan permission:

| Permission | Tombol |
|---|---|
| `laporan.create` dan mesin di line penempatan | **Laporkan Kerusakan Mesin Ini** |
| `operator.checkin` dan mesin di line penempatan | **Check In di Mesin Ini** (jika jam check in shift-nya terbuka dan belum check in) |
| `mesin.update` | **Edit Data Mesin** |
| Lainnya | Hanya informasi mesin |

Jika mesin masih memiliki laporan yang berjalan, tombol lapor diganti status laporan tersebut, dan tautan ke laporannya bagi user yang berhak membukanya. Operator dari line lain mendapat penjelasan.

Semua pemindaian dan pencarian manual dicatat ke `qr_scan_logs`:

- Mesin.
- User (jika login).
- Jenis aksi: `qr_scan` atau `manual_lookup`.
- IP address.
- User agent.
- Waktu scan.

### Scanner internal

- `/scan` — halaman scanner kamera (login diperlukan).
- `/qr-manual` — pencarian berdasarkan kode mesin (login diperlukan).
- Pencarian manual tidak peka huruf besar/kecil.

---

## Notifikasi dan Realtime

### Notifikasi in-app

Notifikasi dibuat pada kejadian berikut:

| Kejadian | Penerima |
|---|---|
| Laporan baru dibuat | Leader pada line terkait; fallback ke seluruh Leader dengan `laporan.verify` |
| Laporan revisi dikirim ulang | Leader pada line terkait; fallback ke seluruh Leader dengan `laporan.verify` |
| Verifikasi awal disetujui | Pelapor + seluruh user aktif dengan role **Teknisi** |
| Verifikasi awal ditolak | Pelapor |
| Laporan diambil teknisi | Pelapor |
| Status berubah menjadi menunggu sparepart | Pelapor |
| Tingkat urgensi diubah saat laporan dikerjakan | Teknisi penanggung jawab |
| Perbaikan selesai, menunggu verifikasi akhir | Leader yang berhak menutup laporan (pemilik, atau penggantinya di line yang sama) |
| Verifikasi akhir disetujui | Pelapor + teknisi penanggung jawab |
| Verifikasi akhir ditolak | Pelapor |
| Pengalihan teknisi | Teknisi baru, teknisi lama, dan pelapor |

Notifikasi disimpan di tabel `notifications` dan dapat dibaca melalui halaman notifikasi.

### Event realtime

Aplikasi mengirim event `LaporanUpdated` dengan tipe:

- `created`
- `resubmitted`
- `leader_verification`
- `leader_final_verification`
- `taken`
- `repair_update`
- `leader_urgency_update`
- `technician_handover`

Untuk mengaktifkan siaran realtime, konfigurasikan Laravel Reverb dan jalankan `php artisan reverb:start`.

---

## Audit Log

Aktivitas berikut dicatat ke audit log:

- Login berhasil, login gagal, login diblokir rate limit, logout.
- Konfirmasi password berhasil/gagal.
- CRUD user, role, gedung, line, shift.
- Penempatan user dan sinkronisasi tanggal penempatan.
- Pengaturan NIK.
- CRUD mesin, arsip/pulihkan mesin, regenerasi QR.
- Pembuatan dan revisi laporan.
- Verifikasi awal dan akhir.
- Pengambilan tiket dan update perbaikan.
- Pengalihan teknisi.
- Perubahan urgensi.
- Check in operator, check out manual, check out otomatis, input/ubah data mesin per jam.
- Reset password dan perubahan password sendiri.

Audit log dapat diakses oleh role dengan permission `audit.read` (default: Data Entry dan CEO).

---

## Peta Route Penting

### Publik dan autentikasi

| Method | URL | Nama Route | Akses |
|---|---|---|---|
| GET | `/` | `landing` | Publik |
| GET | `/privasi`, `/sitemap.xml` | `situs.privasi`, `situs.peta` | Publik |
| POST | `/mampir`, `/kontak`, `/masukan` | `situs.mampir`, `situs.kontak`, `situs.masukan` | Publik |
| POST | `/demo/{peran}`, `/demo/keluar` | `demo.mulai`, `demo.keluar` | Publik, bila `SITUS_DEMO` menyala |
| GET | `/tim`, `/tim/ekspor` | `situs.tim`, `situs.tim.ekspor` | Tim, dengan `SITUS_SANDI` |
| GET | `/qr/{token}` | `qr.handle` | Publik |
| GET/POST | `/login` | `login`, `login.store` | Guest |
| GET/POST | `/lupa-password` | `password.forgot`, `password.forgot.store` | Guest |
| POST | `/logout` | `logout` | Login |
| GET | `/dashboard` | `dashboard` | `dashboard.view` |
| GET | `/jadwal-saya` | `shift-rotation.saya` | Login |
| GET | `/scan` | `qr.scan` | Login |
| GET | `/mesin/export` | `mesin.export` | `mesin.read` |
| GET | `/mesin/import` | `mesin.import.create` | `mesin.create` |
| GET | `/leader/produksi/import` | `leader.produksi.import.create` | `laporan.verify` |
| GET | `/mesin/qr/print` | `mesin.qr.print-all` | `mesin.read` |
| POST | `/qr-manual` | `qr.handle.manual` | Login |
| GET | `/notifications` | `notifications.index` | Login |
| GET | `/notifications/laporan/{laporan}` | `notifications.laporan` | Login |
| GET/PUT | `/profile` | `profile.edit`, `profile.update` | Login |
| GET/POST | `/profile/password` | `profile.password`, `profile.password.update` | Login |

### Operator

| Method | URL | Nama Route | Akses |
|---|---|---|---|
| GET | `/operator/check-in` | `operator.checkin.index` | `operator.checkin` |
| POST | `/operator/check-in` | `operator.checkin.store` | `operator.checkin` |
| POST | `/operator/check-out` | `operator.checkin.checkout` | `operator.checkin` |
| GET | `/operator/data-mesin` | `operator.machine-data.index` | `operator.machine_data` + sesi aktif |
| POST | `/operator/data-mesin` | `operator.machine-data.store` | `operator.machine_data` + sesi aktif |
| GET | `/operator/data-mesin/{dataMesin}/edit` | `operator.machine-data.edit` | `operator.machine_data` + sesi aktif |
| PUT | `/operator/data-mesin/{dataMesin}` | `operator.machine-data.update` | `operator.machine_data` + sesi aktif |
| GET | `/operator/penggunaan-mesin` | `operator.machine-usage.index` | `operator.machine_data` |
| GET | `/operator/penggunaan-mesin/{sesi}` | `operator.machine-usage.show` | `operator.machine_data` + pemilik sesi |
| GET | `/laporan` | `laporan.index` | `laporan.history` |
| GET | `/laporan/buat` | `laporan.create` | `laporan.create` |
| POST | `/laporan` | `laporan.store` | `laporan.create` |
| GET | `/laporan/{laporan}/edit` | `laporan.edit` | `laporan.history` |
| PUT | `/laporan/{laporan}` | `laporan.update` | `laporan.history` |
| GET | `/laporan/{laporan}` | `laporan.show` | `laporan.history` / `laporan.verify` / `laporan.queue` / `dashboard.analytics` |

### Leader Area

| Method | URL | Nama Route | Akses |
|---|---|---|---|
| GET | `/leader/laporan` | `leader.laporan.index` | `laporan.verify` |
| POST | `/leader/laporan/{laporan}/verifikasi` | `leader.laporan.verify` | `laporan.verify` |
| POST | `/leader/laporan/{laporan}/verifikasi-selesai` | `leader.laporan.finalVerify` | `laporan.final_verify` |
| GET | `/leader/laporan/{laporan}/handover` | `leader.laporan.handover.form` | `laporan.verify` |
| POST | `/leader/laporan/{laporan}/handover` | `leader.laporan.handover` | `laporan.verify` |
| PUT | `/leader/laporan/{laporan}/urgensi` | `leader.laporan.urgency.update` | `laporan.verify` |
| GET | `/leader/riwayat-verifikasi` | `leader.laporan.history` | `laporan.verify` |
| GET | `/leader/pengalihan-teknisi` | `leader.laporan.handover.index` | `laporan.verify` |

### Teknisi

| Method | URL | Nama Route | Akses |
|---|---|---|---|
| GET | `/teknisi/laporan` | `teknisi.laporan.index` | `laporan.queue` |
| POST | `/teknisi/laporan/{laporan}/ambil` | `teknisi.laporan.take` | `laporan.repair` |
| POST | `/teknisi/laporan/{laporan}/update` | `teknisi.laporan.update` | `laporan.repair` |
| GET | `/teknisi/laporan/{laporan}` | `teknisi.laporan.show` | `laporan.queue` / `laporan.repair` |

### CEO

| Method | URL | Nama Route | Akses |
|---|---|---|---|
| GET | `/ceo/laporan` | `ceo.laporan.index` | `dashboard.analytics` |
| GET | `/ceo/laporan-export/pdf` | `ceo.laporan.export.pdf` | `dashboard.analytics` |
| GET | `/ceo/laporan-export/excel` | `ceo.laporan.export.excel` | `dashboard.analytics` |
| GET | `/ceo/laporan/riwayat` | `ceo.laporan.history` | `dashboard.analytics` |
| GET | `/ceo/laporan/{laporan}` | `ceo.laporan.show` | `dashboard.analytics` |

### Master data dan mesin

| Prefix | Nama Route | Permission utama |
|---|---|---|
| `/master/users` | `master.users.*` | `user.read`, `user.create`, `user.update` |
| `/master/pengaturan-nik` | `master.pengaturan-nik.*` | `user.update` |
| `/master/roles` | `master.roles.*` | `role.read`, `role.create`, `role.update`, `role.delete` |
| `/master/gedung` | `master.gedung.*` | `gedung.read`, `gedung.create`, `gedung.update`, `gedung.delete` |
| `/master/line` | `master.line.*` | `line.read`, `line.create`, `line.update`, `line.delete` |
| `/master/shifts` | `master.shifts.*` | `shift.read`, `shift.create`, `shift.update`, `shift.delete` |
| `/master/shift-rotation` | `master.shift-rotation.*` | `shift_rotation.read`, `shift_rotation.create`, `shift_rotation.update`, `shift_rotation.assign` |
| `/master/kalender-jadwal` | `master.kalender-jadwal.index` | `shift_rotation.read` |
| `/mesin` | `mesin.*` | `mesin.read`, `mesin.create`, `mesin.update`, `mesin.delete` |
| `/system/audit-log` | `system.audit-log.*` | `audit.read` |

---

## Catatan Implementasi

Beberapa hal yang perlu diketahui saat mengembangkan atau mengoperasikan aplikasi:

1. **Penempatan line adalah kunci alur operasional.** Operator dan Leader Area membutuhkan penempatan aktif. Data Entry harus mengaturnya setelah membuat user.
2. **Archive user memakai permission `user.update`.** Permission `user.delete` ada di konfigurasi, tetapi route `master.users.destroy` menggunakan `access:user.update`.
3. **Archive mesin memakai permission `mesin.delete`.** Profile `maintenance_support` belum memilikinya. Tambahkan lewat role kustom bila fitur arsip mesin perlu diakses role tersebut.
4. **Preventive maintenance belum memiliki route/menu.** Permission `maintenance.read`, `maintenance.create`, dan `maintenance.complete` sudah tersedia dan diberikan ke profile Maintenance Support, tetapi belum ada controller/route yang mengimplementasikan alurnya.
5. **Status `selesai_perbaikan` belum dipakai oleh service.** Service perbaikan saat ini memetakan status pekerjaan `selesai` langsung ke `menunggu_verifikasi_selesai`.
6. **Notifikasi verifikasi awal ke Teknisi memakai nama role `Teknisi`.** Jika nama role diubah, penargetan notifikasi ke seluruh teknisi perlu disesuaikan.
7. **`wajib_ganti_password` menutup seluruh halaman.** `AccessMiddleware` mengalihkan semua halaman ke `/profile/password` sampai password diganti; hanya logout yang tetap terbuka.
8. **Konfirmasi password** (middleware `password.confirm`, berlaku 15 menit) dipasang pada tambah/impor/arsip user, reset password, serta tambah dan hapus role. Ganti role user, menonaktifkan user, dan mengubah izin role diperiksa di controller. Konfirmasi password saat mengambil tiket dilakukan secara khusus di form ambil laporan teknisi.
9. **Realtime membutuhkan konfigurasi Reverb.** Default `.env.example` menggunakan `BROADCAST_CONNECTION=log`, sehingga event tidak disiarkan ke client sampai konfigurasi diubah.
10. **Pilihan status pekerjaan `pending` dapat memutus alur.** `pending` hanya ada di `repair_statuses`, bukan di `report_statuses`. Jika teknisi memilihnya saat update, status laporan menjadi `pending`, lalu guard update (`diambil_teknisi`, `dalam_pengecekan`, `menunggu_sparepart`, `sedang_diperbaiki`, `perbaikan_ulang`) menolak update berikutnya dan form update tidak lagi tampil. Sementara itu laporan tetap dihitung sebagai laporan aktif sehingga mesin tidak bisa dilaporkan ulang. Perbaikan yang disarankan: hapus opsi `pending` dari form update teknisi atau petakan `pending` ke status laporan yang valid.
11. **Query bergantung pada MySQL/MariaDB.** Beberapa fitur memakai `FIELD()`, `TIMESTAMPDIFF()`, `TIME()`, dan `YEAR()` sehingga tidak portabel ke SQLite/PostgreSQL tanpa penyesuaian.

---

## Struktur Proyek Singkat

```text
README.md                   # Alur dan skenario per role
docs/
├── design.md               # Design system dan pola UI
└── prd.md                  # Kebutuhan produk as-built

app/
├── Events/                 # Event realtime (LaporanUpdated)
├── Exports/                # Export Excel (user, laporan)
├── Helpers/                # Helper tampilan (AvatarHelper)
├── Http/
│   ├── Controllers/        # Controller per domain
│   ├── Middleware/         # AccessMiddleware, RequirePassword
│   └── Requests/           # Form request validasi
├── Imports/                # Import user Excel
├── Models/                 # Model Eloquent
├── Notifications/          # Notifikasi laporan
├── Observers/              # Cache invalidation
├── Rules/                  # Aturan validasi (StrongPassword)
├── Services/
│   ├── Laporan/            # VerificationService, RepairService
│   ├── DashboardCacheService.php
│   └── ShiftRotationService.php
└── Support/                # AuditLogger, NikGenerator, Formatter

config/
└── laporin.php             # Permission, profile role, status, urgensi

database/
├── migrations/
└── seeders/
    └── DatabaseSeeder.php  # Role, shift, gedung, line, mesin, akun demo

resources/views/
├── auth/                   # Login, lupa password
├── ceo/                    # Analitik dan riwayat CEO
├── dashboard/              # Dashboard dinamis
├── laporan/                # Form, detail, timeline
├── leader/                 # Verifikasi dan pengalihan
├── master/                 # User, role, gedung, line, shift, rotasi
├── mesin/                  # Daftar, form, QR, arsip
├── notifications/          # Daftar notifikasi
├── profile/                # Profil dan ganti password
├── qr/                     # Halaman publik, scanner, manual
├── system/                 # Audit log
└── teknisi/                # Antrean teknisi

routes/
├── web.php                 # Seluruh route web
├── channels.php            # Channel broadcasting
└── console.php             # Perintah console
```

---

## Lisensi

Aplikasi ini menggunakan lisensi MIT mengikuti framework Laravel.
