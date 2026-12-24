<?php

namespace App\Http\Controllers;

use App\Exports\UsersExport;
use App\Imports\UsersImport;
use App\Models\AnggotaJadwalRotasi;
use App\Models\DataEntryLine;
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
use App\Support\NikGenerator;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $search = trim($request->input('search', ''));
        $roleId = $request->input('role_id');
        $status = $request->input('status');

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

        $temporaryPasswords = TemporaryUserPassword::query()
            ->with('targetUser')
            ->where('created_by', $request->user()->id_user)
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
            ->filter(fn ($item) => $item !== null)
            ->values();

        $roles = Role::query()->orderBy('nama_role')->get();

        $users = User::query()
            ->with('role')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nik', 'like', "%{$search}%")
                        ->orWhere('nama_user', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nomor_telepon', 'like', "%{$search}%")
                        ->orWhere('kota_lahir', 'like', "%{$search}%")
                        ->orWhereHas('role', function ($roleQuery) use ($search) {
                            $roleQuery->where('nama_role', 'like', "%{$search}%");
                        });
                });
            })
            ->when($roleId !== null && $roleId !== '', fn ($q) => $q->where('id_role', $roleId))
            ->when($status === 'aktif', fn ($q) => $q->where('status_aktif', true))
            ->when($status === 'nonaktif', fn ($q) => $q->where('status_aktif', false))
            ->orderByDesc('status_aktif')
            ->orderBy('nama_user')
            ->paginate(12)
            ->withQueryString();

        return view('master.users.index', compact(
            'users',
            'search',
            'roles',
            'roleId',
            'status',
            'temporaryPasswords'
        ));
    }

    public function arsip()
    {
        $users = User::onlyTrashed()
            ->with('role')
            ->orderByDesc('deleted_at')
            ->paginate(10);

        return view('master.users.arsip', compact('users'));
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

        return view('master.users.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $data = $request->validate(
            [
                'nik' => ['nullable', 'string', 'max:20'],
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
                'nama_user.required' => 'Nama user wajib diisi.',
                'id_role.required' => 'Role wajib dipilih.',
                'id_role.exists' => 'Role tidak ditemukan.',
                'email.unique' => 'Email tersebut sudah digunakan.',
                'email.email' => 'Format email tidak valid.',
                'nomor_telepon.max' => 'Nomor telepon maksimal 30 karakter.',
                'password.required' => 'Password wajib diisi.',
                'password.confirmed' => 'Konfirmasi password tidak cocok.',
                'tanggal_berakhir_join.after_or_equal' => 'Tanggal Berakhir Join tidak boleh sebelum Tanggal Join.',
                'alasan_nonaktif.required_if' => 'Alasan nonaktif wajib diisi jika user berstatus nonaktif.',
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
                ->withErrors(['nik' => "NIK {$nik} sudah digunakan."]);
        }

        $data['nik'] = $nik;
        $data['status_aktif'] = $request->boolean('status_aktif');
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

        return redirect()
            ->route('master.users.index')
            ->with('success', "User berhasil ditambahkan dengan NIK {$nik}.");
    }

    public function edit(User $user)
    {
        $roles = Role::query()->orderBy('nama_role')->get();

        $lines = LineProduksi::with('gedung')
            ->orderBy('nama_line_produksi')
            ->get();

        $penempatan = $this->getPenempatan($user);
        $penempatanType = $this->getPenempatanType($user);

        return view('master.users.edit', compact(
            'user',
            'roles',
            'lines',
            'penempatan',
            'penempatanType'
        ));
    }

    public function update(Request $request, User $user)
    {
        $role = $user->role;

        $currentTokens = $this->tokenizeHakAkses($role?->hak_akses);
        $currentRoleName = strtolower(trim((string) ($role?->nama_role ?? '')));

        $isProtected = in_array('ceo', $currentTokens, true)
            || in_array($currentRoleName, ['ceo', 'ceo/supervisor'], true)
            || str_contains($currentRoleName, 'ceo');

        $canEditRole = !$isProtected;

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
                'Tanggal Berakhir Join tidak boleh sebelum Tanggal Join.',
            'alasan_nonaktif.required_if' =>
                'Alasan nonaktif wajib diisi jika user berstatus nonaktif.',
        ]);

        $statusBaru = $request->boolean('status_aktif');

        $tanggalKeluarBaru = !empty($data['tanggal_berakhir_join'])
            ? \Carbon\Carbon::parse($data['tanggal_berakhir_join'])->toDateString()
            : null;

        if (
            $statusBaru &&
            $tanggalKeluarBaru &&
            $tanggalKeluarBaru <= now()->toDateString()
        ) {
            return back()->withInput()->withErrors([
                'tanggal_berakhir_join' =>
                    'Tanggal keluar sudah tiba atau terlewati. Ubah tanggal keluar terlebih dahulu sebelum mengaktifkan user.',
            ]);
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

        $type = $this->getPenempatanType($user);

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

        $model = $this->getPenempatanModel($type);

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
                $this->getPenempatanTable($type),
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

        $type = $this->getPenempatanType($user);

        if ($type === null) {
            return back()->withErrors([
                'penempatan' => 'Role user ini tidak memerlukan penempatan line.',
            ]);
        }

        $model = $this->getPenempatanModel($type);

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
                    $this->getPenempatanTable($type),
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
                    $this->getPenempatanTable($type),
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
                $this->getPenempatanTable($type),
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
        $type = $this->getPenempatanType($user);

        if ($type === null) {
            return back()->withErrors([
                'penempatan' => 'Role user ini tidak memerlukan penempatan line.',
            ]);
        }

        $model = $this->getPenempatanModel($type);

        $item = $model::query()
            ->where('id_user', $user->id_user)
            ->where('id', $penempatan)
            ->firstOrFail();

        $before = $item->toArray();

        DB::transaction(function () use ($item, $type, $before) {
            $item->delete();

            AuditLogger::write(
                'Menghapus penempatan user',
                $this->getPenempatanTable($type),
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

    public function showChangePassword()
    {
        return view('profile.password', [
            'title' => 'Ganti Password',
            'heading' => 'Ganti Password',
        ]);
    }

    public function changePassword(Request $request)
    {
        $data = $request->validate(
            [
                'password_lama' => ['required', 'string'],
                'password' => ['required', 'confirmed', new StrongPassword()],
            ],
            [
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
            ->route('dashboard')
            ->with('success', 'Password berhasil diubah.');
    }

    public function clearTemporaryPasswords(Request $request)
    {
        TemporaryUserPassword::where('created_by', $request->user()->id_user)
            ->delete();

        $request->session()->forget('temporary_passwords');

        return redirect()
            ->route('master.users.index')
            ->with('success', 'Daftar password sementara berhasil dihapus. Data user tetap tersimpan.');
    }

    public function exportExcel(Request $request)
    {
        $search = trim($request->input('search', ''));
        $roleId = $request->input('role_id');
        $status = $request->input('status');

        AuditLogger::record(
            action: 'EXPORT',
            module: 'USER',
            description: 'Mengekspor data pengguna ke Excel.',
            subjectType: 'users',
            subjectId: null,
            metadata: [
                'format' => 'xlsx',
                'filter' => [
                    'search' => $search !== '' ? $search : null,
                    'role_id' => $roleId,
                    'status' => $status,
                ],
            ],
        );

        return Excel::download(
            new UsersExport($search, $roleId, $status),
            'users-' . now()->format('Ymd-His') . '.xlsx'
        );
    }

    public function importExcel(Request $request)
    {
        $request->validate(
            ['file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240']],
            [
                'file.required' => 'File Excel wajib dipilih.',
                'file.mimes' => 'File harus berformat XLSX, XLS, atau CSV.',
                'file.max' => 'Ukuran file maksimal 10 MB.',
            ]
        );

        $import = new UsersImport();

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

        if (!empty($import->temporaryPasswords)) {
            try {
                DB::transaction(function () use ($import, $request) {
                    $this->persistTemporaryPasswords(
                        $import->temporaryPasswords,
                        (int) $request->user()->id_user
                    );
                });

                $request->session()->forget('temporary_passwords');
            } catch (Throwable $e) {
                Log::error('Penyimpanan password sementara gagal.', [
                    'id_user' => $request->user()->id_user,
                    'message' => $e->getMessage(),
                ]);

                $request->session()->put(
                    'temporary_passwords',
                    $import->temporaryPasswords
                );

                return back()->with(
                    'warning',
                    'Data user sudah diproses, tetapi penyimpanan daftar password sementara ke database gagal.'
                );
            }
        }

        $summary = 'Import selesai. '
            . "Data baru: {$import->inserted}, "
            . "Data diperbarui: {$import->updated}, "
            . "Gagal: {$import->failed}.";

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
    | Helper Tipe Penempatan
    |--------------------------------------------------------------------------
    */

    protected function getPenempatanType(User $user): ?string
    {
        $role = $user->role;

        if (!$role) {
            return null;
        }

        $roleName = strtolower(trim((string) ($role->nama_role ?? '')));
        $tokens = $this->tokenizeHakAkses($role->hak_akses);

        if (str_contains($roleName, 'leader')) {
            return 'leader';
        }

        if (str_contains($roleName, 'teknisi')) {
            return 'teknisi';
        }

        if (str_contains($roleName, 'maintenance')) {
            return 'ms';
        }

        if (str_contains($roleName, 'operator')) {
            return 'operator';
        }

        if (
            str_contains($roleName, 'data entry') ||
            str_contains($roleName, 'data_entry')
        ) {
            return 'data_entry';
        }

        if (
            in_array('leader_area', $tokens, true) ||
            in_array('leader', $tokens, true)
        ) {
            return 'leader';
        }

        if (in_array('teknisi', $tokens, true)) {
            return 'teknisi';
        }

        if (in_array('maintenance_support', $tokens, true)) {
            return 'ms';
        }

        if (in_array('operator', $tokens, true)) {
            return 'operator';
        }

        if (in_array('data_entry', $tokens, true)) {
            return 'data_entry';
        }

        return null;
    }

    protected function getPenempatanModel(string $type): string
    {
        return match ($type) {
            'leader' => LeaderLine::class,
            'teknisi' => TeknisiLine::class,
            'ms' => MaintenanceSupportLine::class,
            'operator' => OperatorLine::class,
            'data_entry' => DataEntryLine::class,
        };
    }

    protected function getPenempatanTable(string $type): string
    {
        return match ($type) {
            'leader' => 'leader_lines',
            'teknisi' => 'teknisi_lines',
            'ms' => 'maintenance_support_lines',
            'operator' => 'operator_lines',
            'data_entry' => 'data_entry_lines',
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Ambil Data Penempatan
    |--------------------------------------------------------------------------
    */

    protected function getPenempatan(User $user): array
    {
        $type = $this->getPenempatanType($user);

        if ($type === null) {
            return [];
        }

        $model = $this->getPenempatanModel($type);

        return $model::query()
            ->where('id_user', $user->id_user)
            ->with('line.gedung')
            ->orderByDesc('tanggal_bergabung')
            ->orderByDesc('id')
            ->get()
            ->toArray();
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
        $type = $this->getPenempatanType($user);

        if ($type === null) {
            return;
        }

        $model = $this->getPenempatanModel($type);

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
                $this->getPenempatanTable($type),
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
        $model = $this->getPenempatanModel($type);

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
    | Simpan Password Sementara
    |--------------------------------------------------------------------------
    */

    protected function persistTemporaryPasswords(
        iterable $temporaryPasswords,
        int $createdBy
    ): void {
        foreach ($temporaryPasswords as $temporary) {
            $nik = strtoupper(trim((string) ($temporary['nik'] ?? '')));
            $password = (string) ($temporary['password'] ?? '');

            if ($nik === '' || $password === '') {
                continue;
            }

            $targetUser = User::withTrashed()
                ->whereRaw('UPPER(nik) = ?', [$nik])
                ->first();

            if (!$targetUser) {
                Log::warning('User untuk password sementara tidak ditemukan.', [
                    'nik' => $nik,
                    'created_by' => $createdBy,
                ]);

                continue;
            }

            TemporaryUserPassword::updateOrCreate(
                [
                    'id_user' => $targetUser->id_user,
                    'created_by' => $createdBy,
                ],
                [
                    'password_encrypted' => Crypt::encryptString($password),
                ]
            );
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