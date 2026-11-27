@extends('layouts.app')

@section('title', 'Master Users')
@section('heading', 'Master Users')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')

@php
    /*
     * Prioritaskan daftar password sementara dari database.
     * Session menjadi fallback jika data lama masih tersedia.
     */
    $passwordRows = collect($temporaryPasswords ?? []);

    if ($passwordRows->isEmpty()) {
        $passwordRows = collect(session('temporary_passwords', []));
    }

    $hasFilter = $search !== ''
        || ($roleId !== null && $roleId !== '')
        || ($status !== null && $status !== '');

    $card = 'rounded-3xl border border-slate-200/70 bg-white shadow-sm';
    $in   = 'w-full rounded-xl border border-slate-200 bg-white py-2.5 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900';
    $ico  = 'pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400';
    $th   = 'px-3 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap';
@endphp

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- HERO --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-blue-50/60 p-5 shadow-sm sm:p-8 lg:p-10">
        <div data-parallax="-40" class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 rounded-full bg-blue-200/50 blur-3xl sm:h-72 sm:w-72"></div>
        <div data-parallax="30" class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-emerald-200/40 blur-3xl sm:h-72 sm:w-72"></div>
        <div data-parallax="-20" class="pointer-events-none absolute left-10 top-10 h-32 w-32 rounded-full bg-purple-200/40 blur-2xl"></div>

        <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <div data-reveal class="glass-chip inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 px-3 py-1.5 text-xs font-medium text-slate-600">
                    <i data-lucide="users" class="h-3.5 w-3.5"></i>
                    {{ $users->total() }} user terdaftar
                </div>

                <h2 data-split class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    Master Users
                </h2>

                <p data-reveal class="mt-3 text-sm text-slate-500 sm:text-base">
                    Kelola data pengguna, pencarian, import, dan export data user.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 self-start lg:self-auto">

                {{-- Tombol Arsip User --}}
                @if(auth()->user()->hasPermission('user.read'))
                    <a data-reveal
                       href="{{ route('master.users.arsip') }}"
                       class="inline-flex shrink-0 items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 shadow-sm transition hover:-translate-y-0.5 hover:bg-slate-50">
                        <i data-lucide="archive" class="h-4 w-4"></i>
                        <span>Arsip User</span>
                    </a>
                @endif

                {{-- Tombol Tambah User --}}
                @if(auth()->user()->hasPermission('user.create'))
                    <a data-reveal
                       href="{{ route('master.users.create') }}"
                       class="inline-flex shrink-0 items-center justify-center gap-2 rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-slate-900/15 transition hover:-translate-y-0.5 hover:bg-slate-800">
                        <i data-lucide="plus" class="h-4 w-4"></i>
                        <span>Tambah User</span>
                    </a>
                @endif
            </div>
        </div>
    </section>

    {{-- PASSWORD SEMENTARA USER BARU --}}
    @if($passwordRows->isNotEmpty())
        <section data-reveal class="rounded-3xl border border-amber-200 bg-amber-50 p-4 sm:p-6">

            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div class="flex items-start gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-amber-100">
                        <i data-lucide="key-round" class="h-5 w-5 text-amber-600"></i>
                    </span>

                    <div>
                        <strong class="text-base font-bold text-amber-900">Password Sementara User Baru</strong>
                        <p class="mt-1 text-sm text-amber-700">
                            Password ini dibuat otomatis untuk user baru yang kolom Password-nya
                            dikosongkan saat import Excel. Simpan atau salin password ini dan
                            berikan kepada user terkait.
                        </p>
                    </div>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <button
                        type="button"
                        id="copy-all-passwords"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-amber-300 bg-white px-3 py-2 text-xs font-semibold text-amber-800 transition hover:bg-amber-100"
                    >
                        <i data-lucide="copy" class="h-3.5 w-3.5"></i>
                        <span>Salin Semua</span>
                    </button>

                    <form
                        method="POST"
                        action="{{ route('master.users.temporary-passwords.clear') }}"
                        onsubmit="return confirm('Hapus seluruh daftar password sementara milik Anda? Data user yang sudah diimport tidak akan dihapus.');"
                    >
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-amber-300 bg-white px-3 py-2 text-xs font-semibold text-red-600 transition hover:bg-red-50"
                        >
                            <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                            <span>Hapus</span>
                        </button>
                    </form>
                </div>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-amber-200 bg-white">
                <table class="w-full min-w-[520px] text-sm">
                    <thead class="bg-amber-50">
                        <tr>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-amber-700">NIK</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-amber-700">Nama User</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-amber-700">Password Sementara</th>
                            <th class="whitespace-nowrap px-4 py-3 text-right text-[10px] font-semibold uppercase tracking-wider text-amber-700">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($passwordRows as $temporary)
                            <tr class="border-t border-amber-100">
                                <td class="px-4 py-3 align-middle">
                                    <strong class="whitespace-nowrap text-slate-900">{{ $temporary['nik'] ?? '-' }}</strong>
                                </td>

                                <td class="px-4 py-3 align-middle">
                                    <span class="whitespace-nowrap font-medium text-slate-800">{{ $temporary['nama_user'] ?? '-' }}</span>
                                </td>

                                <td class="px-4 py-3 align-middle">
                                    <code
                                        class="temporary-password inline-block rounded-xl bg-slate-100 px-3 py-1.5 font-mono text-sm text-slate-900"
                                        data-password="{{ $temporary['password'] ?? '' }}"
                                    >{{ $temporary['password'] ?? '' }}</code>
                                </td>

                                <td class="px-4 py-3 text-right align-middle">
                                    <button
                                        type="button"
                                        class="copy-password inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-slate-800"
                                        data-password="{{ $temporary['password'] ?? '' }}"
                                    >
                                        <i data-lucide="copy" class="h-3 w-3"></i>
                                        <span>Salin</span>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <p class="mt-3 text-xs leading-relaxed text-amber-700">
                Daftar password tersimpan mengikuti mekanisme penyimpanan password sementara
                di aplikasi. Setelah password diberikan kepada user atau tidak lagi diperlukan,
                gunakan tombol <strong>Hapus</strong>.
            </p>
        </section>
    @endif

    {{-- MAIN CARD --}}
    <section data-reveal class="{{ $card }}">
        <div class="p-4 sm:p-6">

            {{-- TOOLBAR: EXPORT DAN IMPORT --}}
            <div class="mb-6 flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">

                <div class="flex flex-wrap items-center gap-3">
                    @if(auth()->user()->hasPermission('user.read'))
                        <a href="{{ route('master.users.export', request()->query()) }}"
                           class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 hover:text-slate-900">
                            <i data-lucide="download" class="h-4 w-4"></i>
                            <span>Export Excel</span>
                        </a>
                    @endif

                    <button type="button"
                            onclick="document.getElementById('guide-excel').toggleAttribute('open')"
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100">
                        <i data-lucide="info" class="h-4 w-4"></i>
                        <span>Panduan Format</span>
                    </button>
                </div>

                @if(auth()->user()->hasPermission('user.update'))
                    <form action="{{ route('master.users.import') }}"
                          method="POST"
                          enctype="multipart/form-data"
                          class="flex flex-1 flex-col items-stretch gap-2 sm:flex-row sm:items-center xl:max-w-2xl">
                        @csrf

                        <div class="relative flex-1">
                            <label class="flex w-full cursor-pointer items-center gap-2 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-2.5 transition hover:border-slate-400 hover:bg-slate-100">
                                <i data-lucide="file-up" class="h-4 w-4 shrink-0 text-slate-400"></i>
                                <input type="file"
                                       name="file"
                                       accept=".xlsx,.xls,.csv"
                                       required
                                       class="w-full cursor-pointer text-xs text-slate-600 file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-slate-800">
                            </label>
                        </div>

                        <button type="submit"
                                class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">
                            <i data-lucide="upload" class="h-4 w-4"></i>
                            <span>Import</span>
                        </button>
                    </form>
                @endif
            </div>

            {{-- INFORMASI FORMAT EXCEL --}}
            <details id="guide-excel"
                     class="group mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-slate-50"
                     ontoggle="window.ScrollTrigger && ScrollTrigger.refresh()">
                <summary class="flex cursor-pointer items-center justify-between gap-3 px-4 py-3 transition hover:bg-slate-100">
                    <div class="flex items-center gap-2">
                        <i data-lucide="info" class="h-4 w-4 text-slate-500"></i>
                        <span class="text-sm font-semibold text-slate-700">Panduan Format Excel User</span>
                    </div>

                    <i data-lucide="chevron-down" class="h-4 w-4 text-slate-400 transition-transform group-open:rotate-180"></i>
                </summary>

                <div class="border-t border-slate-200 px-4 pb-4 pt-3">
                    <div class="mb-3 rounded-xl border border-slate-100 bg-white p-3">
                        <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Nama kolom Excel</p>
                        <p class="break-words font-mono text-xs leading-relaxed text-slate-700">
                            NIK | Nama User | Email | Role | Nomor Telepon | Tanggal Lahir |
                            Kota Lahir | Password | Wajib Ganti Password | Tanggal Join |
                            Tanggal Keluar | Status | Alasan Nonaktif
                        </p>
                    </div>

                    <ul class="space-y-2 text-xs leading-relaxed text-slate-600">
                        <li class="flex gap-2"><span class="text-slate-400">•</span><span><strong>Nama User:</strong> wajib diisi untuk setiap baris user yang akan diimpor.</span></li>
                        <li class="flex gap-2"><span class="text-slate-400">•</span><span><strong>Role:</strong> wajib untuk user baru dan harus sama dengan nama role yang sudah terdaftar. Jika NIK cocok dengan user lama dan Role dikosongkan, role yang lama dipertahankan.</span></li>
                        <li class="flex gap-2"><span class="text-slate-400">•</span><span><strong>NIK:</strong> boleh dikosongkan, diisi <code class="rounded bg-slate-100 px-1.5 py-0.5 text-slate-700">EPE</code> sebagai penanda lama, atau diisi sama dengan prefix Pengaturan NIK. Sistem akan membuat NIK otomatis berdasarkan prefix dan jumlah digit yang dikonfigurasi. NIK lain yang diisi akan dipakai sebagai NIK user.</span></li>
                        <li class="flex gap-2"><span class="text-slate-400">•</span><span><strong>Password:</strong> opsional. Untuk user baru, jika dikosongkan sistem membuat password sementara otomatis dan menandai user agar wajib mengganti password. Untuk user lama, jika dikosongkan password lama tetap dipakai.</span></li>
                        <li class="flex gap-2"><span class="text-slate-400">•</span><span><strong>Email, Nomor Telepon, Tanggal Lahir, dan Kota Lahir:</strong> opsional. Jika dikosongkan pada user lama, nilai yang tersimpan tidak dihapus.</span></li>
                        <li class="flex gap-2"><span class="text-slate-400">•</span><span><strong>Tanggal Join dan Tanggal Keluar:</strong> opsional. Format tanggal yang disarankan adalah <code class="rounded bg-slate-100 px-1 py-0.5">YYYY-MM-DD</code>, misalnya <code class="rounded bg-slate-100 px-1 py-0.5">2026-10-11</code>. Tanggal keluar tidak boleh lebih awal dari tanggal join.</span></li>
                        <li class="flex gap-2"><span class="text-slate-400">•</span><span><strong>Status:</strong> boleh dikosongkan. User baru akan Aktif secara default, sedangkan status user lama dipertahankan. Nilai yang didukung antara lain Aktif/Nonaktif atau 1/0. Jika status Nonaktif, kolom Alasan Nonaktif wajib diisi kecuali user lama sudah mempunyai alasan.</span></li>
                        <li class="flex gap-2"><span class="text-slate-400">•</span><span><strong>Wajib Ganti Password:</strong> opsional. Bisa menggunakan Ya/Tidak atau 1/0. Jika password sementara dibuat otomatis, nilainya otomatis Ya.</span></li>
                        <li class="flex gap-2"><span class="text-slate-400">•</span><span><strong>Alasan Nonaktif:</strong> opsional jika status bukan Nonaktif; wajib diisi ketika menonaktifkan user yang belum memiliki alasan nonaktif.</span></li>
                        <li class="flex gap-2"><span class="text-slate-400">•</span><span>Untuk memperbarui user lama, gunakan NIK yang sudah terdaftar. Baris dengan NIK baru akan diproses sebagai user baru.</span></li>
                        <li class="flex gap-2"><span class="text-slate-400">•</span><span>Password tidak ditampilkan saat Export Excel demi keamanan.</span></li>
                    </ul>
                </div>
            </details>

            {{-- SEARCH DAN FILTER --}}
            <form method="GET"
                  action="{{ route('master.users.index') }}"
                  class="mb-6 rounded-2xl border border-slate-200 bg-slate-50/50 p-3">

                <div class="flex flex-col gap-3 lg:flex-row lg:items-center">

                    <div class="relative flex-1">
                        <i data-lucide="search" class="{{ $ico }}"></i>
                        <input type="text"
                               name="search"
                               value="{{ $search }}"
                               placeholder="Cari NIK, nama, email, telepon, kota, atau role..."
                               autocomplete="off"
                               class="{{ $in }} pl-11 pr-4">
                    </div>

                    <div class="relative w-full shrink-0 lg:w-48">
                        <i data-lucide="key-round" class="{{ $ico }} z-10"></i>
                        <select name="role_id" class="{{ $in }} appearance-none pl-11 pr-10">
                            <option value="">Semua Role</option>
                            @foreach($roles as $role)
                                <option value="{{ $role->id_role }}"
                                    {{ (string) $roleId === (string) $role->id_role ? 'selected' : '' }}>
                                    {{ $role->nama_role }}
                                </option>
                            @endforeach
                        </select>
                        <i data-lucide="chevron-down" class="pointer-events-none absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    </div>

                    <div class="relative w-full shrink-0 lg:w-48">
                        <i data-lucide="activity" class="{{ $ico }} z-10"></i>
                        <select name="status" class="{{ $in }} appearance-none pl-11 pr-10">
                            <option value="">Semua Status</option>
                            <option value="aktif" {{ $status === 'aktif' ? 'selected' : '' }}>Aktif</option>
                            <option value="nonaktif" {{ $status === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                        </select>
                        <i data-lucide="chevron-down" class="pointer-events-none absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    </div>

                    <div class="mt-2 flex shrink-0 items-center gap-2 lg:mt-0">
                        <button type="submit"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-slate-900 px-6 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 lg:w-auto">
                            <i data-lucide="search" class="h-4 w-4"></i>
                            <span>Cari</span>
                        </button>

                        @if($hasFilter)
                            <a href="{{ route('master.users.index') }}"
                               title="Reset Filter"
                               class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white p-2.5 text-slate-500 transition hover:bg-slate-100 hover:text-slate-900">
                                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </form>

            {{-- TABEL USER --}}
            <div class="-mx-4 overflow-x-auto border-t border-slate-100 sm:mx-0">
                <table class="w-full min-w-[1100px] text-sm sm:min-w-0">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="{{ $th }}">NIK</th>
                            <th class="{{ $th }}">Nama User</th>
                            <th class="{{ $th }}">Email</th>
                            <th class="{{ $th }}">Role</th>
                            <th class="{{ $th }}">Telepon</th>
                            <th class="{{ $th }}">Tanggal Lahir</th>
                            <th class="{{ $th }}">Kota Lahir</th>
                            <th class="{{ $th }}">Tanggal Masuk</th>
                            <th class="{{ $th }}">Tanggal Keluar</th>
                            <th class="{{ $th }}">Status</th>
                            <th class="{{ $th }} text-right">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($users as $user)
                            <tr class="border-t border-slate-100 transition hover:bg-slate-50/60">

                                <td class="px-3 py-3 align-middle">
                                    <strong class="whitespace-nowrap text-slate-900">{{ $user->nik }}</strong>
                                </td>

                                <td class="px-3 py-3 align-middle">
                                    <div class="flex min-w-0 items-center gap-2">
                                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-slate-900 text-xs font-semibold text-brand-300">
                                            {{ strtoupper(substr($user->nama_user ?? '?', 0, 1)) }}
                                        </div>
                                        <span class="truncate font-medium text-slate-800">{{ $user->nama_user }}</span>
                                    </div>
                                </td>

                                <td class="px-3 py-3 align-middle text-slate-600">
                                    {{ $user->email ?: '-' }}
                                </td>

                                <td class="px-3 py-3 align-middle">
                                    @if($user->role)
                                        <span class="inline-flex items-center whitespace-nowrap rounded-full bg-blue-50 px-2.5 py-1 text-[10px] font-semibold text-blue-700">
                                            {{ $user->role->nama_role }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center whitespace-nowrap rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-semibold text-amber-700">
                                            Belum ditentukan
                                        </span>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-3 py-3 align-middle text-slate-600">
                                    {{ $user->nomor_telepon ?: '-' }}
                                </td>

                                <td class="whitespace-nowrap px-3 py-3 align-middle text-slate-600">
                                    {{ $user->tanggal_lahir ? $user->tanggal_lahir->format('d-m-Y') : '-' }}
                                </td>

                                <td class="px-3 py-3 align-middle text-slate-600">
                                    {{ $user->kota_lahir ?: '-' }}
                                </td>

                                <td class="whitespace-nowrap px-3 py-3 align-middle text-slate-600">
                                    {{ $user->tanggal_join ? $user->tanggal_join->format('d-m-Y') : '-' }}
                                </td>

                                <td class="whitespace-nowrap px-3 py-3 align-middle text-slate-600">
                                    {{ $user->tanggal_berakhir_join ? $user->tanggal_berakhir_join->format('d-m-Y') : '-' }}
                                </td>

                                <td class="px-3 py-3 align-middle">
                                    @if($user->status_aktif)
                                        <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-green-50 px-2.5 py-1 text-[10px] font-semibold text-green-700">
                                            <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-red-50 px-2.5 py-1 text-[10px] font-semibold text-red-700">
                                            <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>

                                {{-- AKSI --}}
                                <td class="px-3 py-3 text-right align-middle">
                                    <div class="inline-flex items-center justify-end gap-1.5">

                                        @if(auth()->user()->hasPermission('user.update'))

                                            {{-- Tombol Kelola --}}
                                            <a href="{{ route('master.users.edit', $user) }}"
                                               class="inline-flex items-center gap-1 rounded-xl bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-slate-800">
                                                <i data-lucide="settings-2" class="h-3 w-3"></i>
                                                <span>Kelola</span>
                                            </a>

                                            {{-- Tombol Arsip untuk SEMUA ROLE yang nonaktif --}}
                                            @if(
                                                !$user->status_aktif &&
                                                (int) $user->id_user !== (int) auth()->user()->id_user
                                            )
                                                <form action="{{ route('master.users.destroy', $user->id_user) }}"
                                                      method="POST"
                                                      onsubmit="return confirm('Apakah Anda yakin ingin mengarsipkan user {{ addslashes($user->nama_user) }}? User dapat dikembalikan melalui halaman Arsip User.');">
                                                    @csrf
                                                    @method('DELETE')

                                                    <button type="submit"
                                                            title="Arsipkan User"
                                                            class="inline-flex items-center gap-1 rounded-xl border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700 transition hover:bg-amber-100">
                                                        <i data-lucide="archive" class="h-3 w-3"></i>
                                                        <span>Arsip</span>
                                                    </button>
                                                </form>
                                            @endif

                                        @else
                                            <span class="text-xs text-slate-400">-</span>
                                        @endif

                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="py-14 text-center">
                                    <div class="flex flex-col items-center gap-2 text-slate-400">
                                        <span class="flex h-16 w-16 items-center justify-center rounded-3xl bg-slate-50">
                                            <i data-lucide="users" class="h-8 w-8"></i>
                                        </span>
                                        <p class="text-sm">
                                            @if($hasFilter)
                                                Tidak ditemukan user sesuai filter.
                                            @else
                                                Belum ada data user.
                                            @endif
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- PAGINATION --}}
            @if($users->hasPages())
                <div class="mt-5 flex flex-col gap-4 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">

                    <p class="text-xs text-slate-500">
                        Menampilkan
                        <span class="font-semibold text-slate-700">{{ $users->firstItem() ?? 0 }}</span>
                        sampai
                        <span class="font-semibold text-slate-700">{{ $users->lastItem() ?? 0 }}</span>
                        dari
                        <span class="font-semibold text-slate-700">{{ $users->total() }}</span>
                        user
                    </p>

                    <nav aria-label="Navigasi halaman user" class="flex flex-wrap items-center gap-2">

                        @if($users->onFirstPage())
                            <span class="inline-flex cursor-not-allowed items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400">
                                <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            </span>
                        @else
                            <a href="{{ $users->previousPageUrl() }}"
                               class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            </a>
                        @endif

                        <div class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-1.5">
                            <span class="text-xs text-slate-500">Hal</span>

                            <input type="number"
                                   id="page-input"
                                   value="{{ $users->currentPage() }}"
                                   min="1"
                                   max="{{ $users->lastPage() }}"
                                   onkeypress="if(event.key === 'Enter') { event.preventDefault(); goToPage(this.value, {{ $users->lastPage() }}); }"
                                   class="w-12 border-0 bg-transparent p-0 text-center text-xs font-bold text-slate-900 focus:outline-none focus:ring-0 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">

                            <span class="text-xs text-slate-500">
                                dari {{ $users->lastPage() }}
                            </span>

                            <button type="button"
                                    onclick="goToPage(document.getElementById('page-input').value, {{ $users->lastPage() }})"
                                    class="ml-1 rounded-lg bg-slate-100 p-1 text-slate-600 transition hover:bg-slate-200 hover:text-slate-900">
                                <i data-lucide="corner-down-left" class="h-3 w-3"></i>
                            </button>
                        </div>

                        @if($users->hasMorePages())
                            <a href="{{ $users->nextPageUrl() }}"
                               class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-800">
                                <i data-lucide="chevron-right" class="h-4 w-4"></i>
                            </a>
                        @else
                            <span class="inline-flex cursor-not-allowed items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400">
                                <i data-lucide="chevron-right" class="h-4 w-4"></i>
                            </span>
                        @endif

                    </nav>
                </div>
            @endif

        </div>
    </section>

</div>
@endsection

@push('scripts')
    @include('partials.motion')

    {{-- JAVASCRIPT SALIN PASSWORD --}}
    <script>
    document.addEventListener('DOMContentLoaded', function () {

        async function copyText(text) {
            try {
                await navigator.clipboard.writeText(text);
                return true;
            } catch (error) {
                const textarea = document.createElement('textarea');
                textarea.value = text;
                textarea.style.position = 'fixed';
                textarea.style.left = '-9999px';
                textarea.style.top = '0';

                document.body.appendChild(textarea);
                textarea.select();

                let success = false;

                try {
                    success = document.execCommand('copy');
                } catch (copyError) {
                    success = false;
                }

                document.body.removeChild(textarea);
                return success;
            }
        }

        document.querySelectorAll('.copy-password').forEach(function (button) {
            button.addEventListener('click', async function () {
                const password = this.dataset.password || '';
                const berhasil = await copyText(password);

                if (!berhasil) {
                    alert('Password gagal disalin.');
                    return;
                }

                const originalHTML = this.innerHTML;

                this.innerHTML = '<i data-lucide="check" class="w-3 h-3"></i><span>Tersalin</span>';
                this.disabled = true;

                if (window.lucide) window.lucide.createIcons();

                setTimeout(() => {
                    this.innerHTML = originalHTML;
                    this.disabled = false;

                    if (window.lucide) window.lucide.createIcons();
                }, 1500);
            });
        });

        const copyAllButton = document.getElementById('copy-all-passwords');

        if (copyAllButton) {
            copyAllButton.addEventListener('click', async function () {
                const rows = document.querySelectorAll('.temporary-password');
                const lines = [];

                rows.forEach(function (element) {
                    const password = element.dataset.password || '';
                    const row = element.closest('tr');

                    if (!row) return;

                    const nik = row.querySelector('td:nth-child(1)')?.innerText.trim() ?? '-';
                    const nama = row.querySelector('td:nth-child(2)')?.innerText.trim() ?? '-';

                    lines.push('NIK: ' + nik + ' | Nama: ' + nama + ' | Password: ' + password);
                });

                const text = lines.join('\n');

                if (text.trim() === '') {
                    alert('Tidak ada password sementara.');
                    return;
                }

                const berhasil = await copyText(text);

                if (!berhasil) {
                    alert('Password gagal disalin.');
                    return;
                }

                const originalHTML = this.innerHTML;

                this.innerHTML = '<i data-lucide="check" class="w-3.5 h-3.5"></i><span>Semua Tersalin</span>';
                this.disabled = true;

                if (window.lucide) window.lucide.createIcons();

                setTimeout(() => {
                    this.innerHTML = originalHTML;
                    this.disabled = false;

                    if (window.lucide) window.lucide.createIcons();
                }, 1800);
            });
        }
    });
    </script>

    {{-- SCRIPT UNTUK PAGINATION KETIK MANUAL --}}
    <script>
        function goToPage(page, maxPage) {
            let targetPage = parseInt(page);

            if (isNaN(targetPage) || targetPage < 1) {
                targetPage = 1;
            }

            if (targetPage > maxPage) {
                targetPage = maxPage;
            }

            const url = new URL(window.location.href);
            url.searchParams.set('page', targetPage);

            window.location.href = url.toString();
        }
    </script>
@endpush
