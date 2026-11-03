<?php

namespace App\Http\Controllers;

use App\Exports\UsersExport;
use App\Imports\UsersImport;
use App\Models\LeaderLine;
use App\Models\LineProduksi;
use App\Models\MaintenanceSupportLine;
use App\Models\OperatorLine;
use App\Models\Role;
use App\Models\Shift;
use App\Models\TeknisiLine;
use App\Models\TemporaryUserPassword;
use App\Models\User;
use App\Models\AnggotaJadwalRotasi;
use App\Models\JadwalRotasiShift;
use App\Support\AuditLogger;
use App\Support\NikGenerator;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class UserController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Index
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $search = trim($request->input('search', ''));
        $roleId = $request->input('role_id');
        $status = $request->input('status');

        /*
         * Migrasikan data password sementara dari session lama
         * ke database, jika masih tersedia.
         */
        if (session()->has('temporary_passwords')) {
            try {
                DB::transaction(function () use ($request) {
                    $this->persistTemporaryPasswords(
                        session('temporary_passwords', []),
                        (int) $request->user()->id_user
                    );
                });

                session()->forget('temporary_passwords');
            } catch (Throwable $e) {
                Log::error('Migrasi password sementara dari session gagal.', [
                    'id_user' => $request->user()->id_user,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        /*
         * Ambil password sementara dari database.
         * Setiap Data Entry hanya melihat daftar miliknya sendiri.
         */
        $temporaryPasswords = TemporaryUserPassword::query()
            ->with('targetUser')
            ->where('created_by', $request->user()->id_user)
            ->latest('id')
            ->get()
            ->map(function ($item) {
                try {
                    $password = Crypt::decryptString(
                        $item->password_encrypted
                    );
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
            ->filter(fn ($item) => $item !== null)
            ->values();

        /*
         * Master roles.
         */
        $roles = Role::query()
            ->orderBy('nama_role')
            ->get();

        /*
         * Daftar user.
         */
        $users = User::withTrashed()
            ->with('role')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nik', 'like', "%{$search}%")
                        ->orWhere('nama_user', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nomor_telepon', 'like', "%{$search}%")
                        ->orWhere('kota_lahir', 'like', "%{$search}%")
                        ->orWhereHas('role', function ($roleQuery) use ($search) {
                            $roleQuery->where(
                                'nama_role',
                                'like',
                                "%{$search}%"
                            );
                        });
                });
            })
            ->when(
                $roleId !== null && $roleId !== '',
                function ($query) use ($roleId) {
                    $query->where('id_role', $roleId);
                }
            )
            ->when($status === 'aktif', function ($query) {
                $query->where('status_aktif', true);
            })
            ->when($status === 'nonaktif', function ($query) {
                $query->where('status_aktif', false);
            })
            ->orderByDesc('status_aktif')
            ->orderBy('nama_user')
            ->paginate(12)
            ->withQueryString();

        return view(
            'master.users.index',
            compact(
                'users',
                'search',
                'roles',
                'roleId',
                'status',
                'temporaryPasswords'
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Create
    |--------------------------------------------------------------------------
    */

    public function create()
    {
        $roles = Role::query()
            ->orderBy('nama_role')
            ->get();

        return view('master.users.create', compact('roles'));
    }


    /*
    |--------------------------------------------------------------------------
    | Store
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $data = $request->validate(
            [
                'nik' => ['nullable', 'string', 'max:20'],
                'id_role' => ['required', 'exists:roles,id_role'],
                'nama_user' => ['required', 'string', 'max:120'],
                'email' => [
                    'nullable',
                    'email',
                    'max:150',
                    'unique:users,email',
                ],
                'nomor_telepon' => ['nullable', 'string', 'max:30'],
                'password' => ['required', 'string', 'min:8'],
                'tanggal_lahir' => ['nullable', 'date'],
                'kota_lahir' => ['nullable', 'string', 'max:50'],

                'status_aktif' => ['nullable', 'boolean'],
                'alasan_nonaktif' => [
                    'nullable',
                    'string',
                    'max:500',
                    'required_if:status_aktif,0',
                ],

                'tanggal_join' => ['nullable', 'date'],
                'tanggal_berakhir_join' => [
                    'nullable',
                    'date',
                    'after_or_equal:tanggal_join',
                ],

                'wajib_ganti_password' => ['nullable', 'boolean'],
            ],
            [
                'nama_user.required' => 'Nama user wajib diisi.',
                'id_role.required' => 'Role wajib dipilih.',
                'id_role.exists' => 'Role tidak ditemukan.',
                'email.unique' => 'Email tersebut sudah digunakan.',
                'password.required' => 'Password wajib diisi.',
                'password.min' => 'Password minimal 8 karakter.',
                'tanggal_berakhir_join.after_or_equal' =>
                    'Tanggal Berakhir Join tidak boleh sebelum Tanggal Join.',
                'alasan_nonaktif.required_if' =>
                    'Alasan nonaktif wajib diisi jika user berstatus nonaktif.',
            ]
        );

        $nik = strtoupper(trim($data['nik'] ?? ''));

        if ($nik === '' || $nik === 'EPE') {
            $nik = NikGenerator::next();
        }

        $nikExists = User::withTrashed()
            ->whereRaw('UPPER(nik) = ?', [$nik])
            ->exists();

        if ($nikExists) {
            return back()
                ->withInput()
                ->withErrors([
                    'nik' => "NIK {$nik} sudah digunakan.",
                ]);
        }

        $data['nik'] = $nik;

        $data['status_aktif'] = $request->boolean('status_aktif');
        $data['wajib_ganti_password'] = $request->boolean(
            'wajib_ganti_password'
        );

        if ($data['status_aktif']) {
            $data['alasan_nonaktif'] = null;
            $data['tanggal_nonaktif'] = null;
        } else {
            $data['tanggal_nonaktif'] = now();
        }

        $user = User::create($data);

        $after = $this->auditSnapshot($user);

        AuditLogger::write(
            'Menambah user',
            'users',
            $user->id_user,
            null,
            $after
        );

        return redirect()
            ->route('master.users.index')
            ->with(
                'success',
                "User berhasil ditambahkan dengan NIK {$nik}."
            );
    }


    /*
    |--------------------------------------------------------------------------
    | Edit
    |--------------------------------------------------------------------------
    */

    public function edit(User $user)
    {
        $roles = Role::query()
            ->orderBy('nama_role')
            ->get();

        $lines = LineProduksi::with('gedung')
            ->orderBy('nama_line_produksi')
            ->get();

        $shifts = Shift::where('status_aktif', true)
            ->orderBy('nama_shift')
            ->get();

        $penempatan = $this->getPenempatan($user);
        $penempatanType = $this->getPenempatanType($user);

        // Jadwal rotasi yang tersedia untuk dipilih di Edit User.
        $jadwalRotasi = JadwalRotasiShift::query()
            ->where('status_aktif', true)
            ->orderBy('nama_jadwal')
            ->get();

        // Ambil keanggotaan rotasi aktif milik user ini.
        $anggotaRotasi = AnggotaJadwalRotasi::query()
            ->where('id_user', $user->id_user)
            ->where('status_aktif', true)
            ->first();

        return view('master.users.edit', compact(
            'user',
            'roles',
            'lines',
            'shifts',
            'penempatan',
            'penempatanType',
            'jadwalRotasi',
            'anggotaRotasi'
        ));
    }


    /*
    |--------------------------------------------------------------------------
    | Update
    |--------------------------------------------------------------------------
    */

    public function update(Request $request, User $user)
    {
        $protectedRoles = ['data_entry', 'ceo'];
        $currentHakAkses = $user->role?->hak_akses;
        $canEditRole = !in_array($currentHakAkses, $protectedRoles, true);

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
            'id_jadwal_rotasi' => [
                'nullable',
                'integer',
                'exists:jadwal_rotasi_shift,id_jadwal_rotasi',
            ],
            'tanggal_mulai_rotasi' => [
                'nullable',
                'date',
            ],
            'rotasi_aktif' => ['required', 'boolean'],
        ];

        if ($canEditRole) {
            $rules['id_role'] = [
                'required',
                'exists:roles,id_role',
            ];
        }

        $data = $request->validate($rules, [
            'id_role.required' => 'Role wajib dipilih.',
            'id_role.exists' => 'Role yang dipilih tidak ditemukan.',
            'tanggal_berakhir_join.after_or_equal' =>
                'Tanggal Berakhir Join tidak boleh sebelum Tanggal Join.',
            'alasan_nonaktif.required_if' =>
                'Alasan nonaktif wajib diisi jika user berstatus nonaktif.',
            'id_jadwal_rotasi.exists' =>
                'Jadwal rotasi yang dipilih tidak ditemukan.',
            'tanggal_mulai_rotasi.date' =>
                'Tanggal mulai rotasi tidak valid.',
        ]);

        $jadwalId = $data['id_jadwal_rotasi'] ?? null;
        $rotasiAktif = $request->boolean('rotasi_aktif');
        $statusBaru = $request->boolean('status_aktif');

        if ($rotasiAktif && $jadwalId) {
            if (empty($data['tanggal_mulai_rotasi'])) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'tanggal_mulai_rotasi' =>
                            'Tanggal mulai rotasi wajib diisi.',
                    ]);
            }

            $jadwal = JadwalRotasiShift::query()
                ->where('id_jadwal_rotasi', $jadwalId)
                ->where('status_aktif', true)
                ->first();

            if (!$jadwal) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'id_jadwal_rotasi' =>
                            'Jadwal rotasi tidak aktif atau tidak ditemukan.',
                    ]);
            }

            if (
                $jadwal->tanggal_mulai &&
                $data['tanggal_mulai_rotasi'] <
                    $jadwal->tanggal_mulai->format('Y-m-d')
            ) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'tanggal_mulai_rotasi' =>
                            'Tanggal mulai anggota tidak boleh sebelum tanggal mulai jadwal.',
                    ]);
            }

            if (!$statusBaru) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'rotasi_aktif' =>
                            'Aktifkan akun user terlebih dahulu untuk mengaktifkan rotasi.',
                    ]);
            }
        }

        if ($rotasiAktif && !$jadwalId) {
            return back()
                ->withInput()
                ->withErrors([
                    'id_jadwal_rotasi' =>
                        'Pilih jadwal rotasi sebelum mengaktifkannya.',
                ]);
        }

        $before = $this->auditSnapshot($user);

        $roleBerubah = false;
        $statusBerubah = (bool) $user->status_aktif !== $statusBaru;

        $rotasiSebelumnya = AnggotaJadwalRotasi::query()
            ->where('id_user', $user->id_user)
            ->where('status_aktif', true)
            ->first();

        $rotasiSebelumnyaId = $rotasiSebelumnya?->id_jadwal_rotasi;

        DB::transaction(function () use (
            $request,
            $user,
            $data,
            $canEditRole,
            $statusBaru,
            $statusBerubah,
            $rotasiAktif,
            $jadwalId
        ) {
            $user->tanggal_join = $data['tanggal_join'] ?? null;
            $user->tanggal_berakhir_join =
                $data['tanggal_berakhir_join'] ?? null;

            // Role dapat diperbarui, bukan hanya diberikan saat masih kosong.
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

            // Saat akun dinonaktifkan, tutup penempatan seperti perilaku lama.
            if ($statusBerubah && !$statusBaru) {
                $this->tutupSemuaPenempatan($user);
            }

            // Nonaktifkan seluruh keanggotaan rotasi sebelumnya.
            AnggotaJadwalRotasi::query()
                ->where('id_user', $user->id_user)
                ->where('status_aktif', true)
                ->update([
                    'status_aktif' => false,
                    'updated_at' => now(),
                ]);

            // Aktifkan jadwal yang dipilih, jika akun dan rotasi aktif.
            if ($rotasiAktif && $jadwalId && $statusBaru) {
                $anggota = AnggotaJadwalRotasi::query()
                    ->firstOrNew([
                        'id_jadwal_rotasi' => $jadwalId,
                        'id_user' => $user->id_user,
                    ]);

                $anggota->tanggal_mulai_rotasi =
                    $data['tanggal_mulai_rotasi'];
                $anggota->status_aktif = true;
                $anggota->save();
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
                $statusBaru
                    ? 'Mengaktifkan user'
                    : 'Menonaktifkan user',
                'users',
                $user->id_user,
                $before,
                $after
            );
        }

        $rotasiSekarangId = $rotasiAktif && $statusBaru
            ? (int) $jadwalId
            : null;

        $rotasiBerubah =
            (string) ($rotasiSebelumnyaId ?? '') !==
            (string) ($rotasiSekarangId ?? '');

        if ($rotasiBerubah) {
            AuditLogger::write(
                'Mengubah pengaturan rotasi shift user',
                'anggota_jadwal_rotasi',
                $user->id_user,
                ['id_jadwal_rotasi' => $rotasiSebelumnyaId],
                ['id_jadwal_rotasi' => $rotasiSekarangId]
            );
        }

        if (!$roleBerubah && !$statusBerubah && !$rotasiBerubah) {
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

        if ($rotasiBerubah) {
            $messages[] = $rotasiSekarangId
                ? 'Rotasi shift berhasil diperbarui.'
                : 'Rotasi shift user berhasil dinonaktifkan.';
        }

        return redirect()
            ->route('master.users.edit', $user)
            ->with('success', implode(' ', $messages));
    }



    /*
    |--------------------------------------------------------------------------
    | Penempatan: Store (Tambah)
    |--------------------------------------------------------------------------
    */

    public function assignPenempatan(Request $request, User $user)
    {
        if (!$user->status_aktif) {
            return back()->withErrors([
                'penempatan' =>
                    'User sedang nonaktif. Aktifkan user dulu untuk menambah penempatan.',
            ]);
        }

        $type = $this->getPenempatanType($user);

        if ($type === null) {
            return back()->withErrors([
                'penempatan' =>
                    'Role user ini tidak memerlukan penempatan line.',
            ]);
        }

        $rules = [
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
        ];

        // Leader, Teknisi, dan Operator wajib memilih shift.
        if (in_array($type, ['leader', 'teknisi', 'operator'], true)) {
            $rules['id_shift'] = [
                'required',
                'integer',
                'exists:shifts,id_shift',
            ];
        }

        // Tipe dan prioritas hanya untuk Leader dan Teknisi.
        if (in_array($type, ['leader', 'teknisi'], true)) {
            $rules['tipe'] = [
                'required',
                'in:primary,backup',
            ];

            $rules['prioritas'] = [
                'nullable',
                'integer',
                'min:1',
            ];
        }

        $data = $request->validate($rules, [
            'id_line_produksi.required' => 'Line Produksi wajib dipilih.',
            'id_line_produksi.exists' => 'Line Produksi tidak ditemukan.',
            'id_shift.required' => 'Shift wajib dipilih.',
            'id_shift.exists' => 'Shift tidak ditemukan.',
            'tipe.required' => 'Tipe penempatan wajib dipilih.',
            'tipe.in' => 'Tipe harus Primary atau Backup.',
            'tanggal_berakhir.after_or_equal' =>
                'Tanggal berakhir tidak boleh sebelum tanggal bergabung.',
        ]);

        if ($this->penempatanExists($user, $type, $data)) {
            return back()->withErrors([
                'penempatan' =>
                    'Penempatan untuk line dan shift tersebut sudah ada.',
            ]);
        }

        $model = $this->getPenempatanModel($type);
        $data['id_user'] = $user->id_user;

        $penempatan = $model::create($data);

        AuditLogger::write(
            'Menambah penempatan user',
            $this->getPenempatanTable($type),
            $penempatan->id,
            null,
            $penempatan->toArray()
        );

        return back()->with(
            'success',
            'Penempatan berhasil ditambahkan.'
        );
    }



    /*
    |--------------------------------------------------------------------------
    | Penempatan: Update
    |--------------------------------------------------------------------------
    */

    public function updatePenempatan(
        Request $request,
        User $user,
        $penempatan
    ) {
        if (!$user->status_aktif) {
            return back()->withErrors([
                'penempatan' =>
                    'User sedang nonaktif. Aktifkan user dulu untuk mengubah penempatan.',
            ]);
        }

        $type = $this->getPenempatanType($user);

        if ($type === null) {
            return back()->withErrors([
                'penempatan' =>
                    'Role user ini tidak memerlukan penempatan line.',
            ]);
        }

        $model = $this->getPenempatanModel($type);

        $item = $model::where('id_user', $user->id_user)
            ->where('id', $penempatan)
            ->firstOrFail();

        $rules = [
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
        ];

        if (in_array($type, ['leader', 'teknisi', 'operator'], true)) {
            $rules['id_shift'] = [
                'required',
                'integer',
                'exists:shifts,id_shift',
            ];
        }

        if (in_array($type, ['leader', 'teknisi'], true)) {
            $rules['tipe'] = [
                'required',
                'in:primary,backup',
            ];

            $rules['prioritas'] = [
                'nullable',
                'integer',
                'min:1',
            ];
        }

        $data = $request->validate($rules, [
            'id_line_produksi.required' => 'Line Produksi wajib dipilih.',
            'id_line_produksi.exists' => 'Line Produksi tidak ditemukan.',
            'id_shift.required' => 'Shift wajib dipilih.',
            'id_shift.exists' => 'Shift tidak ditemukan.',
            'tipe.required' => 'Tipe penempatan wajib dipilih.',
            'tipe.in' => 'Tipe harus Primary atau Backup.',
            'tanggal_berakhir.after_or_equal' =>
                'Tanggal berakhir tidak boleh sebelum tanggal bergabung.',
        ]);

        // Cegah duplikasi line dan shift, kecuali data yang sedang diedit.
        $duplicate = $model::where('id_user', $user->id_user)
            ->where('id_line_produksi', $data['id_line_produksi'])
            ->where('id', '!=', $item->id);

        if (in_array($type, ['leader', 'teknisi', 'operator'], true)) {
            $duplicate->where('id_shift', $data['id_shift']);
        }

        if ($duplicate->exists()) {
            return back()->withErrors([
                'penempatan' =>
                    'Penempatan untuk line dan shift tersebut sudah ada.',
            ]);
        }

        $before = $item->toArray();

        $item->update($data);

        AuditLogger::write(
            'Mengubah penempatan user',
            $this->getPenempatanTable($type),
            $item->id,
            $before,
            $item->fresh()->toArray()
        );

        return back()->with(
            'success',
            'Penempatan berhasil diperbarui.'
        );
    }



    /*
    |--------------------------------------------------------------------------
    | Penempatan: Delete
    |--------------------------------------------------------------------------
    */

    public function removePenempatan(User $user, $penempatan)
    {
        $type = $this->getPenempatanType($user);

        if ($type === null) {
            return back()->withErrors([
                'penempatan' =>
                    'Role user ini tidak memerlukan penempatan line.',
            ]);
        }

        $model = $this->getPenempatanModel($type);

        $item = $model::where('id_user', $user->id_user)
            ->where('id', $penempatan)
            ->firstOrFail();

        $before = $item->toArray();

        $item->delete();

        AuditLogger::write(
            'Menghapus penempatan user',
            $this->getPenempatanTable($type),
            $before['id'],
            $before,
            null
        );

        return back()->with(
            'success',
            'Penempatan berhasil dihapus.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Reset Password User
    |--------------------------------------------------------------------------
    */

    public function resetPassword(Request $request, User $user)
    {
        $data = $request->validate(
            [
                'password_baru' => [
                    'required',
                    'string',
                    'min:8',
                    'confirmed',
                ],
            ],
            [
                'password_baru.required' => 'Password baru wajib diisi.',
                'password_baru.min' => 'Password minimal 8 karakter.',
                'password_baru.confirmed' =>
                    'Konfirmasi password tidak cocok.',
            ]
        );

        $before = $this->auditSnapshot($user);

        $user->password = $data['password_baru'];
        $user->wajib_ganti_password = true;
        $user->save();

        /*
         * Password sebelumnya sudah tidak berlaku.
         * Hapus catatan sementara untuk user ini dari semua pengimpor.
         */
        TemporaryUserPassword::where('id_user', $user->id_user)->delete();

        $after = $this->auditSnapshot($user);

        AuditLogger::write(
            'Reset password user',
            'users',
            $user->id_user,
            $before,
            $after
        );

        return redirect()
            ->route('master.users.edit', $user)
            ->with(
                'success',
                'Password user berhasil direset.'
            );
    }


    /*
    |--------------------------------------------------------------------------
    | Halaman Ganti Password Sendiri
    |--------------------------------------------------------------------------
    */

    public function showChangePassword()
    {
        return view('profile.password', [
            'title' => 'Ganti Password',
            'heading' => 'Ganti Password',
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | Ganti Password Sendiri
    |--------------------------------------------------------------------------
    */

    public function changePassword(Request $request)
    {
        $data = $request->validate(
            [
                'password_lama' => ['required', 'string'],
                'password' => [
                    'required',
                    'string',
                    'min:8',
                    'confirmed',
                ],
            ],
            [
                'password_lama.required' =>
                    'Password lama wajib diisi.',
                'password.required' =>
                    'Password baru wajib diisi.',
                'password.min' =>
                    'Password baru minimal 8 karakter.',
                'password.confirmed' =>
                    'Konfirmasi password baru tidak cocok.',
            ]
        );

        $user = $request->user();

        if (!Hash::check($data['password_lama'], $user->password)) {
            return back()->withErrors([
                'password_lama' => 'Password lama tidak benar.',
            ]);
        }

        $before = $this->auditSnapshot($user);

        $user->password = $data['password'];
        $user->wajib_ganti_password = false;
        $user->save();

        /*
         * Hapus password sementara yang sudah tidak berlaku.
         */
        TemporaryUserPassword::where('id_user', $user->id_user)->delete();

        $after = $this->auditSnapshot($user);

        AuditLogger::write(
            'Mengubah password sendiri',
            'users',
            $user->id_user,
            $before,
            $after
        );

        $request->session()->regenerate();

        return redirect()
            ->route('dashboard')
            ->with(
                'success',
                'Password berhasil diubah.'
            );
    }


    /*
    |--------------------------------------------------------------------------
    | Hapus Password Sementara
    |--------------------------------------------------------------------------
    */

    public function clearTemporaryPasswords(Request $request)
    {
        /*
         * Hanya hapus daftar yang dibuat oleh Data Entry yang sedang login.
         * Data user pada tabel users tidak dihapus.
         */
        TemporaryUserPassword::where(
            'created_by',
            $request->user()->id_user
        )->delete();

        // Bersihkan juga data dari session versi lama.
        $request->session()->forget('temporary_passwords');

        return redirect()
            ->route('master.users.index')
            ->with(
                'success',
                'Daftar password sementara berhasil dihapus. Data user tetap tersimpan.'
            );
    }


    /*
    |--------------------------------------------------------------------------
    | Export Excel
    |--------------------------------------------------------------------------
    */

    public function exportExcel(Request $request)
    {
        $search = trim($request->input('search', ''));
        $roleId = $request->input('role_id');
        $status = $request->input('status');

        return Excel::download(
            new UsersExport($search, $roleId, $status),
            'users-' . now()->format('Ymd-His') . '.xlsx'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Import Excel
    |--------------------------------------------------------------------------
    */

    public function importExcel(Request $request)
    {
        $request->validate(
            [
                'file' => [
                    'required',
                    'file',
                    'mimes:xlsx,xls,csv',
                    'max:10240',
                ],
            ],
            [
                'file.required' => 'File Excel wajib dipilih.',
                'file.mimes' =>
                    'File harus berformat XLSX, XLS, atau CSV.',
                'file.max' => 'Ukuran file maksimal 10 MB.',
            ]
        );

        $import = new UsersImport();

        /*
         * Proses import user.
         */
        try {
            Excel::import($import, $request->file('file'));
        } catch (Throwable $e) {
            Log::error('Import users gagal.', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return back()->withErrors([
                'file' => 'Import gagal: ' . $e->getMessage(),
            ]);
        }

        /*
         * Simpan password sementara ke database.
         * Data tidak lagi hanya bergantung pada session.
         */
        if (!empty($import->temporaryPasswords)) {
            try {
                DB::transaction(function () use ($import, $request) {
                    $this->persistTemporaryPasswords(
                        $import->temporaryPasswords,
                        (int) $request->user()->id_user
                    );
                });

                // Hapus data session lama setelah penyimpanan berhasil.
                $request->session()->forget('temporary_passwords');
            } catch (Throwable $e) {
                Log::error('Penyimpanan password sementara gagal.', [
                    'id_user' => $request->user()->id_user,
                    'message' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);

                /*
                 * Fallback supaya password tidak langsung hilang
                 * dari tampilan selama session masih aktif.
                 */
                $request->session()->put(
                    'temporary_passwords',
                    $import->temporaryPasswords
                );

                return back()->with(
                    'warning',
                    'Data user sudah diproses, tetapi penyimpanan daftar password sementara ke database gagal. Periksa log Laravel dan pastikan migrasi temporary_user_passwords sudah dijalankan.'
                );
            }
        }

        $summary =
            'Import selesai. ' .
            "Data baru: {$import->inserted}, " .
            "Data diperbarui: {$import->updated}, " .
            "Gagal: {$import->failed}.";

        if ($import->failed > 0) {
            return back()
                ->with('warning', $summary)
                ->with('import_errors', $import->errors);
        }

        return redirect()
            ->route('master.users.index')
            ->with('success', $summary);
    }


    /*
    |--------------------------------------------------------------------------
    | Simpan Password Sementara ke Database
    |--------------------------------------------------------------------------
    |
    | Format item:
    | [
    |     'nik' => 'EPE01',
    |     'nama_user' => 'Nama User',
    |     'password' => 'password sementara',
    | ]
    |
    | Nama user diambil ulang dari database agar tetap akurat.
    | Password asli dienkripsi sebelum disimpan.
    |
    */

    protected function persistTemporaryPasswords(
        iterable $temporaryPasswords,
        int $createdBy
    ): void {
        foreach ($temporaryPasswords as $temporary) {
            $nik = strtoupper(
                trim((string) ($temporary['nik'] ?? ''))
            );

            $password = (string) ($temporary['password'] ?? '');

            if ($nik === '' || $password === '') {
                continue;
            }

            $targetUser = User::withTrashed()
                ->whereRaw('UPPER(nik) = ?', [$nik])
                ->first();

            if (!$targetUser) {
                Log::warning(
                    'User untuk password sementara tidak ditemukan.',
                    [
                        'nik' => $nik,
                        'created_by' => $createdBy,
                    ]
                );

                continue;
            }

            /*
             * Kombinasi id_user + created_by unik.
             * Import ulang memperbarui catatan untuk kombinasi tersebut.
             */
            TemporaryUserPassword::updateOrCreate(
                [
                    'id_user' => $targetUser->id_user,
                    'created_by' => $createdBy,
                ],
                [
                    'password_encrypted' =>
                        Crypt::encryptString($password),
                ]
            );
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Helper: Tutup Semua Penempatan User
    |--------------------------------------------------------------------------
    |
    | Dipanggil saat user dinonaktifkan.
    | Set tanggal_berakhir ke tanggal hari ini untuk penempatan aktif.
    |
    */

    protected function tutupSemuaPenempatan(User $user): void
    {
        $type = $this->getPenempatanType($user);

        if ($type === null) {
            return;
        }

        $model = $this->getPenempatanModel($type);

        $jumlahDitutup = $model::where('id_user', $user->id_user)
            ->whereNull('tanggal_berakhir')
            ->update([
                'tanggal_berakhir' => now()->toDateString(),
                'updated_at' => now(),
            ]);

        if ($jumlahDitutup > 0) {
            AuditLogger::write(
                'Menutup semua penempatan user (dinonaktifkan)',
                $this->getPenempatanTable($type),
                $user->id_user,
                null,
                [
                    'jumlah_penempatan_ditutup' => $jumlahDitutup,
                    'tanggal_berakhir' => now()->toDateString(),
                ]
            );
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Helper: Penempatan Type dari Role
    |--------------------------------------------------------------------------
    */

    protected function getPenempatanType(User $user): ?string
    {
        $hakAkses = $user->role?->hak_akses;

        return match ($hakAkses) {
            'leader_area' => 'leader',
            'teknisi' => 'teknisi',
            'maintenance_support' => 'ms',
            'operator' => 'operator',
            default => null,
        };
    }


    /*
    |--------------------------------------------------------------------------
    | Helper: Model Class Penempatan
    |--------------------------------------------------------------------------
    */

    protected function getPenempatanModel(string $type): string
    {
        return match ($type) {
            'leader' => LeaderLine::class,
            'teknisi' => TeknisiLine::class,
            'ms' => MaintenanceSupportLine::class,
            'operator' => OperatorLine::class,
        };
    }


    /*
    |--------------------------------------------------------------------------
    | Helper: Nama Tabel Penempatan
    |--------------------------------------------------------------------------
    */

    protected function getPenempatanTable(string $type): string
    {
        return match ($type) {
            'leader' => 'leader_lines',
            'teknisi' => 'teknisi_lines',
            'ms' => 'maintenance_support_lines',
            'operator' => 'operator_lines',
        };
    }


    /*
    |--------------------------------------------------------------------------
    | Helper: Ambil Semua Penempatan User
    |--------------------------------------------------------------------------
    */

    
    protected function getPenempatan(User $user): array
    {
        $type = $this->getPenempatanType($user);

        if ($type === null) {
            return [];
        }

        return match ($type) {
            'leader' => $user->leaderLines()
                ->with(['line.gedung', 'shift'])
                ->orderBy('prioritas')
                ->get()
                ->toArray(),

            'teknisi' => $user->teknisiLines()
                ->with(['line.gedung', 'shift'])
                ->orderBy('prioritas')
                ->get()
                ->toArray(),

            'ms' => $user->maintenanceSupportLines()
                ->with('line.gedung')
                ->get()
                ->toArray(),

            'operator' => $user->operatorLines()
                ->with(['line.gedung', 'shift'])
                ->get()
                ->toArray(),
        };
    }


    /*
    |--------------------------------------------------------------------------
    | Helper: Cek Duplikat Penempatan
    |--------------------------------------------------------------------------
    */


    protected function penempatanExists(
        User $user,
        string $type,
        array $data
    ): bool {
        $model = $this->getPenempatanModel($type);

        $query = $model::where('id_user', $user->id_user)
            ->where('id_line_produksi', $data['id_line_produksi']);

        if (in_array($type, ['leader', 'teknisi', 'operator'], true)) {
            $query->where('id_shift', $data['id_shift']);
        }

        return $query->exists();
    }



    /*
    |--------------------------------------------------------------------------
    | Audit Snapshot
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
