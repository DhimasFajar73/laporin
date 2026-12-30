<?php

namespace App\Support\Demo;

use App\Models\{AnggotaJadwalRotasi, ChatConversation, ChatMessage, ChatParticipant, DataMesinPerJam, Gedung, JadwalRotasiShift, LaporanKerusakan, LeaderLine, LineProduksi, Mesin, OperatorLine, RiwayatPerbaikan, Role, SesiShiftOperator, Shift, TeknisiLine, User, VerifikasiLaporan};
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Isi awal ruang demo. Semua nama, mesin, dan angkanya karangan; tanggalnya mengikuti hari ini. */
class DataDemo
{
    /** Bukan rahasia: hanya berlaku di ruang demo, dan ditampilkan ke pengunjung. */
    public const SANDI = 'Demo1234';

    private const LAPORAN = [
        // status, line, mesin ke-, urgensi, deskripsi, jam yang lalu
        ['menunggu_verifikasi_leader', 0, 2, 'tinggi', 'Spindle bergetar keras saat putaran di atas 6.000 rpm.', 1],
        ['menunggu_verifikasi_leader', 1, 1, 'kritis', 'Nozzle nomor 4 gagal mengambil komponen, line berhenti.', 2],
        ['menunggu_verifikasi_leader', 1, 4, 'sedang', 'Konveyor masuk tersendat setiap beberapa menit.', 5],
        ['disetujui_leader', 1, 2, 'kritis', 'Kepala mounter tidak kembali ke posisi awal.', 4],
        ['disetujui_leader', 2, 0, 'tinggi', 'Oli hidrolik menetes dari silinder utama.', 7],
        ['disetujui_leader', 2, 3, 'sedang', 'Suhu barrel turun naik lebih dari 10 derajat.', 27],
        ['diambil_teknisi', 2, 1, 'tinggi', 'Cetakan tidak menutup rapat, hasilnya banyak sirip.', 22],
        ['dalam_pengecekan', 1, 0, 'sedang', 'Kamera pembaca posisi sering meminta kalibrasi ulang.', 38],
        ['menunggu_sparepart', 2, 4, 'tinggi', 'Pompa hidrolik berdengung dan tekanannya turun.', 50],
        ['sedang_diperbaiki', 0, 4, 'kritis', 'Motor sumbu Z mati mendadak di tengah pemotongan.', 29],
        ['menunggu_verifikasi_selesai', 0, 1, 'sedang', 'Cairan pendingin tidak keluar dari nozzle kedua.', 30],
        ['perbaikan_ulang', 3, 2, 'rendah', 'Segel kemasan kadang terbuka di sisi kiri.', 72],
        ['ditolak_leader', 3, 1, 'rendah', 'Lampu indikator redup.', 60],
    ];

    private const SELESAI = [
        ['Belt konveyor putus.', 'Belt diganti baru', 'Belt aus'],
        ['Sensor pintu tidak terbaca sehingga mesin tidak mau jalan.', 'Sensor dibersihkan dan disetel ulang', 'Debu menutup sensor'],
        ['Suara kasar dari gearbox.', 'Bearing gearbox diganti', 'Bearing aus'],
        ['Tekanan angin turun di bawah 5 bar.', 'Selang angin yang bocor diganti', 'Selang retak'],
        ['Layar panel mati total.', 'Catu daya panel diganti', 'Catu daya rusak'],
    ];

    public function isi(): void
    {
        mt_srand(20);
        $kini = CarbonImmutable::now();
        $peran = [];
        foreach (['Operator' => 'operator', 'Leader Area' => 'leader_area', 'Teknisi' => 'teknisi', 'Maintenance Support' => 'maintenance_support', 'Data Entry' => 'data_entry', 'CEO' => 'ceo'] as $nama => $hak) {
            $peran[$nama] = Role::firstOrCreate(['nama_role' => $nama], ['hak_akses' => $hak, 'deskripsi' => $nama]);
        }
        $orang = fn (string $nama, string $role) => User::create([
            'nik' => 'DMO' . str_pad((string) (User::max('id_user') + 1), 5, '0', STR_PAD_LEFT), 'id_role' => $peran[$role]->id_role, 'nama_user' => $nama,
            'email' => Str::slug($nama, '.') . '@contoh.test', 'nomor_telepon' => null, 'password' => self::SANDI, 'status_aktif' => true,
            'wajib_ganti_password' => false, 'tanggal_join' => $kini->subMonths(mt_rand(4, 40))->toDateString(),
        ]);
        // Urutan ini dipakai Skenario::AKUN.
        [$andi, $rina, $dimas, $bayu, $sari, $hendra] = [$orang('Andi Saputra', 'Operator'), $orang('Rina Kartika', 'Leader Area'), $orang('Dimas Prasetyo', 'Teknisi'), $orang('Bayu Nugroho', 'Maintenance Support'), $orang('Sari Wulandari', 'Data Entry'), $orang('Hendra Wijaya', 'CEO')];
        [$lina, $yuni, $rizky, $putri, $eko, $maya] = array_map(fn ($n) => $orang($n, 'Operator'), ['Lina Marlina', 'Yuni Kartika', 'Rizky Maulana', 'Putri Anggraini', 'Eko Purnomo', 'Maya Sari']);
        [$tono, $gilang, $wahyu] = [$orang('Tono Suharto', 'Leader Area'), $orang('Gilang Permana', 'Teknisi'), $orang('Wahyu Hidayat', 'Maintenance Support')];

        $gedung = array_map(fn ($g) => Gedung::create(['kode_gedung' => $g[0], 'nama_gedung' => $g[1], 'lokasi' => $g[2]]), [['GDG-A', 'Gedung A', 'Area utara'], ['GDG-B', 'Gedung B', 'Area selatan']]);
        $line = [];
        foreach ([['LN-01', 'Automotive Sensor', 0], ['LN-02', 'PCB Assembly', 0], ['LN-03', 'Injection Molding', 1], ['LN-04', 'Packaging', 1]] as [$kode, $nama, $g]) {
            $line[] = LineProduksi::create(['id_gedung' => $gedung[$g]->id_gedung, 'kode_line' => $kode, 'nama_line_produksi' => $nama]);
        }
        $mesin = [];
        foreach (['CNC Milling', 'SMT Mounter', 'Injection Press', 'Heat Sealer'] as $l => $nama) {
            for ($i = 0; $i < 5; $i++) {
                $mesin[$l][$i] = Mesin::create(['id_line_produksi' => $line[$l]->id_line_produksi, 'kode_mesin' => sprintf('MC-%03d', $l * 5 + $i + 1), 'nama_mesin' => $nama . ' ' . ($i + 1), 'kondisi_mesin' => 'baik']);
            }
        }

        $shift = array_map(fn ($s) => Shift::create(['nama_shift' => $s[0], 'jam_mulai' => $s[1], 'jam_selesai' => $s[2], 'warna' => $s[3], 'status_aktif' => true]), [['Pagi', '06:00:00', '14:00:00', '#f59e0b'], ['Siang', '14:00:00', '22:00:00', '#3b82f6'], ['Malam', '22:00:00', '06:00:00', '#6366f1']]);
        $ke = fn (CarbonImmutable $t) => $t->hour < 6 || $t->hour >= 22 ? 2 : ($t->hour < 14 ? 0 : 1);
        $giliran = $ke($kini);
        $mulaiPenempatan = $kini->subMonths(3)->toDateString();
        $tempat = ['id_shift' => null, 'tanggal_bergabung' => $mulaiPenempatan, 'tanggal_berakhir' => null];
        foreach ([[$andi, 0], [$lina, 0], [$yuni, 1], [$rizky, 1], [$putri, 2], [$eko, 2], [$maya, 3]] as [$u, $l]) {
            OperatorLine::create($tempat + ['id_user' => $u->id_user, 'id_line_produksi' => $line[$l]->id_line_produksi]);
        }
        $utama = $tempat + ['tipe' => 'primary', 'prioritas' => 1];
        foreach ([[$rina, 0], [$rina, 1], [$tono, 2], [$tono, 3]] as [$u, $l]) LeaderLine::create($utama + ['id_user' => $u->id_user, 'id_line_produksi' => $line[$l]->id_line_produksi]);
        foreach ([[$dimas, 1], [$dimas, 2], [$dimas, 0], [$gilang, 3]] as [$u, $l]) TeknisiLine::create($utama + ['id_user' => $u->id_user, 'id_line_produksi' => $line[$l]->id_line_produksi]);

        // Grup A selalu sedang bertugas sekarang, supaya operator demo langsung bisa bekerja.
        $urutan = [$shift[$giliran], $shift[($giliran + 1) % 3], $shift[($giliran + 2) % 3]];
        foreach ([['Grup Produksi A', 0, [$andi, $yuni, $putri]], ['Grup Produksi B', 1, [$lina, $rizky, $eko]], ['Grup Produksi C', 2, [$maya, $dimas]]] as [$nama, $geser, $anggota]) {
            $awal = $kini->subDays(2)->toDateString();
            $grup = JadwalRotasiShift::create(['nama_jadwal' => $nama, 'interval_hari' => 6, 'jumlah_hari_libur' => 2, 'urutan_shift' => array_map(fn ($i) => $urutan[($i + $geser) % 3]->id_shift, [0, 1, 2]), 'tanggal_mulai' => $awal, 'status_aktif' => true, 'id_user_pembuat' => $sari->id_user]);
            foreach ($anggota as $u) AnggotaJadwalRotasi::create(['id_jadwal_rotasi' => $grup->id_jadwal_rotasi, 'id_user' => $u->id_user, 'tanggal_mulai_rotasi' => $awal, 'status_aktif' => true]);
        }

        $this->produksi($kini, [[$andi, $mesin[0]], [$lina, $mesin[0]], [$yuni, $mesin[1]]], $shift, $giliran);
        $this->laporan($kini, $mesin, [[$andi, $lina], [$yuni, $rizky], [$putri, $eko], [$maya]], [$rina, $rina, $tono, $tono], [$dimas, $dimas, $dimas, $gilang]);
        $this->pesan($kini, $rina, $dimas, $andi, $lina);
    }

    private function produksi(CarbonImmutable $kini, array $pasangan, array $shift, int $giliran): void
    {
        foreach ($pasangan as $p => [$operator, $mesin]) {
            for ($h = 16; $h >= 0; $h--) {
                if ($h && $kini->subDays($h)->isSunday()) continue;
                if (!$h && $p === 1) continue;
                $s = $shift[$h ? ($p === 1 ? 1 : 0) : $giliran];
                // Shift malam yang sudah lewat tengah malam dimulai kemarin.
                $tanggal = $kini->subDays($h + (!$h && $giliran === 2 && $kini->hour < 6 ? 1 : 0))->startOfDay();
                $mulai = $tanggal->setTimeFromTimeString($s->jam_mulai);
                $unit = $mesin[[0, 3, 0, 2, 3][$h % 5]];
                $sesi = SesiShiftOperator::create([
                    'id_user' => $operator->id_user, 'id_shift' => $s->id_shift, 'id_mesin' => $unit->id_mesin, 'tanggal_shift' => $tanggal->toDateString(),
                    'shift_mulai_at' => $mulai, 'shift_selesai_at' => $mulai->addHours(8), 'batas_check_out_at' => $mulai->addMinutes(510), 'check_in_at' => $mulai->subMinutes(mt_rand(2, 14)),
                    'check_out_at' => $h ? $mulai->addMinutes(482) : null, 'status' => $h ? 'selesai' : 'aktif', 'check_out_jenis' => $h ? 'manual' : null,
                ]);
                $jam = $h ? 8 : min(8, max(0, (int) floor($mulai->diffInMinutes($kini) / 60)));
                for ($j = 1; $j <= $jam; $j++) {
                    $jumlah = mt_rand(520, 760);
                    DataMesinPerJam::create([
                        'id_sesi' => $sesi->id_sesi, 'id_user' => $operator->id_user, 'id_mesin' => $unit->id_mesin, 'id_line_produksi' => $unit->id_line_produksi, 'tanggal' => $tanggal->toDateString(),
                        'jam_ke' => $j, 'slot_mulai_at' => $mulai->addHours($j - 1), 'slot_selesai_at' => $mulai->addHours($j), 'jumlah_produksi' => $jumlah, 'jumlah_reject' => (int) round($jumlah * mt_rand(4, 32) / 1000), 'kondisi_mesin' => 'baik',
                    ]);
                }
            }
        }
    }

    private function laporan(CarbonImmutable $kini, array $mesin, array $operator, array $leader, array $teknisi): void
    {
        $lama = [];
        $jam = 74;
        for ($i = 0; $i < 44; $i++) {
            $jam += [3, 9, 26, 5, 14, 2, 31, 11, 4, 19][$i % 10] + mt_rand(0, 5);
            [$keluhan] = self::SELESAI[$i % 5];
            $lama[] = ['selesai', [0, 1, 2, 1, 0, 3, 2, 1][$i % 8], [2, 0, 4, 1, 3][($i * 2) % 5], ['sedang', 'tinggi', 'rendah', 'kritis', 'sedang'][$i % 5], $keluhan, $jam];
        }
        foreach ([...array_reverse($lama), ...array_reverse(self::LAPORAN)] as $i => [$status, $l, $m, $urgensi, $keluhan, $jam]) {
            $pada = $kini->subHours($jam)->subMinutes(mt_rand(3, 50));
            $unit = $mesin[$l][$m];
            $pelapor = $operator[$l][mt_rand(0, 99) < 62 ? 0 : count($operator[$l]) - 1];
            $laporan = LaporanKerusakan::forceCreate([
                'nomor_tiket' => 'LPN-' . $pada->format('YmdHis') . '-' . (100 + $i * 7), 'id_user' => $pelapor->id_user, 'id_mesin' => $unit->id_mesin, 'id_line_produksi' => $unit->id_line_produksi,
                'produk' => ['Sensor suhu', 'Papan kontrol', 'Rumah sensor', 'Karton 12 isi'][$l], 'deskripsi_kerusakan' => $keluhan, 'tingkat_urgensi' => $urgensi, 'status_laporan' => $status, 'tanggal_lapor' => $pada, 'created_at' => $pada, 'updated_at' => $pada,
            ]);
            $id = $laporan->id_laporan_kerusakan;
            if ($status === 'menunggu_verifikasi_leader') continue;

            $cek = $pada->addMinutes(mt_rand(6, 40));
            VerifikasiLaporan::forceCreate(['id_laporan_kerusakan' => $id, 'id_leader' => $leader[$l]->id_user, 'jenis_verifikasi' => 'verifikasi_awal', 'hasil_verifikasi' => $status === 'ditolak_leader' ? 'ditolak' : 'disetujui', 'catatan_verifikasi' => $status === 'ditolak_leader' ? 'Bukan kerusakan, cukup ganti lampu.' : null, 'created_at' => $cek, 'updated_at' => $cek]);
            if (in_array($status, ['ditolak_leader', 'disetujui_leader'], true)) {
                if ($status === 'disetujui_leader') $unit->update(['kondisi_mesin' => in_array($urgensi, ['tinggi', 'kritis'], true) ? 'rusak_berat' : 'rusak_ringan']);
                continue;
            }
            $ambil = $cek->addMinutes(mt_rand(8, 45));
            [, $tindakan, $penyebab] = self::SELESAI[$i % 5];
            $riwayat = fn (string $kerja, CarbonImmutable $t, array $isi = []) => RiwayatPerbaikan::forceCreate($isi + ['id_laporan_kerusakan' => $id, 'id_user' => $teknisi[$l]->id_user, 'status_pekerjaan' => $kerja, 'waktu_mulai' => $ambil, 'created_at' => $t, 'updated_at' => $t]);
            $riwayat('pending', $ambil);
            if (!in_array($status, ['selesai', 'menunggu_verifikasi_selesai', 'perbaikan_ulang'], true)) {
                $unit->update(['kondisi_mesin' => in_array($urgensi, ['tinggi', 'kritis'], true) ? 'rusak_berat' : 'rusak_ringan']);
                continue;
            }
            $beres = $ambil->addMinutes(mt_rand(35, 190));
            $riwayat('selesai', $beres, ['tindakan' => $tindakan, 'penyebab' => $penyebab, 'downtime_menit' => (int) $pada->diffInMinutes($beres), 'waktu_selesai' => $beres]);
            if ($status !== 'menunggu_verifikasi_selesai') {
                $akhir = $beres->addMinutes(mt_rand(5, 30));
                VerifikasiLaporan::forceCreate(['id_laporan_kerusakan' => $id, 'id_leader' => $leader[$l]->id_user, 'jenis_verifikasi' => 'verifikasi_akhir', 'hasil_verifikasi' => $status === 'selesai' ? 'disetujui' : 'ditolak', 'catatan_verifikasi' => $status === 'selesai' ? null : 'Segelnya masih terbuka di dua kemasan.', 'created_at' => $akhir, 'updated_at' => $akhir]);
            } else {
                $unit->update(['kondisi_mesin' => 'rusak_ringan']);
            }
        }
        foreach (LaporanKerusakan::latest('tanggal_lapor')->limit(8)->get() as $i => $l) {
            $status = $l->status_laporan;
            $pesan = match ($status) {
                'menunggu_verifikasi_leader' => "Laporan {$l->nomor_tiket} menunggu verifikasi Anda.",
                'disetujui_leader' => "Laporan {$l->nomor_tiket} siap diambil.",
                default => "Laporan {$l->nomor_tiket} diperbarui.",
            };
            foreach (User::orderBy('id_user')->limit(6)->get() as $u) {
                if (!in_array($u->id_user, [1, 2, 3], true) || ($status === 'menunggu_verifikasi_leader') !== ($u->id_user === 2)) continue;
                DB::table('notifications')->insert(['id' => Str::uuid(), 'type' => \App\Notifications\LaporanStatusNotification::class, 'notifiable_type' => User::class, 'notifiable_id' => $u->id_user, 'data' => json_encode(['laporan_id' => $l->id_laporan_kerusakan, 'nomor_tiket' => $l->nomor_tiket, 'status' => $status, 'pesan' => $pesan]), 'read_at' => $i > 4 ? $kini : null, 'created_at' => $l->tanggal_lapor, 'updated_at' => $l->tanggal_lapor]);
            }
        }
    }

    private function pesan(CarbonImmutable $kini, User $rina, User $dimas, User $andi, User $lina): void
    {
        $obrolan = [
            [[$rina, $dimas], null, [[0, 'Dimas, SMT Mounter 3 sudah saya setujui. Tolong didahulukan ya.', 34], [1, 'Siap, Bu. Saya ke sana setelah Injection Press 2.', 31], [0, 'Kira-kira berapa lama?', 30], [1, 'Kalau cuma sensornya, 30 menit cukup.', 28], [0, 'Oke, saya kabari line PCB.', 27]]],
            [[$rina, $andi], null, [[1, 'Bu, CNC Milling 3 bergetar lagi. Laporannya sudah saya kirim.', 58], [0, 'Sudah masuk, saya cek sebentar.', 55], [1, 'Baik, Bu.', 54]]],
            [[$rina, $andi, $lina], 'Line Automotive Sensor', [[0, 'Target hari ini 5.000 ya, tim.', 200], [2, 'Siap, Bu', 196], [1, 'Mesin 1 lancar dari jam pertama', 190]]],
        ];
        foreach ($obrolan as [$orang, $nama, $isi]) {
            $id = array_map(fn ($u) => $u->id_user, $orang);
            $c = ChatConversation::create(['conversation_type' => $nama ? 'group' : 'personal', 'name' => $nama, 'created_by' => $id[0]] + ($nama ? [] : ['personal_user_one_id' => min($id), 'personal_user_two_id' => max($id)]));
            foreach ($id as $k => $u) ChatParticipant::create(['id_conversation' => $c->id_conversation, 'id_user' => $u, 'role_in_conversation' => $nama && !$k ? 'admin' : 'member', 'joined_at' => $kini->subDays(20)]);
            foreach ($isi as [$siapa, $teks, $menit]) ChatMessage::forceCreate(['id_conversation' => $c->id_conversation, 'id_sender' => $id[$siapa], 'message_type' => 'text', 'isi' => $teks, 'created_at' => $kini->subMinutes($menit), 'updated_at' => $kini->subMinutes($menit)]);
        }
    }
}
