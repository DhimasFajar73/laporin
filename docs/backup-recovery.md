# Prosedur Backup & Recovery LaporIN

Dokumen ini menjelaskan prosedur backup dan restore untuk database dan file upload LaporIN. Jangan pernah menuliskan password, token, atau credential ke dalam repositori, tiket, atau log.

## 1. Cakupan Backup

| Komponen | Lokasi | Frekuensi minimum yang disarankan |
|---|---|---|
| Database | MySQL/MariaDB produksi (`DB_DATABASE`) | Harian penuh + binary log/log transaksi bila tersedia |
| File upload | `storage/app/private` (lampiran laporan dan chat) dan `storage/app/public` (foto profil, lampiran laporan lama) | Harian (inkremental) + sebelum deploy |
| Konfigurasi aplikasi | `.env` produksi, `config/` yang di-override | Setiap perubahan, disimpan di secret manager/terenkripsi |
| Kode aplikasi | Repositori Git | Setiap rilis (tag) |

File hasil backup **tidak boleh** disimpan di dalam `public/` atau `storage/app/public`. Simpan di direktori di luar web root dengan izin terbatas, lalu salin ke penyimpanan eksternal/offsite yang terenkripsi.

## 2. Backup Database (MySQL/MariaDB)

Gunakan file kredensial sementara atau opsi `--defaults-extra-file` agar password tidak muncul di riwayat shell.

```bash
# Contoh di server Linux (sesuaikan user/host/database melalui environment/variable yang aman)
mysqldump --single-transaction --quick --routines --triggers \
  --defaults-extra-file=/etc/laporin/backup-my.cnf \
  "$DB_DATABASE" | gzip > "/var/backups/laporin/db/laporin-$(date +%F-%H%M).sql.gz"
```

Catatan:
- `--single-transaction` menghindari lock tabel InnoDB saat backup.
- Verifikasi hasil backup dengan `gzip -t` dan uji restore berkala di server staging.
- Simpan retensi minimal 7 harian, 4 mingguan, dan 12 bulanan sesuai kebijakan pabrik.

## 3. Backup File Upload

```bash
# Arsipkan kedua folder unggahan (symlink dari storage:link tidak perlu diarsipkan)
tar -czf "/var/backups/laporin/files/laporin-storage-$(date +%F).tar.gz" \
  -C /path/ke/laporin storage/app/private storage/app/public
```

Jika file sangat banyak, gunakan `rsync` inkremental ke storage eksternal:

```bash
rsync -a --delete /path/ke/laporin/storage/app/private /path/ke/laporin/storage/app/public backup-user@backup-host:/backups/laporin/storage/
```

## 4. Prosedur Restore (Staging terlebih dahulu)

> Jangan menjalankan restore ke database produksi tanpa persetujuan dan backup terbaru.

1. Hentikan sementara queue worker dan scheduler agar tidak ada penulisan selama restore.
2. Restore database:

   ```bash
   gunzip -c /var/backups/laporin/db/laporin-YYYY-MM-DD-HHMM.sql.gz | mysql \
     --defaults-extra-file=/etc/laporin/restore-my.cnf "$DB_DATABASE"
   ```

3. Restore file upload:

   ```bash
   tar -xzf /var/backups/laporin/files/laporin-storage-YYYY-MM-DD.tar.gz \
     -C /path/ke/laporin
   ```

4. Pastikan izin tulis `storage/` dan `storage/app/public` benar, lalu jalankan:

   ```bash
   php artisan storage:link
   php artisan config:clear
   php artisan cache:clear
   php artisan queue:restart
   ```

5. Verifikasi aplikasi: login, buka daftar laporan, unduh lampiran, cek dashboard, dan periksa `/up`.
6. Jalankan kembali queue worker dan scheduler.

## 5. Penjadwalan (Contoh cron)

```cron
# Backup harian pukul 02.00 waktu server
0 2 * * * /usr/local/bin/laporin-backup.sh >> /var/log/laporin-backup.log 2>&1
```

Skrip di atas adalah contoh yang perlu disesuaikan dengan infrastruktur. **Implementasi backup otomatis dan offsite belum diverifikasi** karena bergantung pada server/hosting yang digunakan; status di audit log dicatat sebagai `BLOCKED` sampai konfigurasi server tersedia.

## 6. Verifikasi dan Keamanan

- Uji restore minimal satu kali per kuartal di lingkungan staging.
- Batasi akses direktori backup (`chmod 700`, pemilik user backup).
- Enkripsi arsip backup di lokasi offsite (mis. `age`/`gpg`).
- Jangan mencantumkan credential di dokumen ini, skrip yang masuk repositori, atau log backup.
- Catat waktu, ukuran, dan status backup tanpa data sensitif.
