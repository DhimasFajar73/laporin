<?php

namespace App\Http\Controllers;

use App\Exports\UsersExport;
use App\Http\Middleware\RequirePassword;
use App\Models\AnggotaJadwalRotasi;
use App\Models\DataEntryLine;
use App\Models\ImportUserTertunda;
use App\Models\LeaderLine;
use App\Models\LineProduksi;
use App\Models\MaintenanceSupportLine;
use App\Models\OperatorLine;
use App\Models\Role;
use App\Models\TeknisiLine;
use App\Models\TemporaryUserPassword;
use App\Rules\EmailDomain;
use App\Rules\PhoneNumber;
use App\Models\User;
use App\Notifications\PasswordResetRequestNotification;
use App\Rules\StrongPassword;
use App\Support\AuditLogger;
use App\Support\DaftarUser;
use App\Support\NikGenerator;
use App\Support\Penempatan;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class UserController extends Controller
{
    private const PESAN_SUDAH_KELUAR = 'Tanggal keluar sudah lewat. Kosongkan atau ubah dulu sebelum mengaktifkan user.';

    public function index(Request $request)
    {
        $users = DaftarUser::query($request)->paginate(12)->withQueryString();

        return view('master.users.index', [
            'users' => $users,
            'tempat' => Penempatan::ringkas($users->getCollection()),
            'tab' => DaftarUser::tab($request),
            'roles' => Role::query()->orderBy('nama_role')->get(),
            'passwordSementara' => $this->passwordSementara($request->user()),
            'jumlahTertunda' => $request->user()->hasPermission('user.update')
                ? ImportUserTertunda::query()->milik($request->user())->count()
                : 0,
        ]);
    }

    /** Password hasil import yang belum dibagikan oleh pengimpornya. */
    protected function passwordSementara(User $pengimpor): Collection
    {
        return TemporaryUserPassword::query()
            ->with('targetUser')
            ->where('created_by', $pengimpor->id_user)
            ->latest('id')
            ->get()
            ->map(function ($item) {
                try {
                    $password = Crypt::decryptString($item->password_encrypted);
                } catch (DecryptException $e) {
                    Log::error('Password sementara gagal didekripsi.', [
                        'temporary_password_id' => $item->id,
                        'message' => $e->getMessage(),
                    ]);

                    return null;
                }

                return [
                    'nik' => $item->targetUser?->nik ?? '-',
                    'nama_user' => $item->targetUser?->nama_user ?? '-',
                    'password' => $password,
                ];
            })
            ->filter()
            ->values();
    }

    public function arsip(Request $request)
    {
        $users = DaftarUser::saring(User::onlyTrashed()->with('role'), $request)
            ->orderByDesc('deleted_at')
            ->paginate(10)
            ->withQueryString();

        $roles = Role::query()->orderBy('nama_role')->get();

        return view('master.users.arsip', compact('users', 'roles'));
    }

    public function destroy(User $user)
    {
        if ($user->id_user == auth()->user()->id_user) {
            return back()->with('error', 'Anda tidak dapat mengarsipkan akun sendiri.');
        }

        if ($user->status_aktif) {
            return back()->with('error', 'Hanya user nonaktif yang dapat diarsipkan.');
        }

        $user->delete();

        return redirect()
            ->route('master.users.index')
            ->with('success', 'User berhasil dipindahkan ke arsip.');
    }

    public function restore($id)
    {
        $user = User::onlyTrashed()
            ->with('role')
            ->findOrFail($id);

        $before = $user->toArray();

        unset($before['password'], $before['remember_token']);

        $user->restore();

        $after = $user->fresh()->toArray();

        unset($after['password'], $after['remember_token']);

        AuditLogger::write(
            'Memulihkan user dari arsip',
            'users',
            $user->id_user,
            $before,
            $after
        );

        return redirect()
            ->route('master.users.arsip')
            ->with('success', 'User berhasil dikembalikan dari arsip.');
    }

    public function create()
    {
        $roles = Role::query()->orderBy('nama_role')->get();
        $nikBerikutnya = NikGenerator::next();

        return view('master.users.create', compact('roles', 'nikBerikutnya'));
    }

    public function store(Request $request)
    {
        $data = $request->validate(
            [
                'nik_cara' => ['nullable', 'in:otomatis,sendiri'],
                'nik' => ['nullable', 'required_if:nik_cara,sendiri', 'string', 'max:20'],
                'id_role' => ['required', 'exists:roles,id_role'],
                'nama_user' => ['required', 'string', 'max:120'],
                'email' => ['nullable', 'email', new EmailDomain(), 'max:150', 'unique:users,email'],
                'nomor_telepon' => ['nullable', 'string', 'max:30', new PhoneNumber()],
                'password' => ['required', 'confirmed', new StrongPassword()],
                'tanggal_lahir' => ['nullable', 'date'],
                'kota_lahir' => ['nullable', 'string', 'max:50'],
                'status_aktif' => ['nullable', 'boolean'],
                'alasan_nonaktif' => ['nullable', 'string', 'max:500', 'required_if:status_aktif,0'],
                'tanggal_join' => ['nullable', 'date'],
                'tanggal_berakhir_join' => ['nullable', 'date', 'after_or_equal:tanggal_join'],
                'wajib_ganti_password' => ['nullable', 'boolean'],
            ],
            [
                'nik.required_if' => 'Isi NIK, atau pilih nomor otomatis.',
                'nik.max' => 'NIK maksimal 20 karakter.',
                'nama_user.required' => 'Nama user wajib diisi.',
                'id_role.required' => 'Role wajib dipilih.',
                'id_role.exists' => 'Role tidak ditemukan.',
                'email.unique' => 'Email tersebut sudah digunakan.',
                'email.email' => 'Format email tidak valid.',
                'nomor_telepon.max' => 'Nomor telepon maksimal 30 karakter.',
                'password.required' => 'Password wajib diisi.',
                'password.confirmed' => 'Konfirmasi password tidak cocok.',
                'tanggal_berakhir_join.after_or_equal' => 'Tanggal keluar tidak boleh sebelum tanggal masuk.',
                'alasan_nonaktif.required_if' => 'Alasan nonaktif wajib diisi jika user berstatus nonaktif.',
            ]
        );

        $status = $request->boolean('status_aktif');

        if ($status && $this->sudahKeluar($data['tanggal_berakhir_join'] ?? null)) {
            return back()->withInput()->withErrors(['tanggal_berakhir_join' => self::PESAN_SUDAH_KELUAR]);
        }

        $nik = ($data['nik_cara'] ?? null) === 'otomatis' ? '' : strtoupper(trim($data['nik'] ?? ''));
        unset($data['nik_cara']);

        if ($nik === '' || $nik === 'EPE') {
            $nik = NikGenerator::next();
        }

        $nikExists = User::withTrashed()
            ->whereRaw('UPPER(nik) = ?', [$nik])
            ->exists();

        if ($nikExists) {
            return back()
                ->withInput()
                ->withErrors(['nik' => "NIK {$nik} sudah digunakan."]);
        }

        $data['nik'] = $nik;
        $data['status_aktif'] = $status;
        $data['wajib_ganti_password'] = $request->boolean('wajib_ganti_password');

        if ($data['status_aktif']) {
            $data['alasan_nonaktif'] = null;
            $data['tanggal_nonaktif'] = null;
        } else {
            $data['tanggal_nonaktif'] = now();
        }

        $user = User::create($data);

        AuditLogger::write(
            'Menambah user',
            'users',
            $user->id_user,
            null,
            $this->auditSnapshot($user)
        );

        $pesan = "User ditambahkan dengan NIK {$nik}.";

        if (!$request->user()->hasPermission('user.update')) {
            return redirect()->route('master.users.index')->with('success', $pesan);
        }

        if ($status && Penempatan::jenis($user->role) !== null) {
            $pesan .= ' Sekarang tempatkan di line.';
        }

        return redirect()->route('master.users.edit', $user)->with('success', $pesan);
    }

    public function edit(User $user)
    {
        $user->loadMissing('role');
        $roles = Role::query()->orderBy('nama_role')->get();
        $roleTerkunci = $this->roleTerkunci($user);
        $jenis = Penempatan::jenis($user->role);
        $penempatan = collect();
        $lines = collect();
        $jumlahPerLine = [];

        if ($jenis !== null) {
            $penempatan = Penempatan::model($jenis)::query()
                ->where('id_user', $user->id_user)
                ->with('line.gedung')
                ->orderByDesc('tanggal_bergabung')
                ->orderByDesc('id')
                ->get();
            $lines = LineProduksi::with('gedung')->orderBy('nama_line_produksi')->get();
            $jumlahPerLine = Penempatan::jumlahPerLine();
        }

        return view('master.users.edit', compact(
            'user',
            'roles',
            'roleTerkunci',
            'jenis',
            'penempatan',
            'lines',
            'jumlahPerLine'
        ));
    }

    /** Role CEO tidak bisa diubah dari halaman ini. */
    protected function roleTerkunci(User $user): bool
    {
        return in_array('ceo', $this->tokenizeHakAkses($user->role?->hak_akses), true)
            || str_contains(strtolower((string) $user->role?->nama_role), 'ceo');
    }

    /** Tanggal keluar adalah hari pertama user tidak boleh masuk. */
    protected function sudahKeluar(?string $tanggalKeluar): bool
    {
        return filled($tanggalKeluar)
            && \Carbon\Carbon::parse($tanggalKeluar)->toDateString() <= now()->toDateString();
    }

    public function update(Request $request, User $user)
    {
        $canEditRole = !$this->roleTerkunci($user);

        $rules = [
            'tanggal_join' => ['nullable', 'date'],
            'tanggal_berakhir_join' => [
                'nullable',
                'date',
                'after_or_equal:tanggal_join',
            ],
            'status_aktif' => ['required', 'boolean'],
            'alasan_nonaktif' => [
                'nullable',
                'string',
                'max:500',
                'required_if:status_aktif,0',
            ],
        ];

        if ($canEditRole) {
            $rules['id_role'] = ['required', 'exists:roles,id_role'];
        }

        $data = $request->validate($rules, [
            'id_role.required' => 'Role wajib dipilih.',
            'id_role.exists' => 'Role yang dipilih tidak ditemukan.',
            'tanggal_berakhir_join.after_or_equal' =>
                'Tanggal keluar tidak boleh sebelum tanggal masuk.',
            'alasan_nonaktif.required_if' =>
                'Alasan nonaktif wajib diisi jika user berstatus nonaktif.',
        ]);

        $statusBaru = $request->boolean('status_aktif');

        $tanggalKeluarBaru = !empty($data['tanggal_berakhir_join'])
            ? \Carbon\Carbon::parse($data['tanggal_berakhir_join'])->toDateString()
            : null;

        if ($statusBaru && $this->sudahKeluar($tanggalKeluarBaru)) {
            return back()->withInput()->withErrors(['tanggal_berakhir_join' => self::PESAN_SUDAH_KELUAR]);
        }

        // Data lain boleh diubah tanpa password; dua hal ini tidak.
        $gantiRole = $canEditRole && (string) $data['id_role'] !== (string) $user->id_role;
        $dinonaktifkan = $user->status_aktif && !$statusBaru;

        if (($gantiRole || $dinonaktifkan) && RequirePassword::sisa() === 0) {
            return RequirePassword::tolak($request);
        }

        $before = $this->auditSnapshot($user);

        $statusBerubah = (bool) $user->status_aktif !== $statusBaru;
        $tanggalKeluarLama = $user->tanggal_berakhir_join?->toDateString();
        $tanggalKeluarBerubah = $tanggalKeluarLama !== $tanggalKeluarBaru;

        DB::transaction(function () use (
            $user,
            $data,
            $canEditRole,
            $statusBaru,
            $statusBerubah,
            $tanggalKeluarBaru,
            $tanggalKeluarBerubah
        ) {
            $user->tanggal_join = $data['tanggal_join'] ?? null;
            $user->tanggal_berakhir_join = $tanggalKeluarBaru;

            if ($canEditRole && isset($data['id_role'])) {
                $user->id_role = $data['id_role'];
            }

            $user->status_aktif = $statusBaru;

            if ($statusBaru) {
                $user->alasan_nonaktif = null;
                $user->tanggal_nonaktif = null;
            } else {
                $user->alasan_nonaktif = $data['alasan_nonaktif'] ?? null;

                if ($user->tanggal_nonaktif === null) {
                    $user->tanggal_nonaktif = now();
                }
            }

            $user->save();

            if ($statusBerubah && !$statusBaru) {
                $this->tutupSemuaPenempatan($user);

                AnggotaJadwalRotasi::query()
                    ->where('id_user', $user->id_user)
                    ->where('status_aktif', true)
                    ->update([
                        'status_aktif' => false,
                        'updated_at' => now(),
                    ]);
            }

            // Sinkronkan hanya jika tanggal keluar benar-benar berubah,
            // supaya tanggal berakhir penempatan tidak tertimpa setiap kali edit.
            if ($statusBaru && !$statusBerubah && $tanggalKeluarBerubah) {
                $this->sinkronkanTanggalBerakhirPenempatan(
                    $user,
                    $tanggalKeluarBaru
                );
            }
        });

        $user->refresh();

        $after = $this->auditSnapshot($user);

        $roleBerubah = $canEditRole
            && (string) $before['id_role'] !== (string) $user->id_role;

        if ($roleBerubah) {
            AuditLogger::write(
                'Mengubah role user',
                'users',
                $user->id_user,
                $before,
                $after
            );
        }

        if ($statusBerubah) {
            AuditLogger::write(
                $statusBaru ? 'Mengaktifkan user' : 'Menonaktifkan user',
                'users',
                $user->id_user,
                $before,
                $after
            );
        }

        if (!$roleBerubah && !$statusBerubah) {
            AuditLogger::write(
                'Mengubah data administrasi user',
                'users',
                $user->id_user,
                $before,
                $after
            );
        }

        $messages = ['Data user berhasil diperbarui.'];

        if ($roleBerubah) {
            $messages[] = 'Role berhasil diubah.';
        }

        if ($statusBerubah) {
            $messages[] = $statusBaru
                ? 'User berhasil diaktifkan.'
                : 'User berhasil dinonaktifkan dan semua penempatan telah ditutup.';
        }

        if ($statusBaru && !$statusBerubah && $tanggalKeluarBerubah) {
            $messages[] = 'Tanggal berakhir penempatan line berhasil disinkronkan dengan tanggal keluar.';
        }

        return redirect()
            ->route('master.users.edit', $user)
            ->with('success', implode(' ', $messages));
    }

    /*
    |--------------------------------------------------------------------------
    | Tambah Penempatan
    |--------------------------------------------------------------------------
    */

    public function assignPenempatan(Request $request, User $user)
    {
        if (
            !$user->status_aktif ||
            (
                $user->tanggal_berakhir_join &&
                $user->tanggal_berakhir_join->toDateString() <= now()->toDateString()
            )
        ) {
            return back()->withErrors([
                'penempatan' => 'User sedang nonaktif atau masa kerjanya sudah berakhir.',
            ]);
        }

        $type = Penempatan::jenis($user->role);

        if ($type === null) {
            return back()->withErrors([
                'penempatan' => 'Role user ini tidak memerlukan penempatan line.',
            ]);
        }

        $data = $request->validate([
            'id_line_produksi' => [
                'required',
                'exists:line_produksi,id_line_produksi',
            ],
            'tanggal_bergabung' => ['nullable', 'date'],
            'tanggal_berakhir' => [
                'nullable',
                'date',
                'after_or_equal:tanggal_bergabung',
            ],
        ], [
            'id_line_produksi.required' => 'Line Produksi wajib dipilih.',
            'id_line_produksi.exists' => 'Line Produksi tidak ditemukan.',
            'tanggal_berakhir.after_or_equal' =>
                'Tanggal berakhir tidak boleh sebelum tanggal bergabung.',
        ]);

        $tanggalMulai = !empty($data['tanggal_bergabung'])
            ? \Carbon\Carbon::parse($data['tanggal_bergabung'])->startOfDay()
            : now()->startOfDay();

        $tanggalMulaiString = $tanggalMulai->toDateString();

        $tanggalBerakhir = !empty($data['tanggal_berakhir'])
            ? \Carbon\Carbon::parse($data['tanggal_berakhir'])->toDateString()
            : $user->tanggal_berakhir_join?->toDateString();

        if (
            $user->tanggal_berakhir_join &&
            $tanggalMulai->gt($user->tanggal_berakhir_join)
        ) {
            return back()->withInput()->withErrors([
                'tanggal_bergabung' =>
                    'Tanggal mulai penempatan tidak boleh melewati tanggal berakhir masa kerja user.',
            ]);
        }

        if (
            $tanggalBerakhir &&
            $tanggalBerakhir < $tanggalMulaiString
        ) {
            return back()->withInput()->withErrors([
                'tanggal_berakhir' =>
                    'Tanggal berakhir tidak boleh sebelum tanggal mulai penempatan.',
            ]);
        }

        $model = Penempatan::model($type);

        DB::transaction(function () use (
            $user,
            $type,
            $model,
            $data,
            $tanggalMulaiString,
            $tanggalBerakhir
        ) {
            /*
             * Tutup penempatan aktif sebelumnya.
             * Tanggal akhir dibuat sehari sebelum penempatan baru dimulai.
             */
            $tanggalAkhirLama = \Carbon\Carbon::parse($tanggalMulaiString)
                ->subDay()
                ->toDateString();

            $this->tutupPenempatanAktifSebelumTanggal(
                $user,
                $tanggalMulaiString,
                $tanggalAkhirLama
            );

            // Pastikan tidak ada penempatan lain yang masih bentrok.
            if ($this->penempatanExists(
                $user,
                $type,
                [
                    'tanggal_bergabung' => $tanggalMulaiString,
                    'tanggal_berakhir' => $tanggalBerakhir,
                ]
            )) {
                throw ValidationException::withMessages([
                    'penempatan' =>
                        'Tanggal penempatan berbenturan dengan riwayat atau penempatan lain yang sudah dijadwalkan.',
                ]);
            }

            $penempatan = $model::create([
                'id_user' => $user->id_user,
                'id_line_produksi' => $data['id_line_produksi'],
                'tanggal_bergabung' => $tanggalMulaiString,
                'tanggal_berakhir' => $tanggalBerakhir,
            ]);

            AuditLogger::write(
                'Menambah penempatan user',
                Penempatan::tabel($type),
                $penempatan->id,
                null,
                $penempatan->toArray()
            );
        });

        return back()->with(
            'success',
            'Penempatan baru berhasil ditambahkan. Penempatan sebelumnya otomatis ditutup dan riwayatnya tetap tersimpan.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Ubah Penempatan
    |--------------------------------------------------------------------------
    */

    public function updatePenempatan(Request $request, User $user, $penempatan)
    {
        if (
            !$user->status_aktif ||
            (
                $user->tanggal_berakhir_join &&
                $user->tanggal_berakhir_join->toDateString() <= now()->toDateString()
            )
        ) {
            return back()->withErrors([
                'penempatan' => 'User sedang nonaktif atau masa kerjanya sudah berakhir.',
            ]);
        }

        $type = Penempatan::jenis($user->role);

        if ($type === null) {
            return back()->withErrors([
                'penempatan' => 'Role user ini tidak memerlukan penempatan line.',
            ]);
        }

        $model = Penempatan::model($type);

        $item = $model::query()
            ->where('id_user', $user->id_user)
            ->where('id', $penempatan)
            ->firstOrFail();

        $data = $request->validate([
            'id_line_produksi' => [
                'required',
                'exists:line_produksi,id_line_produksi',
            ],
            'tanggal_bergabung' => ['nullable', 'date'],
            'tanggal_berakhir' => [
                'nullable',
                'date',
                'after_or_equal:tanggal_bergabung',
            ],
        ], [
            'id_line_produksi.required' => 'Line Produksi wajib dipilih.',
            'id_line_produksi.exists' => 'Line Produksi tidak ditemukan.',
            'tanggal_berakhir.after_or_equal' =>
                'Tanggal berakhir tidak boleh sebelum tanggal bergabung.',
        ]);

        // Jika tanggal tidak diisi, pakai tanggal mulai penempatan yang sedang diedit.
        $tanggalMulai = !empty($data['tanggal_bergabung'])
            ? \Carbon\Carbon::parse($data['tanggal_bergabung'])->toDateString()
            : $item->tanggal_bergabung->toDateString();

        $tanggalBerakhir = !empty($data['tanggal_berakhir'])
            ? \Carbon\Carbon::parse($data['tanggal_berakhir'])->toDateString()
            : $user->tanggal_berakhir_join?->toDateString();

        if (
            $user->tanggal_berakhir_join &&
            $tanggalMulai > $user->tanggal_berakhir_join->toDateString()
        ) {
            return back()->withInput()->withErrors([
                'tanggal_bergabung' =>
                    'Tanggal mulai penempatan tidak boleh melewati tanggal berakhir masa kerja user.',
            ]);
        }

        if ($tanggalBerakhir && $tanggalBerakhir < $tanggalMulai) {
            return back()->withInput()->withErrors([
                'tanggal_berakhir' =>
                    'Tanggal berakhir tidak boleh sebelum tanggal mulai penempatan.',
            ]);
        }

        $before = $item->toArray();

        $lineBerubah = (string) $item->id_line_produksi
            !== (string) $data['id_line_produksi'];

        DB::transaction(function () use (
            $user,
            $type,
            $model,
            $item,
            $data,
            $tanggalMulai,
            $tanggalBerakhir,
            $lineBerubah,
            $before
        ) {
            if ($lineBerubah) {
                /*
                 * Jangan menimpa ID line pada riwayat lama.
                 * Tutup penempatan lama, lalu buat record baru.
                 */
                $tanggalMulaiLama = $item->tanggal_bergabung->toDateString();

                if ($tanggalMulai <= $tanggalMulaiLama) {
                    throw ValidationException::withMessages([
                        'tanggal_bergabung' =>
                            'Tanggal pindah line harus setelah tanggal mulai penempatan lama agar riwayat tidak memiliki rentang tanggal yang tidak valid.',
                    ]);
                }

                $tanggalAkhirLama = \Carbon\Carbon::parse($tanggalMulai)
                    ->subDay()
                    ->toDateString();

                $item->update([
                    'tanggal_berakhir' => $tanggalAkhirLama,
                ]);

                AuditLogger::write(
                    'Menutup penempatan lama karena pindah line',
                    Penempatan::tabel($type),
                    $item->id,
                    $before,
                    $item->fresh()->toArray()
                );

                /*
                 * Tutup penempatan aktif lain jika ada.
                 */
                $this->tutupPenempatanAktifSebelumTanggal(
                    $user,
                    $tanggalMulai,
                    $tanggalAkhirLama,
                    (int) $item->id
                );

                if ($this->penempatanExists(
                    $user,
                    $type,
                    [
                        'tanggal_bergabung' => $tanggalMulai,
                        'tanggal_berakhir' => $tanggalBerakhir,
                    ]
                )) {
                    throw ValidationException::withMessages([
                        'penempatan' =>
                            'Tanggal penempatan baru berbenturan dengan riwayat atau penempatan lain yang sudah dijadwalkan.',
                    ]);
                }

                $penempatanBaru = $model::create([
                    'id_user' => $user->id_user,
                    'id_line_produksi' => $data['id_line_produksi'],
                    'tanggal_bergabung' => $tanggalMulai,
                    'tanggal_berakhir' => $tanggalBerakhir,
                ]);

                AuditLogger::write(
                    'Membuat penempatan baru karena pindah line',
                    Penempatan::tabel($type),
                    $penempatanBaru->id,
                    null,
                    $penempatanBaru->toArray()
                );

                return;
            }

            /*
             * Jika line tidak berubah, cukup perbarui tanggalnya.
             */
            if ($this->penempatanExists(
                $user,
                $type,
                [
                    'tanggal_bergabung' => $tanggalMulai,
                    'tanggal_berakhir' => $tanggalBerakhir,
                ],
                (int) $item->id
            )) {
                throw ValidationException::withMessages([
                    'penempatan' =>
                        'Tanggal penempatan berbenturan dengan riwayat penempatan lainnya.',
                ]);
            }

            $item->update([
                'tanggal_bergabung' => $tanggalMulai,
                'tanggal_berakhir' => $tanggalBerakhir,
            ]);

            AuditLogger::write(
                'Mengubah tanggal penempatan user',
                Penempatan::tabel($type),
                $item->id,
                $before,
                $item->fresh()->toArray()
            );
        });

        return back()->with(
            'success',
            $lineBerubah
                ? 'Penempatan berhasil dipindahkan. Riwayat line sebelumnya tetap tersimpan.'
                : 'Tanggal penempatan berhasil diperbarui.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Hapus Penempatan
    |--------------------------------------------------------------------------
    */

    public function removePenempatan(User $user, $penempatan)
    {
        $type = Penempatan::jenis($user->role);

        if ($type === null) {
            return back()->withErrors([
                'penempatan' => 'Role user ini tidak memerlukan penempatan line.',
            ]);
        }

        $model = Penempatan::model($type);

        $item = $model::query()
            ->where('id_user', $user->id_user)
            ->where('id', $penempatan)
            ->firstOrFail();

        $before = $item->toArray();

        DB::transaction(function () use ($item, $type, $before) {
            $item->delete();

            AuditLogger::write(
                'Menghapus penempatan user',
                Penempatan::tabel($type),
                $item->id,
                $before,
                null
            );
        });

        return back()->with(
            'success',
            'Penempatan berhasil dihapus.'
        );
    }

    public function resetPassword(Request $request, User $user)
    {
        $data = $request->validate(
            ['password_baru' => ['required', 'confirmed', new StrongPassword()]],
            [
                'password_baru.required' => 'Password baru wajib diisi.',
                'password_baru.confirmed' => 'Konfirmasi password tidak cocok.',
            ]
        );

        $before = $this->auditSnapshot($user);

        $user->password = $data['password_baru'];
        $user->wajib_ganti_password = true;
        $user->save();

        TemporaryUserPassword::where('id_user', $user->id_user)->delete();

        // Permintaan lupa password selesai untuk semua Data Entry, agar tidak
        // direset dua kali. Per model supaya cache lonceng ikut dibersihkan.
        DatabaseNotification::query()
            ->where('type', PasswordResetRequestNotification::class)
            ->where('data->reset_user_id', $user->id_user)
            ->whereNull('read_at')
            ->get()
            ->each
            ->markAsRead();

        AuditLogger::record(
            action: 'PASSWORD_RESET',
            module: 'USER',
            description: 'Reset password pengguna ' . $user->nama_user . '.',
            subjectType: 'users',
            subjectId: $user->id_user,
            old: $before,
            new: $this->auditSnapshot($user),
        );

        return redirect()
            ->route('master.users.edit', $user)
            ->with('success', 'Password user berhasil direset.');
    }

    /**
     * Halaman penuh hanya untuk password sementara. Ganti password biasa memakai popup di Profil.
     */
    public function showChangePassword(Request $request)
    {
        if (!$request->user()->wajib_ganti_password) {
            return redirect()->route('profile.edit')->with('buka_password', true);
        }

        return view('profile.password');
    }

    public function changePassword(Request $request)
    {
        $data = $request->validate(
            [
                'password_lama' => ['required', 'string'],
                'password' => ['required', 'confirmed', 'different:password_lama', new StrongPassword()],
            ],
            [
                'password.different' => 'Password baru harus berbeda dari yang sekarang.',
                'password_lama.required' => 'Password lama wajib diisi.',
                'password.required' => 'Password baru wajib diisi.',
                'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            ]
        );

        $user = $request->user();

        if (!Hash::check($data['password_lama'], $user->password)) {
            return back()->withErrors([
                'password_lama' => 'Password lama tidak benar.',
            ]);
        }

        $before = $this->auditSnapshot($user);
        $wajib = $user->wajib_ganti_password;

        $user->password = $data['password'];
        $user->wajib_ganti_password = false;
        $user->save();

        TemporaryUserPassword::where('id_user', $user->id_user)->delete();

        AuditLogger::record(
            action: 'PASSWORD_CHANGE',
            module: 'USER',
            description: 'Pengguna mengubah password sendiri.',
            subjectType: 'users',
            subjectId: $user->id_user,
            old: $before,
            new: $this->auditSnapshot($user),
        );

        $request->session()->regenerate();

        return redirect()
            ->route($wajib ? 'dashboard' : 'profile.edit')
            ->with('success', 'Password diganti. Pakai password baru saat login berikutnya.');
    }

    public function clearTemporaryPasswords(Request $request)
    {
        TemporaryUserPassword::where('created_by', $request->user()->id_user)
            ->delete();

        return redirect()
            ->route('master.users.index')
            ->with('success', 'Daftar password sementara berhasil dihapus. Data user tetap tersimpan.');
    }

    public function exportExcel(Request $request)
    {
        AuditLogger::record(
            action: 'EXPORT',
            module: 'USER',
            description: 'Mengekspor data pengguna ke Excel.',
            subjectType: 'users',
            subjectId: null,
            metadata: [
                'format' => 'xlsx',
                'filter' => [
                    'search' => $request->input('search'),
                    'role_id' => $request->input('role_id'),
                    'status' => $request->input('status'),
                ],
            ],
        );

        return Excel::download(
            new UsersExport(DaftarUser::query($request)),
            'users-' . now()->format('Ymd-His') . '.xlsx'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Helper Hak Akses
    |--------------------------------------------------------------------------
    */

    protected function tokenizeHakAkses(?string $hakAkses): array
    {
        if (empty($hakAkses)) {
            return [];
        }

        return array_values(array_filter(array_map(
            fn ($t) => strtolower(trim($t)),
            explode('|', $hakAkses)
        )));
    }

    /*
    |--------------------------------------------------------------------------
    | Tutup Penempatan Aktif Sebelum Pindah Line
    |--------------------------------------------------------------------------
    */

    protected function tutupPenempatanAktifSebelumTanggal(
        User $user,
        string $tanggalMulaiBaru,
        string $tanggalAkhirLama,
        ?int $excludeId = null
    ): void {
        $type = Penempatan::jenis($user->role);

        if ($type === null) {
            return;
        }

        $model = Penempatan::model($type);

        // Hanya penempatan yang mulai SEBELUM tanggal baru, supaya tanggal
        // berakhir (mulai - 1 hari) tidak pernah lebih awal dari tanggal mulainya.
        $query = $model::query()
            ->where('id_user', $user->id_user)
            ->whereDate('tanggal_bergabung', '<', $tanggalMulaiBaru)
            ->where(function ($q) use ($tanggalMulaiBaru) {
                $q->whereNull('tanggal_berakhir')
                    ->orWhereDate('tanggal_berakhir', '>=', $tanggalMulaiBaru);
            });

        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }

        $penempatanAktif = $query->get();

        foreach ($penempatanAktif as $item) {
            $before = $item->toArray();

            $item->update([
                'tanggal_berakhir' => $tanggalAkhirLama,
            ]);

            AuditLogger::write(
                'Menutup penempatan karena user pindah line',
                Penempatan::tabel($type),
                $item->id,
                $before,
                $item->fresh()->toArray()
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Cek Bentrok Periode Penempatan
    |--------------------------------------------------------------------------
    */

    protected function penempatanExists(
        User $user,
        string $type,
        array $data,
        ?int $excludeId = null
    ): bool {
        $model = Penempatan::model($type);

        $tanggalMulai = $data['tanggal_bergabung']
            ?? now()->toDateString();

        $tanggalBerakhir = $data['tanggal_berakhir'] ?? null;

        $query = $model::query()
            ->where('id_user', $user->id_user)
            ->whereDate('tanggal_bergabung', '<=', $tanggalBerakhir ?? '9999-12-31')
            ->where(function ($q) use ($tanggalMulai) {
                $q->whereNull('tanggal_berakhir')
                    ->orWhereDate('tanggal_berakhir', '>=', $tanggalMulai);
            });

        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Sinkronisasi Tanggal Keluar dengan Penempatan
    |--------------------------------------------------------------------------
    */

    protected function sinkronkanTanggalBerakhirPenempatan(
        User $user,
        ?string $tanggalKeluar
    ): void {
        $models = [
            'leader' => LeaderLine::class,
            'teknisi' => TeknisiLine::class,
            'maintenance_support' => MaintenanceSupportLine::class,
            'operator' => OperatorLine::class,
            'data_entry' => DataEntryLine::class,
        ];

        $tables = [
            'leader' => 'leader_lines',
            'teknisi' => 'teknisi_lines',
            'maintenance_support' => 'maintenance_support_lines',
            'operator' => 'operator_lines',
            'data_entry' => 'data_entry_lines',
        ];

        foreach ($models as $type => $model) {
            $query = $model::query()
                ->where('id_user', $user->id_user)
                ->where(function ($q) {
                    $q->whereNull('tanggal_berakhir')
                        ->orWhereDate(
                            'tanggal_berakhir',
                            '>=',
                            now()->toDateString()
                        );
                });

            $jumlah = $query->count();

            if ($jumlah === 0) {
                continue;
            }

            $query->update([
                'tanggal_berakhir' => $tanggalKeluar,
                'updated_at' => now(),
            ]);

            AuditLogger::write(
                'Sinkronisasi tanggal penempatan',
                $tables[$type],
                $user->id_user,
                null,
                [
                    'jumlah_penempatan' => $jumlah,
                    'tanggal_berakhir_baru' => $tanggalKeluar,
                ]
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Tutup Semua Penempatan Ketika User Dinonaktifkan
    |--------------------------------------------------------------------------
    */

    protected function tutupSemuaPenempatan(User $user): void
    {
        $models = [
            'leader' => LeaderLine::class,
            'teknisi' => TeknisiLine::class,
            'maintenance_support' => MaintenanceSupportLine::class,
            'operator' => OperatorLine::class,
            'data_entry' => DataEntryLine::class,
        ];

        $tables = [
            'leader' => 'leader_lines',
            'teknisi' => 'teknisi_lines',
            'maintenance_support' => 'maintenance_support_lines',
            'operator' => 'operator_lines',
            'data_entry' => 'data_entry_lines',
        ];

        foreach ($models as $type => $model) {
            $jumlahDitutup = $model::query()
                ->where('id_user', $user->id_user)
                ->where(function ($q) {
                    $q->whereNull('tanggal_berakhir')
                        ->orWhereDate(
                            'tanggal_berakhir',
                            '>=',
                            now()->toDateString()
                        );
                })
                ->update([
                    'tanggal_berakhir' => now()->toDateString(),
                    'updated_at' => now(),
                ]);

            if ($jumlahDitutup > 0) {
                AuditLogger::write(
                    'Menutup penempatan user',
                    $tables[$type],
                    $user->id_user,
                    null,
                    [
                        'jumlah_penempatan_ditutup' => $jumlahDitutup,
                        'tanggal_berakhir' => now()->toDateString(),
                    ]
                );
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Snapshot Audit
    |--------------------------------------------------------------------------
    */

    protected function auditSnapshot(User $user): array
    {
        $snapshot = $user->fresh()->toArray();

        unset(
            $snapshot['password'],
            $snapshot['remember_token']
        );

        return $snapshot;
    }
}
