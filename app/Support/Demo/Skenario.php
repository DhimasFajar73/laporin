<?php

namespace App\Support\Demo;

/** Skenario uji tiap role. Satu langkah selesai saat rute itu berhasil dijalankan, bukan saat tombolnya diklik. */
class Skenario
{
    /** kunci => [id user di DataDemo, nama, ikon, tugasnya, judul skenario, gambar, langkah: [rute[], teks, alamat]] */
    public const PERAN = [
        'operator' => [
            'id' => 1, 'nama' => 'Operator', 'orang' => 'Andi Saputra', 'ikon' => 'factory', 'warna' => 'sky',
            'tugas' => 'Melaporkan mesin yang bermasalah dan mengisi hasil produksi per jam.',
            'judul' => 'Laporkan mesin yang rusak',
            'langkah' => [
                [['laporan.create'], 'Buka form Buat Laporan', '/laporan/buat'],
                [['laporan.store'], 'Pilih mesin, isi kerusakannya, lalu kirim', '/laporan/buat'],
                [['laporan.show'], 'Buka laporan itu dari Riwayat Laporan', '/laporan'],
            ],
        ],
        'leader' => [
            'id' => 2, 'nama' => 'Leader Area', 'orang' => 'Rina Kartika', 'ikon' => 'shield-check', 'warna' => 'amber',
            'tugas' => 'Memeriksa laporan dari line-nya, lalu memverifikasi hasil perbaikannya.',
            'judul' => 'Verifikasi laporan yang masuk',
            'langkah' => [
                [['leader.laporan.index'], 'Buka halaman Verifikasi', '/leader/laporan'],
                [['leader.laporan.verify'], 'Setujui atau tolak satu laporan', '/leader/laporan'],
                [['leader.produksi.index'], 'Lihat Hasil Produksi line Anda', '/leader/produksi'],
            ],
        ],
        'teknisi' => [
            'id' => 3, 'nama' => 'Teknisi', 'orang' => 'Dimas Prasetyo', 'ikon' => 'wrench', 'warna' => 'lime',
            'tugas' => 'Mengambil laporan dari antrean, memperbaiki, dan mencatat tindakannya.',
            'judul' => 'Tangani satu kerusakan',
            'langkah' => [
                [['teknisi.laporan.index'], 'Buka antrean laporan', '/teknisi/laporan'],
                [['teknisi.laporan.take'], 'Ambil satu laporan yang disetujui', '/teknisi/laporan'],
                [['teknisi.laporan.update'], 'Perbarui status perbaikannya', '/teknisi/laporan'],
            ],
        ],
        'ms' => [
            'id' => 4, 'nama' => 'Maintenance Support', 'orang' => 'Bayu Nugroho', 'ikon' => 'cpu', 'warna' => 'teal',
            'tugas' => 'Mendaftarkan mesin baru dan mencetak stiker QR-nya.',
            'judul' => 'Daftarkan mesin baru',
            'langkah' => [
                [['mesin.index'], 'Buka daftar Mesin', '/mesin'],
                [['mesin.store'], 'Tambahkan satu mesin', '/mesin/create'],
                [['mesin.qr.print', 'mesin.qr.print-all'], 'Buka halaman cetak stiker QR', '/mesin/qr/print'],
            ],
        ],
        'data-entry' => [
            'id' => 5, 'nama' => 'Data Entry', 'orang' => 'Sari Wulandari', 'ikon' => 'identification-card', 'warna' => 'violet',
            'tugas' => 'Membuat akun karyawan, menentukan line, dan menyusun shift.',
            'judul' => 'Buatkan akun karyawan baru',
            'langkah' => [
                [['master.users.index'], 'Buka daftar Users', '/master/users'],
                [['master.users.store'], 'Tambahkan satu user', '/master/users/create'],
                [['master.kalender-jadwal.index'], 'Lihat Kalender Jadwal', '/master/kalender-jadwal'],
            ],
        ],
        'ceo' => [
            'id' => 6, 'nama' => 'CEO', 'orang' => 'Hendra Wijaya', 'ikon' => 'chart-line-up', 'warna' => 'indigo',
            'tugas' => 'Melihat mesin dan line yang paling sering bermasalah, serta lama perbaikannya.',
            'judul' => 'Cari mesin yang paling sering rusak',
            'langkah' => [
                [['ceo.laporan.index'], 'Buka Analitik Laporan', '/ceo/laporan'],
                [['ceo.laporan.show'], 'Buka satu laporan untuk melihat rinciannya', '/ceo/laporan/riwayat'],
                [['ceo.laporan.export.excel', 'ceo.laporan.export.pdf'], 'Unduh laporannya sebagai Excel atau PDF', '/ceo/laporan'],
            ],
        ],
    ];
}
