<?php

namespace App\Support;

use App\Models\DataMesinPerJam;
use App\Models\Mesin;
use App\Models\RekapProduksi;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Hasil produksi harian dari Excel atau hasil tempel: dirapikan, diperiksa, lalu disimpan.
 *
 * Aturan:
 * - Hanya mesin di line penempatan Leader.
 * - Satu mesin hanya punya satu angka per tanggal, atau satu angka per shift. Keduanya tidak boleh dicampur.
 * - Data yang sudah pernah di-import tidak ditimpa; import lamanya dibatalkan dulu.
 * - Mesin dan tanggal yang sudah diisi operator tetap disimpan, tetapi tidak dihitung.
 */
class ImporRekapProduksi
{
    /** Kunci kolom => [judul di Excel, keterangan, judul lain yang dikenali]. */
    public const KOLOM = [
        'mesin' => ['Mesin', 'Kode atau nama mesin di line Anda.', ['kode mesin', 'nama mesin', 'no mesin', 'nomor mesin', 'id mesin', 'machine', 'machine code', 'machine name', 'machine no', 'kode']],
        'tanggal' => ['Tanggal', 'Contoh: 2025-03-17 atau 17/03/2025. Shift malam memakai tanggal mulainya.', ['tgl', 'tanggal produksi', 'tgl produksi', 'date', 'production date', 'hari']],
        'produksi' => ['Jumlah Produksi', 'Semua hasil, termasuk yang reject.', ['produksi', 'total produksi', 'hasil produksi', 'jumlah', 'total', 'qty', 'quantity', 'output', 'aktual', 'actual']],
        'reject' => ['Jumlah Reject', 'Isi 0 kalau tidak ada reject.', ['reject', 'total reject', 'ng', 'qty ng', 'not good', 'defect', 'cacat', 'scrap', 'qty reject']],
        'shift' => ['Shift', 'Hanya perlu kalau datanya dipisah per shift.', ['nama shift', 'kode shift', 'shift kerja']],
    ];

    public const WAJIB = ['mesin', 'tanggal', 'produksi', 'reject'];

    private const MAKS_JUMLAH = 100_000_000;

    private ?Collection $mesin = null;

    /** @param list<int> $lineIds line penempatan Leader yang meng-import */
    public function __construct(private array $lineIds)
    {
    }

    /** @return array<string, string> */
    public function rapikan(array $baris): array
    {
        $data = [];

        foreach (array_keys(self::KOLOM) as $kunci) {
            $data[$kunci] = is_scalar($baris[$kunci] ?? null) ? Str::squish((string) $baris[$kunci]) : '';
        }

        try {
            $data['tanggal'] = TanggalImpor::baca($data['tanggal'])?->toDateString() ?? '';
        } catch (InvalidArgumentException) {
            // Biarkan apa adanya; periksa() yang melaporkan salahnya.
        }

        foreach (['produksi', 'reject'] as $kunci) {
            $data[$kunci] = (string) (self::bilangan($data[$kunci]) ?? $data[$kunci]);
        }

        return $data;
    }

    /**
     * Hasil pemeriksaan tiap baris untuk ditampilkan sebelum disimpan.
     *
     * @param list<array<string, string>> $baris hasil rapikan()
     */
    public function pratinjau(array $baris): array
    {
        $rekap = $this->yangAda(RekapProduksi::query(), $baris, ['shift', 'jumlah_produksi', 'jumlah_reject', 'sumber']);
        $operator = $this->yangAda(DataMesinPerJam::query()->distinct(), $baris);

        return array_map(function ($data) use ($rekap, $operator) {
            $mesin = $this->cariMesin($data['mesin']);
            $satu = $mesin->count() === 1 ? $mesin->first() : null;
            $hari = $satu ? "{$satu->id_mesin}|{$data['tanggal']}" : '';
            $galat = $this->periksa($data, $mesin);
            $sama = false;

            if ($galat === []) {
                [$pesan, $sama] = $this->bandingkan($data, $rekap->get($hari, collect()));
                $galat = $pesan ? ['tanggal' => $pesan] : [];
            }

            $hasil = [
                'galat' => (object) $galat,
                'lama' => $sama,
                'tanggal' => array_intersect_key($data, ['tanggal' => 1, 'produksi' => 1, 'reject' => 1]),
                'hari' => $hari,
                'beda' => [],
                'catatan' => '',
            ];

            if ($galat !== []) {
                return $hasil;
            }

            $tumpuk = $operator->has($hari);
            [$produksi, $reject] = [(int) $data['produksi'], (int) $data['reject']];

            return [
                ...$hasil,
                'tumpuk' => $tumpuk,
                'catatan' => $tumpuk && !$sama ? 'Operator sudah mengisi mesin ini di tanggal yang sama, jadi yang dipakai data operator.' : '',
                'sel' => [
                    [$satu->nama_mesin, $satu->kode_mesin],
                    [Formatter::hari(CarbonImmutable::parse($data['tanggal'])), $data['shift'] === '' ? '' : self::namaShift($data['shift'])],
                    [Formatter::angka($produksi), ''],
                    [Formatter::angka($reject), $produksi > 0 ? Formatter::persen(round($reject / $produksi * 100, 1)) : ''],
                ],
            ];
        }, $baris);
    }

    /**
     * Simpan satu baris. Mesinnya dikunci supaya dua import bersamaan tidak saling melewati pemeriksaan.
     *
     * @return array{galat?: array<string, string>, status?: string}
     */
    public function simpan(array $data, array $asal): array
    {
        $mesin = $this->cariMesin($data['mesin']);
        $galat = $this->periksa($data, $mesin);

        if ($galat !== []) {
            return ['galat' => $galat];
        }

        try {
            return DB::transaction(function () use ($data, $asal, $mesin) {
                $satu = Mesin::withTrashed()->lockForUpdate()->findOrFail($mesin->first()->id_mesin);
                $ada = $satu->hasMany(RekapProduksi::class, 'id_mesin', 'id_mesin')->whereDate('tanggal', $data['tanggal'])->get();
                [$pesan, $sama] = $this->bandingkan($data, $ada);

                if ($pesan || $sama) {
                    return $pesan ? ['galat' => ['tanggal' => $pesan]] : ['status' => 'sama'];
                }

                RekapProduksi::create([
                    'id_mesin' => $satu->id_mesin,
                    'id_line_produksi' => $satu->id_line_produksi,
                    'tanggal' => $data['tanggal'],
                    'shift' => $data['shift'],
                    'jumlah_produksi' => (int) $data['produksi'],
                    'jumlah_reject' => (int) $data['reject'],
                    ...$asal,
                ]);

                return ['status' => 'baru'];
            });
        } catch (UniqueConstraintViolationException) {
            return ['galat' => ['tanggal' => 'Data ini baru saja di-import orang lain.']];
        }
    }

    /** Mesin yang bisa dipilih, termasuk yang di arsip karena bisa punya data lama. */
    public function mesin(): Collection
    {
        return $this->mesin ??= Mesin::withTrashed()->with('line')->whereIn('id_line_produksi', $this->lineIds)->orderBy('kode_mesin')->get();
    }

    public static function namaShift(string $shift): string
    {
        return preg_match('/^shift\b/i', $shift) ? $shift : "Shift {$shift}";
    }

    /** Kunci kolom => pesan. */
    private function periksa(array $data, Collection $mesin): array
    {
        $galat = [];
        $nama = Str::limit($data['mesin'], 40);

        if ($data['mesin'] === '') {
            $galat['mesin'] = 'Mesin kosong.';
        } elseif ($mesin->isEmpty()) {
            $galat['mesin'] = "Mesin \"{$nama}\" tidak ada di line Anda.";
        } elseif ($mesin->count() > 1) {
            $galat['mesin'] = "Ada {$mesin->count()} mesin bernama \"{$nama}\". Pilih salah satu.";
        }

        try {
            $tanggal = TanggalImpor::baca($data['tanggal']);

            if (!$tanggal) {
                $galat['tanggal'] = 'Tanggal kosong.';
            } elseif ($tanggal->isFuture()) {
                $galat['tanggal'] = 'Tanggal ini belum terjadi.';
            }
        } catch (InvalidArgumentException $e) {
            $galat['tanggal'] = $e->getMessage();
        }

        foreach (['produksi' => 'Jumlah produksi', 'reject' => 'Jumlah reject'] as $kunci => $sebutan) {
            $jumlah = self::bilangan($data[$kunci]);

            if ($data[$kunci] === '') {
                $galat[$kunci] = "{$sebutan} kosong.";
            } elseif ($jumlah === null) {
                $galat[$kunci] = "{$sebutan} harus angka bulat, minimal 0.";
            } elseif ($jumlah > self::MAKS_JUMLAH) {
                $galat[$kunci] = "{$sebutan} terlalu besar.";
            }
        }

        if (!isset($galat['produksi']) && !isset($galat['reject']) && (int) $data['reject'] > (int) $data['produksi']) {
            $galat['reject'] = 'Reject melebihi jumlah produksi.';
        }

        if (mb_strlen($data['shift']) > 40) {
            $galat['shift'] = 'Nama shift maksimal 40 karakter.';
        }

        return $galat;
    }

    /**
     * Bandingkan dengan yang sudah pernah di-import untuk mesin dan tanggal yang sama.
     *
     * @return array{0: ?string, 1: bool} pesan bila bertentangan, dan apakah isinya sama persis
     */
    private function bandingkan(array $data, Collection $ada): array
    {
        if ($ada->isEmpty()) {
            return [null, false];
        }

        $lama = $ada->first(fn ($rekap) => mb_strtolower($rekap->shift) === mb_strtolower($data['shift']));

        if ($lama) {
            return $lama->jumlah_produksi === (int) $data['produksi'] && $lama->jumlah_reject === (int) $data['reject']
                ? [null, true]
                : ['Sudah di-import dengan produksi ' . Formatter::angka($lama->jumlah_produksi) . ' dan reject ' . Formatter::angka($lama->jumlah_reject) . " dari {$lama->sumber}. Batalkan import itu dulu untuk menggantinya.", false];
        }

        if ($data['shift'] === '') {
            return ["Tanggal ini sudah di-import per shift dari {$ada->first()->sumber}.", false];
        }

        return $ada->contains('shift', '')
            ? ["Tanggal ini sudah di-import tanpa shift dari {$ada->firstWhere('shift', '')->sumber}.", false]
            : [null, false];
    }

    /** Data yang sudah ada untuk mesin dan rentang tanggal di baris ini. Kuncinya "id mesin|tanggal". */
    private function yangAda(Builder $query, array $baris, array $kolom = []): Collection
    {
        $tanggal = array_filter(array_column($baris, 'tanggal'), fn ($nilai) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai));
        $mesin = collect($baris)->flatMap(fn ($data) => $this->cariMesin($data['mesin'])->pluck('id_mesin'))->unique();

        if ($tanggal === [] || $mesin->isEmpty()) {
            return collect();
        }

        return $query->select(['id_mesin', 'tanggal', ...$kolom])
            ->whereIn('id_mesin', $mesin)
            ->whereDate('tanggal', '>=', min($tanggal))
            ->whereDate('tanggal', '<=', max($tanggal))
            ->get()
            ->groupBy(fn ($satu) => "{$satu->id_mesin}|{$satu->tanggal->toDateString()}");
    }

    /** Mesin menurut kode, lalu nama. */
    private function cariMesin(string $nilai): Collection
    {
        $dicari = self::rapi($nilai);

        if ($dicari === '') {
            return collect();
        }

        $kode = $this->mesin()->filter(fn ($mesin) => self::rapi($mesin->kode_mesin) === $dicari);

        return ($kode->isNotEmpty() ? $kode : $this->mesin()->filter(fn ($mesin) => self::rapi($mesin->nama_mesin) === $dicari))->values();
    }

    /** "1200", "1.200", "1,200", dan "1200.00" menjadi 1200; selain bilangan bulat menjadi null. */
    private static function bilangan(string $nilai): ?int
    {
        $nilai = str_replace(' ', '', $nilai);

        if (preg_match('/^\d{1,3}(?:([.,])\d{3})(?:\1\d{3})*(?:[.,]0{1,2})?$/', $nilai) || preg_match('/^\d{1,12}(?:[.,]0{1,2})?$/', $nilai)) {
            return (int) str_replace(['.', ','], '', preg_replace('/[.,]0{1,2}$/', '', $nilai));
        }

        return null;
    }

    private static function rapi(string $nilai): string
    {
        return trim(preg_replace('/[\s_\-.\/()*:]+/u', ' ', mb_strtolower($nilai)));
    }
}
