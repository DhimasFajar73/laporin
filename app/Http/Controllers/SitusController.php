<?php

namespace App\Http\Controllers;

use App\Exports\KontakExport;
use App\Exports\MasukanExport;
use App\Models\User;
use App\Support\DataSitus;
use App\Support\Demo\Ruang;
use App\Support\Demo\Skenario;
use Illuminate\Database\QueryException;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

/** Halaman depan: penghitung pengunjung, demo live, hasil pengujian, dan form masukan. */
class SitusController extends Controller
{
    public const KATEGORI = [
        'tambahan' => ['Tambahan fitur', 'lightbulb', 'Fitur apa yang Anda butuhkan?'],
        'revisi' => ['Revisi fitur', 'pencil-simple', 'Bagian mana yang membingungkan?'],
        'positif' => ['Yang sudah bagus', 'heart', 'Apa yang paling membantu?'],
    ];

    public const MESIN = ['1-20' => '1 sampai 20', '21-50' => '21 sampai 50', '51-100' => '51 sampai 100', '100+' => 'Lebih dari 100'];

    /** Hasil pengujian baru ditampilkan setelah pengujinya cukup banyak. */
    private const MIN_PENGUJI = 20;
    private const MIN_JAWABAN = 10;

    private const PER_HAL = 20;

    public function index(Request $request)
    {
        $hasil = $this->hasil();

        return view('landing', [
            'demo' => Ruang::nyala(),
            'hasil' => $hasil && $hasil['penguji'] >= self::MIN_PENGUJI && $hasil['jawaban'] >= self::MIN_JAWABAN ? $hasil : null,
            'jumlahMesin' => self::MESIN,
            'peran' => Skenario::PERAN,
            'kategori' => self::KATEGORI,
            'sudahDicoba' => $request->session()->get('sudah_dicoba', []),
        ]);
    }

    /** Halaman yang boleh dicari di Google. Alamatnya mengikuti domain yang dipakai. */
    public function peta()
    {
        $isi = implode('', array_map(fn ($r) => '<url><loc>' . e(route($r)) . '</loc></url>', ['landing', 'situs.privasi']));

        return response('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . $isi . '</urlset>')->header('Content-Type', 'application/xml');
    }

    /** Dipanggil lewat JavaScript, jadi bot yang hanya membaca HTML tidak ikut terhitung. */
    public function mampir(Request $request)
    {
        $kode = $request->cookie('pengunjung');
        if (!is_string($kode) || !Str::isUuid($kode)) $kode = (string) Str::uuid();
        DataSitus::tabel('kunjungan')->insertOrIgnore(['pengunjung' => $kode, 'tanggal' => now()->toDateString()]);

        $per = DataSitus::tabel('kunjungan')->where('tanggal', '>', now()->subDays(7)->toDateString())->selectRaw('tanggal, count(*) n')->groupBy('tanggal')->pluck('n', 'tanggal');
        $hari = collect(range(6, 0))->map(fn ($h) => now()->subDays($h))->map(fn ($t) => ['hari' => $t->locale('id')->isoFormat('dd'), 'n' => (int) ($per[$t->toDateString()] ?? 0)]);

        return response()->json(['total' => DataSitus::tabel('kunjungan')->distinct()->count('pengunjung'), 'hariIni' => $hari->last()['n'], 'hari' => $hari])
            ->cookie('pengunjung', $kode, 60 * 24 * 365);
    }

    public function mulai(Request $request, string $peran)
    {
        abort_unless(Ruang::nyala() && isset(Skenario::PERAN[$peran]), 404);
        $dicoba = $request->session()->get('sudah_dicoba', []);

        // Pindah role tetap di ruang yang sama: laporan dari Operator bisa langsung diverifikasi Leader.
        $ruang = $request->session()->get('demo.ruang');
        if (!Ruang::ada($ruang)) $ruang = Ruang::buat();
        if (!$ruang) return redirect('/#demo')->with('kabar', 'Demo sedang ramai. Coba lagi beberapa menit lagi.');

        $pengunjung = $request->cookie('pengunjung');
        if (!is_string($pengunjung) || !Str::isUuid($pengunjung)) $pengunjung = (string) Str::uuid();
        try {
            $uji = DataSitus::tabel('uji')->insertGetId(['pengunjung' => $pengunjung, 'peran' => $peran, 'langkah' => 0, 'mulai_pada' => now()]);
        } catch (QueryException $e) {
            report($e);

            return redirect('/#demo')->with('kabar', 'Demo belum siap. Coba lagi nanti.');
        }

        // Akun asli yang masih masuk di browser ini dikeluarkan dulu, sebelum pindah ke data demo.
        Auth::logout();
        $request->session()->flush();
        Ruang::pakai($ruang);
        Auth::login(User::findOrFail(Skenario::PERAN[$peran]['id']));
        $request->session()->regenerate();
        $request->session()->put(['demo' => compact('ruang', 'peran', 'uji') + ['langkah' => 0], 'sudah_dicoba' => array_values(array_unique([...$dicoba, $peran]))]);

        return redirect()->route('dashboard')->cookie('pengunjung', $pengunjung, 60 * 24 * 365);
    }

    public function langkah(Request $request)
    {
        return response()->json(['langkah' => $request->session()->get('demo.langkah')]);
    }

    public function keluar(Request $request)
    {
        $dicoba = $request->session()->get('sudah_dicoba', []);
        $request->session()->invalidate();
        $request->session()->put('sudah_dicoba', $dicoba);

        return redirect($request->boolean('masukan') ? '/#masukan' : '/#demo');
    }

    public function masukan(Request $request)
    {
        if ($request->filled('situs_web')) return response()->json(['ok' => true]); // Jebakan bot.
        $isi = $request->validate([
            'kategori' => ['required', 'in:' . implode(',', array_keys(self::KATEGORI))],
            'puas' => ['required', 'integer', 'between:1,5'],
            'minat' => ['required', 'in:ya,mungkin,tidak'],
            'peran' => ['nullable', 'in:' . implode(',', array_keys(Skenario::PERAN))],
            'pesan' => ['required', 'string', 'min:5', 'max:1000'],
            'nama' => ['nullable', 'string', 'max:80'],
            'email' => ['nullable', 'email', 'max:120'],
        ], [
            'kategori.required' => 'Pilih jenis masukannya.', 'puas.required' => 'Pilih tingkat kepuasan Anda.', 'minat.required' => 'Pilih salah satu.',
            'pesan.required' => 'Masukannya masih kosong.', 'pesan.min' => 'Tulis minimal 5 huruf.', 'pesan.max' => 'Maksimal 1.000 huruf.', 'email.email' => 'Alamat email belum benar.',
        ]);
        DataSitus::tabel('masukan')->insert($isi + ['dikirim_pada' => now()]);

        return response()->json(['ok' => true]);
    }

    /** Permintaan demo dari perusahaan. */
    public function kontak(Request $request)
    {
        if ($request->filled('situs_web')) return response()->json(['ok' => true]); // Jebakan bot.
        $isi = $request->validate([
            'nama' => ['required', 'string', 'max:80'],
            'perusahaan' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120'],
            'telepon' => ['nullable', 'string', 'max:25', 'regex:/^[0-9+()\s-]{8,}$/'],
            'mesin' => ['nullable', 'in:' . implode(',', array_keys(self::MESIN))],
            'pesan' => ['nullable', 'string', 'max:1000'],
        ], [
            'nama.required' => 'Isi nama Anda.', 'perusahaan.required' => 'Isi nama perusahaan.', 'email.required' => 'Isi alamat email.',
            'email.email' => 'Alamat email belum benar.', 'telepon.regex' => 'Nomor WhatsApp belum benar.', 'pesan.max' => 'Maksimal 1.000 huruf.',
        ]);
        DataSitus::tabel('kontak')->insert($isi + ['dikirim_pada' => now()]);

        return response()->json(['ok' => true]);
    }

    /** Halaman tim: hanya untuk yang tahu password tim (SITUS_SANDI di .env). */
    public function tim(Request $request)
    {
        $this->wajibSandi();
        if (!$request->session()->get('tim')) return view('situs.tim-masuk');
        if ($request->query('lihat') !== 'masukan') return view('situs.tim-kontak', ['daftar' => $this->isi('kontak')->paginate(self::PER_HAL, pageName: 'hal'), 'mesin' => self::MESIN]);

        $semua = $this->isi('masukan')->get();
        $daftar = $this->saring($request, $semua);
        $hal = max(1, (int) $request->query('hal', 1));

        return view('situs.tim', [
            'semua' => $semua, 'jumlah' => $daftar->count(), 'daftar' => $daftar->forPage($hal, self::PER_HAL),
            'hal' => $hal, 'akhir' => max(1, (int) ceil($daftar->count() / self::PER_HAL)), 'kategori' => self::KATEGORI, 'peran' => Skenario::PERAN,
        ]);
    }

    public function timMasuk(Request $request)
    {
        $this->wajibSandi();
        $sandi = $request->input('sandi');
        if (!is_string($sandi) || !hash_equals(config('situs.sandi'), $sandi)) return back()->withErrors(['sandi' => 'Passwordnya belum cocok.']);
        $request->session()->regenerate();
        $request->session()->put('tim', true);

        return redirect()->route('situs.tim');
    }

    public function timKeluar(Request $request)
    {
        $request->session()->forget('tim');

        return redirect()->route('situs.tim');
    }

    public function timEkspor(Request $request)
    {
        $this->wajibSandi();
        abort_unless($request->session()->get('tim'), 403);

        if ($request->query('lihat') !== 'masukan') return Excel::download(new KontakExport($this->isi('kontak')->get()), 'permintaan-demo-laporin-' . now()->format('Y-m-d') . '.xlsx');

        return Excel::download(new MasukanExport($this->saring($request, $this->isi('masukan')->get())), 'masukan-laporin-' . now()->format('Y-m-d') . '.xlsx');
    }

    private function wajibSandi(): void
    {
        abort_if(config('situs.sandi') === '', 404);
    }

    private function isi(string $tabel): Builder
    {
        return DataSitus::tabel($tabel)->orderByDesc('id');
    }

    private function saring(Request $request, Collection $semua): Collection
    {
        $cari = mb_strtolower(trim((string) $request->string('cari')));

        return $semua
            ->when($request->query('jenis'), fn ($d, $v) => $d->where('kategori', $v))
            ->when($request->query('peran'), fn ($d, $v) => $d->where('peran', $v))
            ->when($request->query('puas'), fn ($d, $v) => $v === 'rendah' ? $d->where('puas', '<=', 3) : $d->where('puas', '>=', 4))
            ->when($cari !== '', fn ($d) => $d->filter(fn ($m) => str_contains(mb_strtolower("{$m->pesan} {$m->nama} {$m->email}"), $cari)))
            ->values();
    }

    /** Null bila tabelnya belum ada: halaman depan tetap harus terbuka sebelum migrasi dijalankan. */
    private function hasil(): ?array
    {
        try {
            $uji = DataSitus::tabel('uji')->selectRaw('count(distinct pengunjung) penguji, count(*) mulai, count(selesai_pada) selesai')->first();
            if ($uji->penguji < self::MIN_PENGUJI) return null;
            $nilai = DataSitus::tabel('masukan')->selectRaw("count(*) jawaban, avg(puas) puas, sum(case when minat = 'ya' then 1 else 0 end) tertarik")->first();
        } catch (QueryException) {
            return null;
        }
        $n = (int) $nilai->jawaban;

        return [
            'penguji' => (int) $uji->penguji, 'mulai' => (int) $uji->mulai, 'selesai' => (int) $uji->selesai,
            'berhasil' => (int) round($uji->selesai / $uji->mulai * 100),
            'jawaban' => $n, 'puas' => round((float) $nilai->puas, 1), 'tertarik' => (int) $nilai->tertarik,
            'minat' => $n ? (int) round($nilai->tertarik / $n * 100) : 0,
        ];
    }
}
