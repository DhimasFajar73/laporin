<?php

namespace App\Services\Laporan;

use App\Events\LaporanUpdated;
use App\Models\LaporanKerusakan;
use App\Models\LeaderLine;
use App\Models\PengalihanTeknisi;
use App\Models\RiwayatPerbaikan;
use App\Models\TeknisiLine;
use App\Models\User;
use App\Notifications\LaporanStatusNotification;
use App\Support\AuditLogger;
use Exception;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RepairService
{
    /**
     * Teknisi mengambil tiket untuk pertama kali.
     */
    public function take(
        LaporanKerusakan $laporan,
        string $password,
        int $userId
    ): bool {
        if (!Hash::check(
            $password,
            auth()->user()->getAuthPassword()
        )) {
            return false;
        }

        $idLaporan = $laporan->id_laporan_kerusakan;

        $berhasil = DB::transaction(function () use ($idLaporan, $userId) {
            $laporanTerkunci = LaporanKerusakan::whereKey($idLaporan)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $laporanTerkunci->status_laporan === 'disetujui_leader',
                422,
                'Laporan tidak tersedia untuk diambil.'
            );

            if ($laporanTerkunci->id_teknisi_aktif !== null) {
                return false;
            }

            $laporanTerkunci->update([
                'status_laporan' => 'diambil_teknisi',
                'id_teknisi_aktif' => $userId,
            ]);

            RiwayatPerbaikan::create([
                'id_laporan_kerusakan' =>
                    $laporanTerkunci->id_laporan_kerusakan,
                'id_user' => $userId,
                'status_pekerjaan' => 'pending',
                'waktu_mulai' => now(),
            ]);

            return true;
        });

        if ($berhasil) {
            $laporan = $laporan->fresh();

            AuditLogger::write(
                'Teknisi mengambil laporan',
                'laporan_kerusakan',
                $laporan->id_laporan_kerusakan,
                [],
                $laporan->toArray()
            );

            event(new LaporanUpdated($laporan, 'taken'));
        }

        return $berhasil;
    }

    /**
     * Teknisi memperbarui pekerjaan.
     */
    public function update(
        LaporanKerusakan $laporan,
        array $data,
        int $userId
    ): LaporanKerusakan {
        $before = $laporan->toArray();

        $newReportStatus = $data['status_pekerjaan'] === 'selesai'
            ? 'menunggu_verifikasi_selesai'
            : $data['status_pekerjaan'];

        DB::transaction(function () use (
            $laporan,
            $data,
            $userId,
            $newReportStatus
        ) {
            $laporanTerkunci = LaporanKerusakan::whereKey(
                $laporan->getKey()
            )
                ->lockForUpdate()
                ->firstOrFail();

            $allowedStatuses = [
                'diambil_teknisi',
                'dalam_pengecekan',
                'menunggu_sparepart',
                'sedang_diperbaiki',
                'perbaikan_ulang',
            ];

            abort_unless(
                in_array(
                    $laporanTerkunci->status_laporan,
                    $allowedStatuses,
                    true
                ),
                422,
                'Status laporan tidak dapat diperbarui oleh teknisi.'
            );

            abort_unless(
                (string) $laporanTerkunci->id_teknisi_aktif ===
                    (string) $userId,
                403,
                'Anda bukan teknisi yang bertanggung jawab atas laporan ini.'
            );

            $waktuMulai = !empty($data['waktu_mulai'])
                ? Carbon::parse($data['waktu_mulai'])
                : now();

            $waktuSelesai = !empty($data['waktu_selesai'])
                ? Carbon::parse($data['waktu_selesai'])
                : (
                    $data['status_pekerjaan'] === 'selesai'
                        ? now()
                        : null
                );

            if (
                $waktuSelesai !== null
                && $waktuSelesai->lt($waktuMulai)
            ) {
                throw new Exception(
                    'Tanggal dan waktu selesai tidak boleh lebih awal dari tanggal dan waktu mulai.'
                );
            }

            $laporanTerkunci->update([
                'status_laporan' => $newReportStatus,
            ]);

            RiwayatPerbaikan::create([
                'id_laporan_kerusakan' =>
                    $laporanTerkunci->id_laporan_kerusakan,
                'id_user' => $userId,
                'status_pekerjaan' => $data['status_pekerjaan'],
                'tindakan' => $data['tindakan'] ?? null,
                'sparepart_diganti' => $data['sparepart_diganti'] ?? null,
                'waktu_mulai' => $waktuMulai,
                'waktu_selesai' => $waktuSelesai,
                'catatan' => $data['catatan'] ?? null,
            ]);
        });

        $laporan = $laporan->fresh();

        AuditLogger::write(
            'Teknisi memperbarui pekerjaan laporan',
            'laporan_kerusakan',
            $laporan->id_laporan_kerusakan,
            $before,
            $laporan->toArray()
        );

        event(new LaporanUpdated($laporan, 'repair_update'));

        return $laporan;
    }

    /**
     * Leader mengalihkan laporan ke teknisi lain.
     */
    public function handover(
        LaporanKerusakan $laporan,
        int $teknisiBaruId,
        int $leaderId,
        string $alasan
    ): LaporanKerusakan {

        $before = $laporan->toArray();
        $teknisiLamaId = null;

        DB::transaction(function () use (
            $laporan,
            $teknisiBaruId,
            $leaderId,
            $alasan,
            &$teknisiLamaId
        ) {
            // Kunci laporan agar tidak terjadi pengalihan bersamaan.
            $laporanTerkunci = LaporanKerusakan::whereKey(
                $laporan->getKey()
            )
                ->lockForUpdate()
                ->firstOrFail();

            $allowedStatuses = [
                'diambil_teknisi',
                'dalam_pengecekan',
                'menunggu_sparepart',
                'sedang_diperbaiki',
                'perbaikan_ulang',
            ];

            abort_unless(
                in_array(
                    $laporanTerkunci->status_laporan,
                    $allowedStatuses,
                    true
                ),
                422,
                'Laporan tidak dapat dialihkan pada status saat ini.'
            );

            $teknisiLamaId = $laporanTerkunci->id_teknisi_aktif;

            abort_if(
                !$teknisiLamaId,
                422,
                'Laporan belum memiliki teknisi penanggung jawab.'
            );

            abort_if(
                (string) $teknisiLamaId === (string) $teknisiBaruId,
                422,
                'Teknisi tujuan merupakan penanggung jawab saat ini.'
            );

            // Pastikan Leader masih memiliki permission.
            $leader = User::query()
                ->where('id_user', $leaderId)
                ->firstOrFail();

            abort_unless(
                $leader->hasPermission('laporan.verify'),
                403,
                'Leader tidak memiliki hak untuk mengalihkan teknisi.'
            );

            $tanggalHariIni = now()->toDateString();

            // Pastikan Leader memiliki penempatan aktif pada line laporan.
            $leaderMemilikiLine = LeaderLine::query()
                ->where('id_user', $leaderId)
                ->where(
                    'id_line_produksi',
                    $laporanTerkunci->id_line_produksi
                )
                ->where(function ($query) use ($tanggalHariIni) {
                    $query->whereNull('tanggal_bergabung')
                        ->orWhereDate(
                            'tanggal_bergabung',
                            '<=',
                            $tanggalHariIni
                        );
                })
                ->where(function ($query) use ($tanggalHariIni) {
                    $query->whereNull('tanggal_berakhir')
                        ->orWhereDate(
                            'tanggal_berakhir',
                            '>=',
                            $tanggalHariIni
                        );
                })
                ->exists();

            abort_unless(
                $leaderMemilikiLine,
                403,
                'Leader tidak memiliki penempatan aktif pada line laporan ini.'
            );

            // Ambil teknisi tujuan.
            $teknisiBaru = User::query()
                ->where('id_user', $teknisiBaruId)
                ->lockForUpdate()
                ->firstOrFail();

            // Pastikan akun teknisi masih aktif.
            abort_unless(
                (bool) $teknisiBaru->status_aktif,
                422,
                'Teknisi tujuan sudah tidak aktif.'
            );

            // Pastikan teknisi memiliki permission perbaikan.
            abort_unless(
                $teknisiBaru->hasPermission('laporan.repair'),
                422,
                'Teknisi tujuan tidak memiliki permission laporan.repair.'
            );

            // Pastikan teknisi mempunyai penempatan aktif pada line yang sama.
            $teknisiMemilikiLine = TeknisiLine::query()
                ->where('id_user', $teknisiBaruId)
                ->where(
                    'id_line_produksi',
                    $laporanTerkunci->id_line_produksi
                )
                ->where(function ($query) use ($tanggalHariIni) {
                    $query->whereNull('tanggal_bergabung')
                        ->orWhereDate(
                            'tanggal_bergabung',
                            '<=',
                            $tanggalHariIni
                        );
                })
                ->where(function ($query) use ($tanggalHariIni) {
                    $query->whereNull('tanggal_berakhir')
                        ->orWhereDate(
                            'tanggal_berakhir',
                            '>=',
                            $tanggalHariIni
                        );
                })
                ->exists();

            abort_unless(
                $teknisiMemilikiLine,
                422,
                'Teknisi tujuan tidak memiliki penempatan aktif pada line laporan ini.'
            );

            // Catat riwayat pengalihan.
            PengalihanTeknisi::create([
                'id_laporan_kerusakan' =>
                    $laporanTerkunci->id_laporan_kerusakan,
                'id_teknisi_lama' => $teknisiLamaId,
                'id_teknisi_baru' => $teknisiBaruId,
                'id_leader' => $leaderId,
                'alasan' => $alasan,
            ]);

            // Ganti penanggung jawab aktif.
            $laporanTerkunci->update([
                'id_teknisi_aktif' => $teknisiBaruId,
            ]);

            // Buat riwayat pekerjaan teknisi pengganti.
            RiwayatPerbaikan::create([
                'id_laporan_kerusakan' =>
                    $laporanTerkunci->id_laporan_kerusakan,
                'id_user' => $teknisiBaruId,
                'status_pekerjaan' => 'pending',
                'waktu_mulai' => now(),
                'catatan' =>
                    'Menerima pengalihan pekerjaan dari Leader. Alasan: '
                    . $alasan,
            ]);
        });

        // Ambil data laporan terbaru setelah transaksi berhasil.
        $laporan = $laporan->fresh()->load('user');

        // Ambil data pengguna yang terlibat.
        $teknisiLama = User::find($teknisiLamaId);
        $teknisiBaru = User::find($teknisiBaruId);
        $leader = User::find($leaderId);
        $pelapor = $laporan->user;

        $nomorTiket = $laporan->nomor_tiket
            ?? 'Laporan #' . $laporan->getKey();

        $namaLeader = $leader?->nama_user ?? 'Leader';

        $namaTeknisiLama = $teknisiLama?->nama_user
            ?? 'Teknisi sebelumnya';

        $namaTeknisiBaru = $teknisiBaru?->nama_user
            ?? 'Teknisi baru';

        // ==========================================
        // NOTIFIKASI TEKNISI BARU
        // ==========================================
        if ($teknisiBaru) {
            $teknisiBaru->notify(
                new LaporanStatusNotification(
                    $laporan,
                    "Laporan {$nomorTiket} telah dialihkan kepada Anda oleh {$namaLeader}. Silakan lanjutkan penanganan kerusakan. Alasan: {$alasan}"
                )
            );
        }

        // ==========================================
        // NOTIFIKASI TEKNISI LAMA
        // ==========================================
        if ($teknisiLama) {
            $teknisiLama->notify(
                new LaporanStatusNotification(
                    $laporan,
                    "Tanggung jawab laporan {$nomorTiket} telah dialihkan dari Anda kepada {$namaTeknisiBaru} oleh {$namaLeader}. Alasan: {$alasan}"
                )
            );
        }

        // ==========================================
        // NOTIFIKASI PELAPOR
        // ==========================================
        if ($pelapor) {
            $pelapor->notify(
                new LaporanStatusNotification(
                    $laporan,
                    "Teknisi yang menangani laporan {$nomorTiket} telah berubah. {$namaTeknisiLama} digantikan oleh {$namaTeknisiBaru}."
                )
            );
        }

        // Catat audit log.
        AuditLogger::write(
            'Leader mengalihkan teknisi laporan',
            'laporan_kerusakan',
            $laporan->id_laporan_kerusakan,
            $before,
            $laporan->toArray()
        );

        // Kirim event pembaruan laporan.
        event(new LaporanUpdated($laporan, 'technician_handover'));

        return $laporan;
    }
}
