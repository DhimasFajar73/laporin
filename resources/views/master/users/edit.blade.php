@extends('layouts.app')

@section('title', 'Kelola User')
@section('heading', 'Kelola User')

@section('content')

{{-- ============================================ --}}
{{-- PAGE HEADER                                   --}}
{{-- ============================================ --}}
<div class="mb-5 sm:mb-6">
    <div class="flex items-center gap-2 mb-2">
        <a href="{{ route('master.users.index') }}"
           class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-slate-200 bg-white
                  text-slate-500 hover:bg-slate-50 hover:text-slate-900 transition">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
        </a>
        <span class="text-xs font-medium text-slate-400">Kembali ke daftar user</span>
    </div>

    <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Kelola User</h2>
    <p class="text-sm text-slate-500 mt-1">
        Kelola data administrasi pengguna. Data pribadi user hanya dapat diubah oleh user yang bersangkutan.
    </p>
</div>

{{-- Catatan: Alert success & errors sudah ditangani global di layouts/app.blade.php --}}


<div class="space-y-4 sm:space-y-5">


    {{-- ============================================ --}}
    {{-- CARD: DATA USER (READ-ONLY)                   --}}
    {{-- ============================================ --}}
    <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">

        <div class="px-4 sm:px-6 py-4 border-b border-slate-100">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-lg bg-slate-900 flex items-center justify-center shrink-0">
                    <i data-lucide="user" class="w-4 h-4 text-brand-300"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-900">Data User</h3>
                    <p class="text-xs text-slate-500">Data berikut hanya dapat dilihat oleh Data Entry.</p>
                </div>
            </div>
        </div>

        <div class="p-4 sm:p-6">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                {{-- NIK --}}
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">NIK</label>
                    <input type="text" value="{{ $user->nik }}" readonly
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm
                                  text-slate-700 cursor-not-allowed">
                </div>

                {{-- NAMA --}}
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Nama User</label>
                    <input type="text" value="{{ $user->nama_user }}" readonly
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm
                                  text-slate-700 cursor-not-allowed">
                </div>

                {{-- EMAIL --}}
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Email</label>
                    <input type="text" value="{{ $user->email ?: '-' }}" readonly
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm
                                  text-slate-700 cursor-not-allowed">
                </div>

                {{-- TELEPON --}}
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Nomor Telepon</label>
                    <input type="text" value="{{ $user->nomor_telepon ?: '-' }}" readonly
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm
                                  text-slate-700 cursor-not-allowed">
                </div>

                {{-- ROLE --}}
                @php
                    $protectedRoles = ['data_entry', 'ceo'];
                    $currentHakAkses = $user->role?->hak_akses;
                    $canEditRole = !in_array($currentHakAkses, $protectedRoles);
                @endphp

                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Role</label>

                    @if($canEditRole)
                        <div class="relative">
                            <i data-lucide="key-round" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none z-10"></i>
                            <select name="id_role"
                                    id="id_role"
                                    form="administration-form"
                                    required
                                    class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 bg-white text-sm
                                           focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition appearance-none">
                                <option value="">-- Pilih Role --</option>
                                @foreach($roles as $role)
                                    <option value="{{ $role->id_role }}"
                                            {{ (string) old('id_role', $user->id_role) === (string) $role->id_role ? 'selected' : '' }}>
                                        {{ $role->nama_role }}
                                    </option>
                                @endforeach
                            </select>
                            <i data-lucide="chevron-down" class="absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                        </div>

                        @if($user->id_role === null)
                            <p class="text-xs text-amber-600 mt-1.5 flex items-start gap-1.5">
                                <i data-lucide="info" class="w-3.5 h-3.5 shrink-0 mt-0.5"></i>
                                <span>User ini belum memiliki role. Data Entry dapat memberikan role melalui halaman ini.</span>
                            </p>
                        @else
                            <p class="text-xs text-amber-600 mt-1.5 flex items-start gap-1.5">
                                <i data-lucide="info" class="w-3.5 h-3.5 shrink-0 mt-0.5"></i>
                                <span>Role dapat diubah melalui halaman ini.</span>
                            </p>
                        @endif
                    @else
                        <input type="text" value="{{ $user->role?->nama_role ?? '-' }}" readonly
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm
                                      text-slate-700 cursor-not-allowed">
                        <p class="text-xs text-slate-400 mt-1.5 flex items-start gap-1.5">
                            <i data-lucide="lock" class="w-3.5 h-3.5 shrink-0 mt-0.5"></i>
                            <span>Role <strong>{{ $user->role?->nama_role }}</strong> tidak dapat diubah.</span>
                        </p>
                    @endif

                    @error('id_role')
                        <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                {{-- TANGGAL LAHIR --}}
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Tanggal Lahir</label>
                    <input type="text"
                           value="{{ $user->tanggal_lahir ? $user->tanggal_lahir->format('d-m-Y') : '-' }}"
                           readonly
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm
                                  text-slate-700 cursor-not-allowed">
                </div>

                {{-- KOTA LAHIR --}}
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Kota Lahir</label>
                    <input type="text" value="{{ $user->kota_lahir ?: '-' }}" readonly
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm
                                  text-slate-700 cursor-not-allowed">
                </div>

                {{-- STATUS (READ-ONLY di Card Data User) --}}
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Status User</label>
                    <div class="pt-1">
                        @if($user->status_aktif)
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold
                                         bg-green-50 text-green-700">
                                <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>
                                Aktif
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold
                                         bg-red-50 text-red-700">
                                <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                Nonaktif
                            </span>
                        @endif
                    </div>
                </div>

            </div>
        </div>

        <div class="px-4 sm:px-6 py-4 bg-slate-50 border-t border-slate-100 flex justify-end">
            <button
                type="submit"
                form="administration-form"
                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl
                       bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition">
                <i data-lucide="save" class="w-4 h-4"></i>
                <span>Simpan Data User</span>
            </button>
        </div>
    </div>


    {{-- ============================================ --}}
    {{-- CARD: DATA ADMINISTRASI                       --}}
    {{-- ============================================ --}}
    <form id="administration-form"
          method="POST"
          action="{{ route('master.users.update', $user) }}"
          class="rounded-2xl bg-white border border-slate-200 overflow-hidden">

        @csrf
        @method('PUT')

        <div class="px-4 sm:px-6 py-4 border-b border-slate-100">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-lg bg-blue-100 flex items-center justify-center shrink-0">
                    <i data-lucide="briefcase" class="w-4 h-4 text-blue-600"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-900">Data Administrasi</h3>
                    <p class="text-xs text-slate-500">
                        Data Entry dapat mengubah role, tanggal masuk, tanggal keluar, status akun, dan pengaturan rotasi shift.
                    </p>
                </div>
            </div>
        </div>

        <div class="p-4 sm:p-6">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                {{-- TANGGAL MASUK --}}
                <div>
                    <label for="tanggal_join" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                        Tanggal Masuk
                    </label>
                    <div class="relative">
                        <i data-lucide="calendar-days" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                        <input type="date"
                               name="tanggal_join"
                               id="tanggal_join"
                               value="{{ old('tanggal_join', optional($user->tanggal_join)->format('Y-m-d')) }}"
                               class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                                      focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition">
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
                    <label for="tanggal_berakhir_join" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                        Tanggal Keluar
                    </label>
                    <div class="relative">
                        <i data-lucide="calendar-x" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                        <input type="date"
                               name="tanggal_berakhir_join"
                               id="tanggal_berakhir_join"
                               value="{{ old('tanggal_berakhir_join', optional($user->tanggal_berakhir_join)->format('Y-m-d')) }}"
                               min="{{ optional($user->tanggal_join)->format('Y-m-d') }}"
                               class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                                      focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition">
                        
                        {{-- Tombol Clear (X) Tanggal Keluar --}}
                        <button type="button" 
                                onclick="document.getElementById('tanggal_berakhir_join').value = ''"
                                class="absolute right-3 top-1/2 -translate-y-1/2 p-1.5 text-slate-400 hover:text-red-500 hover:bg-red-50 rounded-lg transition"
                                title="Hapus Tanggal Keluar">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-1.5">*Kosongkan jika user masih aktif bekerja.</p>
                    @error('tanggal_berakhir_join')
                        <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>


                {{-- ============================================ --}}
                {{-- STATUS AKUN (TOGGLE)                          --}}
                {{-- ============================================ --}}
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                        Status Akun
                    </label>

                    @php
                        $statusAktif = (bool) old('status_aktif', $user->status_aktif);
                    @endphp

                    <label class="flex items-start gap-4 p-4 rounded-2xl border-2 cursor-pointer transition
                                  {{ $statusAktif ? 'border-emerald-200 bg-emerald-50' : 'border-slate-200 bg-slate-50' }}"
                           id="status-wrapper">

                        {{-- Hidden: kirim 0 kalau tidak dicentang --}}
                        <input type="hidden" name="status_aktif" value="0">

                        {{-- Toggle switch (checkbox) --}}
                        <input type="checkbox"
                               name="status_aktif"
                               id="status_aktif"
                               value="1"
                               class="peer sr-only"
                               {{ $statusAktif ? 'checked' : '' }}>

                        {{-- Visual toggle --}}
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
                                             {{ $statusAktif ? 'bg-emerald-100 text-emerald-700' :'bg-slate-200 text-slate-600' }}"
                                      id="status-badge">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $statusAktif ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                    <span id="status-badge-text">{{ $statusAktif ? 'Dapat Login' :'Tidak Dapat Login' }}</span>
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
                </div>


                {{-- ============================================ --}}
                {{-- ALASAN NONAKTIF (muncul saat nonaktif)       --}}
                {{-- ============================================ --}}
                <div class="md:col-span-2 {{ $statusAktif ? 'hidden' : '' }}" id="alasan-wrapper">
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
                                   resize-none">{{ old('alasan_nonaktif', $user->alasan_nonaktif) }}</textarea>
                    </div>
                    <p class="text-xs text-slate-400 mt-1.5">Wajib diisi jika user dinonaktifkan.</p>
                    @error('alasan_nonaktif')
                        <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

            </div>

            {{-- PENGATURAN ROTASI SHIFT --}}
            <div class="mt-6 rounded-2xl border border-slate-200 overflow-hidden">
                <div class="px-4 sm:px-6 py-4 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-violet-100 flex items-center justify-center shrink-0">
                            <i data-lucide="calendar-clock" class="w-4 h-4 text-violet-600"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-slate-900">Pengaturan Rotasi Shift</h3>
                            <p class="text-xs text-slate-500 mt-1">Pilih jadwal rotasi dan tanggal mulai untuk user ini.</p>
                        </div>
                    </div>
                </div>

                <div class="p-4 sm:p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="id_jadwal_rotasi" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                            Jadwal Rotasi
                        </label>
                        <div class="relative">
                            <i data-lucide="calendar" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none z-10"></i>
                            <select name="id_jadwal_rotasi" id="id_jadwal_rotasi"
                                    class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 transition appearance-none">
                                <option value="">-- Tidak menggunakan rotasi --</option>
                                @foreach(($jadwalRotasi ?? collect()) as $jadwal)
                                    <option value="{{ $jadwal->id_jadwal_rotasi }}"
                                        {{ (string) old('id_jadwal_rotasi', $anggotaRotasi?->id_jadwal_rotasi) === (string) $jadwal->id_jadwal_rotasi ? 'selected' : '' }}>
                                        {{ $jadwal->nama_jadwal }} (setiap {{ $jadwal->interval_hari }} hari)
                                    </option>
                                @endforeach
                            </select>
                            <i data-lucide="chevron-down" class="absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                        </div>
                        @error('id_jadwal_rotasi')
                            <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="tanggal_mulai_rotasi" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                            Tanggal Mulai Rotasi
                        </label>
                        <div class="relative">
                            <i data-lucide="calendar-days" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                            <input type="date" name="tanggal_mulai_rotasi" id="tanggal_mulai_rotasi"
                                   value="{{ old('tanggal_mulai_rotasi', optional($anggotaRotasi?->tanggal_mulai_rotasi)->format('Y-m-d')) }}"
                                   class="w-full pl-10 pr-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 transition">
                        </div>
                        @error('tanggal_mulai_rotasi')
                            <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-2">
                        <input type="hidden" name="rotasi_aktif" value="0">
                        <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-4 cursor-pointer hover:bg-slate-50 transition">
                            <input type="checkbox" name="rotasi_aktif" value="1"
                                   {{ old('rotasi_aktif', $anggotaRotasi ? 1 : 0) ? 'checked' : '' }}
                                   class="mt-1 rounded border-slate-300 text-violet-600 focus:ring-violet-500">
                            <span>
                                <span class="block text-sm font-semibold text-slate-800">Aktifkan rotasi shift</span>
                                <span class="block text-xs text-slate-500 mt-1">Jika tidak dicentang, keanggotaan rotasi user ini dinonaktifkan.</span>
                            </span>
                        </label>
                        @error('rotasi_aktif')
                            <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="px-4 sm:px-6 py-4 bg-slate-50 border-t border-slate-100
                    flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2">

            <a href="{{ route('master.users.index') }}"
               class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl
                      border border-slate-200 bg-white text-sm font-semibold text-slate-600
                      hover:bg-slate-100 transition">
                <i data-lucide="x" class="w-4 h-4"></i>
                <span>Kembali</span>
            </a>

            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl
                           bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition">
                <i data-lucide="save" class="w-4 h-4"></i>
                <span>Simpan Administrasi</span>
            </button>

        </div>
    </form>


    {{-- ============================================ --}}
    {{-- CARD: PENEMPATAN LINE & SHIFT                 --}}
    {{-- ============================================ --}}
    @if($penempatanType)
        @include('master.users.partials.penempatan')
    @endif


    {{-- ============================================ --}}
    {{-- CARD: RESET PASSWORD                          --}}
    {{-- ============================================ --}}
    <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">

        <div class="px-4 sm:px-6 py-4 border-b border-slate-100">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-lg bg-red-100 flex items-center justify-center shrink-0">
                    <i data-lucide="key-round" class="w-4 h-4 text-red-600"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-900">Reset Password</h3>
                    <p class="text-xs text-slate-500">
                        Gunakan fitur ini apabila user lupa password. Setelah password direset, user akan diminta mengganti password saat login berikutnya.
                    </p>
                </div>
            </div>
        </div>

        <form method="POST" action="{{ route('master.users.reset-password', $user) }}">
            @csrf

            <div class="p-4 sm:p-6">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                    {{-- PASSWORD BARU --}}
                    <div>
                        <label for="password_baru" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                            Password Baru
                        </label>
                        <div class="relative">
                            <i data-lucide="lock" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                            <input type="password"
                                   name="password_baru"
                                   id="password_baru"
                                   minlength="8"
                                   autocomplete="new-password"
                                   required
                                   class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                                          focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition">
                        </div>
                    </div>

                    {{-- KONFIRMASI --}}
                    <div>
                        <label for="password_baru_confirmation" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                            Konfirmasi Password
                        </label>
                        <div class="relative">
                            <i data-lucide="lock" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                            <input type="password"
                                   name="password_baru_confirmation"
                                   id="password_baru_confirmation"
                                   minlength="8"
                                   autocomplete="new-password"
                                   required
                                   class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                                          focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition">
                        </div>
                    </div>

                </div>
            </div>

            <div class="px-4 sm:px-6 py-4 bg-red-50/50 border-t border-red-100
                        flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2">

                <button type="submit"
                        onclick="return confirm('Yakin ingin mereset password user ini?');"
                        class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl
                               bg-red-600 text-white text-sm font-semibold hover:bg-red-700 transition">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                    <span>Reset Password</span>
                </button>

            </div>
        </form>
    </div>


</div>

@endsection


{{-- ============================================ --}}
{{-- SCRIPT: Toggle Status Akun & Alasan Nonaktif  --}}
{{-- ============================================ --}}
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // ============================================
        // Toggle Status Akun
        // ============================================
        const checkbox     = document.getElementById('status_aktif');
        const wrapper      = document.getElementById('status-wrapper');
        const label        = document.getElementById('status-label');
        const badge        = document.getElementById('status-badge');
        const badgeTxt     = document.getElementById('status-badge-text');
        const alasanWrap   = document.getElementById('alasan-wrapper');
        const alasanInput  = document.getElementById('alasan_nonaktif');

        if (checkbox) {
            function updateUI() {
                const active = checkbox.checked;

                wrapper.classList.toggle('border-emerald-200', active);
                wrapper.classList.toggle('bg-emerald-50', active);
                wrapper.classList.toggle('border-slate-200', !active);
                wrapper.classList.toggle('bg-slate-50', !active);

                label.textContent = active ? 'Aktif' : 'Nonaktif';
                badgeTxt.textContent = active ? 'Dapat Login' : 'Tidak Dapat Login';

                badge.classList.toggle('bg-emerald-100', active);
                badge.classList.toggle('text-emerald-700', active);
                badge.classList.toggle('bg-slate-200', !active);
                badge.classList.toggle('text-slate-600', !active);

                const dot = badge.querySelector('span');
                if (dot) {
                    dot.classList.toggle('bg-emerald-500', active);
                    dot.classList.toggle('bg-slate-400', !active);
                }

                if (alasanWrap) {
                    alasanWrap.classList.toggle('hidden', active);
                }
                if (alasanInput) {
                    alasanInput.required = !active;
                }
            }

            checkbox.addEventListener('change', updateUI);
            updateUI();
        }

        // ============================================
        // Logika Tanggal: Min Date Tanggal Keluar
        // ============================================
        const tanggalJoin = document.getElementById('tanggal_join');
        const tanggalKeluar = document.getElementById('tanggal_berakhir_join');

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
</script>