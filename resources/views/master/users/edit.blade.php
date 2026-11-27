@extends('layouts.app')

@section('title', 'Kelola User')
@section('heading', 'Kelola User')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')

@php
    $card = 'overflow-hidden rounded-3xl border border-slate-200/70 bg-white shadow-sm';
    $lb   = 'mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500';
    $ro   = 'w-full cursor-not-allowed rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700';
    $in   = 'w-full rounded-2xl border border-slate-200 bg-white py-3 text-sm text-slate-900 transition focus:border-transparent focus:outline-none focus:ring-2 focus:ring-slate-900';
    $ico  = 'pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400';
    $err  = 'mt-1.5 text-xs text-red-600';
    $clearBtn = 'absolute right-3 top-1/2 -translate-y-1/2 rounded-lg p-1.5 text-slate-400 transition hover:bg-red-50 hover:text-red-500';
    $cardHead = 'border-b border-slate-100 p-4 sm:p-6';
    $cardFoot = 'flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50 px-4 py-4 sm:flex-row sm:items-center sm:justify-end sm:px-6';
    $btnDark  = 'inline-flex items-center justify-center gap-2 rounded-2xl bg-slate-900 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-slate-900/10 transition hover:-translate-y-0.5 hover:bg-slate-800';
    $btnGhost = 'inline-flex items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-100';

    // Hanya role CEO yang dikunci.
    // Role Data Entry dapat diubah.
    $hakAksesTokens = array_filter(
        array_map(
            fn ($token) => strtolower(trim($token)),
            explode('|', (string) ($user->role?->hak_akses ?? ''))
        )
    );

    $namaRoleSekarang = strtolower(trim((string) ($user->role?->nama_role ?? '')));

    $isCeo = in_array('ceo', $hakAksesTokens, true)
        || in_array($namaRoleSekarang, ['ceo', 'ceo/supervisor'], true)
        || str_contains($namaRoleSekarang, 'ceo');

    $canEditRole = !$isCeo;

    $statusAktif = (bool) old('status_aktif', $user->status_aktif);
@endphp


<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- ============ HERO ============ --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-blue-50/60 p-5 shadow-sm sm:p-8 lg:p-10">
        <div data-parallax="-40" class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 rounded-full bg-blue-200/50 blur-3xl sm:h-72 sm:w-72"></div>
        <div data-parallax="30" class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-emerald-200/40 blur-3xl sm:h-72 sm:w-72"></div>

        <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <a href="{{ route('master.users.index') }}" data-reveal
                   class="glass-chip inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 py-1.5 pl-1.5 pr-4 text-xs font-medium text-slate-600 transition hover:bg-white hover:text-slate-900">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-slate-900"><i data-lucide="arrow-left" class="h-3.5 w-3.5 text-white"></i></span>
                    Kembali ke daftar user
                </a>

                <h2 data-split class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    Kelola User
                </h2>
                <p data-reveal class="mt-3 text-sm text-slate-500 sm:text-base">
                    Kelola data administrasi pengguna. Data pribadi user hanya dapat diubah oleh user yang bersangkutan.
                </p>
            </div>

            {{-- Ringkasan user yang dikelola --}}
            <div data-reveal class="glass-chip flex items-center gap-3 self-start rounded-3xl border border-white/80 bg-white/70 p-3 pr-5 shadow-sm lg:self-auto">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-slate-900 text-lg font-bold text-brand-300">{{ strtoupper(substr($user->nama_user ?? '?', 0, 1)) }}</span>
                <div class="min-w-0 leading-tight">
                    <p class="truncate text-sm font-bold text-slate-900">{{ $user->nama_user }}</p>
                    <p class="truncate text-xs text-slate-500">{{ $user->nik }} · {{ $user->role?->nama_role ?? 'Belum ada role' }}</p>
                    <span class="mt-1 inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $user->status_aktif ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ $user->status_aktif ? 'bg-emerald-500' : 'bg-red-500' }}"></span>
                        {{ $user->status_aktif ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
            </div>
        </div>
    </section>

    {{-- Catatan: Alert success & errors sudah ditangani global di layouts/app.blade.php --}}

    {{-- ============================================ --}}
    {{-- CARD: DATA USER (READ-ONLY)                   --}}
    {{-- ============================================ --}}
    <section data-reveal class="{{ $card }}">

        <div class="{{ $cardHead }}">
            <div class="flex items-center gap-3">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-slate-900">
                    <i data-lucide="user" class="h-5 w-5 text-brand-300"></i>
                </div>
                <div>
                    <h3 data-split class="text-lg font-bold text-slate-900 sm:text-xl">Data User</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Data berikut hanya dapat dilihat oleh Data Entry.</p>
                </div>
            </div>
        </div>

        <div class="p-4 sm:p-6">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 md:gap-5">

                {{-- NIK --}}
                <div>
                    <label class="{{ $lb }}">NIK</label>
                    <input type="text" value="{{ $user->nik }}" readonly class="{{ $ro }}">
                </div>

                {{-- NAMA --}}
                <div>
                    <label class="{{ $lb }}">Nama User</label>
                    <input type="text" value="{{ $user->nama_user }}" readonly class="{{ $ro }}">
                </div>

                {{-- EMAIL --}}
                <div>
                    <label class="{{ $lb }}">Email</label>
                    <input type="text" value="{{ $user->email ?: '-' }}" readonly class="{{ $ro }}">
                </div>

                {{-- TELEPON --}}
                <div>
                    <label class="{{ $lb }}">Nomor Telepon</label>
                    <input type="text" value="{{ $user->nomor_telepon ?: '-' }}" readonly class="{{ $ro }}">
                </div>

                {{-- ROLE --}}
                <div>
                    <label class="{{ $lb }}">Role</label>

                    @if($canEditRole)
                        <div class="relative">
                            <i data-lucide="key-round" class="{{ $ico }} z-10"></i>
                            <select name="id_role"
                                    id="id_role"
                                    form="administration-form"
                                    required
                                    class="{{ $in }} appearance-none pl-11 pr-11">
                                <option value="">-- Pilih Role --</option>
                                @foreach($roles as $role)
                                    <option value="{{ $role->id_role }}"
                                            {{ (string) old('id_role', $user->id_role) === (string) $role->id_role ? 'selected' : '' }}>
                                        {{ $role->nama_role }}
                                    </option>
                                @endforeach
                            </select>
                            <i data-lucide="chevron-down" class="pointer-events-none absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        </div>

                        @if($user->id_role === null)
                            <p class="mt-1.5 flex items-start gap-1.5 text-xs text-amber-600">
                                <i data-lucide="info" class="mt-0.5 h-3.5 w-3.5 shrink-0"></i>
                                <span>User ini belum memiliki role. Data Entry dapat memberikan role melalui halaman ini.</span>
                            </p>
                        @else
                            <p class="mt-1.5 flex items-start gap-1.5 text-xs text-amber-600">
                                <i data-lucide="info" class="mt-0.5 h-3.5 w-3.5 shrink-0"></i>
                                <span>Role dapat diubah melalui halaman ini.</span>
                            </p>
                        @endif
                    @else
                        <input type="text" value="{{ $user->role?->nama_role ?? '-' }}" readonly class="{{ $ro }}">
                        <p class="mt-1.5 flex items-start gap-1.5 text-xs text-slate-400">
                            <i data-lucide="lock" class="mt-0.5 h-3.5 w-3.5 shrink-0"></i>
                            <span>Role <strong>{{ $user->role?->nama_role }}</strong> tidak dapat diubah.</span>
                        </p>
                    @endif

                    @error('id_role')
                        <p class="{{ $err }}">{{ $message }}</p>
                    @enderror
                </div>

                {{-- TANGGAL LAHIR --}}
                <div>
                    <label class="{{ $lb }}">Tanggal Lahir</label>
                    <input type="text"
                           value="{{ $user->tanggal_lahir ? $user->tanggal_lahir->format('d-m-Y') : '-' }}"
                           readonly class="{{ $ro }}">
                </div>

                {{-- KOTA LAHIR --}}
                <div>
                    <label class="{{ $lb }}">Kota Lahir</label>
                    <input type="text" value="{{ $user->kota_lahir ?: '-' }}" readonly class="{{ $ro }}">
                </div>

                {{-- STATUS (READ-ONLY di Card Data User) --}}
                <div>
                    <label class="{{ $lb }}">Status User</label>
                    <div class="pt-1">
                        @if($user->status_aktif)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-green-50 px-3 py-1.5 text-xs font-semibold text-green-700">
                                <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>
                                Aktif
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700">
                                <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>
                                Nonaktif
                            </span>
                        @endif
                    </div>
                </div>

            </div>
        </div>

        <div class="flex justify-end border-t border-slate-100 bg-slate-50 px-4 py-4 sm:px-6">
            <button type="submit" form="administration-form" class="{{ $btnDark }} w-full sm:w-auto">
                <i data-lucide="save" class="h-4 w-4"></i>
                <span>Simpan Data User</span>
            </button>
        </div>
    </section>


    {{-- ============================================ --}}
    {{-- CARD: DATA ADMINISTRASI                       --}}
    {{-- ============================================ --}}
    <form id="administration-form"
          method="POST"
          action="{{ route('master.users.update', $user) }}"
          data-reveal
          class="{{ $card }}">

        @csrf
        @method('PUT')

        <div class="{{ $cardHead }}">
            <div class="flex items-center gap-3">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-blue-100">
                    <i data-lucide="briefcase" class="h-5 w-5 text-blue-600"></i>
                </div>
                <div>
                    <h3 data-split class="text-lg font-bold text-slate-900 sm:text-xl">Data Administrasi</h3>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Data Entry dapat mengubah role, tanggal masuk, tanggal keluar, status akun, dan pengaturan rotasi shift.
                    </p>
                </div>
            </div>
        </div>

        <div class="p-4 sm:p-6">

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 md:gap-5">

                {{-- TANGGAL MASUK --}}
                <div>
                    <label for="tanggal_join" class="{{ $lb }}">Tanggal Masuk</label>
                    <div class="relative">
                        <i data-lucide="calendar-days" class="{{ $ico }}"></i>
                        <input type="date"
                               name="tanggal_join"
                               id="tanggal_join"
                               value="{{ old('tanggal_join', optional($user->tanggal_join)->format('Y-m-d')) }}"
                               class="{{ $in }} pl-11 pr-11">
                        {{-- Tombol Clear (X) Tanggal Masuk --}}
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
                    <label for="tanggal_berakhir_join" class="{{ $lb }}">Tanggal Keluar</label>
                    <div class="relative">
                        <i data-lucide="calendar-x" class="{{ $ico }}"></i>
                        <input type="date"
                               name="tanggal_berakhir_join"
                               id="tanggal_berakhir_join"
                               value="{{ old('tanggal_berakhir_join', optional($user->tanggal_berakhir_join)->format('Y-m-d')) }}"
                               min="{{ optional($user->tanggal_join)->format('Y-m-d') }}"
                               class="{{ $in }} pl-11 pr-11">

                        {{-- Tombol Clear (X) Tanggal Keluar --}}
                        <button type="button"
                                onclick="document.getElementById('tanggal_berakhir_join').value = ''"
                                class="{{ $clearBtn }}"
                                title="Hapus Tanggal Keluar">
                            <i data-lucide="x" class="h-4 w-4"></i>
                        </button>
                    </div>
                    <p class="mt-1.5 text-[11px] text-slate-500">*Kosongkan jika user masih aktif bekerja.</p>
                    @error('tanggal_berakhir_join')
                        <p class="{{ $err }}">{{ $message }}</p>
                    @enderror
                </div>


                {{-- STATUS AKUN (TOGGLE) --}}
                <div class="md:col-span-2">
                    <label class="{{ $lb }}">Status Akun</label>

                    <label class="flex cursor-pointer items-start gap-4 rounded-3xl border-2 p-4 transition sm:p-5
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
                </div>


                {{-- ALASAN NONAKTIF (muncul saat nonaktif) --}}
                <div class="md:col-span-2 {{ $statusAktif ? 'hidden' : '' }}" id="alasan-wrapper">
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
                            class="w-full resize-none rounded-2xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm text-slate-900 transition focus:border-transparent focus:outline-none focus:ring-2 focus:ring-red-500">{{ old('alasan_nonaktif', $user->alasan_nonaktif) }}</textarea>
                    </div>
                    <p class="mt-1.5 text-xs text-slate-400">Wajib diisi jika user dinonaktifkan.</p>
                    @error('alasan_nonaktif')
                        <p class="{{ $err }}">{{ $message }}</p>
                    @enderror
                </div>

            </div>

            {{-- PENGATURAN ROTASI SHIFT --}}
            <div class="mt-6 overflow-hidden rounded-3xl border border-slate-200">
                <div class="border-b border-slate-100 bg-slate-50/60 px-4 py-4 sm:px-6">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-violet-100">
                            <i data-lucide="calendar-clock" class="h-5 w-5 text-violet-600"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-slate-900">Pengaturan Rotasi Shift</h3>
                            <p class="mt-0.5 text-xs text-slate-500">Pilih jadwal rotasi dan tanggal mulai untuk user ini.</p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 p-4 sm:p-6 md:grid-cols-2 md:gap-5">
                    <div>
                        <label for="id_jadwal_rotasi" class="{{ $lb }}">Jadwal Rotasi</label>
                        <div class="relative">
                            <i data-lucide="calendar" class="{{ $ico }} z-10"></i>
                            <select name="id_jadwal_rotasi" id="id_jadwal_rotasi"
                                    class="{{ $in }} appearance-none pl-11 pr-11">
                                <option value="">-- Tidak menggunakan rotasi --</option>
                                @foreach(($jadwalRotasi ?? collect()) as $jadwal)
                                    <option value="{{ $jadwal->id_jadwal_rotasi }}"
                                        {{ (string) old('id_jadwal_rotasi', $anggotaRotasi?->id_jadwal_rotasi) === (string) $jadwal->id_jadwal_rotasi ? 'selected' : '' }}>
                                        {{ $jadwal->nama_jadwal }} (setiap {{ $jadwal->interval_hari }} hari)
                                    </option>
                                @endforeach
                            </select>
                            <i data-lucide="chevron-down" class="pointer-events-none absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        </div>
                        @error('id_jadwal_rotasi')
                            <p class="{{ $err }}">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="tanggal_mulai_rotasi" class="{{ $lb }}">Tanggal Mulai Rotasi</label>
                        <div class="relative">
                            <i data-lucide="calendar-days" class="{{ $ico }}"></i>
                            <input type="date" name="tanggal_mulai_rotasi" id="tanggal_mulai_rotasi"
                                   value="{{ old('tanggal_mulai_rotasi', optional($anggotaRotasi?->tanggal_mulai_rotasi)->format('Y-m-d')) }}"
                                   class="{{ $in }} pl-11 pr-4">
                        </div>
                        @error('tanggal_mulai_rotasi')
                            <p class="{{ $err }}">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-2">
                        <input type="hidden" name="rotasi_aktif" value="0">
                        <label class="flex cursor-pointer items-start gap-3 rounded-2xl border border-slate-200 p-4 transition hover:bg-slate-50">
                            <input type="checkbox" name="rotasi_aktif" value="1"
                                   {{ old('rotasi_aktif', $anggotaRotasi ? 1 : 0) ? 'checked' : '' }}
                                   class="mt-1 rounded border-slate-300 text-violet-600 focus:ring-violet-500">
                            <span>
                                <span class="block text-sm font-semibold text-slate-800">Aktifkan rotasi shift</span>
                                <span class="mt-1 block text-xs text-slate-500">Jika tidak dicentang, keanggotaan rotasi user ini dinonaktifkan.</span>
                            </span>
                        </label>
                        @error('rotasi_aktif')
                            <p class="{{ $err }}">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="{{ $cardFoot }}">
            <a href="{{ route('master.users.index') }}" class="{{ $btnGhost }}">
                <i data-lucide="x" class="h-4 w-4"></i>
                <span>Kembali</span>
            </a>

            <button type="submit" class="{{ $btnDark }}">
                <i data-lucide="save" class="h-4 w-4"></i>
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
    <section data-reveal class="{{ $card }}">

        <div class="{{ $cardHead }}">
            <div class="flex items-center gap-3">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-red-100">
                    <i data-lucide="key-round" class="h-5 w-5 text-red-600"></i>
                </div>
                <div>
                    <h3 data-split class="text-lg font-bold text-slate-900 sm:text-xl">Reset Password</h3>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Gunakan fitur ini apabila user lupa password. Setelah password direset, user akan diminta mengganti password saat login berikutnya.
                    </p>
                </div>
            </div>
        </div>

        <form method="POST" action="{{ route('master.users.reset-password', $user) }}">
            @csrf

            <div class="p-4 sm:p-6">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 md:gap-5">

                    {{-- PASSWORD BARU --}}
                    <div>
                        <label for="password_baru" class="{{ $lb }}">Password Baru</label>
                        <div class="relative">
                            <i data-lucide="lock" class="{{ $ico }}"></i>
                            <input type="password"
                                   name="password_baru"
                                   id="password_baru"
                                   minlength="8"
                                   autocomplete="new-password"
                                   required
                                   class="{{ $in }} pl-11 pr-4">
                        </div>
                    </div>

                    {{-- KONFIRMASI --}}
                    <div>
                        <label for="password_baru_confirmation" class="{{ $lb }}">Konfirmasi Password</label>
                        <div class="relative">
                            <i data-lucide="lock" class="{{ $ico }}"></i>
                            <input type="password"
                                   name="password_baru_confirmation"
                                   id="password_baru_confirmation"
                                   minlength="8"
                                   autocomplete="new-password"
                                   required
                                   class="{{ $in }} pl-11 pr-4">
                        </div>
                    </div>

                </div>
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-red-100 bg-red-50/50 px-4 py-4 sm:flex-row sm:items-center sm:justify-end sm:px-6">
                <button type="submit"
                        onclick="return confirm('Yakin ingin mereset password user ini?');"
                        class="inline-flex items-center justify-center gap-2 rounded-2xl bg-red-600 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-red-600/20 transition hover:-translate-y-0.5 hover:bg-red-700">
                    <i data-lucide="refresh-cw" class="h-4 w-4"></i>
                    <span>Reset Password</span>
                </button>
            </div>
        </form>
    </section>

</div>
@endsection


@push('scripts')
    @include('partials.motion')

    {{-- Toggle Status Akun & Alasan Nonaktif + logika tanggal --}}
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
                const updateUI = function () {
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

                    // tinggi halaman berubah -> hitung ulang posisi trigger animasi
                    if (window.ScrollTrigger) ScrollTrigger.refresh();
                };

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
                tanggalJoin.addEventListener('change', function () {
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
@endpush