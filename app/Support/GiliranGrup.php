<?php

namespace App\Support;

use App\Models\JadwalRotasiShift;
use App\Models\Shift;
use App\Services\ShiftRotationService;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Keadaan satu grup rotasi untuk ditampilkan: shift hari ini, pergantian
 * berikutnya, dan putaran penuhnya.
 */
class GiliranGrup
{
    /** @param Collection $shifts semua shift, dengan kunci id_shift */
    public function __construct(
        public readonly JadwalRotasiShift $jadwal,
        private readonly Collection $shifts,
        private readonly ShiftRotationService $rotasi,
    ) {
    }

    public function pada(CarbonInterface $tanggal): Shift|string|null
    {
        return $this->rotasi->untukGrup($this->jadwal, $tanggal);
    }

    /** Ada shift di urutan yang nonaktif atau sudah dihapus, sehingga jadwalnya bolong. */
    public function rusak(): bool
    {
        $urutan = $this->jadwal->idShift();

        return $this->jadwal->status_aktif
            && ($urutan === [] || collect($urutan)->contains(fn ($id) => !$this->shifts->get($id)?->status_aktif));
    }

    /** @return array{0: string, 1: string} warna dan teks keadaan hari ini */
    public function kini(): array
    {
        $giliran = $this->pada(today());

        return match (true) {
            !$this->jadwal->status_aktif => ['#cbd5e1', 'Nonaktif'],
            $giliran instanceof Shift => [$giliran->warnaTampil(), Formatter::shift($giliran->nama_shift)],
            $giliran === ShiftRotationService::LIBUR => ['#94a3b8', 'Libur hari ini'],
            $this->jadwal->tanggal_mulai?->isFuture() => ['#cbd5e1', 'Belum mulai'],
            default => ['#ef4444', 'Tidak ada shift'],
        };
    }

    public function kalimat(): string
    {
        if (!$this->jadwal->status_aktif) {
            return 'Grup nonaktif, anggotanya tidak punya jadwal dari sini.';
        }

        if ($this->rusak()) {
            return 'Ada shift yang nonaktif atau sudah dihapus. Ubah jadwal grup ini.';
        }

        $kini = $this->pada(today());

        if ($kini === null) {
            return 'Mulai ' . self::hari($this->jadwal->tanggal_mulai) . '.';
        }

        for ($i = 1; $i <= $this->panjang(); $i++) {
            $tanggal = today()->addDays($i);
            $nanti = $this->pada($tanggal);

            if ($nanti === ShiftRotationService::LIBUR && $kini !== $nanti) {
                return 'Libur mulai ' . self::hari($tanggal) . '.';
            }

            if ($nanti instanceof Shift && (!$kini instanceof Shift || !$nanti->is($kini))) {
                return ($kini instanceof Shift ? 'Ganti ke ' : 'Masuk ')
                    . Formatter::shift($nanti->nama_shift) . ' mulai ' . self::hari($tanggal) . '.';
            }
        }

        return 'Shift tetap sama setiap hari.';
    }

    /**
     * Potongan satu putaran penuh. `posisi` (0 sampai 1) hanya terisi pada
     * potongan yang sedang berjalan.
     *
     * @return array<int, array{shift: ?Shift, hari: int, posisi: ?float}>
     */
    public function siklus(): array
    {
        $kerja = max(1, $this->jadwal->interval_hari);
        $libur = max(0, $this->jadwal->jumlah_hari_libur);
        $mulai = $this->jadwal->tanggal_mulai;
        $berjalan = $this->jadwal->status_aktif && $mulai && !$mulai->isFuture();
        $kini = $berjalan ? (int) $mulai->diffInDays(today()) % max(1, $this->panjang()) : null;
        $hasil = [];
        $awal = 0;

        foreach ($this->jadwal->idShift() as $id) {
            foreach ([[$this->shifts->get($id), $kerja], [null, $libur]] as [$shift, $hari]) {
                if ($hari === 0) {
                    continue;
                }

                $hasil[] = [
                    'shift' => $shift,
                    'hari' => $hari,
                    'posisi' => $kini !== null && $kini >= $awal && $kini < $awal + $hari ? ($kini - $awal + 0.5) / $hari : null,
                ];
                $awal += $hari;
            }
        }

        return $hasil;
    }

    /** Shift di urutan grup, tanpa yang sudah dihapus. */
    public function urutan(): Collection
    {
        return collect($this->jadwal->idShift())->map(fn ($id) => $this->shifts->get($id))->filter()->values();
    }

    private function panjang(): int
    {
        return ($this->jadwal->interval_hari + $this->jadwal->jumlah_hari_libur) * count($this->jadwal->idShift());
    }

    private static function hari(CarbonInterface $tanggal): string
    {
        return $tanggal->copy()->locale('id')->isoFormat('dddd, D MMMM');
    }
}
