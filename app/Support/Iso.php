<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Menggambar ilustrasi lantai pabrik (isometrik) sebagai SVG dari balok sederhana.
 * Satuan x ke kanan-bawah, y ke kiri-bawah, z ke atas. Benda di belakang digambar lebih dulu.
 * Warnanya diatur lewat kelas w-* di css/iso.css supaya mengikuti mode gelap.
 */
final class Iso
{
    private string $isi = '';
    private int $dalam = 0;
    private int $benda = 0;

    public function __construct(private float $ox, private float $oy, private int $lebar, private int $tinggi) {}

    /** Titik lantai menjadi titik di gambar. */
    public function titik(float $x, float $y, float $z = 0): array
    {
        return [round($this->ox + ($x - $y) * .866, 1), round($this->oy + ($x + $y) * .5 - $z, 1)];
    }

    /** Letak dalam persen, untuk menempatkan tombol HTML di atas gambar. */
    public function persen(float $x, float $y, float $z = 0): string
    {
        [$a, $b] = $this->titik($x, $y, $z);

        return 'left:' . round($a / $this->lebar * 100, 2) . '%;top:' . round($b / $this->tinggi * 100, 2) . '%';
    }

    private function bidang(string $kelas, array ...$titik): string
    {
        return '<path class="' . $kelas . '" d="M' . implode('L', array_map(fn ($t) => implode(' ', $this->titik(...$t)), $titik)) . 'Z"/>';
    }

    /** Satu benda utuh (mesin, orang, dus). Urutannya di --n dipakai animasi datang bergantian. */
    public function benda(callable $gambar): self
    {
        if ($this->dalam++ === 0) $this->isi .= '<g class="i-benda" style="--n:' . $this->benda++ . '">';
        $gambar($this);
        if (--$this->dalam === 0) $this->isi .= '</g>';

        return $this;
    }

    public function mentah(string $svg): self
    {
        $this->isi .= $svg;

        return $this;
    }

    public function grup(string $kelas, callable $gambar): self
    {
        $this->isi .= '<g class="' . $kelas . '">';
        $gambar($this);
        $this->isi .= '</g>';

        return $this;
    }

    public function balok(string $w, float $x, float $y, float $z, float $p, float $l, float $t): self
    {
        $this->isi .= "<g class=\"w-{$w}\">"
            . $this->bidang('b', [$x, $y + $l, $z], [$x + $p, $y + $l, $z], [$x + $p, $y + $l, $z + $t], [$x, $y + $l, $z + $t])
            . $this->bidang('c', [$x + $p, $y, $z], [$x + $p, $y + $l, $z], [$x + $p, $y + $l, $z + $t], [$x + $p, $y, $z + $t])
            . $this->bidang('a', [$x, $y, $z + $t], [$x + $p, $y, $z + $t], [$x + $p, $y + $l, $z + $t], [$x, $y + $l, $z + $t]) . '</g>';

        return $this;
    }

    /** Bidang tipis di sisi kiri (menghadap y), sisi kanan (menghadap x), atau di lantai. */
    public function kiri(string $k, float $x, float $y, float $z, float $p, float $t): self
    {
        $this->isi .= $this->bidang($k, [$x, $y, $z], [$x + $p, $y, $z], [$x + $p, $y, $z + $t], [$x, $y, $z + $t]);

        return $this;
    }

    public function kanan(string $k, float $x, float $y, float $z, float $l, float $t): self
    {
        $this->isi .= $this->bidang($k, [$x, $y, $z], [$x, $y + $l, $z], [$x, $y + $l, $z + $t], [$x, $y, $z + $t]);

        return $this;
    }

    public function lantai(string $k, float $x, float $y, float $p, float $l, float $z = 0): self
    {
        $this->isi .= $this->bidang($k, [$x, $y, $z], [$x + $p, $y, $z], [$x + $p, $y + $l, $z], [$x, $y + $l, $z]);

        return $this;
    }

    public function bayang(float $x, float $y, float $p, float $l): self
    {
        return $this->lantai('i-bayang', $x - 8, $y + 6, $p + 4, $l + 12);
    }

    /** Lampu andon tiga susun; `$nyala`: merah, kuning, hijau, atau cerita (mengikuti tahap laporan). */
    public function lampu(float $x, float $y, float $z, string $nyala): self
    {
        $this->balok('abu', $x + 3, $y + 3, $z, 4, 4, 14);
        foreach (['hijau', 'kuning', 'merah'] as $i => $w) {
            $this->balok($nyala === 'cerita' ? "mati l-{$w}" : ($nyala === $w ? $w : 'mati'), $x, $y, $z + 14 + $i * 10, 10, 10, 9);
        }

        return $this;
    }

    /** Orang berhelm. */
    public function orang(float $x, float $y, string $helm, string $baju = 'navy', string $kelas = ''): self
    {
        [$a, $b] = $this->titik($x, $y);
        $this->benda(fn () => $this->isi .= "<g class=\"i-orang {$kelas}\"><g transform=\"translate({$a} {$b})\"><ellipse class=\"i-bayang\" cx=\"-3\" cy=\"2\" rx=\"19\" ry=\"9\"/>"
            . "<g class=\"w-{$baju}\"><path class=\"b\" d=\"M-14-34a14 14 0 0 1 28 0V-4a14 7 0 0 1-28 0Z\"/><path class=\"c\" d=\"M2-47.8A14 14 0 0 1 14-34V-4a14 7 0 0 1-12 6.9Z\"/></g>"
            . '<circle class="i-kulit" cy="-55" r="11"/>'
            . "<g class=\"w-{$helm}\"><path class=\"a\" d=\"M-12.5-56a12.5 13 0 0 1 25 0Z\"/><path class=\"c\" d=\"M4-68.5A12.5 13 0 0 1 12.5-56H4Z\"/><path class=\"b\" d=\"M-16-57.5h30a2.5 2.5 0 0 1 0 5h-30a2.5 2.5 0 0 1 0-5Z\"/></g></g></g>");

        return $this;
    }

    public function kotak(float $x, float $y, float $z = 0, float $u = 24, string $kelas = ''): self
    {
        return $this->benda(fn () => $this->grup($kelas, fn ($g) => $g->balok('dus', $x, $y, $z, $u, $u, $u * .8)->lantai('i-lakban', $x + $u * .4, $y, $u * .2, $u, $z + $u * .8)));
    }

    /** Mesin CNC: kabin putih, jendela gelap, panel kendali. */
    public function cnc(float $x, float $y, string $nyala = 'hijau'): self
    {
        return $this->benda(fn () => $this->bayang($x, $y, 150, 96)->balok('navy', $x, $y, 0, 150, 96, 14)->balok('putih', $x + 4, $y + 4, 14, 142, 88, 84)
            ->kiri('i-kaca', $x + 18, $y + 92, 42, 74, 44)->kiri('i-kilap', $x + 26, $y + 92, 42, 14, 44)
            ->kiri('i-panel', $x + 104, $y + 92, 34, 32, 52)->kiri('i-layar', $x + 109, $y + 92, 62, 22, 18)
            ->kanan('i-garis', $x + 146, $y + 18, 30, 60, 7)->kanan('i-garis', $x + 146, $y + 18, 44, 60, 7)
            ->balok('abu', $x + 20, $y + 20, 98, 50, 36, 10)->lampu($x + 124, $y + 14, 98, $nyala));
    }

    /** Mesin press: dua tiang, kepala besar, meja. */
    public function press(float $x, float $y, string $nyala = 'hijau'): self
    {
        return $this->benda(fn () => $this->bayang($x, $y, 130, 96)->balok('navy', $x, $y, 0, 130, 96, 26)->balok('abu', $x + 8, $y + 12, 26, 22, 60, 60)
            ->balok('abu', $x + 48, $y + 30, 26, 34, 34, 12)->grup('i-tekan', fn ($g) => $g->balok('putih', $x + 46, $y + 28, 58, 38, 38, 26))
            ->balok('abu', $x + 100, $y + 12, 26, 22, 60, 60)->balok('lime', $x, $y + 4, 84, 130, 84, 34)->kiri('i-panel', $x + 14, $y + 88, 94, 40, 15)
            ->lampu($x + 108, $y + 14, 118, $nyala));
    }

    /** Terowongan oven dengan ban berjalan sepanjang sumbu x. */
    public function oven(float $x, float $y, string $nyala = 'hijau'): self
    {
        return $this->benda(fn () => $this->bayang($x - 50, $y + 20, 250, 56)->balok('abu', $x - 50, $y + 24, 0, 50, 48, 30)->lantai('i-ban', $x - 50, $y + 28, 50, 40, 30)
            ->balok('navy', $x, $y + 6, 0, 130, 84, 22)->balok('putih', $x, $y + 6, 22, 130, 84, 62)
            ->kiri('i-kaca', $x + 14, $y + 90, 44, 46, 24)->kiri('i-kaca', $x + 70, $y + 90, 44, 46, 24)
            ->kanan('i-mulut', $x + 130, $y + 24, 30, 48, 32)->balok('abu', $x + 130, $y + 24, 0, 70, 48, 30)->lantai('i-ban', $x + 130, $y + 28, 70, 40, 30)
            ->balok('navy', $x + 30, $y + 30, 84, 22, 22, 24)->lampu($x + 104, $y + 14, 84, $nyala)->kotak($x + 134, $y + 36, 30, 22, 'i-keluar'));
    }

    public function hp(float $x, float $y, float $s = 1): self
    {
        return $this->benda(fn () => $this->bayang($x, $y, 70 * $s, 10)->balok('navy', $x, $y, 0, 74 * $s, 10, 140 * $s)->kiri('i-putih', $x + 5 * $s, $y + 10, 7 * $s, 64 * $s, 126 * $s)
            ->kiri('i-merah', $x + 12 * $s, $y + 10, 92 * $s, 50 * $s, 32 * $s)->kiri('i-garis', $x + 12 * $s, $y + 10, 74 * $s, 50 * $s, 8 * $s)
            ->kiri('i-garis', $x + 12 * $s, $y + 10, 60 * $s, 32 * $s, 8 * $s)->kiri('i-lime', $x + 12 * $s, $y + 10, 16 * $s, 50 * $s, 18 * $s));
    }

    public function loker(float $x, float $y, int $n, int $buka = -1): self
    {
        $this->bayang($x, $y, $n * 62, 56);
        for ($i = 0; $i < $n; $i++) {
            $a = $x + $i * 62;
            $this->balok($i === $buka ? 'lime' : 'putih', $a, $y, 0, 62, 56, 176);
            if ($i === $buka) {
                $this->kiri('i-kaca', $a + 5, $y + 56, 8, 52, 160)->kiri('i-panel', $a + 5, $y + 56, 118, 52, 5)->balok('lime', $a + 5, $y + 56, 8, 4, 52, 160);
                continue;
            }
            $this->kiri('i-pintu', $a + 5, $y + 56, 8, 52, 160);
            foreach ([140, 131, 122] as $z) {
                $this->kiri('i-garis', $a + 16, $y + 56, $z, 30, 4);
            }
            $this->kiri('i-panel', $a + 46, $y + 56, 80, 5, 18);
        }

        return $this;
    }

    public function svg(string $kelas = ''): HtmlString
    {
        return new HtmlString("<svg class=\"iso {$kelas}\" viewBox=\"0 0 {$this->lebar} {$this->tinggi}\" aria-hidden=\"true\">{$this->isi}</svg>");
    }

    /** Lantai pabrik di pembuka halaman depan. */
    public static function pabrik(): self
    {
        return (new self(760, 150, 1200, 860))
            ->lantai('i-jalur', -900, 236, 2600, 72)->lantai('i-jalur', 268, -900, 72, 2900)
            ->cnc(60, 90, 'cerita')->oven(450, 90)->press(740, 90, 'hijau')
            ->orang(236, 214, 'kuning', 'navy', 'o-operator')
            ->orang(304, 336, 'putih', 'biru', 'o-leader')
            ->orang(700, 272, 'lime', 'navy', 'o-teknisi')
            ->press(70, 366)->cnc(440, 366, 'kuning')->oven(760, 366)
            ->kotak(620, 440)->kotak(650, 440)->kotak(634, 440, 19);
    }

    /** Mesin yang sama dari dekat, untuk bagian cara kerja. */
    public static function tahap(): self
    {
        return (new self(220, 160, 560, 470))
            ->lantai('i-jalur', -900, 176, 2600, 76)
            ->grup('i-getar', fn ($g) => $g->cnc(20, 20, 'cerita'))
            ->grup('i-alat', fn ($g) => $g->balok('merah', 108, 128, 0, 44, 24, 20)->balok('navy', 118, 137, 20, 24, 6, 9))
            ->orang(196, 96, 'kuning', 'navy', 'o-operator')
            ->orang(60, 150, 'lime', 'navy', 'o-teknisi')
            ->orang(210, 186, 'putih', 'biru', 'o-leader');
    }

    /** Ilustrasi kecil dan ilustrasi halaman masuk. */
    public static function adegan(string $nama): self
    {
        return match ($nama) {
            'lapor' => (new self(190, 130, 460, 330))->lantai('i-jalur', -300, 150, 900, 60)->cnc(20, 20, 'merah')->hp(214, 66, .95)->orang(104, 156, 'kuning'),
            'tangani' => (new self(190, 130, 460, 330))->lantai('i-jalur', -300, 150, 900, 60)->press(30, 20, 'kuning')->orang(196, 100, 'lime')
                ->bayang(200, 160, 50, 28)->balok('merah', 200, 160, 0, 50, 28, 22)->balok('navy', 212, 171, 22, 26, 6, 10),
            'kondisi' => (new self(150, 112, 460, 338))->lantai('i-jalur', -300, 124, 900, 40)->cnc(-30, 0, 'hijau')->press(170, 0, 'kuning')->orang(140, 150, 'putih', 'biru'),
            'hasil' => (new self(110, 90, 460, 300))->bayang(-90, 60, 470, 60)->balok('abu', -160, 60, 0, 760, 60, 34)->lantai('i-ban', -160, 66, 760, 48, 34)
                ->kotak(-40, 76, 34, 28)->kotak(50, 76, 34, 28)->kotak(140, 76, 34, 28)->kotak(230, 76, 34, 28)->orang(150, 170, 'kuning'),
            'rekap' => (new self(150, 150, 460, 300))->bayang(0, 0, 230, 70)->balok('navy', -10, -6, 0, 250, 82, 10)->benda(fn ($g) => $g->balok('abu', 4, 10, 10, 40, 50, 34))->benda(fn ($g) => $g->balok('abu', 52, 10, 10, 40, 50, 62))
                ->benda(fn ($g) => $g->balok('abu', 100, 10, 10, 40, 50, 46))->benda(fn ($g) => $g->balok('abu', 148, 10, 10, 40, 50, 86))->benda(fn ($g) => $g->balok('lime', 196, 10, 10, 40, 50, 118)),
            'temu' => (new self(130, 62, 300, 190))->lantai('i-jalur', -200, 100, 700, 56)->bayang(40, 20, 90, 50)->balok('putih', 40, 20, 0, 90, 50, 36)->balok('navy', 60, 34, 36, 40, 5, 30)->kiri('i-lime', 63, 39, 39, 34, 24)
                ->orang(52, 108, 'putih', 'biru')->orang(108, 108, 'kuning'),
            'qr' => (new self(166, 112, 430, 272))->lantai('i-jalur', -200, 124, 700, 50)->cnc(0, 0, 'hijau')->bayang(170, 50, 44, 44)->kotak(176, 40, 0, 44)
                ->kiri('i-putih', 184, 84, 6, 26, 24)->kiri('i-navy', 187, 84, 9, 8, 8)->kiri('i-navy', 199, 84, 9, 8, 8)->kiri('i-navy', 187, 84, 20, 8, 8)->kiri('i-navy', 199, 84, 21, 5, 5),
            'line' => (new self(168, 98, 490, 310))->lantai('i-jalur lime', -200, 116, 800, 50)->oven(-20, 0, 'hijau')->press(190, 0, 'hijau')->orang(120, 140, 'lime'),
            'shift' => (new self(420, 170, 900, 640))->lantai('i-jalur', -2400, 190, 5400, 84)->cnc(-60, 50, 'hijau')->oven(230, 50, 'kuning')
                ->orang(20, 232, 'kuning')->orang(130, 214, 'putih', 'biru')->orang(220, 246, 'lime')->orang(330, 226, 'kuning')
                ->press(60, 330, 'hijau')->cnc(330, 330, 'hijau')->kotak(500, 350)->kotak(500, 380)->kotak(500, 364, 19),
            'meja' => (new self(400, 150, 900, 640))->lantai('i-jalur', -2400, 300, 5400, 84)->bayang(120, -20, 240, 46)->balok('putih', 120, -20, 0, 240, 46, 66)->kiri('i-pintu', 126, 26, 8, 108, 50)->kiri('i-pintu', 246, 26, 8, 108, 50)->balok('kuning', 140, -8, 66, 30, 24, 34)->balok('biru', 172, -8, 66, 12, 24, 40)->balok('lime', 186, -8, 66, 12, 24, 36)->kotak(290, -10, 66, 30)
                ->orang(270, 86, 'putih', 'biru')
                ->bayang(170, 130, 230, 90)->balok('navy', 170, 130, 0, 230, 90, 12)->balok('putih', 176, 136, 12, 218, 78, 52)->balok('navy', 170, 130, 64, 230, 90, 8)
                ->balok('abu', 196, 160, 72, 20, 14, 8)->balok('navy', 176, 160, 80, 66, 7, 46)->kanan('i-lime', 242, 161, 84, 5, 36)
                ->balok('lime', 312, 170, 72, 44, 28, 4)->lantai('i-navy', 318, 176, 14, 14, 76)
                ->orang(330, 300, 'kuning')->kotak(480, 150, 0, 40)->kotak(484, 196, 0, 32),
            'loker' => (new self(330, 230, 900, 640))->lantai('i-jalur', -2400, 230, 5400, 84)->loker(-30, 0, 6, 3)->orang(250, 200, 'lime')
                ->bayang(20, 170, 130, 34)->balok('abu', 30, 176, 0, 8, 22, 26)->balok('abu', 130, 176, 0, 8, 22, 26)->balok('navy', 20, 170, 26, 130, 34, 8)->balok('kuning', 60, 176, 34, 26, 22, 12),
        };
    }
}
