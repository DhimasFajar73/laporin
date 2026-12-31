# LaporIN

Aplikasi web untuk melaporkan kerusakan mesin pabrik, memverifikasinya, mengatur perbaikannya, dan mencatat hasil produksi per shift.

| Dokumen | Isi |
|---|---|
| [`docs/prd.md`](docs/prd.md) | Kebutuhan fitur, aturan bisnis, hak akses lengkap, keterbatasan |
| [`docs/design.md`](docs/design.md) | Warna, komponen, dan pola tampilan |
| [`docs/agile-scrum.md`](docs/agile-scrum.md) | Backlog dan kriteria penerimaan |
| [`docs/backup-recovery.md`](docs/backup-recovery.md) | Backup dan pemulihan data |

## Fitur

- **Laporan kerusakan:** lampiran foto/PDF, verifikasi awal dan akhir oleh Leader, antrean teknisi, pengalihan teknisi, dan riwayat per mesin.
- **Operator:** check in/check out sesuai rotasi shift, dan input produksi per jam.
- **Hasil produksi:** rekap untuk Leader, dengan import data lama dan export Excel.
- **Mesin:** stiker QR, pemindai kamera, arsip, import, dan export.
- **Data master:** user, NIK otomatis, role dan hak akses, gedung, line, penempatan, shift, dan rotasi.
- **Pantauan:** dashboard per role, analitik CEO dengan export PDF/Excel, dan audit log.
- **Komunikasi:** pesan pribadi dan grup, notifikasi di aplikasi, serta Telegram, Web Push, dan WhatsApp (opsional).
- **Tampilan:** responsif di HP, tema gelap, ukuran teks, dan bahasa Inggris.
- **Halaman depan:** pengenalan produk dan demo semua role tanpa akun.

## Teknologi

Laravel 12 (PHP 8.2+), MySQL/MariaDB, Blade, Tailwind CSS 4, Alpine.js, Vite, dan Laravel Reverb. SQLite dipakai untuk tes otomatis dan ruang demo. PostgreSQL belum didukung.

## Instalasi

Butuh PHP 8.2+, Composer, Node.js, dan MySQL/MariaDB.

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Isi koneksi database di `.env` (bawaannya SQLite):

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laporin
DB_USERNAME=root
DB_PASSWORD=
```

```bash
php artisan migrate --seed
php artisan storage:link
npm install
npm run build
php artisan serve
```

Setelah menarik kode terbaru, jalankan `composer install`, `npm install`, `php artisan migrate`, dan `npm run build`.

### Proses pendukung

Jalankan masing-masing di terminal sendiri:

| Perintah | Kegunaan | Tanpa proses ini |
|---|---|---|
| `php artisan queue:work` | Mengirim notifikasi | Notifikasi menumpuk di tabel `jobs` |
| `php artisan reverb:start` | Pembaruan langsung; isi `REVERB_*` di `.env` | Dashboard baru berubah setelah dimuat ulang |
| `php artisan schedule:work` | Check out otomatis, menonaktifkan user yang keluar, membersihkan demo | Sesi dan user baru diperiksa saat halaman terkait dibuka |
| `php artisan telegram:poll` | Menautkan akun Telegram tanpa domain HTTPS. Di server HTTPS pakai `php artisan telegram:webhook`, cukup sekali | Akun Telegram tidak bisa ditautkan |
| `npm run dev` | Mengubah tampilan saat pengembangan | Pakai `npm run build` |

### Akun awal

`--seed` membuat enam akun dengan password `password`. Ganti password-nya sebelum aplikasi dipakai sungguhan.

| Role | NIK |
|---|---|
| Data Entry | `DE00001` |
| Operator | `OP00001` |
| Leader Area | `LE00001` |
| Teknisi | `TK00001` |
| Maintenance Support | `MS00001` |
| CEO | `CE00001` |

Akun ini belum punya penempatan line. Masuk dulu sebagai Data Entry, lalu tempatkan Operator, Leader, dan Teknisi di menu **Users**. Untuk check in, Operator juga harus masuk ke grup **Rotasi Shift**.

## Role

| Role | Tugas utama |
|---|---|
| Operator | Check in, mengisi produksi per jam, membuat dan merevisi laporan |
| Leader Area | Verifikasi awal dan akhir, mengalihkan teknisi, memantau hasil produksi |
| Teknisi | Mengambil laporan dari antrean dan mencatat perbaikan |
| Maintenance Support | Mengelola data mesin dan stiker QR |
| Data Entry | Mengelola user, role, penempatan, gedung, line, dan shift |
| CEO | Memantau analitik, export laporan, dan membaca audit log |

Data Entry bisa membuat role sendiri di menu **Role & Hak Akses**. Profil dan izinnya didefinisikan di [`config/laporin.php`](config/laporin.php). Mengarsipkan mesin butuh izin `mesin.delete`, yang tidak dimiliki role bawaan mana pun.

## Alur laporan

```mermaid
flowchart LR
    A[Operator melapor] --> B[Menunggu Verifikasi Leader]
    B -->|ditolak| C[Operator merevisi] --> B
    B -->|disetujui| D[Antrean teknisi]
    D -->|diambil| E[Dikerjakan teknisi]
    E --> F[Menunggu Verifikasi Selesai]
    F -->|ditolak| G[Perbaikan Ulang] --> F
    F -->|disetujui| H[Selesai]
```

Aturan yang paling sering ditanyakan:

- Satu mesin hanya boleh punya satu laporan berjalan. Laporan yang ditolak tidak mengunci mesin.
- Satu mesin hanya dipegang satu operator pada jam shift yang sama.
- Operator hanya bisa melapor dan check in di line penempatannya.
- Verifikasi akhir dilakukan Leader yang menyetujui verifikasi awal. Leader lain di line itu menggantikan bila ia sudah keluar atau pindah.
- Kondisi mesin menjadi rusak saat laporan disetujui, dan kembali Baik saat laporan selesai.
- Check in dibuka 60 menit sebelum shift dan ditutup 60 menit sesudah shift mulai. Sesi ditutup otomatis 30 menit setelah shift selesai.

## Server produksi

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan storage:link
npm ci
npm run build
php artisan optimize
php artisan queue:restart
```

- Isi `APP_ENV=production`, `APP_DEBUG=false`, dan `APP_URL` dengan alamat asli. Stiker QR memakai `APP_URL`, jadi tetapkan sebelum mencetak.
- **Simpan `APP_KEY` di tempat aman.** Isi pesan dienkripsi dengan kunci itu dan tidak bisa dibuka lagi bila hilang. Kalau harus menggantinya, pindahkan kunci lama ke `APP_PREVIOUS_KEYS`.
- Di hosting yang selalu memakai proxy (misalnya EthioDeploy), isi `TRUSTED_PROXIES=*`. Tanpanya, semua pengunjung terbaca memakai satu alamat IP, sehingga batas percobaan login dan form terpakai bersama. Jangan diisi `*` kalau server bisa diakses langsung.
- Ulangi `php artisan optimize` setiap kali kode atau `.env` berubah. Di Windows dengan Apache langkah ini wajib, karena tanpanya permintaan yang bersamaan sesekali gagal.
- Kalau hosting menghapus `storage/app` setiap deploy (misalnya EthioDeploy), isi `UNGGAHAN_S3=true` dan `AWS_*` supaya foto profil dan lampiran disimpan di bucket S3 privat, lalu periksa dengan `php artisan penyimpanan:cek`. Isi juga `SESSION_DRIVER=database` supaya orang tidak keluar setiap deploy.
- Aktifkan OPcache dan pakai `memory_limit` minimal 256M untuk export Excel yang besar.
- Biarkan `queue:work` dan `reverb:start` selalu berjalan, dan pasang cron:

```cron
* * * * * cd /path/to/laporin && php artisan schedule:run >> /dev/null 2>&1
```

### Halaman depan dan demo

| Isi `.env` | Kegunaan |
|---|---|
| `SITUS_DEMO` | `true` atau `false`. Bila kosong, demo hanya menyala saat `APP_ENV=local` |
| `SITUS_SANDI` | Password halaman `/tim`, tempat membaca masukan dan permintaan demo. Bila kosong, halamannya tertutup |
| `SITUS_MAKS_RUANG` | Batas ruang demo yang terbuka bersamaan (bawaan 200) |

Setiap pengunjung demo memakai database SQLite sendiri di `storage/app/demo`, terpisah dari data perusahaan.

## Pengembangan

```bash
php artisan test         # semua tes, memakai SQLite di memori
php artisan route:list   # daftar alamat dan izinnya
php artisan https:lokal  # HTTPS di jaringan lokal, untuk mencoba kamera di HP
```

- `https:lokal` hanya untuk Windows dengan Laragon dan `APP_ENV=local`. Jalankan `php artisan serve --host=0.0.0.0` lebih dulu, lalu buka alamat yang ditampilkannya di HP.
- Teks baru di tampilan perlu ditambahkan ke `resources/js/kamus-en.json` supaya ikut diterjemahkan.
- Logika laporan ada di `app/Services/Laporan`, shift di `app/Services`, dan aturan bersama di `app/Support`.

## Lisensi

MIT.
