# Agile Scrum — LaporIN

Dokumen ini menjelaskan penerapan **Agile Scrum** pada pengembangan LaporIN, termasuk artefak, peran, ritme sprint, serta catatan eksekusi untuk fitur **Operator Check In / Check Out & Data Mesin per Jam**.

Dokumen ini bersifat *living document*: diperbarui pada setiap sprint review dan retrospective.

---

## 1. Prinsip yang Dipakai

1. **Iteratif dan inkremental** — setiap sprint menghasilkan increment yang dapat dijalankan dan diuji.
2. **Transparan** — pekerjaan, hambatan, dan keputusan dicatat di backlog dan dokumen teknis.
3. **Fokus pada nilai pengguna** — prioritas tertinggi adalah alur yang dipakai operator dan leader setiap hari.
4. **Definisi selesai yang eksplisit** — fitur tidak dianggap selesai hanya karena kode sudah ditulis.
5. **Perbaikan berkelanjutan** — retrospective menghasilkan aksi nyata untuk sprint berikutnya.

---

## 2. Peran Scrum

| Peran | Tanggung Jawab di Proyek Ini |
|---|---|
| **Product Owner** | Menentukan prioritas backlog, menerima hasil sprint, menjaga agar kebutuhan sesuai `docs/prd.md`. |
| **Scrum Master** | Menjaga proses, memfasilitasi ceremony, menghapus hambatan, menjaga backlog tetap sehat. |
| **Development Team** | Implementasi backend/frontend, migrasi database, pengujian, dokumentasi teknis. |
| **Stakeholder** | Operator, Leader Area, Data Entry, Teknisi, Maintenance Support, CEO — memberi umpan balik pada sprint review. |

Pada proyek kecil ini, satu orang dapat merangkap beberapa peran, tetapi **artefak dan ceremony tetap dijalankan** agar keputusan terlacak.

---

## 3. Artefak Scrum

| Artefak | Lokasi | Isi |
|---|---|---|
| **Product Backlog** | Dokumen ini, §4 | Daftar seluruh kebutuhan, prioritas, dan estimasi. |
| **Sprint Backlog** | Dokumen ini, §5 | Item yang dikerjakan pada sprint berjalan beserta statusnya. |
| **Increment** | Repositori | Kode, migrasi, view, test, dan dokumentasi yang sudah terintegrasi. |
| **Definition of Done** | Dokumen ini, §7 | Kriteria minimum agar item dianggap selesai. |
| **Acceptance Criteria** | Dokumen ini, §6 dan `docs/prd.md` | Kriteria penerimaan per user story. |

Artefak pendukung yang sudah ada:

- [`README.md`](../README.md) — instalasi, server, dan ringkasan alur.
- [`docs/prd.md`](prd.md) — kebutuhan produk *as-built* dan aturan bisnis.
- [`docs/design.md`](design.md) — design system dan pola UI.

---

## 4. Product Backlog

Prioritas menggunakan **MoSCoW** yang diterjemahkan menjadi urutan:

- **P0** — wajib, menghambat alur utama.
- **P1** — penting, meningkatkan efisiensi/keamanan.
- **P2** — nice to have, dapat ditunda.

Estimasi memakai **story point** (skala Fibonacci: 1, 2, 3, 5, 8, 13).

### 4.1 Epics

| ID | Epic | Prioritas | Ringkasan |
|---|---|---|---|
| E-01 | Master Data & Akses | P0 | User, role, gedung, line, shift, rotasi, penempatan. |
| E-02 | Pelaporan Kerusakan | P0 | Buat, revisi, verifikasi berjenjang, riwayat. |
| E-03 | Perbaikan & Antrean Teknisi | P0 | Pengambilan tiket, update perbaikan, handover. |
| E-04 | Dashboard & Analitik | P1 | Statistik, tren, export PDF/Excel. |
| E-05 | Operator Shift | P0 | Check in/out berbasis rotasi, data mesin per jam, auto checkout. |
| E-06 | Kualitas & Pengalaman UI | P1 | Live search, standardisasi tabel, motion, responsif. |
| E-07 | Audit & Keamanan | P1 | Audit log, rate limit, konfirmasi password. |

### 4.2 User Stories — Epic E-05 (Operator Shift)

| ID | User Story | Prioritas | Estimasi | Status |
|---|---|---|---|---|
| US-05-01 | Sebagai operator, saya ingin melihat shift saya hari ini dari rotasi agar tahu kapan harus check in. | P0 | 3 | Done |
| US-05-02 | Sebagai operator, saya ingin check in pada shift yang sedang dibuka dan memilih mesin tanggung jawab agar kehadiran serta mesin tercatat dengan waktu aktual. | P0 | 5 | Done |
| US-05-03 | Sebagai operator, saya ingin check out manual agar sesi berakhir sesuai kehendak saya. | P0 | 3 | Done |
| US-05-04 | Sebagai sistem, saya ingin menutup sesi otomatis 30 menit setelah shift selesai agar akses tidak menggantung. | P0 | 5 | Done |
| US-05-05 | Sebagai operator, saya ingin mengisi data mesin per jam selama sesi aktif agar produksi dan reject tercatat. | P0 | 8 | Done |
| US-05-06 | Sebagai operator, saya ingin mengedit data jam yang sudah diisi selama sesi masih aktif agar kesalahan dapat diperbaiki. | P1 | 3 | Done |
| US-05-07 | Sebagai operator, saya ingin melihat riwayat sesi shift agar dapat memeriksa kehadiran dan durasi kerja. | P1 | 3 | Done |
| US-05-08 | Sebagai sistem, saya ingin menolak input data mesin di luar sesi aktif agar data tidak tercampur antar shift. | P0 | 3 | Done |
| US-05-09 | Sebagai operator, saya ingin mendapat pesan jelas ketika check in belum dibuka/tertutup agar tidak bingung. | P1 | 2 | Done |
| US-05-10 | Sebagai admin/leader, saya ingin akses check in dan data mesin diatur lewat permission agar konsisten dengan role lain. | P1 | 2 | Done |

### 4.3 Backlog Lain yang Relevan

| ID | Item | Prioritas | Estimasi | Status |
|---|---|---|---|---|
| US-06-01 | Live search pada tabel tanpa reload. | P1 | 5 | Done |
| US-06-02 | Standardisasi tampilan tabel (`.table-standard`). | P1 | 5 | Done |
| US-07-01 | Audit log untuk check in, check out, dan data mesin. | P1 | 3 | Done |
| US-07-02 | Unit test untuk perhitungan jendela shift dan slot jam. | P1 | 3 | Done |

---

## 5. Sprint Backlog — Sprint 1: Operator Shift

**Sprint Goal:** Operator dapat check in sesuai rotasi, mengisi data mesin per jam selama sesi aktif, dan sesi tertutup otomatis setelah toleransi 30 menit.

**Durasi:** 1 sprint (contoh: 1 minggu)
**Definition of Done:** lihat §7.

| Task | Deskripsi | Status |
|---|---|---|
| T-01 | Tambah permission `operator.checkin` dan `operator.machine_data` pada konfigurasi serta profile operator. | Done |
| T-02 | Migrasi `sesi_shift_operator` (waktu shift dibekukan, check in/out, status, jenis checkout, `id_mesin` pilihan saat check in). | Done |
| T-03 | Migrasi `data_mesin_per_jam` (unik per sesi + mesin + jam). | Done |
| T-04 | Model `SesiShiftOperator` dan `DataMesinPerJam` beserta relasi ke user, shift, mesin, line. | Done |
| T-05 | `OperatorShiftService`: deteksi jadwal, jendela check in, shift lintas hari, slot jam, check in/out, auto checkout. | Done |
| T-06 | Controller check in/out dan data mesin (index, store, edit, update). | Done |
| T-07 | Middleware `operator.session` untuk mengunci akses data mesin. | Done |
| T-08 | Command `operator:auto-checkout` dan penjadwalan tiap menit. | Done |
| T-09 | View check in, data mesin, dan edit data dengan gaya visual yang konsisten. | Done |
| T-10 | Navigasi sidebar dan aksi cepat dashboard. | Done |
| T-11 | Unit test perhitungan window/slot. | Done |
| T-12 | Dokumentasi README, PRD, dan Agile Scrum. | Done |

### Hambatan yang Tercatat

| Hambatan | Dampak | Tindakan |
|---|---|---|
| MySQL lokal sempat berhenti | Migrasi dan uji runtime tertunda | MySQL Laragon dijalankan ulang; migrasi dan verifikasi service dilakukan. |
| Tidak ada worker queue yang dijamin | Auto checkout tidak boleh bergantung pada queue | Memakai scheduler + pemeriksaan *lazy* saat halaman diakses. |
| Shift dapat melewati tengah malam | Perhitungan tanggal/slot rawan salah | `buildWindow()` menambah satu hari bila jam selesai ≤ jam mulai; diuji pada unit test. |

---

## 6. Acceptance Criteria

### AC-01 — Menampilkan shift operator

- Halaman check in menampilkan shift hari ini bila ada.
- Bila tidak ada shift, tampil pesan kosong dan shift terdekat (jika ada).
- Sumber jadwal adalah grup rotasi aktif user.

### AC-02 — Check in

- Check in hanya bisa dilakukan dalam jendela: 60 menit sebelum shift sampai 60 menit setelah shift dimulai (dibatasi jam selesai shift).
- `check_in_at` menyimpan waktu aktual saat tombol ditekan.
- Sesi menyimpan `id_shift`, `id_mesin`, `tanggal_shift`, `shift_mulai_at`, `shift_selesai_at`, dan `batas_check_out_at`.
- Mesin wajib dipilih saat check in dan hanya mesin pada line penempatan aktif operator yang tersedia.
- Shift tidak dipilih manual; nilai shift berasal dari rotasi aktif.
- Check in ganda pada shift dan mesin yang sama tidak membuat sesi baru.
- Satu mesin hanya dipegang satu operator pada jam shift yang sama. Operator lain bisa check in setelah pemegangnya check out.
- Operator dengan sesi aktif lain ditolak dengan pesan yang jelas.

### AC-03 — Akses data mesin

- Route data mesin hanya dapat diakses bila sesi aktif.
- Tanpa sesi aktif, operator diarahkan ke halaman check in dengan pesan error.
- Mesin pada sesi terkunci; halaman data mesin tidak lagi menyediakan pemilihan mesin.
- Data hanya boleh dibuat untuk `id_mesin` yang sama dengan sesi.
- Slot jam hanya bisa dipilih setelah jam slot dimulai.
- Satu kombinasi sesi + mesin + jam hanya boleh memiliki satu entri.

### AC-04 — Check out manual

- Tombol check out menutup sesi, mengisi `check_out_at`, status `selesai`, dan `check_out_jenis = manual`.
- Setelah check out, input data mesin untuk sesi tersebut ditolak.

### AC-05 — Check out otomatis

- Sesi aktif yang melewati `batas_check_out_at` ditutup otomatis.
- `check_out_at` diisi tepat pada batas toleransi.
- `check_out_jenis = otomatis`.
- Command `operator:auto-checkout` dapat dijalankan manual dan memiliki opsi `--dry-run`.
- Pemeriksaan *lazy* menutup sesi kedaluwarsa saat operator membuka halaman, meski scheduler tidak berjalan.

### AC-06 — Shift lintas hari

- Shift dengan jam selesai ≤ jam mulai dianggap berakhir pada hari berikutnya.
- Slot jam dan batas check out mengikuti tanggal berakhir yang benar.

### AC-07 — Audit dan permission

- Check in, check out manual, check out otomatis, input data, dan ubah data tercatat di audit log.
- Permission `operator.checkin` mengatur halaman check in/out.
- Permission `operator.machine_data` mengatur halaman data mesin.
- Profile `operator` otomatis mendapatkan kedua permission tersebut.

### AC-08 — Tampilan

- Halaman menggunakan layout, tipografi, tombol, dan tabel yang konsisten dengan modul lain.
- Tabel memakai `.table-standard`.
- Tampilan responsif pada mobile dan desktop.
- Pesan sukses/error memakai toast yang sudah ada.

---

## 7. Definition of Done (DoD)

Sebuah item backlog dinyatakan **Done** jika seluruh poin berikut terpenuhi:

1. **Kode** mengikuti struktur, naming, dan gaya proyek; tidak ada kode mati.
2. **Migrasi** berjalan bersih dan dapat di-*rollback* (untuk tabel baru).
3. **Validasi** input mencakup tipe, batas, relasi, dan pesan error yang ramah.
4. **Otorisasi** menggunakan permission/middleware yang ada, bukan pengecekan ad-hoc.
5. **Audit log** tercatat untuk aksi yang mengubah data penting.
6. **Perhitungan waktu** diuji, termasuk shift lintas hari dan batas toleransi.
7. **View** lolos `php artisan view:cache` dan konsisten dengan design system.
8. **Route** terdaftar dan dapat diverifikasi dengan `php artisan route:list`.
9. **Frontend** lolos build (`npm run build`) bila ada perubahan aset.
10. **Dokumentasi** diperbarui (`README.md`, `docs/prd.md`, `docs/design.md`, dan/atau dokumen ini).
11. **Tidak ada error sintaks** (`php -l`) dan `git diff --check` bersih.
12. **Product Owner** menerima hasil pada sprint review.

---

## 8. Ceremony dan Ritme

| Ceremony | Kapan | Output |
|---|---|---|
| **Sprint Planning** | Awal sprint | Sprint goal, sprint backlog, estimasi. |
| **Daily Standup** | Setiap hari kerja (15 menit) | Progres, rencana, hambatan. |
| **Backlog Refinement** | Pertengahan sprint | Story siap dikerjakan, acceptance criteria jelas. |
| **Sprint Review** | Akhir sprint | Demo increment, umpan balik stakeholder, backlog diperbarui. |
| **Sprint Retrospective** | Setelah review | Aksi perbaikan proses untuk sprint berikutnya. |

### Contoh Catatan Retrospective Sprint 1

**Mulai dilakukan:**

- Menulis acceptance criteria sebelum implementasi.
- Menguji perhitungan waktu dengan unit test sejak awal.

**Berhenti dilakukan:**

- Mengandalkan uji manual untuk logika tanggal yang rawan salah.

**Lanjutkan:**

- Dokumentasi perubahan pada README dan PRD bersamaan dengan kode.

**Aksi:**

- Tambahkan feature test end-to-end pada lingkungan MySQL khusus test.
- Pertimbangkan notifikasi in-app menjelang batas check out.

---

## 9. Metrik yang Dipantau

| Metrik | Cara Ukur | Target |
|---|---|---|
| Velocity | Story point selesai per sprint | Stabil / meningkat bertahap |
| Sprint burndown | Sisa task per hari | Selesai sebelum akhir sprint |
| Escaped defects | Bug ditemukan setelah review | Menurun |
| Waktu check in | Selisih waktu check in vs jam mulai shift | Terpantau untuk evaluasi |
| Kepatuhan check out | Persentase sesi ditutup manual vs otomatis | Manual meningkat |

---

## 10. Traceability

| Requirement | Implementasi | Verifikasi |
|---|---|---|
| Operator melihat shift dari rotasi | `OperatorShiftService::scheduleWindows/currentSchedule` | Render halaman check in, `ShiftRotationService` |
| Check in mencatat waktu aktual | `OperatorShiftService::checkIn` | Uji service, kolom `check_in_at` |
| Input data mesin per jam | `OperatorMachineDataController`, `DataMesinPerJam` | Render view, unik sesi+mesin+jam |
| Toleransi 30 menit | `config('laporin.operator_shift.checkout_grace_minutes')` | Unit test window |
| Auto checkout | `operator:auto-checkout`, `closeExpired()` | Uji service, scheduler |
| Sesi tutup memblokir input | Middleware `operator.session`, `canInputData()` | Uji service, route |
| Shift lintas hari | `OperatorShiftService::buildWindow()` | Unit test |
| Audit | `AuditLogger` pada aksi utama | Pemeriksaan kode |

---

## 11. Cara Menjalankan Verifikasi

```bash
# Sintaks PHP
php -l app/Services/OperatorShiftService.php
php -l app/Http/Controllers/OperatorCheckInController.php
php -l app/Http/Controllers/OperatorMachineDataController.php

# Migrasi
php artisan migrate

# Unit test
php artisan test --testsuite=Unit

# Blade dan route
php artisan view:cache
php artisan route:list --name=operator

# Check out otomatis (uji aman tanpa mengubah data)
php artisan operator:auto-checkout --dry-run

# Frontend (bila aset berubah)
npm run build
```

> **Catatan:** seluruh test, termasuk feature test, berjalan di SQLite `:memory:` sesuai `phpunit.xml`, jadi database utama tidak tersentuh. Jalankan semuanya dengan `php artisan test`.
