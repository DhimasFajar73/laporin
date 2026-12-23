@php
    /*
    |--------------------------------------------------------------------------
    | Mode Form
    |--------------------------------------------------------------------------
    */
    $editing = $editing ?? false;

    /*
    |--------------------------------------------------------------------------
    | Cek apakah user yang sedang diedit adalah akun sendiri
    |--------------------------------------------------------------------------
    */
    $isCurrentUser = isset($user) && $user->is(auth()->user());

    /*
    |--------------------------------------------------------------------------
    | Role saat ini
    |--------------------------------------------------------------------------
    */
    $currentRoleId = old('id_role', $user->id_role ?? '');

    /*
    |--------------------------------------------------------------------------
    | Wajib Ganti Password
    |--------------------------------------------------------------------------
    */
    $wajibGantiPassword = old('wajib_ganti_password', $user->wajib_ganti_password ?? false);

    /*
    |--------------------------------------------------------------------------
    | Status Aktif (untuk mode create)
    |--------------------------------------------------------------------------
    | Default: aktif
    */
    $statusAktif = (bool) old('status_aktif', $user->status_aktif ?? true);

    /*
    |--------------------------------------------------------------------------
    | Tanggal Masuk & Keluar (Untuk Validasi UI)
    |--------------------------------------------------------------------------
    */
    $tanggalJoin = old('tanggal_join', isset($user) && $user->tanggal_join ? $user->tanggal_join->format('Y-m-d') : '');
    $tanggalKeluar = old('tanggal_keluar', isset($user) && $user->tanggal_keluar ? $user->tanggal_keluar->format('Y-m-d') : '');

    /*
    |--------------------------------------------------------------------------
    | Kelas Tailwind bersama (agar markup lebih ringkas)
    |--------------------------------------------------------------------------
    */
    $lb   = 'mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500';
    $in   = 'w-full rounded-2xl border border-slate-200 bg-white py-3 text-sm text-slate-900 placeholder:text-slate-400 transition focus:border-transparent focus:outline-none focus:ring-2 focus:ring-slate-900';
    $ico  = 'pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400';
    $err  = 'mt-1.5 text-xs text-red-600';
    $hint = 'mt-1.5 text-xs text-slate-400';
    $clearBtn = 'absolute right-3 top-1/2 -translate-y-1/2 rounded-lg p-1.5 text-slate-400 transition hover:bg-red-50 hover:text-red-500';
@endphp


{{-- ============================================ --}}
{{-- SECTION: IDENTITAS                            --}}
{{-- ============================================ --}}
<div class="mb-8 border-b border-slate-100 pb-8">

    <div class="mb-5 flex items-center gap-3">
        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-slate-900">
            <i data-lucide="user-round" class="h-5 w-5 text-brand-300"></i>
        </div>
        <div>
            <h3 data-split class="text-lg font-bold text-slate-900">Identitas</h3>
            <p class="text-xs text-slate-500">Masukkan informasi dasar pengguna.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 md:gap-5">

        {{-- NIK --}}
        <div>
            <label for="nik" class="{{ $lb }}">NIK</label>

            <div class="relative">
                <i data-lucide="id-card" class="{{ $ico }}"></i>
                <input
                    type="text"
                    name="nik"
                    id="nik"
                    value="{{ old('nik', $user->nik ?? '') }}"
                    maxlength="20"
                    autocomplete="off"
                    style="text-transform: uppercase;"
                    {{ $editing ? 'readonly' : '' }}
                    placeholder="Contoh: EPE01"
                    class="{{ $in }} pl-11 pr-4 uppercase {{ $editing ? 'cursor-not-allowed bg-slate-50' : '' }}"
                >
            </div>

            @if(!$editing)
                <p class="{{ $hint }} leading-relaxed">
                    Kosongkan NIK apabila ingin membuat nomor otomatis.
                    Contoh: <strong class="text-slate-500">EPE01</strong>,
                    <strong class="text-slate-500">EPE02</strong>,
                    <strong class="text-slate-500">EPE03</strong>.
                </p>
            @else
                <p class="{{ $hint }} flex items-start gap-1.5">
                    <i data-lucide="lock" class="mt-0.5 h-3.5 w-3.5 shrink-0"></i>
                    <span>NIK merupakan identitas login dan tidak dapat diubah.</span>
                </p>
            @endif

            @error('nik')
                <p class="{{ $err }}">{{ $message }}</p>
            @enderror
        </div>


        {{-- NAMA USER --}}
        <div>
            <label for="nama_user" class="{{ $lb }}">
                Nama User <span class="text-red-500">*</span>
            </label>

            <div class="relative">
                <i data-lucide="user" class="{{ $ico }}"></i>
                <input
                    type="text"
                    name="nama_user"
                    id="nama_user"
                    value="{{ old('nama_user', $user->nama_user ?? '') }}"
                    maxlength="120"
                    autocomplete="name"
                    required
                    placeholder="Nama lengkap user"
                    class="{{ $in }} pl-11 pr-4"
                >
            </div>

            @error('nama_user')
                <p class="{{ $err }}">{{ $message }}</p>
            @enderror
        </div>


        {{-- EMAIL --}}
        <div>
            <label for="email" class="{{ $lb }}">Email</label>

            <div class="relative">
                <i data-lucide="mail" class="{{ $ico }}"></i>
                <input
                    type="email"
                    name="email"
                    id="email"
                    data-validate-email
                    value="{{ old('email', $user->email ?? '') }}"
                    maxlength="150"
                    autocomplete="email"
                    placeholder="contoh@email.com"
                    class="{{ $in }} pl-11 pr-4"
                >
            </div>

            @error('email')
                <p class="{{ $err }}">{{ $message }}</p>
            @enderror
        </div>


        {{-- NOMOR TELEPON --}}
        <div>
            <label for="nomor_telepon" class="{{ $lb }}">Nomor Telepon</label>

            <div class="relative">
                <i data-lucide="phone" class="{{ $ico }}"></i>
                <input
                    type="text"
                    name="nomor_telepon"
                    id="nomor_telepon"
                    data-validate-phone
                    value="{{ old('nomor_telepon', $user->nomor_telepon ?? '') }}"
                    maxlength="30"
                    autocomplete="tel"
                    placeholder="Contoh: 081234567890"
                    class="{{ $in }} pl-11 pr-4"
                >
            </div>

            @error('nomor_telepon')
                <p class="{{ $err }}">{{ $message }}</p>
            @enderror
            <p class="{{ $hint }}">10-15 digit angka. Boleh menggunakan spasi, tanda hubung, titik, kurung, atau awalan +.</p>
        </div>


        {{-- TANGGAL LAHIR --}}
        <div>
            <label for="tanggal_lahir" class="{{ $lb }}">Tanggal Lahir</label>

            <div class="relative">
                <i data-lucide="calendar" class="{{ $ico }}"></i>
                <input
                    type="date"
                    name="tanggal_lahir"
                    id="tanggal_lahir"
                    value="{{ old('tanggal_lahir', isset($user) && $user->tanggal_lahir ? $user->tanggal_lahir->format('Y-m-d') : '') }}"
                    class="{{ $in }} pl-11 pr-4"
                >
            </div>

            @error('tanggal_lahir')
                <p class="{{ $err }}">{{ $message }}</p>
            @enderror
        </div>


        {{-- KOTA LAHIR --}}
        <div>
            <label for="kota_lahir" class="{{ $lb }}">Kota Lahir</label>

            <div class="relative">
                <i data-lucide="map-pin" class="{{ $ico }}"></i>
                <input
                    type="text"
                    name="kota_lahir"
                    id="kota_lahir"
                    value="{{ old('kota_lahir', $user->kota_lahir ?? '') }}"
                    maxlength="50"
                    placeholder="Contoh: Batam"
                    class="{{ $in }} pl-11 pr-4"
                >
            </div>

            @error('kota_lahir')
                <p class="{{ $err }}">{{ $message }}</p>
            @enderror
        </div>

    </div>
</div>


{{-- ============================================ --}}
{{-- SECTION: MASA KERJA                           --}}
{{-- ============================================ --}}
<div class="mb-8 border-b border-slate-100 pb-8">

    <div class="mb-5 flex items-center gap-3">
        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-amber-100">
            <i data-lucide="briefcase" class="h-5 w-5 text-amber-600"></i>
        </div>
        <div>
            <h3 data-split class="text-lg font-bold text-slate-900">Masa Kerja</h3>
            <p class="text-xs text-slate-500">Tentukan tanggal masuk dan keluar user.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 md:gap-5">

        {{-- TANGGAL MASUK --}}
        <div>
            <label for="tanggal_join" class="{{ $lb }}">Tanggal Masuk</label>
            <div class="relative">
                <i data-lucide="calendar-days" class="{{ $ico }}"></i>
                <input
                    type="date"
                    name="tanggal_join"
                    id="tanggal_join"
                    value="{{ $tanggalJoin }}"
                    class="{{ $in }} pl-11 pr-11"
                >

                <button type="button"
                        onclick="document.getElementById('tanggal_join').value = ''"
                        class="{{ $clearBtn }}"
                        title="Hapus Tanggal Masuk">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>
            @error('tanggal_join')
                <p class="{{ $err }}">{{ $message }}</p>
            @enderror
        </div>


        {{-- TANGGAL KELUAR --}}
        <div>
            <label for="tanggal_keluar" class="{{ $lb }}">Tanggal Keluar</label>
            <div class="relative">
                <i data-lucide="calendar-x" class="{{ $ico }}"></i>
                <input
                    type="date"
                    name="tanggal_keluar"
                    id="tanggal_keluar"
                    value="{{ $tanggalKeluar }}"
                    min="{{ $tanggalJoin }}"
                    class="{{ $in }} pl-11 pr-11"
                >

                <button type="button"
                        onclick="document.getElementById('tanggal_keluar').value = ''"
                        class="{{ $clearBtn }}"
                        title="Hapus Tanggal Keluar">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>
            <p class="mt-1.5 text-[11px] text-slate-500">
                *Kosongkan jika user masih aktif bekerja.
            </p>
            @error('tanggal_keluar')
                <p class="{{ $err }}">{{ $message }}</p>
            @enderror
        </div>
    </div>
</div>


{{-- ============================================ --}}
{{-- SECTION: AKSES                                --}}
{{-- ============================================ --}}
<div class="mb-8 border-b border-slate-100 pb-8">

    <div class="mb-5 flex items-center gap-3">
        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-blue-100">
            <i data-lucide="key-round" class="h-5 w-5 text-blue-600"></i>
        </div>
        <div>
            <h3 data-split class="text-lg font-bold text-slate-900">Akses</h3>
            <p class="text-xs text-slate-500">Tentukan role dan password pengguna.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 md:gap-5">

        {{-- ROLE --}}
        <div>
            <label for="id_role" class="{{ $lb }}">
                Role <span class="text-red-500">*</span>
            </label>

            <div class="relative">
                <i data-lucide="shield" class="{{ $ico }} z-10"></i>
                <select
                    name="id_role"
                    id="id_role"
                    {{ $isCurrentUser ? 'disabled' : '' }}
                    required
                    class="{{ $in }} appearance-none pl-11 pr-11 {{ $isCurrentUser ? 'cursor-not-allowed bg-slate-50' : '' }}"
                >
                    <option value="">-- Pilih Role --</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->id_role }}"
                                {{ (string) $currentRoleId === (string) $role->id_role ? 'selected' : '' }}>
                            {{ $role->nama_role }}
                        </option>
                    @endforeach
                </select>

                <i data-lucide="chevron-down" class="pointer-events-none absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
            </div>

            @if($isCurrentUser)
                <input type="hidden" name="id_role" value="{{ $user->id_role }}">
                <p class="mt-1.5 flex items-start gap-1.5 text-xs text-amber-600">
                    <i data-lucide="info" class="mt-0.5 h-3.5 w-3.5 shrink-0"></i>
                    <span>Role akun sendiri tidak dapat diubah.</span>
                </p>
            @endif

            @error('id_role')
                <p class="{{ $err }}">{{ $message }}</p>
            @enderror
        </div>


        {{-- PASSWORD --}}
        <div>
            <label for="password" class="{{ $lb }}">
                Password @if(!$editing)<span class="text-red-500">*</span>@endif
            </label>

            <div class="relative">
                <i data-lucide="lock" class="{{ $ico }}"></i>
                <input
                    type="password"
                    name="password"
                    id="password"
                    {{ $editing ? '' : 'required' }}
                    minlength="8"
                    maxlength="72"
                    autocomplete="new-password"
                    placeholder="Masukkan password"
                    class="{{ $in }} pl-11 pr-12"
                >

                <button type="button"
                        onclick="togglePasswordVisibility('password', 'eye-icon-password')"
                        class="absolute right-3 top-1/2 -translate-y-1/2 rounded-lg p-1.5 transition hover:bg-slate-100"
                        title="Tampilkan password">
                    <i data-lucide="eye" id="eye-icon-password" class="h-4 w-4 text-slate-400"></i>
                </button>
            </div>

            @if($editing)
                <p class="{{ $hint }}">Kosongkan apabila tidak ingin mengubah password.</p>
            @else
                <p class="{{ $hint }}">Gunakan minimal 8 karakter dengan kombinasi huruf besar, huruf kecil, dan angka.</p>
            @endif
            @include('partials.password-requirements', ['field' => 'password'])

            @error('password')
                <p class="{{ $err }}">{{ $message }}</p>
            @enderror
        </div>


        {{-- KONFIRMASI PASSWORD --}}
        <div>
            <label for="password_confirmation" class="{{ $lb }}">
                Konfirmasi Password
                @if(!$editing)
                    <span class="text-red-500">*</span>
                @endif
            </label>

            <div class="relative">
                <i data-lucide="lock-keyhole" class="{{ $ico }}"></i>
                <input
                    type="password"
                    name="password_confirmation"
                    id="password_confirmation"
                    {{ $editing ? '' : 'required' }}
                    minlength="8"
                    maxlength="72"
                    autocomplete="new-password"
                    placeholder="Masukkan ulang password"
                    class="{{ $in }} pl-11 pr-12"
                >

                <button type="button"
                        onclick="togglePasswordVisibility('password_confirmation', 'eye-icon-confirmation')"
                        class="absolute right-3 top-1/2 -translate-y-1/2 rounded-lg p-1.5 transition hover:bg-slate-100"
                        title="Tampilkan konfirmasi password">
                    <i data-lucide="eye" id="eye-icon-confirmation" class="h-4 w-4 text-slate-400"></i>
                </button>
            </div>

            @if($editing)
                <p class="{{ $hint }}">Isi jika ingin mengganti password baru.</p>
            @else
                <p class="{{ $hint }}">Masukkan kembali password yang sama.</p>
            @endif

            @error('password_confirmation')
                <p class="{{ $err }}">{{ $message }}</p>
            @enderror
        </div>


        {{-- WAJIB GANTI PASSWORD --}}
        <div class="md:col-span-2">
            <label class="flex cursor-pointer items-start gap-3 rounded-2xl border border-slate-200 bg-slate-50 p-4 transition hover:bg-slate-100">
                <input type="hidden" name="wajib_ganti_password" value="0">
                <input
                    type="checkbox"
                    name="wajib_ganti_password"
                    id="wajib_ganti_password"
                    value="1"
                    {{ $wajibGantiPassword ? 'checked' : '' }}
                    class="mt-0.5 h-4 w-4 cursor-pointer rounded border-slate-300 text-slate-900 focus:ring-slate-900 focus:ring-offset-0"
                >
                <div>
                    <div class="text-sm font-semibold text-slate-700">Wajib ganti password</div>
                    <div class="mt-0.5 text-xs text-slate-500">
                        User akan diminta membuat password baru saat login berikutnya.
                    </div>
                </div>
            </label>
        </div>

    </div>
</div>


{{-- ============================================ --}}
{{-- SECTION: STATUS AKUN (HANYA SAAT CREATE)     --}}
{{-- ============================================ --}}
@if(!$editing)
<div>

    <div class="mb-5 flex items-center gap-3">
        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-100">
            <i data-lucide="power" class="h-5 w-5 text-emerald-600"></i>
        </div>
        <div>
            <h3 data-split class="text-lg font-bold text-slate-900">Status Akun</h3>
            <p class="text-xs text-slate-500">Tentukan apakah user dapat login ke sistem.</p>
        </div>
    </div>

    <div class="space-y-4">

        {{-- TOGGLE STATUS --}}
        <label class="flex cursor-pointer items-start gap-4 rounded-3xl border-2 p-4 transition sm:p-5
                      {{ $statusAktif ? 'border-emerald-200 bg-emerald-50' : 'border-slate-200 bg-slate-50' }}"
               id="status-wrapper">

            <input type="hidden" name="status_aktif" value="0">

            <input type="checkbox"
                   name="status_aktif"
                   id="status_aktif"
                   value="1"
                   class="peer sr-only"
                   {{ $statusAktif ? 'checked' : '' }}>

            <span class="relative mt-0.5 inline-flex h-6 w-11 shrink-0 items-center justify-center rounded-full
                         bg-slate-300 transition-colors peer-checked:bg-emerald-500
                         after:content-[''] after:absolute after:top-0.5 after:left-0.5
                         after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow-sm
                         after:transition-transform peer-checked:after:translate-x-5"></span>

            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-semibold text-slate-900" id="status-label">
                        {{ $statusAktif ? 'Aktif' : 'Nonaktif' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[10px] font-semibold
                                 {{ $statusAktif ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}"
                          id="status-badge">
                        <span class="h-1.5 w-1.5 rounded-full {{ $statusAktif ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                        <span id="status-badge-text">{{ $statusAktif ? 'Dapat Login' : 'Tidak Dapat Login' }}</span>
                    </span>
                </div>
                <p class="mt-1.5 text-xs text-slate-500">
                    User <strong>aktif</strong> dapat login dan menggunakan sistem.
                    User <strong>nonaktif</strong> tidak dapat login.
                </p>
            </div>
        </label>

        @error('status_aktif')
            <p class="{{ $err }}">{{ $message }}</p>
        @enderror


        {{-- ALASAN NONAKTIF --}}
        <div class="{{ $statusAktif ? 'hidden' : '' }}" id="alasan-wrapper">
            <label for="alasan_nonaktif" class="{{ $lb }}">
                Alasan Nonaktif <span class="text-red-500">*</span>
            </label>
            <div class="relative">
                <i data-lucide="file-text" class="pointer-events-none absolute left-4 top-4 h-4 w-4 text-slate-400"></i>
                <textarea
                    name="alasan_nonaktif"
                    id="alasan_nonaktif"
                    rows="3"
                    maxlength="500"
                    placeholder="Contoh: User resign, cuti panjang, kontrak berakhir, dll."
                    class="w-full resize-none rounded-2xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm text-slate-900 transition focus:border-transparent focus:outline-none focus:ring-2 focus:ring-red-500">{{ old('alasan_nonaktif') }}</textarea>
            </div>
            <p class="{{ $hint }}">Wajib diisi jika user dinonaktifkan.</p>
            @error('alasan_nonaktif')
                <p class="{{ $err }}">{{ $message }}</p>
            @enderror
        </div>

    </div>
</div>
@endif


{{-- ============================================ --}}
{{-- SCRIPT: NIK + Toggle Password + Status        --}}
{{-- ============================================ --}}
<script>
    document.addEventListener('DOMContentLoaded', function () {

        // ============================================
        // NIK auto-uppercase & strip spasi
        // ============================================
        const nikInput = document.getElementById('nik');

        if (nikInput) {
            nikInput.addEventListener('input', function () {
                this.value = this.value.toUpperCase().replace(/\s/g, '');
            });

            const form = nikInput.closest('form');
            if (form) {
                form.addEventListener('submit', function () {
                    nikInput.value = nikInput.value.toUpperCase().replace(/\s/g, '');
                });
            }
        }

        // ============================================
        // Toggle Status Akun (hanya saat create)
        // ============================================
        const statusCheckbox = document.getElementById('status_aktif');
        const statusWrapper  = document.getElementById('status-wrapper');
        const statusLabel    = document.getElementById('status-label');
        const statusBadge    = document.getElementById('status-badge');
        const statusBadgeTxt = document.getElementById('status-badge-text');
        const alasanWrap     = document.getElementById('alasan-wrapper');
        const alasanInput    = document.getElementById('alasan_nonaktif');

        if (statusCheckbox && statusWrapper) {
            const updateStatusUI = function () {
                const active = statusCheckbox.checked;

                // Wrapper
                statusWrapper.classList.toggle('border-emerald-200', active);
                statusWrapper.classList.toggle('bg-emerald-50', active);
                statusWrapper.classList.toggle('border-slate-200', !active);
                statusWrapper.classList.toggle('bg-slate-50', !active);

                // Label
                if (statusLabel) {
                    statusLabel.textContent = active ? 'Aktif' : 'Nonaktif';
                }

                // Badge
                if (statusBadgeTxt) {
                    statusBadgeTxt.textContent = active ? 'Dapat Login' : 'Tidak Dapat Login';
                }

                if (statusBadge) {
                    statusBadge.classList.toggle('bg-emerald-100', active);
                    statusBadge.classList.toggle('text-emerald-700', active);
                    statusBadge.classList.toggle('bg-slate-200', !active);
                    statusBadge.classList.toggle('text-slate-600', !active);

                    const dot = statusBadge.querySelector('span');

                    if (dot) {
                        dot.classList.toggle('bg-emerald-500', active);
                        dot.classList.toggle('bg-slate-400', !active);
                    }
                }

                // Alasan nonaktif
                if (alasanWrap) {
                    alasanWrap.classList.toggle('hidden', active);
                }

                if (alasanInput) {
                    alasanInput.required = !active;
                }
            };

            statusCheckbox.addEventListener('change', updateStatusUI);
            updateStatusUI();
        }

        // ============================================
        // Logika Tanggal: Min Date Tanggal Keluar
        // ============================================
        const tanggalJoin = document.getElementById('tanggal_join');
        const tanggalKeluar = document.getElementById('tanggal_keluar');

        if (tanggalJoin && tanggalKeluar) {
            tanggalJoin.addEventListener('change', function () {

                if (!this.value) {
                    tanggalKeluar.removeAttribute('min');
                    return;
                }

                tanggalKeluar.min = this.value;

                if (tanggalKeluar.value && tanggalKeluar.value < this.value) {
                    tanggalKeluar.value = '';
                }
            });
        }
    });


    // ============================================
    // Toggle Password Visibility
    // Berlaku untuk password dan konfirmasi password
    // ============================================
    function togglePasswordVisibility(inputId, iconId) {
        const input = document.getElementById(inputId);
        const icon = document.getElementById(iconId);

        if (!input || !icon) return;

        if (input.type === 'password') {
            input.type = 'text';
            icon.setAttribute('data-lucide', 'eye-off');
        } else {
            input.type = 'password';
            icon.setAttribute('data-lucide', 'eye');
        }

        if (window.lucide) {
            window.lucide.createIcons();
        }
    }
</script>
