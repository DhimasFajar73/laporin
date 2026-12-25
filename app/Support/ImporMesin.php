<?php

namespace App\Support;

use App\Models\LineProduksi;
use App\Models\Mesin;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Satu baris mesin dari Excel atau hasil tempel: dirapikan, diperiksa, lalu disimpan.
 *
 * Aturan:
 * - Kode yang sudah terdaftar memperbarui mesinnya; kode mesin di arsip ditolak.
 * - Kolom kosong tidak menghapus data mesin lama. Kondisi kosong pada mesin baru berarti Baik.
 * - Kondisi mesin yang laporannya masih berjalan tidak diubah, karena mengikuti laporannya.
 */
class ImporMesin
{
    /** Kunci kolom => [judul di Excel, keterangan, judul lain yang dikenali]. */
    public const KOLOM = [
        'kode_mesin' => ['Kode Mesin', 'Tidak boleh sama. Kode yang sudah terdaftar akan memperbarui mesinnya.', ['kode', 'no mesin', 'nomor mesin', 'id mesin', 'machine code', 'machine no', 'code', 'no aset']],
        'nama_mesin' => ['Nama Mesin', 'Contoh: Mesin Assembly 01.', ['nama', 'mesin', 'machine', 'machine name', 'name']],
        'line' => ['Line', 'Kode atau nama line yang sudah terdaftar.', ['kode line', 'nama line', 'line produksi', 'lini', 'production line']],
        'gedung' => ['Gedung', 'Hanya perlu kalau ada nama line yang sama di dua gedung.', ['nama gedung', 'building', 'plant', 'lokasi']],
        'kondisi' => ['Kondisi', 'Baik, Rusak Ringan, Rusak Berat, atau Maintenance. Kosong berarti Baik untuk mesin baru.', ['kondisi mesin', 'status', 'condition']],
        'tanggal_instalasi' => ['Tanggal Dipasang', 'Contoh: 2025-03-17 atau 17/03/2025.', ['tanggal instalasi', 'tanggal pasang', 'tgl pasang', 'tgl instalasi', 'tanggal install', 'installation date', 'tanggal']],
    ];

    public const WAJIB = ['kode_mesin', 'nama_mesin', 'line'];

    private const KONDISI_LAIN = ['bagus' => 'baik', 'normal' => 'baik', 'ok' => 'baik', 'good' => 'baik', 'perawatan' => 'maintenance'];

    private ?Collection $lines = null;

    /** @param bool $bolehUbah false bila pengimpor hanya boleh menambah mesin */
    public function __construct(private bool $bolehUbah = true)
    {
    }

    /** @return array<string, string> */
    public function rapikan(array $baris): array
    {
        $data = [];

        foreach (array_keys(self::KOLOM) as $kunci) {
            $data[$kunci] = is_scalar($baris[$kunci] ?? null) ? trim((string) $baris[$kunci]) : '';
        }

        try {
            $data['tanggal_instalasi'] = TanggalImpor::baca($data['tanggal_instalasi'])?->toDateString() ?? '';
        } catch (InvalidArgumentException) {
            // Biarkan apa adanya; periksa() yang melaporkan salahnya.
        }

        return $data;
    }

    /** Mesin yang kodenya ada di baris ini, termasuk yang di arsip. Kuncinya kode dengan huruf kecil. */
    public function mesinLama(array $kode): Collection
    {
        return $this->cariMesin($kode)->with('line.gedung')->get()->keyBy(fn ($mesin) => mb_strtolower($mesin->kode_mesin));
    }

    /** Kunci kolom => pesan. Kosong berarti baris siap disimpan. */
    public function periksa(array $data, ?Mesin $lama): array
    {
        $galat = [];

        if ($data['kode_mesin'] === '') {
            $galat['kode_mesin'] = 'Kode mesin kosong.';
        } elseif (mb_strlen($data['kode_mesin']) > 30) {
            $galat['kode_mesin'] = 'Kode mesin maksimal 30 karakter.';
        } elseif ($lama?->trashed()) {
            $galat['kode_mesin'] = 'Kode ini dipakai mesin di Arsip Mesin.';
        } elseif ($lama && !$this->bolehUbah) {
            $galat['kode_mesin'] = 'Kode ini sudah terdaftar, dan Anda tidak punya izin mengubah mesin.';
        }

        if ($data['nama_mesin'] === '' && !$lama) {
            $galat['nama_mesin'] = 'Nama mesin kosong.';
        } elseif (mb_strlen($data['nama_mesin']) > 100) {
            $galat['nama_mesin'] = 'Nama mesin maksimal 100 karakter.';
        }

        $lines = $this->cariLine($data['line'], $data['gedung']);
        $nama = Str::limit($data['line'], 40);

        if ($data['line'] === '') {
            if (!$lama) {
                $galat['line'] = 'Line kosong.';
            }
        } elseif ($lines->isEmpty()) {
            $galat['line'] = $this->cariLine($data['line'])->isEmpty()
                ? "Line \"{$nama}\" tidak terdaftar."
                : "Line \"{$nama}\" tidak ada di gedung \"" . Str::limit($data['gedung'], 40) . '".';
        } elseif ($lines->count() > 1) {
            $galat['line'] = "Ada {$lines->count()} line bernama \"{$nama}\". Pilih salah satu.";
        }

        if ($data['kondisi'] !== '' && $this->kondisi($data['kondisi']) === null) {
            $galat['kondisi'] = 'Kondisi "' . Str::limit($data['kondisi'], 40) . '" tidak dikenali.';
        }

        try {
            TanggalImpor::baca($data['tanggal_instalasi']);
        } catch (InvalidArgumentException $e) {
            $galat['tanggal_instalasi'] = $e->getMessage();
        }

        return $galat;
    }

    /**
     * Isian yang akan disimpan. Panggil hanya untuk baris yang lolos periksa().
     *
     * @return array{0: array<string, mixed>, 1: string} kolom tabel mesin, dan catatan bila ada isian yang dilewati
     */
    public function isian(array $data, ?Mesin $lama): array
    {
        $isi = array_filter([
            'nama_mesin' => $data['nama_mesin'],
            'id_line_produksi' => $data['line'] === '' ? null : $this->cariLine($data['line'], $data['gedung'])->first()->id_line_produksi,
            'kondisi_mesin' => $this->kondisi($data['kondisi']),
            'tanggal_instalasi' => $data['tanggal_instalasi'],
        ], 'filled');

        if (!$lama) {
            return [['kode_mesin' => $data['kode_mesin'], ...$isi, 'kondisi_mesin' => $isi['kondisi_mesin'] ?? 'baik'], ''];
        }

        if (isset($isi['kondisi_mesin']) && $isi['kondisi_mesin'] !== $lama->kondisi_mesin && $lama->laporan()->masihBerjalan()->exists()) {
            unset($isi['kondisi_mesin']);

            return [$isi, 'Kondisi tetap ' . $this->namaKondisi($lama->kondisi_mesin) . ' karena laporan kerusakannya belum selesai.'];
        }

        return [$isi, ''];
    }

    /** Hasil pemeriksaan satu baris untuk ditampilkan sebelum disimpan. */
    public function pratinjau(array $data, ?Mesin $lama): array
    {
        $galat = $this->periksa($data, $lama);
        $hasil = ['galat' => (object) $galat, 'lama' => $lama !== null, 'tanggal' => ['tanggal_instalasi' => $data['tanggal_instalasi']]];

        if ($galat !== []) {
            return $hasil;
        }

        [$isi, $catatan] = $this->isian($data, $lama);
        $line = isset($isi['id_line_produksi']) ? $this->lines()->firstWhere('id_line_produksi', $isi['id_line_produksi']) : $lama->line;
        $tanggal = filled($isi['tanggal_instalasi'] ?? null) ? TanggalImpor::baca($isi['tanggal_instalasi']) : $lama?->tanggal_instalasi;
        $beda = [];

        if ($lama) {
            $beda = array_values(array_filter([
                isset($isi['nama_mesin']) && $isi['nama_mesin'] !== $lama->nama_mesin ? ['Nama', $lama->nama_mesin, $isi['nama_mesin']] : null,
                $line?->id_line_produksi !== $lama->id_line_produksi ? ['Line', $lama->line?->nama_line_produksi ?? 'kosong', $line->nama_line_produksi] : null,
                isset($isi['kondisi_mesin']) && $isi['kondisi_mesin'] !== $lama->kondisi_mesin
                    ? ['Kondisi', $this->namaKondisi($lama->kondisi_mesin), $this->namaKondisi($isi['kondisi_mesin'])] : null,
                $tanggal?->toDateString() !== $lama->tanggal_instalasi?->toDateString()
                    ? ['Dipasang', $lama->tanggal_instalasi ? Formatter::hari($lama->tanggal_instalasi) : 'kosong', Formatter::hari($tanggal)] : null,
            ]));
        }

        return $hasil + [
            'beda' => $beda,
            'catatan' => $catatan,
            'sel' => [
                [$isi['nama_mesin'] ?? $lama->nama_mesin, $lama?->kode_mesin ?? $data['kode_mesin']],
                [$line?->nama_line_produksi ?? '-', $line?->gedung?->nama_gedung ?? ''],
                [$this->namaKondisi($isi['kondisi_mesin'] ?? $lama->kondisi_mesin), ''],
                [$tanggal ? Formatter::hari($tanggal) : 'Belum diketahui', ''],
            ],
        ];
    }

    /**
     * Simpan satu baris. Mesin dikunci dan diperiksa ulang di dalam transaksi,
     * karena laporan baru atau perubahan lain bisa masuk sesudah pratinjau.
     *
     * @param bool $lamaDiharapkan isi pratinjau: baris ini memperbarui mesin yang sudah ada
     * @return array{galat?: array<string, string>, id?: int, status?: string}
     */
    public function simpan(array $data, bool $lamaDiharapkan): array
    {
        return DB::transaction(function () use ($data, $lamaDiharapkan) {
            $lama = $data['kode_mesin'] === '' ? null : $this->cariMesin([$data['kode_mesin']])->lockForUpdate()->first();
            $galat = $this->periksa($data, $lama);

            if ($galat === [] && ($lama !== null) !== $lamaDiharapkan) {
                $galat['kode_mesin'] = $lama ? 'Kode ini baru saja didaftarkan orang lain. Periksa lagi isinya.' : 'Mesin dengan kode ini sudah tidak ada. Periksa lagi isinya.';
            }

            if ($galat !== []) {
                return ['galat' => $galat];
            }

            [$isi] = $this->isian($data, $lama);

            if (!$lama) {
                $mesin = Mesin::create($isi);
                AuditLogger::write('Menambah mesin', 'mesin', $mesin->id_mesin, null, $mesin->fresh()->toArray(), metadata: ['sumber' => 'import']);

                return ['status' => 'baru', 'id' => $mesin->id_mesin];
            }

            $sebelum = $lama->toArray();
            $lama->fill($isi);

            if (!$lama->isDirty()) {
                return ['status' => 'sama', 'id' => $lama->id_mesin];
            }

            $lama->save();
            AuditLogger::write('Mengubah mesin', 'mesin', $lama->id_mesin, $sebelum, $lama->fresh()->toArray(), metadata: ['sumber' => 'import']);

            return ['status' => 'diperbarui', 'id' => $lama->id_mesin];
        });
    }

    public function lines(): Collection
    {
        return $this->lines ??= LineProduksi::with('gedung')->orderBy('nama_line_produksi')->get();
    }

    /** Line menurut kode, lalu nama. Awalan "Line" dan "Gedung" boleh tidak ditulis. */
    private function cariLine(string $nilai, string $gedung = ''): Collection
    {
        $dicari = self::rapi($nilai);

        if ($dicari === '') {
            return collect();
        }

        $kode = $this->lines()->filter(fn ($line) => self::rapi($line->kode_line) === $dicari);

        if ($kode->isNotEmpty()) {
            return $kode->values();
        }

        return $this->lines()
            ->filter(fn ($line) => self::rapi($line->nama_line_produksi, 'line') === self::rapi($nilai, 'line'))
            ->when($gedung !== '', fn ($lines) => $lines->filter(fn ($line) => in_array(self::rapi($gedung, 'gedung'), [
                self::rapi((string) $line->gedung?->nama_gedung, 'gedung'),
                self::rapi((string) $line->gedung?->kode_gedung, 'gedung'),
            ], true)))
            ->values();
    }

    private function kondisi(string $nilai): ?string
    {
        $dicari = self::rapi($nilai);
        $kunci = array_keys(config('laporin.machine_conditions', []));

        return collect($kunci)->first(fn ($satu) => $dicari !== '' && in_array($dicari, [self::rapi($satu), self::rapi($this->namaKondisi($satu))], true))
            ?? self::KONDISI_LAIN[$dicari] ?? null;
    }

    private function namaKondisi(?string $kunci): string
    {
        return config("laporin.machine_conditions.{$kunci}", (string) $kunci);
    }

    private function cariMesin(array $kode)
    {
        $kode = array_values(array_unique(array_map(mb_strtolower(...), array_filter($kode, 'filled'))));

        return Mesin::withTrashed()->whereIn(DB::raw('LOWER(kode_mesin)'), $kode);
    }

    private static function rapi(string $nilai, string $awalan = ''): string
    {
        $nilai = trim(preg_replace('/[\s_\-.\/()*:]+/u', ' ', mb_strtolower($nilai)));

        return $awalan !== '' && str_starts_with($nilai, "{$awalan} ") ? substr($nilai, strlen($awalan) + 1) : $nilai;
    }
}
