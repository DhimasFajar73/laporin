<?php

namespace Tests\Support;

use App\Models\Gedung;
use App\Models\LeaderLine;
use App\Models\LaporanKerusakan;
use App\Models\LineProduksi;
use App\Models\Mesin;
use App\Models\OperatorLine;
use App\Models\Role;
use App\Models\Shift;
use App\Models\TeknisiLine;
use App\Models\User;
use Illuminate\Support\Str;

trait BuildsLaporinData
{
    protected int $userSequence = 0;

    protected int $ticketSequence = 0;

    protected int $kodeSequence = 0;

    protected function seedRoles(): void
    {
        $definitions = [
            ['nama_role' => 'Operator', 'hak_akses' => 'operator'],
            ['nama_role' => 'Leader Area', 'hak_akses' => 'leader_area'],
            ['nama_role' => 'Teknisi', 'hak_akses' => 'teknisi'],
            ['nama_role' => 'Maintenance Support', 'hak_akses' => 'maintenance_support'],
            ['nama_role' => 'Data Entry', 'hak_akses' => 'data_entry'],
            ['nama_role' => 'CEO', 'hak_akses' => 'ceo'],
        ];

        foreach ($definitions as $definition) {
            Role::firstOrCreate(
                ['nama_role' => $definition['nama_role']],
                [
                    'hak_akses' => $definition['hak_akses'],
                    'deskripsi' => $definition['nama_role'],
                ]
            );
        }
    }

    protected function makeUser(string $roleName, array $attributes = []): User
    {
        $this->userSequence++;

        $role = Role::where('nama_role', $roleName)->firstOrFail();

        return User::create(array_merge([
            'nik' => 'TST' . str_pad((string) $this->userSequence, 5, '0', STR_PAD_LEFT),
            'id_role' => $role->id_role,
            'nama_user' => $roleName . ' ' . $this->userSequence,
            'email' => 'user' . $this->userSequence . '-' . Str::lower(Str::random(6)) . '@example.test',
            'nomor_telepon' => '081234567890',
            'password' => 'Password123',
            'status_aktif' => true,
            'wajib_ganti_password' => false,
        ], $attributes));
    }

    /** Kode berurutan: kode acak sesekali kembar dan membuat test gagal tanpa sebab. */
    protected function kodeUnik(string $awalan, int $digit): string
    {
        return $awalan . '-' . str_pad((string) ++$this->kodeSequence, $digit, '0', STR_PAD_LEFT);
    }

    protected function makeMasterData(): array
    {
        $gedungA = Gedung::create([
            'kode_gedung' => $this->kodeUnik('GDG', 4),
            'nama_gedung' => 'Gedung A',
            'lokasi' => 'Area 1',
        ]);

        $gedungB = Gedung::create([
            'kode_gedung' => $this->kodeUnik('GDG', 4),
            'nama_gedung' => 'Gedung B',
            'lokasi' => 'Area 2',
        ]);

        $shift = Shift::create([
            'nama_shift' => 'Pagi',
            'jam_mulai' => '06:00:00',
            'jam_selesai' => '14:00:00',
            'warna' => '#10b981',
            'status_aktif' => true,
        ]);

        $lineA = LineProduksi::create([
            'id_gedung' => $gedungA->id_gedung,
            'kode_line' => $this->kodeUnik('LINE', 4),
            'nama_line_produksi' => 'Line Produksi A',
        ]);

        $lineB = LineProduksi::create([
            'id_gedung' => $gedungA->id_gedung,
            'kode_line' => $this->kodeUnik('LINE', 4),
            'nama_line_produksi' => 'Line Produksi B',
        ]);

        $lineC = LineProduksi::create([
            'id_gedung' => $gedungB->id_gedung,
            'kode_line' => $this->kodeUnik('LINE', 4),
            'nama_line_produksi' => 'Line Produksi C',
        ]);

        $mesinA = Mesin::create([
            'id_line_produksi' => $lineA->id_line_produksi,
            'kode_mesin' => $this->kodeUnik('MC', 5),
            'nama_mesin' => 'Mesin Bubut A',
            'kondisi_mesin' => 'baik',
        ]);

        $mesinB = Mesin::create([
            'id_line_produksi' => $lineB->id_line_produksi,
            'kode_mesin' => $this->kodeUnik('MC', 5),
            'nama_mesin' => 'Mesin Frais B',
            'kondisi_mesin' => 'rusak_ringan',
        ]);

        $mesinC = Mesin::create([
            'id_line_produksi' => $lineC->id_line_produksi,
            'kode_mesin' => $this->kodeUnik('MC', 5),
            'nama_mesin' => 'Mesin CNC C',
            'kondisi_mesin' => 'rusak_berat',
        ]);

        return compact(
            'gedungA',
            'gedungB',
            'shift',
            'lineA',
            'lineB',
            'lineC',
            'mesinA',
            'mesinB',
            'mesinC'
        );
    }

    protected function placeOperator(User $user, int $lineId, ?int $shiftId = null): OperatorLine
    {
        return OperatorLine::create([
            'id_user' => $user->id_user,
            'id_line_produksi' => $lineId,
            'id_shift' => $shiftId,
            'tanggal_bergabung' => now()->subDay()->toDateString(),
            'tanggal_berakhir' => null,
        ]);
    }

    protected function placeLeader(User $user, int $lineId, ?int $shiftId = null): LeaderLine
    {
        return LeaderLine::create([
            'id_user' => $user->id_user,
            'id_line_produksi' => $lineId,
            'id_shift' => $shiftId,
            'tipe' => 'primary',
            'prioritas' => 1,
            'tanggal_bergabung' => now()->subDay()->toDateString(),
            'tanggal_berakhir' => null,
        ]);
    }

    protected function placeTeknisi(User $user, int $lineId, ?int $shiftId = null): TeknisiLine
    {
        return TeknisiLine::create([
            'id_user' => $user->id_user,
            'id_line_produksi' => $lineId,
            'id_shift' => $shiftId,
            'tipe' => 'primary',
            'prioritas' => 1,
            'tanggal_bergabung' => now()->subDay()->toDateString(),
            'tanggal_berakhir' => null,
        ]);
    }

    protected function makeReport(User $user, Mesin $mesin, array $attributes = []): LaporanKerusakan
    {
        $this->ticketSequence++;

        return LaporanKerusakan::create(array_merge([
            'nomor_tiket' => 'LPN-TEST-' . $this->ticketSequence . '-' . Str::upper(Str::random(4)),
            'id_user' => $user->id_user,
            'id_mesin' => $mesin->id_mesin,
            'id_line_produksi' => $mesin->id_line_produksi,
            'produk' => 'Produk Uji',
            'deskripsi_kerusakan' => 'Kerusakan mesin untuk pengujian fitur.',
            'tingkat_urgensi' => 'sedang',
            'status_laporan' => 'menunggu_verifikasi_leader',
            'tanggal_lapor' => now(),
        ], $attributes));
    }
}
