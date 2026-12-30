# PRD — LaporIN

**Sistem Monitoring dan Pelaporan Kerusakan Infrastruktur Industri**

| Properti | Nilai |
|---|---|
| Nama produk | LaporIN |
| Versi dokumen | 1.1 |
| Tanggal | 30 Desember 2026 (versi 1.0: 13 Desember 2026) |
| Status | **As-built** — mendokumentasikan fitur yang sudah berjalan di kode |
| Pemilik produk | Operasional pabrik / tim internal LaporIN |
| Sumber acuan | `routes/web.php`, `config/laporin.php`, controller, service, model, migration, view |
| Dokumen terkait | [`README.md`](../README.md) (instalasi dan ringkasan), [`design.md`](design.md) (design system), [`agile-scrum.md`](agile-scrum.md) (backlog dan DoD) |
| Bahasa produk | Indonesia (bawaan) dan Inggris |

> Dokumen ini adalah **product requirements as-built**. Isinya menjelaskan kebutuhan produk sebagaimana sudah diimplementasikan, bukan rencana fitur yang belum ada. Setiap kebutuhan diberi status:
>
> - **Ada** — sudah berjalan end-to-end.
> - **Sebagian** — tersedia dengan batasan atau belum lengkap.
> - **Belum** — tercantum sebagai permission/rencana, tetapi belum memiliki alur.
>
> Prioritas: **P0** inti operasional, **P1** penting, **P2** pendukung.

---

## Daftar Isi

- [1. Ringkasan Produk](#1-ringkasan-produk)
- [2. Pengguna dan Peran](#2-pengguna-dan-peran)
- [3. Ruang Lingkup](#3-ruang-lingkup)
- [4. Perjalanan Pengguna Utama](#4-perjalanan-pengguna-utama)
- [5. Kebutuhan Fungsional](#5-kebutuhan-fungsional)
- [6. Siklus Status Laporan](#6-siklus-status-laporan)
- [7. Aturan Bisnis](#7-aturan-bisnis)
- [8. Hak Akses](#8-hak-akses)
- [9. Kebutuhan Non-Fungsional](#9-kebutuhan-non-fungsional)
- [10. Data dan Integrasi](#10-data-dan-integrasi)
- [11. Batasan dan Keterbatasan Diketahui](#11-batasan-dan-keterbatasan-diketahui)
- [12. Kriteria Penerimaan](#12-kriteria-penerimaan)
- [13. Backlog dan Rekomendasi](#13-backlog-dan-rekomendasi)
- [14. Glosarium](#14-glosarium)

---

## 1. Ringkasan Produk

### 1.1 Masalah

Pelaporan kerusakan mesin di area produksi umumnya dilakukan lewat pesan singkat, buku catatan, atau lisan. Akibatnya:

- Laporan tidak memiliki nomor acuan sehingga sulit dilacak.
- Leader tidak punya antrean verifikasi yang jelas.
- Teknisi tidak tahu tiket mana yang menjadi tanggung jawabnya.
- Riwayat perbaikan, sparepart, dan keputusan verifikasi tidak terdokumentasi.
- Pimpinan tidak mendapat gambaran tren kerusakan per gedung, line, atau mesin.
- Tidak ada jejak audit saat terjadi sengketa atau evaluasi kinerja.

### 1.2 Solusi

LaporIN menyatukan seluruh siklus kerusakan mesin dalam satu aplikasi web:

1. **Pelaporan** — Operator membuat tiket dengan nomor unik, deskripsi, urgensi, dan lampiran.
2. **Verifikasi berjenjang** — Leader Area menyetujui atau menolak laporan yang masuk, dari line mana pun.
3. **Perbaikan** — Teknisi mengambil tiket, memperbarui status pekerjaan, mencatat tindakan dan sparepart.
4. **Verifikasi akhir** — Leader memverifikasi hasil perbaikan sebelum tiket dinyatakan selesai.
5. **Monitoring** — Dashboard per peran, analitik global, riwayat, dan ekspor PDF/Excel.
6. **Akses lapangan** — QR Code pada mesin membuka informasi mesin dan jalur cepat pelaporan.
7. **Tata kelola** — Manajemen user, role, master data, rotasi shift, notifikasi, dan audit log.
8. **Produksi dan komunikasi** — Data mesin per jam, rekap hasil produksi untuk Leader, dan pesan antar pengguna.

### 1.3 Tujuan Produk

| ID | Tujuan | Indikator keberhasilan |
|---|---|---|
| G1 | Mempercepat pelaporan kerusakan | Operator dapat mengirim tiket dalam < 2 menit; setiap tiket punya nomor unik. |
| G2 | Menjamin verifikasi berjenjang | Tidak ada perbaikan yang dimulai tanpa persetujuan Leader. |
| G3 | Menjaga akuntabilitas perbaikan | Setiap perubahan status memiliki aktor, waktu, dan catatan di riwayat/audit. |
| G4 | Memberi visibilitas ke pimpinan | CEO dapat memfilter dan mengekspor laporan per periode, gedung, line, status, dan urgensi. |
| G5 | Menertibkan data master | User, mesin, line, gedung, shift, dan role dikelola dalam satu sumber data. |
| G6 | Menghubungkan fisik dan digital | QR pada mesin mengarah ke halaman informasi mesin yang aman dan tercatat. |

### 1.4 Non-Goals

| ID | Di luar cakupan | Alasan |
|---|---|---|
| N1 | Aplikasi mobile native (Android/iOS) | Aplikasi web responsif sudah memenuhi kebutuhan lapangan. |
| N2 | Mode offline penuh | Semua aksi memerlukan koneksi ke server. |
| N3 | Pelaporan oleh tamu tanpa login | Guest hanya dapat melihat informasi mesin; pelaporan wajib akun. |
| N4 | Modul preventive maintenance | Permission sudah terdaftar, tetapi route, menu, dan UI belum ada. |
| N5 | Reset password mandiri / lupa password | User mengirim permintaan dari halaman login; reset tetap dilakukan Data Entry melalui menu user. |
| N6 | Integrasi ERP, IoT sensor, atau mesin ABSENSI | Belum ada integrasi eksternal. |
| N7 | Multi-tenant / multi-perusahaan | Satu instalasi untuk satu organisasi. |
| N8 | Approval berlapis lebih dari dua tingkat | Hanya verifikasi awal dan verifikasi akhir. |

---

## 2. Pengguna dan Peran

### 2.1 Ringkasan persona

| Peran | Token profil | Tugas utama | Kebutuhan utama | Cakupan data |
|---|---|---|---|---|
| **Operator Production** | `operator` | Melaporkan kerusakan mesin di line penempatannya | Form cepat, status tiket, riwayat, QR | Laporan miliknya |
| **Leader Area** | `leader_area` | Memverifikasi laporan dan hasil perbaikan | Antrean verifikasi, konteks line, catatan keputusan | Verifikasi awal: semua line. Dashboard, pengalihan, dan urgensi: line yang dibina |
| **Teknisi** | `teknisi` | Mengambil dan mengerjakan tiket perbaikan | Antrean prioritas, form update, riwayat pekerjaan | Antrean dari semua line dan tiket yang ditangani |
| **Maintenance Support** | `maintenance_support` | Mengelola data mesin dan kondisi aset | Daftar mesin, kondisi, QR, mesin perlu perhatian | Seluruh mesin |
| **Data Entry** | `data_entry` | Mengelola data master dan akun | CRUD user/role/gedung/line/shift, rotasi, NIK, audit | Seluruh master data |
| **CEO / Supervisor** | `ceo` | Memantau kinerja dan tren kerusakan | Analitik, filter, riwayat, ekspor | Seluruh laporan |
| **Guest** | — | Melihat informasi mesin dari QR | Info mesin, login untuk melapor | Satu mesin per token |

### 2.2 Kebutuhan per persona

**Operator**

- Ingin melapor tanpa mengingat kode line; line otomatis mengikuti mesin.
- Ingin tahu apakah laporannya disetujui, ditolak, atau sedang dikerjakan.
- Ingin memperbaiki laporan yang ditolak tanpa membuat tiket baru.

**Leader Area**

- Ingin laporan pada line yang menjadi tanggung jawabnya tampil lebih dulu.
- Ingin menyetujui dengan menetapkan urgensi final.
- Ingin menolak dengan alasan yang jelas agar Operator dapat memperbaiki.
- Ingin mengalihkan tiket ke teknisi lain saat teknisi sebelumnya berhalangan.
- Ingin memverifikasi akhir sebelum tiket ditutup.

**Teknisi**

- Ingin antrean yang sudah terurut prioritas (urgensi, line, shift).
- Ingin mengambil tiket dengan konfirmasi password agar tidak salah ambil.
- Ingin mencatat tindakan, sparepart, dan waktu kerja.
- Ingin melihat tiket yang pernah ia tangani.

**Maintenance Support**

- Ingin daftar mesin dengan kondisi dan lokasi.
- Ingin menambah dan memperbarui data mesin.
- Ingin mengunduh/mencetak QR dan meregenerasinya bila perlu.

**Data Entry**

- Ingin mengelola akun, role, dan penempatan line.
- Ingin mengimpor user secara massal dan membagikan password sementara.
- Ingin mengatur prefix NIK dan rotasi shift.
- Ingin menelusuri aktivitas sistem lewat audit log.

**CEO / Supervisor**

- Ingin angka ringkas: total, diproses, selesai, ditolak.
- Ingin tren dan peringkat mesin/line bermasalah.
- Ingin mengekspor laporan untuk rapat atau audit.

---

## 3. Ruang Lingkup

### 3.1 Modul yang tersedia

| Modul | Status | Ringkasan |
|---|---|---|
| Autentikasi & sesi | **Ada** | Login NIK, lockout, remember me, wajib ganti password, konfirmasi password. |
| Dashboard dinamis | **Ada** | Widget berbasis permission dan cakupan data per peran. |
| Pelaporan kerusakan | **Ada** | Buat, revisi, riwayat, detail, lampiran, QR entry. |
| Verifikasi Leader | **Ada** | Verifikasi awal, verifikasi akhir, perubahan urgensi, riwayat verifikasi. |
| Perbaikan Teknisi | **Ada** | Antrean, ambil tiket, update pekerjaan, riwayat. |
| Pengalihan teknisi | **Ada** | Handover oleh Leader dengan alasan dan notifikasi. |
| Mesin & QR | **Ada** | CRUD mesin, arsip/pulihkan, QR generate/unduh/cetak/regenerasi, scanner. |
| Master user & role | **Ada** | CRUD, penempatan line, reset password, import/export, arsip. |
| Master gedung/line/shift | **Ada** | CRUD. |
| Rotasi shift | **Ada** | Jadwal rotasi, anggota, kalender 7 hari, "Jadwal Saya". |
| Operator shift | **Ada** | Check in/out, data mesin per jam, riwayat penggunaan mesin. |
| Hasil produksi | **Ada** | Rekap untuk Leader, import, dan ekspor Excel. |
| Riwayat kerusakan mesin | **Ada** | Mesin yang paling sering rusak dan rincian perbaikannya. |
| Pesan | **Ada** | Percakapan pribadi dan grup, lampiran, pencarian. |
| Notifikasi | **Ada** | Notifikasi database, dropdown topbar, halaman notifikasi, realtime toast. Telegram, Web Push, dan WhatsApp opsional. |
| Audit log | **Ada** | Pencatatan aksi, filter, detail before/after, ekspor CSV. |
| Analitik & ekspor | **Ada** | Dashboard CEO, laporan & analitik, riwayat, PDF, Excel. |
| Profil | **Ada** | Data pribadi, foto, ganti password, kanal notifikasi. |
| Tampilan | **Ada** | Tema, ukuran teks, latar, animasi, dan bahasa per perangkat. |
| Halaman depan dan demo | **Ada** | Landing page, demo per role, form kontak dan masukan. |
| Preventive maintenance | **Belum** | Permission ada, route/menu/UI belum. |

### 3.2 Platform

- Aplikasi web server-rendered (Laravel Blade) dengan peningkatan Alpine.js dan JavaScript sendiri. Grafik digambar sebagai HTML dan SVG tanpa pustaka.
- Target perangkat: desktop, tablet, dan ponsel modern.
- Kamera QR memerlukan HTTPS atau `localhost`.
- Zona waktu aplikasi: `Asia/Jakarta`.
- Basis data: MySQL. Test otomatis dan ruang demo memakai SQLite.

---

## 4. Perjalanan Pengguna Utama

### 4.1 Alur bahagia (happy path)

```text
Operator                 Leader Area              Teknisi                 Leader Area
   │                         │                       │                       │
   ├─ Buat laporan ─────────▶│                       │                       │
   │  status: menunggu       │                       │                       │
   │  verifikasi leader      ├─ Setujui + urgensi ──▶│                       │
   │                         │  status: disetujui    │                       │
   │                         │                       ├─ Ambil tiket ────────▶│
   │                         │                       │  status: diambil      │
   │                         │                       ├─ Update pekerjaan    │
   │                         │                       │  ... → selesai        │
   │                         │                       │  menunggu verifikasi  │
   │                         │◀──────────────────────┤  selesai              │
   │                         ├─ Verifikasi akhir ────┼──────────────────────▶│
   │◀─ Notifikasi selesai ───┤  status: selesai      │                       │
```

### 4.2 Alur penolakan dan revisi

1. Leader menolak laporan dengan catatan.
2. Status menjadi `ditolak_leader`; mesin tidak lagi terkunci dan boleh dilaporkan lagi.
3. Operator membuka riwayat, mengedit laporan, lalu mengirim ulang.
4. Status kembali ke `menunggu_verifikasi_leader` dan Leader menerima notifikasi. Kirim ulang ditolak bila mesin itu sudah punya laporan lain yang berjalan.

### 4.3 Alur perbaikan ulang

1. Teknisi menandai pekerjaan selesai; status menjadi `menunggu_verifikasi_selesai`.
2. Leader menolak hasil verifikasi akhir.
3. Status menjadi `perbaikan_ulang` dan tiket kembali ke teknisi yang sama.
4. Teknisi memperbarui pekerjaan; status dapat kembali ke `menunggu_verifikasi_selesai`.

### 4.4 Alur QR

1. Pengguna memindai QR pada mesin atau membuka `/scan`.
2. Sistem membuka halaman informasi mesin tanpa sidebar.
3. Guest melihat info dan diarahkan login untuk melapor. Jika mesin masih memiliki laporan berjalan, guest langsung diberi tahu status dan waktunya.
4. User dengan `laporan.create` dapat langsung membuat laporan untuk mesin tersebut.
5. Setiap pemindaian dan pencarian manual dicatat di `qr_scan_logs`.

---

## 5. Kebutuhan Fungsional

### 5.1 Autentikasi dan Sesi

| ID | Kebutuhan | Prioritas | Status | Catatan / kriteria penerimaan |
|---|---|---|---|---|
| FR-AUTH-01 | Login menggunakan NIK dan password | P0 | Ada | NIK dinormalisasi uppercase dan spasi dihapus; pencarian tidak peka huruf besar/kecil. |
| FR-AUTH-02 | Opsi **Ingat saya** | P1 | Ada | Menggunakan remember token Laravel. |
| FR-AUTH-03 | Tolak akun nonaktif | P0 | Ada | Pesan jelas; tidak membuat sesi. |
| FR-AUTH-04 | Nonaktifkan akun otomatis bila tanggal keluar telah lewat | P1 | Ada | `deactivateIfEmploymentExpired()` dipanggil saat login dan dicatat ke audit. |
| FR-AUTH-05 | Paksa ganti password bila `wajib_ganti_password` | P1 | Ada | Semua halaman dialihkan ke halaman ganti password sampai password diganti. |
| FR-AUTH-06 | Batasi percobaan login | P0 | Ada | Maksimal 5 percobaan per menit per pasangan NIK dan IP; halaman menampilkan hitung mundur. |
| FR-AUTH-07 | Logout aman | P0 | Ada | Sesi diinvalidasi dan token diperbarui. |
| FR-AUTH-08 | Konfirmasi ulang password untuk aksi sensitif | P1 | Ada | Popup konfirmasi, berlaku 15 menit, terkunci 60 detik setelah 3 kali salah. |
| FR-AUTH-09 | Reset password oleh administrator | P0 | Ada | Data Entry mengisi password sementara; user wajib menggantinya. |
| FR-AUTH-10 | Permintaan lupa password dari halaman login | P2 | Ada | User mengisi NIK; Data Entry mendapat notifikasi, memastikan identitas, lalu mereset password. Respons sama untuk NIK terdaftar maupun tidak. Reset mandiri via email belum ada. |

### 5.2 Dashboard

| ID | Kebutuhan | Prioritas | Status | Catatan / kriteria penerimaan |
|---|---|---|---|---|
| FR-DASH-01 | Dashboard menyesuaikan permission | P0 | Ada | Setiap widget diperiksa dengan `hasPermission`. |
| FR-DASH-02 | Statistik laporan sesuai cakupan | P0 | Ada | Operator: miliknya; Leader: line binaan; Teknisi: line penempatan; CEO: semua; Data Entry: statistik master. |
| FR-DASH-03 | Filter tanggal untuk tren/status | P1 | Ada | `start_date` dan `end_date`; tren dibatasi maksimal 31 hari. |
| FR-DASH-04 | Ekstra khusus Leader | P1 | Ada | Line binaan, alert prioritas Tinggi/Kritis, aktivitas verifikasi 7 hari, rata-rata waktu verifikasi. |
| FR-DASH-05 | Aksi cepat sesuai izin | P2 | Ada | Tambah user/role/gedung/line/shift/mesin, buat laporan, verifikasi, antrean, analitik. |
| FR-DASH-06 | Daftar laporan terbaru | P1 | Ada | 8 baris terbaru sesuai cakupan. |
| FR-DASH-07 | Statistik mesin perlu perhatian | P1 | Ada | Hanya untuk pemegang `dashboard.machines_attention`; ringkasan kondisi mesin. |
| FR-DASH-08 | Pembaruan realtime | P2 | Ada | Event `LaporanUpdated` memicu pengambilan ulang isi dashboard (debounce 400 ms); hanya kartu dan grafik yang berubah yang diganti. Juga memunculkan toast. Memerlukan Reverb. |
| FR-DASH-09 | Dashboard terpisah per role | P2 | **Sebagian** | Satu view dinamis dipakai untuk semua peran; tidak ada view dashboard terpisah per role. Variasi tampilan ditangani lewat kondisi permission dan flag `isLeader`. |

### 5.3 Pelaporan Kerusakan

| ID | Kebutuhan | Prioritas | Status | Catatan / kriteria penerimaan |
|---|---|---|---|---|
| FR-REP-01 | Buat laporan baru | P0 | Ada | Form: mesin, produk yang sedang dikerjakan (opsional, maksimal 150 karakter), deskripsi, urgensi, lampiran. Line diturunkan dari mesin. |
| FR-REP-02 | Batasi mesin sesuai penempatan | P0 | Ada | Mesin yang dapat dipilih hanya dari `operatorLines` pengguna; line di luar penempatan menghasilkan 403. |
| FR-REP-03 | Validasi deskripsi | P0 | Ada | Wajib, 10–2000 karakter. |
| FR-REP-04 | Validasi urgensi | P0 | Ada | Salah satu dari `rendah`, `sedang`, `tinggi`, `kritis`. |
| FR-REP-05 | Lampiran | P1 | Ada | Maksimal 10 file; 5 MB per file; `jpg`, `jpeg`, `png`, `pdf`, `webp`. Disimpan di disk `public`. |
| FR-REP-06 | Nomor tiket unik | P0 | Ada | Format `LPN-YYYYMMDDHHmmss-XXX`; diulang bila bentrok. |
| FR-REP-07 | Satu laporan aktif per mesin | P0 | Ada | Ditolak bila masih ada laporan dengan status selain `selesai` dan `ditolak_leader`. |
| FR-REP-08 | Notifikasi ke Leader | P0 | Ada | Leader pada line terkait; bila tidak ada, fallback ke semua pemegang `laporan.verify`. |
| FR-REP-09 | Riwayat laporan | P0 | Ada | Pencarian serta filter tahap, status, dan urgensi. |
| FR-REP-10 | Detail laporan | P0 | Ada | Info mesin/line/gedung, pelapor, deskripsi, lampiran, timeline verifikasi dan perbaikan. |
| FR-REP-11 | Revisi laporan ditolak | P0 | Ada | Hanya pelapor dan hanya status `ditolak_leader`; setelah simpan status kembali ke `menunggu_verifikasi_leader`. Nomor tiket dan tanggal lapor tidak berubah. |
| FR-REP-12 | Pelaporan dari QR | P1 | Ada | Membuka form dengan mesin terpilih; tetap divalidasi terhadap penempatan. |
| FR-REP-13 | Pelaporan oleh guest | P2 | **Belum** | Guest diarahkan login. |

### 5.4 Verifikasi Leader

| ID | Kebutuhan | Prioritas | Status | Catatan / kriteria penerimaan |
|---|---|---|---|---|
| FR-VER-01 | Daftar laporan untuk diverifikasi | P0 | Ada | Leader dapat melakukan verifikasi awal untuk laporan dari semua line, juga tanpa penempatan aktif. Daftar hanya memuat laporan yang boleh ia buka (lihat BR-07); line penempatannya tampil lebih dulu. |
| FR-VER-02 | Filter antrean verifikasi | P1 | Ada | Pencarian, gedung, line, status, sort prioritas/status/urgensi/terbaru. |
| FR-VER-03 | Setujui laporan | P0 | Ada | Wajib menetapkan urgensi final; status `disetujui_leader`. |
| FR-VER-04 | Tolak laporan | P0 | Ada | Wajib catatan; status `ditolak_leader`; urgensi tidak berubah. |
| FR-VER-05 | Notifikasi hasil verifikasi | P0 | Ada | Pelapor selalu diberi notifikasi; saat disetujui, semua teknisi terkait diberi notifikasi antrean. |
| FR-VER-06 | Verifikasi akhir | P0 | Ada | Dari `menunggu_verifikasi_selesai`; setujui → `selesai`, tolak → `perbaikan_ulang`. Dilakukan Leader yang menyetujui verifikasi awal; semua Leader di line laporan boleh menggantikan bila ia nonaktif, keluar, ganti role, atau pindah dari line itu. |
| FR-VER-07 | Ubah urgensi | P1 | Ada | Dapat dilakukan Leader pada laporan di line-nya. |
| FR-VER-08 | Riwayat verifikasi | P1 | Ada | Hanya laporan yang pernah diverifikasi Leader yang login; filter jenis verifikasi. |
| FR-VER-09 | Pengalihan teknisi | P1 | Ada | Lihat FR-HAND. |
| FR-VER-10 | Verifikasi tanpa penempatan line | P2 | Ada | Verifikasi awal tidak memerlukan `leader_lines`. Pengalihan teknisi dan ubah urgensi tetap memerlukannya; seeder tidak membuat penempatan. |

### 5.5 Perbaikan Teknisi

| ID | Kebutuhan | Prioritas | Status | Catatan / kriteria penerimaan |
|---|---|---|---|---|
| FR-FIX-01 | Antrean teknisi | P0 | Ada | Menampilkan semua tiket `disetujui_leader` dari semua line dan tiket yang ditangani. Line penempatan aktif tampil lebih dulu; tersedia filter dan sort prioritas. |
| FR-FIX-02 | Ambil tiket | P0 | Ada | Hanya status `disetujui_leader`; wajib password akun; tiket belum boleh punya teknisi aktif. |
| FR-FIX-03 | Kunci kepemilikan tiket | P0 | Ada | Setelah diambil, `id_teknisi_aktif` diisi; teknisi lain tidak dapat memperbarui (403). |
| FR-FIX-04 | Update pekerjaan | P0 | Ada | Field: status pekerjaan, tindakan, sparepart, waktu mulai/selesai, catatan. Tindakan wajib saat status Selesai. |
| FR-FIX-05 | Validasi waktu | P1 | Ada | Waktu selesai tidak boleh lebih awal dari waktu mulai. |
| FR-FIX-06 | Status pekerjaan | P0 | Ada | Yang bisa dipilih teknisi: `dalam_pengecekan`, `menunggu_sparepart`, `sedang_diperbaiki`, `selesai`. `pending` hanya dicatat sistem di riwayat saat tiket diambil atau dialihkan. |
| FR-FIX-07 | Selesai → verifikasi akhir | P0 | Ada | Status pekerjaan `selesai` dipetakan ke `menunggu_verifikasi_selesai`. |
| FR-FIX-08 | Riwayat perbaikan | P0 | Ada | Setiap update membuat baris `riwayat_perbaikan`; tampil di timeline detail. |
| FR-FIX-09 | Riwayat laporan teknisi | P1 | Ada | Menampilkan tiket yang pernah ditangani teknisi. |
| FR-FIX-10 | Ambil tiket tanpa password valid | P0 | Ada | Ditolak; tidak ada perubahan status. |

### 5.6 Pengalihan Teknisi

| ID | Kebutuhan | Prioritas | Status | Catatan / kriteria penerimaan |
|---|---|---|---|---|
| FR-HAND-01 | Leader dapat mengalihkan tiket | P1 | Ada | Status yang diizinkan: `diambil_teknisi`, `dalam_pengecekan`, `menunggu_sparepart`, `sedang_diperbaiki`, `perbaikan_ulang`. |
| FR-HAND-02 | Pilih teknisi pengganti | P1 | Ada | Harus teknisi aktif dengan `laporan.repair`; tidak boleh teknisi yang sama. |
| FR-HAND-03 | Alasan pengalihan wajib | P1 | Ada | Dicatat pada `pengalihan_teknisi`. |
| FR-HAND-04 | Notifikasi | P1 | Ada | Teknisi baru, teknisi lama, dan pelapor menerima notifikasi. |
| FR-HAND-05 | Jejak audit | P1 | Ada | Perubahan dicatat di audit log dan tampil di detail laporan. |
| FR-HAND-06 | Pengalihan lintas line | P2 | Ada | Teknisi pengganti boleh dari semua line dan tidak perlu penempatan. Leader yang mengalihkan harus punya penempatan aktif pada line laporan. |
| FR-HAND-07 | Teknisi berhenti di tengah pekerjaan | P1 | Ada | Bila teknisi dinonaktifkan, masa kerjanya berakhir, atau rolenya diganti, Leader di line laporan dikabari untuk mengalihkannya, dan laporannya ditandai di daftar Pengalihan Teknisi. |

### 5.7 Mesin dan QR

| ID | Kebutuhan | Prioritas | Status | Catatan / kriteria penerimaan |
|---|---|---|---|---|
| FR-MACH-01 | Daftar mesin | P0 | Ada | Filter pencarian (kode/nama/line) dan kondisi; pagination dengan go-to-page. |
| FR-MACH-02 | Tambah/edit mesin | P0 | Ada | Kode mesin unik, nama, line, kondisi, tanggal instalasi. Kondisi juga mengikuti laporan: disetujui → Rusak Berat (urgensi tinggi/kritis) atau Rusak Ringan (rendah/sedang), selesai → Baik. |
| FR-MACH-03 | Arsip dan pulihkan mesin | P1 | Ada | Arsip memerlukan `mesin.delete`; daftar arsip dapat dipulihkan. Mesin dengan laporan yang belum selesai tidak bisa diarsipkan. |
| FR-MACH-04 | QR otomatis | P0 | Ada | Setiap mesin baru memperoleh `qr_token` UUID bila belum ada. |
| FR-MACH-05 | Tampilkan dan unduh QR | P1 | Ada | Gambar QR dirender di halaman edit; tersedia **Unduh PNG** dan **Cetak QR**. |
| FR-MACH-06 | Regenerasi QR | P1 | Ada | Token baru dibuat; QR lama tidak berlaku; ada konfirmasi. |
| FR-MACH-07 | Halaman publik QR | P0 | Ada | Menampilkan kode, nama, line, gedung, dan kondisi, serta status dan waktu laporan yang masih berjalan (tanpa nomor tiket, pelapor, teknisi, atau isi laporan). |
| FR-MACH-08 | Aksi dari halaman QR | P1 | Ada | **Laporkan Kerusakan** bila punya `laporan.create`; **Edit Data Mesin** bila punya `mesin.update`; guest diarahkan login. |
| FR-MACH-09 | Scanner kamera | P1 | Ada | `/scan` memakai kamera belakang, tombol mulai/berhenti, retry, dan input kode manual. |
| FR-MACH-10 | Log pemindaian | P1 | Ada | Setiap scan dan lookup manual dicatat di `qr_scan_logs`. |
| FR-MACH-11 | Hapus permanen mesin | P2 | **Belum** | Yang tersedia hanya arsip (soft delete). |
| FR-MACH-12 | Import dan ekspor mesin | P1 | Ada | File Excel/CSV atau data tempelan, diperiksa sebelum disimpan. Kode yang sudah ada diperbarui (`mesin.update`). Ekspor mengikuti filter. |
| FR-MACH-13 | Riwayat kerusakan mesin | P1 | Ada | Mesin yang paling sering rusak dalam 7 hari, 30 hari, 3 bulan, atau 1 tahun, dengan filter gedung dan rincian perbaikan. Memerlukan `mesin.read`. |

### 5.8 Master Data

| ID | Kebutuhan | Prioritas | Status | Catatan / kriteria penerimaan |
|---|---|---|---|---|
| FR-MST-01 | Manajemen user | P0 | Ada | Daftar, tambah, edit, arsip, pulihkan; filter pencarian/role/status. |
| FR-MST-02 | Penempatan line | P0 | Ada | Satu user dapat memiliki beberapa penempatan sesuai role; dapat ditambah, diubah, dihapus. |
| FR-MST-03 | Reset password | P0 | Ada | Administrator mengetik password sementara dan memberikannya langsung; tidak ditampilkan lagi setelah disimpan. Password yang dibuat otomatis saat import tampil di halaman Users sampai daftarnya dihapus. |
| FR-MST-04 | Import user | P1 | Ada | Unggah Excel/CSV atau tempel data; diperiksa sebelum disimpan. Baris yang belum lengkap disimpan sementara untuk dilengkapi. |
| FR-MST-05 | Export user | P1 | Ada | Unduh data user sesuai filter. |
| FR-MST-06 | Pengaturan NIK | P1 | Ada | Prefix dan jumlah digit; NIK baru mengikuti pola. |
| FR-MST-07 | Role dan hak akses | P0 | Ada | CRUD role, pilih profil akses dan permission granular, role terkunci tidak dapat diubah. |
| FR-MST-08 | Master gedung | P0 | Ada | CRUD; relasi ke line. |
| FR-MST-09 | Master line produksi | P0 | Ada | CRUD; relasi ke gedung. |
| FR-MST-10 | Master shift | P0 | Ada | CRUD; nama, jam, warna, status aktif. |
| FR-MST-11 | Validasi hapus master | P1 | Ada | Relasi yang masih dipakai dibatasi (restrict) dan ditangani dengan pesan error. |
| FR-MST-12 | Hapus user permanen | P2 | **Belum** | User dinonaktifkan/diarsipkan, bukan dihapus permanen. |

### 5.9 Rotasi Shift

| ID | Kebutuhan | Prioritas | Status | Catatan / kriteria penerimaan |
|---|---|---|---|---|
| FR-ROT-01 | Buat jadwal rotasi | P1 | Ada | Nama, interval hari, hari libur, urutan shift, tanggal mulai, status aktif. |
| FR-ROT-02 | Kelola anggota | P1 | Ada | Tambah/hapus user pada jadwal rotasi. Satu user hanya boleh berada di satu grup rotasi aktif. |
| FR-ROT-03 | Kalender jadwal | P1 | Ada | Menampilkan jadwal 7 hari ke depan dengan filter. |
| FR-ROT-04 | Jadwal Saya | P1 | Ada | Semua user login dapat melihat shift hari ini, statistik 7 hari, dan timeline. |
| FR-ROT-05 | Empty state jadwal | P2 | Ada | Bila user belum terdaftar, tampil penjelasan dan langkah berikutnya. |

### 5.9.1 Operator Shift (Check In / Check Out)

| ID | Kebutuhan | Prioritas | Status | Catatan / kriteria penerimaan |
|---|---|---|---|---|
| FR-OPR-01 | Halaman check in | P0 | Ada | Menampilkan shift aktif dari rotasi, jendela check in, dan shift terdekat. |
| FR-OPR-02 | Check in | P0 | Ada | Mencatat `check_in_at` aktual, shift, dan mesin pilihan; membekukan waktu shift pada sesi. |
| FR-OPR-03 | Jendela check in | P0 | Ada | Dibuka 60 menit sebelum shift, ditutup 60 menit setelah shift dimulai atau saat shift selesai. |
| FR-OPR-04 | Pemilihan mesin saat check in | P0 | Ada | Dropdown hanya berisi mesin pada line penempatan aktif operator; mesin wajib dipilih. |
| FR-OPR-05 | Blokir tanpa penempatan/rotasi | P0 | Ada | Check in ditolak bila tidak ada penempatan line, rotasi aktif, atau mesin pada line tersebut. |
| FR-OPR-06 | Satu sesi aktif | P0 | Ada | Check in ganda pada shift dan mesin yang sama idempoten; sesi aktif lain menolak check in baru. |
| FR-OPR-07 | Check out manual | P0 | Ada | Menutup sesi, mengisi `check_out_at`, status `selesai`, jenis `manual`. |
| FR-OPR-08 | Toleransi 30 menit | P0 | Ada | `batas_check_out_at` = jam selesai shift + 30 menit. |
| FR-OPR-09 | Check out otomatis | P0 | Ada | Command `operator:auto-checkout` tiap menit; juga diperiksa lazy saat halaman diakses. |
| FR-OPR-10 | Blokir input setelah sesi tutup | P0 | Ada | Middleware `operator.session` dan pengecekan service menolak input data mesin. |
| FR-OPR-11 | Data mesin per jam | P0 | Ada | Produksi, reject, kondisi, catatan; mesin mengikuti pilihan saat check in; unik per sesi + mesin + jam. |
| FR-OPR-12 | Slot jam | P0 | Ada | Slot dihitung dari jam mulai shift; slot belum dimulai tidak bisa dipilih. |
| FR-OPR-13 | Shift lintas hari | P0 | Ada | Jam selesai ≤ jam mulai dianggap berakhir pada hari berikutnya. |
| FR-OPR-14 | Edit data selama sesi aktif | P1 | Ada | Data hanya dapat diubah sebelum batas check out. |
| FR-OPR-15 | Riwayat sesi | P1 | Ada | Daftar sesi check in/out dengan shift, mesin, durasi, status, dan jenis check out. |
| FR-OPR-16 | Audit | P1 | Ada | Check in, check out manual/otomatis, input dan ubah data tercatat di audit log. |
| FR-OPR-17 | Penggunaan mesin | P1 | Ada | Mesin dan shift yang sedang aktif, total produksi/reject, hasil tiap jam, riwayat perubahan data, dan sesi yang sudah selesai. Hanya sesi milik sendiri. |

### 5.10 Notifikasi

| ID | Kebutuhan | Prioritas | Status | Catatan / kriteria penerimaan |
|---|---|---|---|---|
| FR-NOT-01 | Notifikasi in-app | P0 | Ada | Disimpan di tabel `notifications` (channel database). |
| FR-NOT-02 | Dropdown topbar | P1 | Ada | Maksimal 10 item terbaru, penanda belum dibaca, tautan ke semua notifikasi. |
| FR-NOT-03 | Halaman notifikasi | P1 | Ada | Filter semua/belum/sudah, pagination, tandai semua dibaca. |
| FR-NOT-04 | Tautan ke detail laporan | P0 | Ada | Tautan dibentuk dari `laporan_id` saat dibuka dan menandai notifikasi dibaca. Jika laporan tidak lagi dapat diakses, pengguna diarahkan ke halaman notifikasi dengan penjelasan. |
| FR-NOT-05 | Realtime toast | P2 | Ada | Event broadcast memunculkan toast dan menyegarkan dashboard. |
| FR-NOT-06 | Notifikasi email/WhatsApp | P2 | **Sebagian** | WhatsApp tersedia lewat gateway dan mati secara bawaan; pengiriman ke gateway nyata belum diuji. Email belum ada. |
| FR-NOT-07 | Pengiriman andal | P1 | **Sebagian** | Notification mengimplementasikan `ShouldQueue`; keberhasilan bergantung pada konfigurasi queue. |
| FR-NOT-08 | Notifikasi perkembangan laporan | P1 | Ada | Pelapor diberi tahu saat laporan diambil teknisi dan saat menunggu sparepart. Teknisi penanggung jawab diberi tahu saat urgensi berubah dan atas hasil verifikasi akhir. |
| FR-NOT-09 | Notifikasi Telegram | P2 | Ada | Opsional dan mati secara bawaan. User menautkan akunnya sendiri dari Profil lewat tautan sekali pakai. |
| FR-NOT-10 | Web Push | P2 | Ada | Opsional dan mati secara bawaan. Diaktifkan user per browser, berhenti saat logout, dan memerlukan HTTPS. |

### 5.11 Audit Log

| ID | Kebutuhan | Prioritas | Status | Catatan / kriteria penerimaan |
|---|---|---|---|---|
| FR-AUD-01 | Catat aksi penting | P0 | Ada | Login/nonaktif otomatis, verifikasi, ambil tiket, update perbaikan, handover, CRUD master, QR, dsb. |
| FR-AUD-02 | Simpan before/after | P1 | Ada | Kolom JSON `nilai_sebelum` dan `nilai_sesudah`. |
| FR-AUD-03 | Filter audit | P1 | Ada | Pencarian, aksi, tabel, user, rentang tanggal. |
| FR-AUD-04 | Detail audit | P1 | Ada | Menampilkan perubahan sebelum/sesudah. |
| FR-AUD-05 | Ekspor audit | P1 | Ada | Unduh CSV. |
| FR-AUD-06 | Audit tamu/guest | P2 | **Sebagian** | Aksi guest (scan QR) tercatat di `qr_scan_logs`, bukan audit log terpusat. |

### 5.12 Analitik dan Ekspor

| ID | Kebutuhan | Prioritas | Status | Catatan / kriteria penerimaan |
|---|---|---|---|---|
| FR-AN-01 | Dashboard CEO | P0 | Ada | Statistik, tren, status, top mesin, top line, laporan terbaru. |
| FR-AN-02 | Laporan & Analitik | P0 | Ada | Filter periode, gedung, line, status, urgensi, pencarian. |
| FR-AN-03 | Riwayat laporan CEO | P1 | Ada | Hanya `selesai` dan `ditolak_leader`; filter tahun, bulan, gedung, line; statistik selesai/ditolak. |
| FR-AN-04 | Ekspor PDF | P1 | Ada | A4 landscape; mengikuti filter aktif; nama file bertimestamp. |
| FR-AN-05 | Ekspor Excel | P1 | Ada | `.xlsx`; kolom: nomor, nomor tiket, tanggal, pelapor, mesin, kode, line, gedung, produk, urgensi, status, deskripsi. |
| FR-AN-06 | Detail laporan CEO | P1 | Ada | Informasi lengkap, verifikasi, perbaikan, lampiran. |
| FR-AN-07 | Analitik terjadwal | P2 | **Belum** | Tidak ada laporan otomatis via email. |
| FR-AN-08 | Filter multi-gedung/multi-line | P2 | **Belum** | Filter saat ini satu nilai per field. |

### 5.13 Profil

| ID | Kebutuhan | Prioritas | Status | Catatan / kriteria penerimaan |
|---|---|---|---|---|
| FR-PROF-01 | Lihat identitas | P1 | Ada | Nama, NIK, role, line, avatar. |
| FR-PROF-02 | Ubah data pribadi | P1 | Ada | Email, telepon, tanggal lahir, kota lahir. |
| FR-PROF-03 | Upload/hapus foto | P2 | Ada | Foto profil disimpan dan ditampilkan lewat komponen avatar. |
| FR-PROF-04 | Ganti password | P0 | Ada | Wajib password lama; password baru memenuhi aturan kuat. |
| FR-PROF-05 | Ubah nama/NIK/role sendiri | P2 | **Belum** | Dikelola administrator untuk menjaga integritas data. |

### 5.14 Aturan password

| Aturan | Nilai |
|---|---|
| Panjang | 8–72 karakter |
| Huruf besar | Wajib |
| Huruf kecil | Wajib |
| Angka | Wajib |
| Karakter simbol | Tidak diwajibkan |
| Penyimpanan | Hash Laravel (bcrypt) |
| Password sementara | Diketik administrator saat reset, atau dibuat otomatis saat import |

### 5.15 Pesan

| ID | Kebutuhan | Prioritas | Status | Catatan / kriteria penerimaan |
|---|---|---|---|---|
| FR-MSG-01 | Percakapan pribadi dan grup | P2 | Ada | Untuk semua user aktif; grup maksimal 50 orang. Hanya peserta yang dapat membuka percakapan. |
| FR-MSG-02 | Kirim, ubah, dan hapus pesan | P2 | Ada | Maksimal 4.000 karakter; hanya pengirim yang dapat mengubah atau menghapus. |
| FR-MSG-03 | Lampiran | P2 | Ada | Maksimal 5 berkas, 5 MB per berkas; gambar, PDF, Office, TXT, atau CSV. Disimpan privat. |
| FR-MSG-04 | Isi pesan terenkripsi | P2 | Ada | Disimpan terenkripsi di database memakai `APP_KEY`. |
| FR-MSG-05 | Cari, sematkan, dan bisukan | P2 | Ada | Maksimal 5 percakapan disematkan. |
| FR-MSG-06 | Tetap berjalan tanpa Reverb | P2 | Ada | Halaman memeriksa pesan baru secara berkala bila realtime mati. |

### 5.16 Hasil Produksi

| ID | Kebutuhan | Prioritas | Status | Catatan / kriteria penerimaan |
|---|---|---|---|---|
| FR-PRD-01 | Rekap hasil produksi | P1 | Ada | Leader melihat produksi dan reject pada line penempatannya, per hari atau per jam, maksimal 92 hari. |
| FR-PRD-02 | Import hasil produksi | P1 | Ada | Hanya mesin di line penempatan Leader. Bila mesin dan tanggalnya sudah diisi operator, data operator yang dihitung. Satu kali import dapat dibatalkan sekaligus. |
| FR-PRD-03 | Ekspor Excel | P1 | Ada | Mengikuti periode dan line yang dipilih. |

### 5.17 Tampilan dan Bahasa

| ID | Kebutuhan | Prioritas | Status | Catatan / kriteria penerimaan |
|---|---|---|---|---|
| FR-UI-01 | Pengaturan tampilan | P2 | Ada | Tema terang/gelap/ikut perangkat, ukuran teks, latar, dan animasi. Disimpan di perangkat, bukan di akun. |
| FR-UI-02 | Bahasa Inggris | P2 | Ada | Bahasa bawaan Indonesia; pilihan disimpan di perangkat. |

### 5.18 Halaman Depan dan Demo

| ID | Kebutuhan | Prioritas | Status | Catatan / kriteria penerimaan |
|---|---|---|---|---|
| FR-WEB-01 | Landing page | P2 | Ada | Penjelasan produk, kebijakan privasi, dan form permintaan demo. |
| FR-WEB-02 | Demo per role | P2 | Ada | Diatur `SITUS_DEMO`. Tiap pengunjung memakai database SQLite sendiri yang dihapus setelah dua jam tidak dipakai. |
| FR-WEB-03 | Form masukan pengunjung | P2 | Ada | Jenis masukan, penilaian, minat, dan isi. Disimpan paling lama 12 bulan. |
| FR-WEB-04 | Halaman tim | P2 | Ada | Membaca dan mengekspor permintaan demo dan masukan; dijaga password `SITUS_SANDI`. |

---

## 6. Siklus Status Laporan

### 6.1 Daftar status

| Status | Label UI | Kelompok |
|---|---|---|
| `menunggu_verifikasi_leader` | Menunggu Verifikasi Leader | Menunggu |
| `disetujui_leader` | Disetujui Leader | Siap dikerjakan |
| `ditolak_leader` | Ditolak Leader | Perlu revisi |
| `diambil_teknisi` | Diambil Teknisi | Dikerjakan |
| `dalam_pengecekan` | Dalam Pengecekan | Dikerjakan |
| `menunggu_sparepart` | Menunggu Sparepart | Tertahan |
| `sedang_diperbaiki` | Sedang Diperbaiki | Dikerjakan |
| `selesai_perbaikan` | Selesai Perbaikan | Didefinisikan, tidak dipakai alur utama |
| `menunggu_verifikasi_selesai` | Menunggu Verifikasi Selesai | Menunggu |
| `perbaikan_ulang` | Perbaikan Ulang | Dikerjakan |
| `selesai` | Selesai | Terminal |

### 6.2 Transisi

| Dari | Aksi | Aktor | Ke | Guard |
|---|---|---|---|---|
| — | Buat laporan | `laporan.create` | `menunggu_verifikasi_leader` | Mesin tidak punya laporan aktif |
| `menunggu_verifikasi_leader` | Setujui | Leader + `laporan.verify` | `disetujui_leader` | Urgensi final wajib |
| `menunggu_verifikasi_leader` | Tolak | Leader + `laporan.verify` | `ditolak_leader` | Catatan wajib |
| `ditolak_leader` | Kirim ulang | Pelapor | `menunggu_verifikasi_leader` | Hanya pelapor; edit dulu |
| `disetujui_leader` | Ambil tiket | Teknisi + `laporan.repair` | `diambil_teknisi` | Password valid; belum ada teknisi aktif |
| `diambil_teknisi` | Update | Teknisi pemegang | `dalam_pengecekan` / `menunggu_sparepart` / `sedang_diperbaiki` | Harus teknisi aktif |
| `dalam_pengecekan` | Update | Teknisi pemegang | Status pekerjaan berikutnya | Harus teknisi aktif |
| `menunggu_sparepart` | Update | Teknisi pemegang | Status pekerjaan berikutnya | Harus teknisi aktif |
| `sedang_diperbaiki` | Update | Teknisi pemegang | Status pekerjaan berikutnya | Harus teknisi aktif |
| `perbaikan_ulang` | Update | Teknisi pemegang | Status pekerjaan berikutnya | Harus teknisi aktif |
| `*` (5 status di atas) | Handover | Leader + `laporan.verify` | Tetap | Teknisi baru berbeda dan valid |
| `diambil_teknisi` dst. | Tandai selesai | Teknisi pemegang | `menunggu_verifikasi_selesai` | Status pekerjaan `selesai` |
| `menunggu_verifikasi_selesai` | Setujui | Leader + `laporan.final_verify` | `selesai` | — |
| `menunggu_verifikasi_selesai` | Tolak | Leader + `laporan.final_verify` | `perbaikan_ulang` | — |

### 6.3 Catatan state machine

- Transisi memakai transaksi dan `lockForUpdate()`; jika status berubah di tengah jalan, pengguna menerima 422 "Status laporan telah berubah. Muat ulang halaman."
- `selesai_perbaikan` ada di konfigurasi, tetapi service memetakan status pekerjaan `selesai` langsung ke `menunggu_verifikasi_selesai`.
- Status pekerjaan `pending` hanya dicatat sistem di riwayat perbaikan saat tiket diambil atau dialihkan. Teknisi tidak dapat memilihnya, dan status laporan tidak pernah menjadi `pending`.

---

## 7. Aturan Bisnis

| ID | Aturan | Konsekuensi |
|---|---|---|
| BR-01 | Satu mesin hanya boleh memiliki satu laporan aktif. | Laporan baru ditolak hingga laporan sebelumnya `selesai` atau `ditolak_leader`. |
| BR-02 | Laporan yang ditolak tidak mengunci mesin. | Pelapor dapat merevisi laporan lama, atau siapa pun di line itu dapat membuat laporan baru. Revisi ditolak bila mesin sudah punya laporan lain yang berjalan. |
| BR-03 | Verifikasi awal wajib sebelum perbaikan. | Teknisi hanya dapat mengambil tiket berstatus `disetujui_leader`. |
| BR-04 | Urgensi final ditetapkan Leader saat menyetujui. | Urgensi awal Operator dapat berubah; penolakan tidak mengubah urgensi. |
| BR-05 | Satu tiket hanya dimiliki satu teknisi aktif. | Teknisi lain tidak dapat memperbarui; harus melalui handover. |
| BR-06 | Mengambil tiket memerlukan password. | Mencegah pengambilan tidak sengaja di perangkat bersama. |
| BR-07 | Verifikasi awal terbuka untuk semua line; tindakan Leader lainnya mengikuti penempatan. | Di luar line penempatannya, Leader hanya dapat membuka laporan yang menunggu verifikasi awal atau yang pernah ia verifikasi. Selain itu 403. |
| BR-08 | Pengalihan teknisi dan ubah urgensi memerlukan penempatan aktif Leader pada line laporan. | Tanpa `leader_lines`, kedua tindakan itu ditolak 403. Verifikasi awal tetap bisa dilakukan. |
| BR-09 | Operator hanya melapor untuk line penempatannya. | Mesin di luar penempatan tidak dapat dipilih. |
| BR-10 | Tiket selesai tidak dapat diubah kembali. | `selesai` adalah status terminal. |
| BR-11 | Semua perubahan penting dicatat. | Audit log menyimpan aktor, waktu, IP, user agent, before/after. |
| BR-12 | User tidak dihapus permanen. | Dinonaktifkan/diarsipkan agar relasi historis tetap utuh. |
| BR-13 | Master data yang masih dipakai tidak boleh dihapus. | Foreign key `restrictOnDelete` dan validasi controller. |
| BR-14 | QR bukan autentikasi. | QR hanya mengidentifikasi mesin; aksi tetap mengikuti sesi dan permission. |
| BR-15 | Jadwal rotasi menentukan shift aktif berdasarkan tanggal mulai, interval, dan jumlah hari libur. | Satu user hanya boleh berada di satu grup rotasi aktif. |
| BR-16 | Check in hanya sah dalam jendela yang dikonfigurasi. | Default: buka 60 menit sebelum shift, tutup 60 menit setelah shift mulai atau saat shift selesai. |
| BR-17 | Satu user hanya boleh memiliki satu sesi operator aktif. | Sesi aktif lain harus di-check out atau ditutup otomatis sebelum check in shift baru. |
| BR-18 | Toleransi check out adalah 30 menit setelah shift selesai. | Melewati batas, sesi ditutup otomatis dan input data mesin diblokir. |
| BR-19 | Data mesin hanya boleh diisi selama sesi aktif dan belum melewati batas check out. | Satu kombinasi sesi + mesin + jam bersifat unik. |
| BR-20 | Shift malam dihitung berakhir pada hari berikutnya. | Berlaku bila jam selesai ≤ jam mulai. |

---

## 8. Hak Akses

### 8.1 Ringkasan profil bawaan

| Permission | Operator | Leader | Teknisi | Maint. Support | Data Entry | CEO |
|---|:---:|:---:|:---:|:---:|:---:|:---:|
| `dashboard.view` | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| `dashboard.analytics` | | | | | | ✓ |
| `dashboard.report_stats` | ✓ | ✓ | ✓ | | | ✓ |
| `dashboard.recent_reports` | ✓ | ✓ | ✓ | | | ✓ |
| `dashboard.report_trend` | | | | | | ✓ |
| `dashboard.report_status` | | | | | | ✓ |
| `dashboard.top_machines` | | | | | | ✓ |
| `dashboard.top_lines` | | | | | | ✓ |
| `dashboard.user_stats` | | | | | ✓ | |
| `dashboard.role_stats` | | | | | ✓ | |
| `dashboard.gedung_stats` | | | | | ✓ | |
| `dashboard.line_stats` | | | | | ✓ | |
| `dashboard.machine_stats` | | | | ✓ | ✓ | |
| `dashboard.shift_stats` | | | | | ✓ | |
| `dashboard.users_per_role` | | | | | ✓ | |
| `dashboard.recent_users` | | | | | ✓ | |
| `dashboard.machines_attention` | | | | ✓ | | |
| `user.read` / `create` / `update` | | | | | ✓ | |
| `user.delete` | | | | | | |
| `role.read` / `create` / `update` / `delete` | | | | | ✓ | |
| `gedung.read` / `create` / `update` / `delete` | | | | | ✓ | |
| `line.read` / `create` / `update` / `delete` | | | | | ✓ | |
| `shift.read` / `create` / `update` / `delete` | | | | | ✓ | |
| `shift_rotation.read` / `create` / `update` / `assign` / `delete` | | | | | ✓ | |
| `mesin.read` | | | | ✓ | | |
| `mesin.create` | | | | ✓ | | |
| `mesin.update` | | | | ✓ | | |
| `mesin.delete` | | | | | | |
| `maintenance.read` / `create` / `complete` | | | | ✓ | | |
| `laporan.create` | ✓ | | | | | |
| `laporan.history` | ✓ | ✓ | ✓ | | | |
| `laporan.verify` | | ✓ | | | | |
| `laporan.final_verify` | | ✓ | | | | |
| `laporan.queue` | | | ✓ | | | |
| `laporan.repair` | | | ✓ | | | |
| `operator.checkin` | ✓ | | | | | |
| `operator.machine_data` | ✓ | | | | | |
| `audit.read` / `detail` / `export` | | | | | ✓ | ✓ |

### 8.2 Catatan hak akses

- Permission dapat diubah per role melalui **Master Data → Role & Hak Akses**, sehingga matriks di atas adalah bawaan, bukan batas absolut.
- Role milik akun yang sedang login tidak dapat diubah atau dihapus dari sesi itu sendiri, untuk mencegah penguncian akses. Role lain dapat dikelola sesuai permission.
- Data Entry tidak memiliki `user.delete`; arsip user menggunakan jalur `user.update`. Halaman arsip dan pulihkan tetap tersedia.
- Maintenance Support tidak memiliki `mesin.delete`; tombol arsip disembunyikan dan endpoint arsip mengembalikan 403. Pemulihan mesin berjalan melalui jalur update.
- Permission `maintenance.*` belum memiliki route/menu, sehingga belum dapat digunakan.
- Dashboard memberikan komponen tren, status, top mesin, dan top line kepada Leader melalui flag `isLeader`, meskipun token permission tersebut tidak ada pada profil `leader_area` bawaan. Pengecualian ini disengaja agar Leader mendapat konteks line binaannya.
- Beberapa halaman detail memakai middleware gabungan, misalnya `access:laporan.verify,laporan.final_verify`.

---

## 9. Kebutuhan Non-Fungsional

### 9.1 Keamanan

| ID | Kebutuhan | Implementasi |
|---|---|---|
| NFR-SEC-01 | Kontrol akses berbasis permission | Middleware `access:*` pada route dan pengecekan `hasPermission` di controller/service. |
| NFR-SEC-02 | Proteksi CSRF | Token Laravel pada semua form. |
| NFR-SEC-03 | Password aman | Hash bcrypt, aturan password kuat, throttle login dan konfirmasi. |
| NFR-SEC-04 | Validasi input | FormRequest + validasi controller; tipe file dan ukuran dibatasi. |
| NFR-SEC-05 | Pencegahan akses lintas line | Pengecekan penempatan pada laporan, verifikasi, dan pembuatan laporan. |
| NFR-SEC-06 | Auditabilitas | Audit log untuk aksi penting; scan QR tercatat terpisah. |
| NFR-SEC-07 | Token QR tidak dapat diprediksi | UUID v4 per mesin; regenerasi membuat token baru. |
| NFR-SEC-08 | Sesi aman | Regenerasi sesi saat login, invalidasi saat logout. |

### 9.2 Kinerja

| ID | Kebutuhan | Implementasi / target |
|---|---|---|
| NFR-PERF-01 | Halaman daftar responsif | Pagination 10–15 baris; eager loading relasi. |
| NFR-PERF-02 | Statistik dashboard cepat | `DashboardCacheService` dengan invalidasi otomatis saat laporan/mesin berubah. |
| NFR-PERF-03 | Realtime tidak membanjiri UI | Refresh dashboard di-debounce 400 ms. |
| NFR-PERF-04 | Ekspor wajar | PDF/Excel mengikuti filter; untuk data sangat besar perlu antrean (belum ada). |
| NFR-PERF-05 | Target waktu muat | Halaman kerja < 3 detik pada jaringan pabrik normal (target, bukan jaminan). |

### 9.3 Keandalan

| ID | Kebutuhan | Implementasi |
|---|---|---|
| NFR-REL-01 | Tidak ada double-take | Transaksi + `lockForUpdate`. |
| NFR-REL-02 | Konflik status ditangani | 422 dengan pesan muat ulang. |
| NFR-REL-03 | Data historis terjaga | Soft delete user/mesin, foreign key restrict. |
| NFR-REL-04 | Notifikasi tidak hilang | Disimpan di database; queue dengan retry 3× dan backoff 10/30/60 detik. |
| NFR-REL-05 | Kegagalan broadcast tidak memblokir aksi | Broadcast `ShouldBroadcastNow`; driver default `log` hingga Reverb dikonfigurasi. |

### 9.4 Usability

- Antarmuka berbahasa Indonesia dengan istilah konsisten, dan dapat diganti ke bahasa Inggris.
- Aksi utama selalu terlihat tanpa scroll horizontal.
- Status divisualkan dengan badge warna + teks, bukan warna saja.
- Form panjang dipecah per kartu.
- Empty state menjelaskan langkah berikutnya.
- Konfirmasi destruktif menjelaskan konsekuensi.

### 9.5 Kompatibilitas

| Area | Dukungan |
|---|---|
| PHP | 8.2+ |
| Framework | Laravel 12 |
| Basis data | MySQL 8 / MariaDB. SQLite dipakai untuk test otomatis dan ruang demo. |
| Browser | Chrome/Edge/Firefox/Safari versi modern |
| Kamera QR | HTTPS atau `localhost` |
| Ekspor | PDF via DomPDF; Excel via Maatwebsite Excel |
| Realtime | Laravel Reverb + Echo (perlu konfigurasi) |

### 9.6 Aksesibilitas

- Fokus terlihat (`:focus-visible`).
- `aria-label` pada tombol ikon.
- `aria-expanded` pada dropdown/menu.
- `aria-live` pada status QR.
- Navigasi dan tabel semantik.
- Menghormati `prefers-reduced-motion`.
- Keterbatasan: rincian angka grafik tren per hari belum tersedia sebagai teks; sebagian teks sekunder berpotensi kontras rendah.

### 9.7 Lokalisasi

- Bahasa utama Indonesia; bahasa Inggris tersedia lewat panel Tampilan.
- Beberapa label tanggal memakai `translatedFormat`, sehingga locale aplikasi perlu konsisten.
- Format tanggal: `d-m-Y H:i`, `d M Y`, dan `l, d F Y` pada konteks panjang.

---

## 10. Data dan Integrasi

### 10.1 Entitas utama

| Entitas | Fungsi |
|---|---|
| `roles` | Nama role, deskripsi, token `hak_akses` (profil + permission). |
| `users` | Akun: NIK, role, identitas, status aktif, tanggal keluar, wajib ganti password, foto. |
| `gedung` | Lokasi bangunan. |
| `line_produksi` | Line di dalam gedung. |
| `shifts` | Definisi shift: nama, jam, warna, status aktif. |
| `mesin` | Aset: kode, nama, line, kondisi, tanggal instalasi, token QR. |
| `leader_lines`, `teknisi_lines`, `maintenance_support_lines`, `operator_lines`, `data_entry_lines` | Penempatan user per line sesuai peran. |
| `laporan_kerusakan` | Tiket: nomor, pelapor, mesin, line, deskripsi, urgensi, status, teknisi aktif. |
| `lampiran_laporan` | File pendukung laporan. |
| `verifikasi_laporan` | Jejak verifikasi awal/akhir. |
| `riwayat_perbaikan` | Jejak pekerjaan teknisi. |
| `pengalihan_teknisi` | Jejak handover. |
| `audit_logs` | Jejak perubahan sistem. |
| `notifications` | Notifikasi database per user. |
| `qr_scan_logs` | Log scan dan lookup manual. |
| `pengaturan_nik` | Prefix dan jumlah digit NIK. |
| `temporary_user_passwords` | Password sementara yang dibuat saat import user. |
| `jadwal_rotasi_shift`, `anggota_jadwal_rotasi`, `riwayat_shift_personel` | Rotasi dan riwayat shift. |
| `sesi_shift_operator` | Sesi check in/out operator: shift, tanggal, waktu shift dibekukan, batas check out, status, jenis check out. |
| `data_mesin_per_jam` | Data produksi/reject/kondisi per mesin per slot jam dalam satu sesi operator. |
| `riwayat_perubahan_produksi` | Nilai sebelum dan sesudah setiap perubahan data mesin per jam. |
| `rekap_produksi` | Hasil produksi harian dari import Leader. |
| `chat_conversations`, `chat_participants`, `chat_messages`, `chat_message_reads`, `chat_attachments` | Percakapan, peserta, pesan, tanda dibaca, dan lampiran. |
| `telegram_connections`, `telegram_link_tokens`, `web_push_subscriptions`, `whatsapp_notifications`, `notification_delivery_logs` | Tautan akun, perangkat, dan catatan pengiriman notifikasi luar aplikasi. |
| `import_user_tertunda` | Baris import user yang belum lengkap. |

### 10.2 Integrasi

| Integrasi | Mekanisme | Status |
|---|---|---|
| QR Code | Library `qrcodejs` di browser; URL `/qr/{token}` | Ada |
| Scanner QR | Library scanner + kamera perangkat; fallback manual | Ada |
| PDF | DomPDF, A4 landscape | Ada |
| Excel | Maatwebsite Excel, `.xlsx` | Ada |
| Realtime | Laravel Reverb + Echo; event `LaporanUpdated` dan `ChatUpdated` | Ada, perlu konfigurasi server |
| Notifikasi | Channel database Laravel | Ada |
| Telegram | Bot API lewat webhook (`telegram:webhook`) atau `telegram:poll` | Ada, opsional |
| Web Push | VAPID dan service worker | Ada, opsional |
| WhatsApp | Gateway HTTP | Ada, opsional; belum diuji dengan gateway nyata |
| Email | — | Belum |

### 10.3 Penyimpanan file

- Lampiran laporan: disk `public`, folder `laporan/kerusakan`.
- Foto profil: disk `public`.
- Lampiran laporan dan chat disimpan di `storage/app/private` dan hanya dibuka lewat rute yang memeriksa izin. `php artisan storage:link` diperlukan untuk foto profil.
- Batas lampiran: 5 MB per file, maksimal 10 file.

---

## 11. Batasan dan Keterbatasan Diketahui

| ID | Keterbatasan | Dampak | Rekomendasi |
|---|---|---|---|
| LIM-01 | *Selesai.* Status `pending` dulu bisa dipilih teknisi | — | Form dan server kini menolak `pending`. |
| LIM-02 | `selesai_perbaikan` tidak pernah dipakai | Status mati di konfigurasi | Hapus atau gunakan secara eksplisit. |
| LIM-03 | `maintenance.*` tanpa route/menu | Permission tidak berfungsi | Bangun modul atau sembunyikan permission. |
| LIM-04 | Tidak ada `superadmin` bawaan | `mesin.delete` dan `user.delete` tidak dimiliki role bawaan | Buat role admin eksplisit atau sesuaikan profil. |
| LIM-05 | Seeder tidak membuat penempatan line | Operator/Leader/Teknisi tidak dapat menjalankan alur penuh setelah seed | Tambahkan penempatan demo di seeder. |
| LIM-06 | *Sebagian selesai.* Query khas MySQL | Query yang tersisa punya versi SQLite; PostgreSQL belum didukung | Pertahankan MySQL/MariaDB di produksi. |
| LIM-07 | *Selesai.* View dashboard lama | — | Sudah dihapus. |
| LIM-08 | Ketergantungan CDN | UI terganggu bila CDN diblokir (Lucide, Alpine, pemindai QR, font) | Bundling aset secara lokal. |
| LIM-09 | *Selesai.* Konfirmasi memakai `window.confirm()` | — | Diganti dialog aplikasi. |
| LIM-10 | *Selesai.* Pagination tidak seragam | — | Halaman daftar memakai satu komponen. |
| LIM-11 | Reset password hanya oleh admin | Beban operasional Data Entry | Pertimbangkan alur reset mandiri yang aman. |
| LIM-12 | Notifikasi eksternal opsional dan belum diuji menyeluruh | Tanpa konfigurasi, pengguna harus membuka aplikasi | Konfigurasikan Telegram/Web Push; uji WhatsApp dengan gateway nyata. |
| LIM-13 | Ekspor besar berjalan sinkron | Permintaan bisa lambat/timeout | Antrekan ekspor untuk dataset besar. |
| LIM-14 | *Sebagian selesai.* Alternatif tekstual grafik | Donat dan peringkat punya rincian teks; tren harian belum | Sediakan tabel data untuk tren. |
| LIM-15 | Realtime dan antrean memerlukan proses terpisah | Tanpa Reverb, dashboard tidak berubah sendiri. Dengan queue `database` tanpa worker, notifikasi menumpuk | Jalankan Reverb dan worker queue di produksi. |

---

## 12. Kriteria Penerimaan

Kriteria berikut dapat dipakai sebagai checklist UAT. Prasyarat: data master (gedung, line, mesin, shift), penempatan line untuk Operator/Leader/Teknisi, serta akun demo aktif.

### 12.1 Autentikasi

| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| UAT-01 | Login dengan NIK benar dan password benar | Masuk ke dashboard sesuai peran. |
| UAT-02 | Login dengan NIK huruf kecil | Tetap berhasil (tidak peka huruf besar/kecil). |
| UAT-03 | Login 5× dengan password salah | Percobaan berikutnya diblokir sementara dengan hitung mundur. |
| UAT-04 | Login akun nonaktif | Ditolak dengan pesan jelas. |
| UAT-05 | Login akun dengan `wajib_ganti_password` | Dialihkan ke halaman ganti password. |
| UAT-06 | Logout | Sesi berakhir; halaman terproteksi mengarah ke login. |

### 12.2 Pelaporan

| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| UAT-07 | Operator membuat laporan valid | Tiket dibuat dengan format `LPN-...`; status menunggu verifikasi. |
| UAT-08 | Deskripsi < 10 karakter | Validasi menolak. |
| UAT-09 | Lampiran > 5 MB atau tipe tidak diizinkan | Validasi menolak. |
| UAT-10 | Membuat laporan kedua untuk mesin yang laporannya masih berjalan | Ditolak dengan pesan laporan aktif. |
| UAT-11 | Memilih mesin di luar line penempatan | Tidak tersedia/ditolak 403. |
| UAT-12 | Operator lain membuka detail laporan yang bukan miliknya | Ditolak 403, kecuali memiliki izin verifikasi, antrean, atau analitik. |

### 12.3 Verifikasi

| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| UAT-13 | Leader menyetujui tanpa urgensi | Validasi menolak. |
| UAT-14 | Leader menyetujui dengan urgensi | Status menjadi `disetujui_leader`; urgensi berubah; pelapor dan teknisi mendapat notifikasi. |
| UAT-15 | Leader menolak tanpa catatan | Validasi menolak. |
| UAT-16 | Leader menolak dengan catatan | Status `ditolak_leader`; urgensi tidak berubah. |
| UAT-17 | Leader membuka laporan line lain | Yang menunggu verifikasi awal terbuka dan bisa diverifikasi. Yang sudah melewatinya dan belum pernah ia verifikasi ditolak 403. |
| UAT-18 | Leader tanpa penempatan membuka antrean | Antrean terbuka untuk verifikasi awal. Pengalihan teknisi ditolak 403. |
| UAT-19 | Leader memverifikasi akhir dengan setuju | Status `selesai`. |
| UAT-20 | Leader memverifikasi akhir dengan tolak | Status `perbaikan_ulang`. |

### 12.4 Perbaikan

| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| UAT-21 | Teknisi mengambil tiket tanpa password valid | Ditolak; status tidak berubah. |
| UAT-22 | Teknisi mengambil tiket dengan password valid | Status `diambil_teknisi`; teknisi aktif tercatat. |
| UAT-23 | Teknisi lain memperbarui tiket yang sudah diambil | Ditolak 403. |
| UAT-24 | Waktu selesai lebih awal dari waktu mulai | Ditolak. |
| UAT-25 | Status pekerjaan `selesai` | Status laporan `menunggu_verifikasi_selesai`. |
| UAT-26 | Leader mengalihkan tiket ke teknisi lain | Tiket berpindah; riwayat dan notifikasi tercatat. |

### 12.5 Mesin dan QR

| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| UAT-27 | Menambah mesin baru | QR token otomatis tersedia. |
| UAT-28 | Mengunduh QR | File PNG terunduh. |
| UAT-29 | Regenerasi QR | Token berubah; QR lama tidak berlaku. |
| UAT-30 | Membuka `/qr/{token}` sebagai guest | Info mesin tampil; aksi lapor diarahkan login. Jika ada laporan berjalan, status dan waktunya tampil tanpa isi laporan. |
| UAT-31 | Membuka QR sebagai Operator | Tombol lapor tampil dan membawa mesin terpilih. |
| UAT-32 | Scan/lookup manual | Tercatat di `qr_scan_logs`. |
| UAT-33 | Maintenance Support mencoba arsip mesin | Tombol tidak tampil; endpoint 403. |

### 12.6 Master data

| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| UAT-34 | Membuat user dengan NIK duplikat | Ditolak. |
| UAT-35 | Reset password user | Data Entry mengisi password sementara; user wajib menggantinya saat login. |
| UAT-36 | Import user dengan file valid | Ringkasan sukses/gagal ditampilkan. |
| UAT-37 | Menghapus gedung yang masih punya line | Ditolak dengan pesan relasi. |
| UAT-38 | Mengubah role milik akun yang sedang login | Tidak diizinkan; role lain tetap dapat diubah. |
| UAT-39 | Menambah penempatan line | User dapat mengakses data line tersebut. |

### 12.7 Analitik, notifikasi, audit

| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| UAT-40 | CEO memfilter laporan per gedung dan urgensi | Tabel dan statistik mengikuti filter. |
| UAT-41 | CEO mengekspor PDF | File A4 landscape terunduh sesuai filter. |
| UAT-42 | CEO mengekspor Excel | File `.xlsx` dengan kolom lengkap terunduh. |
| UAT-43 | Notifikasi masuk | Badge topbar bertambah; item muncul di dropdown. |
| UAT-44 | Tandai semua dibaca | Badge kembali nol. |
| UAT-45 | Audit log difilter per user dan tanggal | Hanya baris sesuai filter tampil. |
| UAT-46 | Ekspor CSV audit | File CSV terunduh. |

### 12.8 UX tabel dan pencarian

| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| UAT-47 | Mengetik pada kolom search tabel (mis. Master Users, Mesin, Laporan) | Hasil tersaring otomatis tanpa menekan tombol Cari; fokus tetap di kolom search dan URL ikut berubah. |
| UAT-48 | Mengubah filter select (role, status, kondisi, gedung, line) | Tabel dan ringkasan hasil langsung diperbarui mengikuti filter. |
| UAT-49 | Membandingkan tabel antar halaman daftar | Header, padding sel, hover baris, dan kolom aksi konsisten dengan tabel Master Users. |

---

## 13. Backlog dan Rekomendasi

Prioritas di bawah adalah usulan, bukan komitmen rilis.

| Prioritas | Item | Alasan |
|---|---|---|
| P0 | Tambahkan penempatan line di seeder | Memungkinkan demo dan UAT end-to-end. |
| P0 | Konfigurasi Reverb + queue worker di produksi | Mengaktifkan realtime dan notifikasi tertunda. |
| P1 | Modul preventive maintenance | Permission sudah ada tetapi belum dapat dipakai. |
| P1 | Role admin eksplisit | Mengaktifkan arsip mesin dan pengelolaan penuh. |
| P1 | Standarkan sumber warna status | Mengurangi duplikasi di view. |
| P2 | Bundling aset CDN | Ketahanan terhadap internet terbatas. |
| P2 | Reset password mandiri | Mengurangi beban administrator. |
| P2 | Antrean ekspor | Skalabilitas dataset besar. |
| P2 | Notifikasi email, dan uji WhatsApp dengan gateway nyata | Jangkauan di luar aplikasi. |
| P2 | Filter multi-nilai | Analisis yang lebih fleksibel. |
| P2 | Alternatif tekstual grafik tren | Aksesibilitas. |

---

## 14. Glosarium

| Istilah | Arti |
|---|---|
| **Tiket** | Satu laporan kerusakan dengan nomor unik `LPN-...`. |
| **Laporan aktif** | Laporan dengan status selain `selesai` dan `ditolak_leader`; menghalangi laporan baru pada mesin yang sama. |
| **Verifikasi awal** | Persetujuan/penolakan Leader sebelum perbaikan dimulai. |
| **Verifikasi akhir** | Persetujuan/penolakan Leader atas hasil perbaikan. |
| **Handover** | Pengalihan tiket dari satu teknisi ke teknisi lain oleh Leader. |
| **Penempatan** | Relasi user ke line produksi sesuai peran. |
| **Profil akses** | Kumpulan permission siap pakai untuk role tertentu. |
| **Permission** | Izin granular, misalnya `laporan.verify`. |
| **Line** | Line produksi di dalam gedung. |
| **Kondisi mesin** | `baik`, `rusak_ringan`, `rusak_berat`, `maintenance`. |
| **Urgensi** | `rendah`, `sedang`, `tinggi`, `kritis`. |
| **QR token** | UUID pada mesin yang menjadi alamat halaman publik mesin. |
| **Jadwal Saya** | Halaman rotasi shift milik pengguna yang sedang login. |
| **Audit log** | Catatan perubahan sistem beserta aktor dan nilai sebelum/sesudah. |

---

## Penutup

LaporIN sudah mencakup inti operasional pelaporan kerusakan: tiket bernomor, verifikasi dua tahap, perbaikan dengan jejak lengkap, pengalihan teknisi, QR lapangan, dashboard per peran, analitik, ekspor, notifikasi, dan audit. Kesenjangan utama bukan pada alur inti, melainkan pada **kelengkapan data demo (penempatan line), modul preventive maintenance yang belum dibangun, dan konfigurasi produksi untuk realtime/queue**. Perbaikan pada tiga area tersebut akan membuat produk siap dipakai penuh di lingkungan pabrik.
