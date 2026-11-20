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
@endphp


{{-- ============================================ --}}
{{-- SECTION: IDENTITAS                            --}}
{{-- ============================================ --}}
<div class="mb-6">

    <div class="flex items-center gap-2 mb-4">
        <div class="w-8 h-8 rounded-lg bg-slate-900 flex items-center justify-center shrink-0">
            <i data-lucide="user-round" class="w-4 h-4 text-brand-300"></i>
        </div>
        <div>
            <h3 class="font-bold text-slate-900">Identitas</h3>
            <p class="text-xs text-slate-500">Masukkan informasi dasar pengguna.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

        {{-- NIK --}}
        <div>
            <label for="nik" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                NIK
            </label>

            <div class="relative">
                <i data-lucide="id-card" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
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
                    class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 uppercase
                           focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition
                           {{ $editing ? 'bg-slate-50 cursor-not-allowed' : 'bg-white' }}"
                >
            </div>

            @if(!$editing)
                <p class="text-xs text-slate-400 mt-1.5 leading-relaxed">
                    Kosongkan NIK apabila ingin membuat nomor otomatis.
                    Contoh: <strong class="text-slate-500">EPE01</strong>, <strong class="text-slate-500">EPE02</strong>, <strong class="text-slate-500">EPE03</strong>.
                </p>
            @else
                <p class="text-xs text-slate-400 mt-1.5 flex items-start gap-1.5">
                    <i data-lucide="lock" class="w-3.5 h-3.5 shrink-0 mt-0.5"></i>
                    <span>NIK merupakan identitas login dan tidak dapat diubah.</span>
                </p>
            @endif

            @error('nik')
                <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>


        {{-- NAMA USER --}}
        <div>
            <label for="nama_user" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                Nama User <span class="text-red-500">*</span>
            </label>

            <div class="relative">
                <i data-lucide="user" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                <input
                    type="text"
                    name="nama_user"
                    id="nama_user"
                    value="{{ old('nama_user', $user->nama_user ?? '') }}"
                    maxlength="120"
                    autocomplete="name"
                    required
                    placeholder="Nama lengkap user"
                    class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                           focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition"
                >
            </div>

            @error('nama_user')
                <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>


        {{-- EMAIL --}}
        <div>
            <label for="email" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                Email
            </label>

            <div class="relative">
                <i data-lucide="mail" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                <input
                    type="email"
                    name="email"
                    id="email"
                    value="{{ old('email', $user->email ?? '') }}"
                    maxlength="150"
                    autocomplete="email"
                    placeholder="contoh@email.com"
                    class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                           focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition"
                >
            </div>

            @error('email')
                <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>


        {{-- NOMOR TELEPON --}}
        <div>
            <label for="nomor_telepon" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                Nomor Telepon
            </label>

            <div class="relative">
                <i data-lucide="phone" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                <input
                    type="text"
                    name="nomor_telepon"
                    id="nomor_telepon"
                    value="{{ old('nomor_telepon', $user->nomor_telepon ?? '') }}"
                    maxlength="30"
                    autocomplete="tel"
                    placeholder="Contoh: 081234567890"
                    class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                           focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition"
                >
            </div>

            @error('nomor_telepon')
                <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>


        {{-- TANGGAL LAHIR --}}
        <div>
            <label for="tanggal_lahir" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                Tanggal Lahir
            </label>

            <div class="relative">
                <i data-lucide="calendar" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                <input
                    type="date"
                    name="tanggal_lahir"
                    id="tanggal_lahir"
                    value="{{ old('tanggal_lahir', isset($user) && $user->tanggal_lahir ? $user->tanggal_lahir->format('Y-m-d') : '') }}"
                    class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                           focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition"
                >
            </div>

            @error('tanggal_lahir')
                <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>


        {{-- KOTA LAHIR --}}
        <div>
            <label for="kota_lahir" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                Kota Lahir
            </label>

            <div class="relative">
                <i data-lucide="map-pin" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                <input
                    type="text"
                    name="kota_lahir"
                    id="kota_lahir"
                    value="{{ old('kota_lahir', $user->kota_lahir ?? '') }}"
                    maxlength="50"
                    placeholder="Contoh: Batam"
                    class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                           focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition"
                >
            </div>

            @error('kota_lahir')
                <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>

    </div>
</div>


{{-- ============================================ --}}
{{-- SECTION: MASA KERJA                           --}}
{{-- ============================================ --}}
<div class="mb-6">
    <div class="flex items-center gap-2 mb-4">
        <div class="w-8 h-8 rounded-lg bg-amber-100 flex items-center justify-center shrink-0">
            <i data-lucide="briefcase" class="w-4 h-4 text-amber-600"></i>
        </div>
        <div>
            <h3 class="font-bold text-slate-900">Masa Kerja</h3>
            <p class="text-xs text-slate-500">Tentukan tanggal masuk dan keluar user.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        {{-- TANGGAL MASUK --}}
        <div>
            <label for="tanggal_join" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                Tanggal Masuk
            </label>
            <div class="relative">
                <i data-lucide="calendar-days" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                <input
                    type="date"
                    name="tanggal_join"
                    id="tanggal_join"
                    value="{{ $tanggalJoin }}"
                    class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                           focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition"
                >
                {{-- Tombol Clear (X) Tanggal Masuk --}}
                <button type="button" 
                        onclick="document.getElementById('tanggal_join').value = ''"
                        class="absolute right-3 top-1/2 -translate-y-1/2 p-1.5 text-slate-400 hover:text-red-500 hover:bg-red-50 rounded-lg transition"
                        title="Hapus Tanggal Masuk">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            @error('tanggal_join')
                <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        {{-- TANGGAL KELUAR --}}
        <div>
            <label for="tanggal_keluar" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                Tanggal Keluar
            </label>
            <div class="relative">
                <i data-lucide="calendar-x" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                <input
                    type="date"
                    name="tanggal_keluar"
                    id="tanggal_keluar"
                    value="{{ $tanggalKeluar }}"
                    min="{{ $tanggalJoin }}"
                    class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                           focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition"
                >
                {{-- Tombol Clear (X) Tanggal Keluar --}}
                <button type="button" 
                        onclick="document.getElementById('tanggal_keluar').value = ''"
                        class="absolute right-3 top-1/2 -translate-y-1/2 p-1.5 text-slate-400 hover:text-red-500 hover:bg-red-50 rounded-lg transition"
                        title="Hapus Tanggal Keluar">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <p class="text-[11px] text-slate-500 mt-1.5">*Kosongkan jika user masih aktif bekerja.</p>
            @error('tanggal_keluar')
                <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>
    </div>
</div>


{{-- ============================================ --}}
{{-- SECTION: AKSES                                --}}
{{-- ============================================ --}}
<div class="mb-6">

    <div class="flex items-center gap-2 mb-4">
        <div class="w-8 h-8 rounded-lg bg-blue-100 flex items-center justify-center shrink-0">
            <i data-lucide="key-round" class="w-4 h-4 text-blue-600"></i>
        </div>
        <div>
            <h3 class="font-bold text-slate-900">Akses</h3>
            <p class="text-xs text-slate-500">Tentukan role dan password pengguna.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

        {{-- ROLE --}}
        <div>
            <label for="id_role" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                Role <span class="text-red-500">*</span>
            </label>

            <div class="relative">
                <i data-lucide="shield" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none z-10"></i>
                <select
                    name="id_role"
                    id="id_role"
                    {{ $isCurrentUser ? 'disabled' : '' }}
                    required
                    class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900
                           focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition appearance-none
                           {{ $isCurrentUser ? 'bg-slate-50 cursor-not-allowed' : 'bg-white' }}"
                >
                    <option value="">-- Pilih Role --</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->id_role }}"
                                {{ (string) $currentRoleId === (string) $role->id_role ? 'selected' : '' }}>
                            {{ $role->nama_role }}
                        </option>
                    @endforeach
                </select>

                <i data-lucide="chevron-down" class="absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
            </div>

            @if($isCurrentUser)
                <input type="hidden" name="id_role" value="{{ $user->id_role }}">
                <p class="text-xs text-amber-600 mt-1.5 flex items-start gap-1.5">
                    <i data-lucide="info" class="w-3.5 h-3.5 shrink-0 mt-0.5"></i>
                    <span>Role akun sendiri tidak dapat diubah.</span>
                </p>
            @endif

            @error('id_role')
                <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>


        {{-- PASSWORD --}}
        <div>
            <label for="password" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                Password @if(!$editing)<span class="text-red-500">*</span>@endif
            </label>

            <div class="relative">
                <i data-lucide="lock" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                <input
                    type="password"
                    name="password"
                    id="password"
                    {{ $editing ? '' : 'required' }}
                    minlength="8"
                    autocomplete="new-password"
                    placeholder="Masukkan password"
                    class="w-full pl-10 pr-12 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                           focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition"
                >
                <button type="button"
                        onclick="togglePasswordVisibility()"
                        class="absolute right-3 top-1/2 -translate-y-1/2 p-1.5 rounded-lg hover:bg-slate-100 transition">
                    <i data-lucide="eye" id="eye-icon" class="w-4 h-4 text-slate-400"></i>
                </button>
            </div>

            @if($editing)
                <p class="text-xs text-slate-400 mt-1.5">Kosongkan apabila tidak ingin mengubah password.</p>
            @else
                <p class="text-xs text-slate-400 mt-1.5">Password minimal 8 karakter.</p>
            @endif

            @error('password')
                <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>


        {{-- WAJIB GANTI PASSWORD --}}
        <div class="md:col-span-2">
            <label class="flex items-start gap-3 p-3 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer hover:bg-slate-100 transition">
                <input type="hidden" name="wajib_ganti_password" value="0">
                <input
                    type="checkbox"
                    name="wajib_ganti_password"
                    id="wajib_ganti_password"
                    value="1"
                    {{ $wajibGantiPassword ? 'checked' : '' }}
                    class="mt-0.5 w-4 h-4 rounded border-slate-300 text-slate-900 focus:ring-slate-900 focus:ring-offset-0 cursor-pointer"
                >
                <div>
                    <div class="text-sm font-semibold text-slate-700">Wajib ganti password</div>
                    <div class="text-xs text-slate-500 mt-0.5">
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

    <div class="flex items-center gap-2 mb-4">
        <div class="w-8 h-8 rounded-lg bg-emerald-100 flex items-center justify-center shrink-0">
            <i data-lucide="power" class="w-4 h-4 text-emerald-600"></i>
        </div>
        <div>
            <h3 class="font-bold text-slate-900">Status Akun</h3>
            <p class="text-xs text-slate-500">Tentukan apakah user dapat login ke sistem.</p>
        </div>
    </div>

    <div class="space-y-4">

        {{-- TOGGLE STATUS --}}
        <label class="flex items-start gap-4 p-4 rounded-2xl border-2 cursor-pointer transition
                      {{ $statusAktif ? 'border-emerald-200 bg-emerald-50' : 'border-slate-200 bg-slate-50' }}"
               id="status-wrapper">

            <input type="hidden" name="status_aktif" value="0">

            <input type="checkbox"
                   name="status_aktif"
                   id="status_aktif"
                   value="1"
                   class="peer sr-only"
                   {{ $statusAktif ? 'checked' : '' }}>

            <span class="relative inline-flex items-center justify-center w-11 h-6 rounded-full shrink-0 mt-0.5
                         bg-slate-300 peer-checked:bg-emerald-500 transition-colors
                         after:content-[''] after:absolute after:top-0.5 after:left-0.5
                         after:bg-white after:rounded-full after:h-5 after:w-5 after:shadow-sm
                         after:transition-transform peer-checked:after:translate-x-5"></span>

            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="font-semibold text-slate-900" id="status-label">
                        {{ $statusAktif ? 'Aktif' : 'Nonaktif' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-semibold
                                 {{ $statusAktif ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}"
                          id="status-badge">
                        <span class="w-1.5 h-1.5 rounded-full {{ $statusAktif ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                        <span id="status-badge-text">{{ $statusAktif ? 'Dapat Login' : 'Tidak Dapat Login' }}</span>
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-1.5">
                    User <strong>aktif</strong> dapat login dan menggunakan sistem.
                    User <strong>nonaktif</strong> tidak dapat login.
                </p>
            </div>
        </label>

        @error('status_aktif')
            <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
        @enderror


        {{-- ALASAN NONAKTIF --}}
        <div class="{{ $statusAktif ? 'hidden' : '' }}" id="alasan-wrapper">
            <label for="alasan_nonaktif" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                Alasan Nonaktif <span class="text-red-500">*</span>
            </label>
            <div class="relative">
                <i data-lucide="file-text" class="absolute left-3.5 top-3.5 w-4 h-4 text-slate-400 pointer-events-none"></i>
                <textarea
                    name="alasan_nonaktif"
                    id="alasan_nonaktif"
                    rows="3"
                    maxlength="500"
                    placeholder="Contoh: User resign, cuti panjang, kontrak berakhir, dll."
                    class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                           focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-transparent transition
                           resize-none">{{ old('alasan_nonaktif') }}</textarea>
            </div>
            <p class="text-xs text-slate-400 mt-1.5">Wajib diisi jika user dinonaktifkan.</p>
            @error('alasan_nonaktif')
                <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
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
            function updateStatusUI() {
                const active = statusCheckbox.checked;

                // Wrapper
                statusWrapper.classList.toggle('border-emerald-200', active);
                statusWrapper.classList.toggle('bg-emerald-50', active);
                statusWrapper.classList.toggle('border-slate-200', !active);
                statusWrapper.classList.toggle('bg-slate-50', !active);

                // Label
                if (statusLabel) statusLabel.textContent = active ? 'Aktif' : 'Nonaktif';

                // Badge
                if (statusBadgeTxt) statusBadgeTxt.textContent = active ? 'Dapat Login' : 'Tidak Dapat Login';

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
                if (alasanWrap) alasanWrap.classList.toggle('hidden', active);
                if (alasanInput) alasanInput.required = !active;
            }

            statusCheckbox.addEventListener('change', updateStatusUI);
            updateStatusUI();
        }

        // ============================================
        // Logika Tanggal: Min Date Tanggal Keluar
        // ============================================
        const tanggalJoin = document.getElementById('tanggal_join');
        const tanggalKeluar = document.getElementById('tanggal_keluar');

        if (tanggalJoin && tanggalKeluar) {
            // Saat tanggal masuk berubah, update min tanggal keluar
            tanggalJoin.addEventListener('change', function() {
                // Jika tanggal masuk dikosongkan (via tombol X atau hapus manual)
                if (!this.value) {
                    tanggalKeluar.removeAttribute('min');
                    return; // Hentikan eksekusi, jangan reset tanggal keluar
                }

                tanggalKeluar.min = this.value;
                
                // Jika tanggal keluar sebelumnya lebih kecil dari tanggal masuk baru, reset
                if (tanggalKeluar.value && tanggalKeluar.value < this.value) {
                    tanggalKeluar.value = '';
                }
            });
        }
    });

    // ============================================
    // Toggle password visibility
    // ============================================
    function togglePasswordVisibility() {
        const input = document.getElementById('password');
        const icon = document.getElementById('eye-icon');
        if (!input || !icon) return;

        if (input.type === 'password') {
            input.type = 'text';
            icon.setAttribute('data-lucide', 'eye-off');
        } else {
            input.type = 'password';
            icon.setAttribute('data-lucide', 'eye');
        }
        if (window.lucide) lucide.createIcons();
    }
</script>