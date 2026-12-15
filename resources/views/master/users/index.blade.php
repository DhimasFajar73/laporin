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

    $canCreate = auth()->user()->hasPermission('user.create');
    $canRead   = auth()->user()->hasPermission('user.read');
    $canUpdate = auth()->user()->hasPermission('user.update');

    $card = 'rounded-3xl border border-slate-200/70 bg-white shadow-sm';
    $in   = 'h-11 w-full rounded-2xl border border-slate-200 bg-white text-sm text-slate-900 transition focus:border-transparent focus:outline-none focus:ring-2 focus:ring-slate-900';
    $ico  = 'pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400';
    $th   = 'px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap';
@endphp

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- ============================================ --}}
    {{-- HERO                                          --}}
    {{-- ============================================ --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-blue-50/60 p-5 shadow-sm sm:p-8 lg:p-10">
        <div data-parallax="-40" class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 rounded-full bg-blue-200/50 blur-3xl sm:h-72 sm:w-72"></div>
        <div data-parallax="30" class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-emerald-200/40 blur-3xl sm:h-72 sm:w-72"></div>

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

            @if($canCreate)
                <a data-reveal
                   href="{{ route('master.users.create') }}"
                   class="inline-flex shrink-0 items-center justify-center gap-2 self-start rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-slate-900/15 transition hover:-translate-y-0.5 hover:bg-slate-800 lg:self-auto">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    <span>Tambah User</span>
                </a>
            @endif
        </div>
    </section>

    {{-- ============================================ --}}
    {{-- PEMBERITAHUAN: PASSWORD SEMENTARA USER BARU   --}}
    {{-- ============================================ --}}
    @if($passwordRows->isNotEmpty())
        <section data-reveal class="overflow-hidden rounded-3xl border border-amber-200 bg-amber-50">

            {{-- Header pemberitahuan --}}
            <div class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                <div class="flex items-start gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-amber-100">
                        <i data-lucide="key-round" class="h-5 w-5 text-amber-600"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <strong class="text-base font-bold text-amber-900">Password Sementara User Baru</strong>
                            <span class="rounded-full bg-amber-200/70 px-2 py-0.5 text-[10px] font-bold text-amber-800">{{ $passwordRows->count() }} akun</span>
                        </div>
                        <p class="mt-1 text-sm leading-relaxed text-amber-700">
                            Dibuat otomatis untuk user baru yang kolom Password-nya dikosongkan saat import Excel.
                            Salin dan berikan kepada user terkait.
                        </p>
                    </div>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    {{-- Salin semua password --}}
                    <button
                        type="button"
                        id="copy-all-passwords"
                        class="inline-flex h-10 items-center gap-1.5 rounded-xl border border-amber-300 bg-white px-4 text-xs font-semibold text-amber-800 transition hover:bg-amber-100"
                    >
                        <i data-lucide="copy" class="h-3.5 w-3.5"></i>
                        <span>Salin Semua</span>
                    </button>

                    {{-- Hapus daftar password sementara --}}
                    <form
                        method="POST"
                        action="{{ route('master.users.temporary-passwords.clear') }}"
                        onsubmit="return confirm('Hapus seluruh daftar password sementara milik Anda? Data user yang sudah diimport tidak akan dihapus.');"
                    >
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex h-10 items-center gap-1.5 rounded-xl border border-amber-300 bg-white px-4 text-xs font-semibold text-red-600 transition hover:bg-red-50"
                        >
                            <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                            <span>Hapus Daftar</span>
                        </button>
                    </form>
                </div>
            </div>

            {{-- Tabel password sementara --}}
            <div class="px-4 pb-4 sm:px-6 sm:pb-6">
                <div class="overflow-x-auto rounded-2xl border border-amber-200 bg-white">
                    <table class="table-standard w-full min-w-[520px] text-sm">
                        <thead class="bg-amber-50/70">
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
                                        <strong class="whitespace-nowrap font-mono text-slate-900">{{ $temporary['nik'] ?? '-' }}</strong>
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

                <p class="mt-3 flex items-start gap-2 text-xs leading-relaxed text-amber-700">
                    <i data-lucide="info" class="mt-0.5 h-3.5 w-3.5 shrink-0"></i>
                    <span>
                        Setelah password diberikan kepada user atau tidak lagi diperlukan, gunakan tombol
                        <strong>Hapus Daftar</strong> agar password tidak tersimpan terlalu lama.
                    </span>
                </p>
            </div>
        </section>
    @endif

    {{-- ============================================ --}}
    {{-- IMPORT & EXPORT (dua kartu sejajar)           --}}
    {{-- ============================================ --}}
    @if($canRead || $canUpdate)
        <div class="grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-5 lg:gap-6">

            {{-- EXPORT --}}
            @if($canRead)
                <section data-reveal class="{{ $card }} flex flex-col justify-between gap-4 p-4 sm:p-6 {{ $canUpdate ? 'lg:col-span-2' : 'lg:col-span-5' }}">
                    <div class="flex items-start gap-3">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-100">
                            <i data-lucide="download" class="h-5 w-5 text-emerald-600"></i>
                        </span>
                        <div>
                            <h3 class="font-bold text-slate-900">Export Excel</h3>
                            <p class="mt-0.5 text-xs leading-relaxed text-slate-500">
                                Unduh data user sesuai filter yang sedang aktif. Password tidak disertakan demi keamanan.
                            </p>
                        </div>
                    </div>

                    <a
                        href="{{ route('master.users.export', request()->query()) }}"
                        class="inline-flex h-11 items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-700 transition hover:border-slate-900 hover:bg-slate-900 hover:text-white"
                    >
                        <i data-lucide="download" class="h-4 w-4"></i>
                        <span>Export Excel</span>
                    </a>
                </section>
            @endif

            {{-- IMPORT --}}
            @if($canUpdate)
                <section data-reveal class="{{ $card }} flex flex-col justify-between gap-4 p-4 sm:p-6 {{ $canRead ? 'lg:col-span-3' : 'lg:col-span-5' }}">
                    <div class="flex items-start gap-3">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-blue-100">
                            <i data-lucide="upload" class="h-5 w-5 text-blue-600"></i>
                        </span>
                        <div>
                            <h3 class="font-bold text-slate-900">Import Excel</h3>
                            <p class="mt-0.5 text-xs leading-relaxed text-slate-500">
                                Tambah atau perbarui banyak user sekaligus (.xlsx, .xls, .csv). Baca panduan format di bawah sebelum mengunggah.
                            </p>
                        </div>
                    </div>

                    <form
                        action="{{ route('master.users.import') }}"
                        method="POST"
                        enctype="multipart/form-data"
                        class="flex flex-col gap-2 sm:flex-row"
                    >
                        @csrf

                        <label class="flex h-11 min-w-0 flex-1 cursor-pointer items-center gap-2 rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-4 transition hover:border-slate-400 hover:bg-slate-100">
                            <i data-lucide="file-up" class="h-4 w-4 shrink-0 text-slate-400"></i>
                            <input
                                type="file"
                                name="file"
                                accept=".xlsx,.xls,.csv"
                                required
                                class="w-full min-w-0 cursor-pointer text-xs text-slate-600 file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-white hover:file:bg-slate-800"
                            >
                        </label>

                        <button
                            type="submit"
                            class="inline-flex h-11 shrink-0 items-center justify-center gap-2 rounded-2xl bg-slate-900 px-5 text-sm font-semibold text-white transition hover:bg-slate-800"
                        >
                            <i data-lucide="upload" class="h-4 w-4"></i>
                            <span>Import</span>
                        </button>
                    </form>
                </section>
            @endif
        </div>

        {{-- PANDUAN FORMAT EXCEL --}}
        <details data-reveal class="group overflow-hidden rounded-3xl border border-slate-200/70 bg-white shadow-sm"
                 ontoggle="window.ScrollTrigger && ScrollTrigger.refresh()">
            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-4 transition hover:bg-slate-50 sm:px-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100">
                        <i data-lucide="info" class="h-4 w-4 text-slate-500"></i>
                    </span>
                    <span class="text-sm font-semibold text-slate-700">Panduan Format Excel User</span>
                </div>
                <i data-lucide="chevron-down" class="h-4 w-4 text-slate-400 transition-transform group-open:rotate-180"></i>
            </summary>

            <div class="border-t border-slate-100 px-4 pb-5 pt-4 sm:px-6">

                {{-- NAMA KOLOM --}}
                <div class="mb-4 rounded-2xl border border-slate-100 bg-slate-50 p-4">
                    <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Nama kolom Excel</p>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach(['NIK','Nama User','Email','Role','Nomor Telepon','Tanggal Lahir','Kota Lahir','Password','Wajib Ganti Password','Tanggal Join','Tanggal Keluar','Status','Alasan Nonaktif'] as $col)
                            <code class="rounded-lg border border-slate-200 bg-white px-2 py-1 text-[11px] text-slate-700">{{ $col }}</code>
                        @endforeach
                    </div>
                </div>

                <ul class="grid gap-x-8 gap-y-3 text-xs leading-relaxed text-slate-600 lg:grid-cols-2">
                    <li class="flex gap-2"><span class="text-slate-400">•</span><span><strong>Nama User:</strong> wajib diisi untuk setiap baris user yang akan diimpor.</span></li>
                    <li class="flex gap-2"><span class="text-slate-400">•</span><span><strong>Role:</strong> wajib untuk user baru dan harus sama dengan nama role yang sudah terdaftar. Jika NIK cocok dengan user lama dan Role dikosongkan, role yang lama dipertahankan.</span></li>
                    <li class="flex gap-2"><span class="text-slate-400">•</span><span><strong>NIK:</strong> boleh dikosongkan, diisi <code class="rounded bg-slate-100 px-1.5 py-0.5 text-slate-700">EPE</code> sebagai penanda lama, atau diisi sama dengan prefix Pengaturan NIK. Sistem akan membuat NIK otomatis berdasarkan prefix dan jumlah digit yang dikonfigurasi. NIK lain yang diisi akan dipakai sebagai NIK user.</span></li>
                    <li class="flex gap-2"><span class="text-slate-400">•</span><span><strong>Password:</strong> opsional. Untuk user baru, jika dikosongkan sistem membuat password sementara otomatis dan menandai user agar wajib mengganti password. Untuk user lama, jika dikosongkan password lama tetap dipakai.</span></li>
                    <li class="flex gap-2"><span class="text-slate-400">•</span><span><strong>Email, Nomor Telepon, Tanggal Lahir, dan Kota Lahir:</strong> opsional. Jika dikosongkan pada user lama, nilai yang tersimpan tidak dihapus.</span></li>
                    <li class="flex gap-2"><span class="text-slate-400">•</span><span><strong>Tanggal Join dan Tanggal Keluar:</strong> opsional. Format yang disarankan <code class="rounded bg-slate-100 px-1 py-0.5">YYYY-MM-DD</code>, misalnya <code class="rounded bg-slate-100 px-1 py-0.5">2026-10-11</code>. Tanggal keluar tidak boleh lebih awal dari tanggal join.</span></li>
                    <li class="flex gap-2"><span class="text-slate-400">•</span><span><strong>Status:</strong> boleh dikosongkan. User baru akan Aktif secara default, sedangkan status user lama dipertahankan. Nilai yang didukung antara lain Aktif/Nonaktif atau 1/0. Jika status Nonaktif, kolom Alasan Nonaktif wajib diisi kecuali user lama sudah mempunyai alasan.</span></li>
                    <li class="flex gap-2"><span class="text-slate-400">•</span><span><strong>Wajib Ganti Password:</strong> opsional. Bisa menggunakan Ya/Tidak atau 1/0. Jika password sementara dibuat otomatis, nilainya otomatis Ya.</span></li>
                    <li class="flex gap-2"><span class="text-slate-400">•</span><span><strong>Alasan Nonaktif:</strong> opsional jika status bukan Nonaktif; wajib diisi ketika menonaktifkan user yang belum memiliki alasan nonaktif.</span></li>
                    <li class="flex gap-2"><span class="text-slate-400">•</span><span>Untuk memperbarui user lama, gunakan NIK yang sudah terdaftar. Baris dengan NIK baru akan diproses sebagai user baru.</span></li>
                </ul>
            </div>
        </details>
    @endif

    {{-- ============================================ --}}
    {{-- DAFTAR USER                                   --}}
    {{-- ============================================ --}}
    <section data-reveal class="{{ $card }} overflow-hidden">

        {{-- Toolbar pencarian & filter (satu baris, tinggi sama) --}}
        <form method="GET" action="{{ route('master.users.index') }}" class="border-b border-slate-100 p-4 sm:p-6">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_220px_180px_auto]">

                {{-- PENCARIAN --}}
                <div class="relative md:col-span-2 xl:col-span-1">
                    <i data-lucide="search" class="{{ $ico }}"></i>
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari NIK, nama, email, telepon, kota, atau role..."
                        autocomplete="off"
                        class="{{ $in }} pl-11 pr-4"
                    >
                </div>

                {{-- FILTER ROLE --}}
                <div class="relative">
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

                {{-- FILTER STATUS --}}
                <div class="relative">
                    <i data-lucide="activity" class="{{ $ico }} z-10"></i>
                    <select name="status" class="{{ $in }} appearance-none pl-11 pr-10">
                        <option value="">Semua Status</option>
                        <option value="aktif" {{ $status === 'aktif' ? 'selected' : '' }}>Aktif</option>
                        <option value="nonaktif" {{ $status === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                    <i data-lucide="chevron-down" class="pointer-events-none absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                </div>

                {{-- TOMBOL --}}
                <div class="flex gap-2 md:col-span-2 xl:col-span-1">
                    <button
                        type="submit"
                        class="inline-flex h-11 flex-1 items-center justify-center gap-2 rounded-2xl bg-slate-900 px-5 text-sm font-semibold text-white transition hover:bg-slate-800 xl:flex-none"
                    >
                        <i data-lucide="search" class="h-4 w-4"></i>
                        <span>Cari</span>
                    </button>

                    @if($hasFilter)
                        <a
                            href="{{ route('master.users.index') }}"
                            class="inline-flex h-11 flex-1 items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 xl:flex-none"
                        >
                            <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                            <span>Reset</span>
                        </a>
                    @endif
                </div>
            </div>

            {{-- Ringkasan hasil --}}
            <div class="mt-3 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                <span>
                    Menampilkan <strong class="text-slate-700">{{ $users->count() }}</strong> dari
                    <strong class="text-slate-700">{{ $users->total() }}</strong> user
                </span>

                @if($hasFilter)
                    <span class="text-slate-300">•</span>
                    @if($search !== '')
                        <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 font-medium text-slate-600">
                            <i data-lucide="search" class="h-3 w-3"></i> "{{ $search }}"
                        </span>
                    @endif
                    @if($roleId !== null && $roleId !== '')
                        <span class="inline-flex items-center gap-1 rounded-full bg-blue-50 px-2.5 py-1 font-medium text-blue-700">
                            <i data-lucide="key-round" class="h-3 w-3"></i>
                            {{ optional($roles->firstWhere('id_role', (int) $roleId))->nama_role ?? 'Role' }}
                        </span>
                    @endif
                    @if($status !== null && $status !== '')
                        <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 font-medium {{ $status === 'aktif' ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700' }}">
                            <i data-lucide="activity" class="h-3 w-3"></i> {{ ucfirst($status) }}
                        </span>
                    @endif
                @endif
            </div>
        </form>

        {{-- ========================================== --}}
        {{-- TABEL (layar besar)                         --}}
        {{-- Kolom digabung supaya tidak perlu scroll    --}}
        {{-- ========================================== --}}
        <div class="hidden overflow-x-auto lg:block">
            <table class="table-standard w-full text-sm">
                <thead class="bg-slate-50/80">
                    <tr>
                        <th class="{{ $th }} pl-6">Pengguna</th>
                        <th class="{{ $th }}">Role</th>
                        <th class="{{ $th }}">Kontak &amp; Profil</th>
                        <th class="{{ $th }}">Masa Kerja</th>
                        <th class="{{ $th }}">Status</th>
                        <th class="{{ $th }} pr-6 text-right">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse($users as $user)
                        <tr class="transition hover:bg-slate-50/70">

                            {{-- PENGGUNA: avatar + nama + NIK + email --}}
                            <td class="py-3.5 pl-6 pr-4 align-middle">
                                <div class="flex min-w-0 items-center gap-3">
                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900 text-sm font-bold text-brand-300">
                                        {{ strtoupper(substr($user->nama_user ?? '?', 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-slate-900">{{ $user->nama_user }}</p>
                                        <p class="mt-0.5 flex min-w-0 items-center gap-2 text-xs text-slate-500">
                                            <span class="shrink-0 rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] font-semibold text-slate-700">{{ $user->nik }}</span>
                                            <span class="truncate">{{ $user->email ?: '-' }}</span>
                                        </p>
                                    </div>
                                </div>
                            </td>

                            {{-- ROLE --}}
                            <td class="px-4 py-3.5 align-middle">
                                @if($user->role)
                                    <span class="inline-flex items-center whitespace-nowrap rounded-full bg-blue-50 px-2.5 py-1 text-[11px] font-semibold text-blue-700">
                                        {{ $user->role->nama_role }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center whitespace-nowrap rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-700">
                                        Belum ditentukan
                                    </span>
                                @endif
                            </td>

                            {{-- KONTAK & PROFIL: telepon + kota/tanggal lahir --}}
                            <td class="px-4 py-3.5 align-middle">
                                <p class="flex items-center gap-1.5 whitespace-nowrap text-slate-700">
                                    <i data-lucide="phone" class="h-3.5 w-3.5 text-slate-400"></i>
                                    {{ $user->nomor_telepon ?: '-' }}
                                </p>
                                <p class="mt-0.5 flex items-center gap-1.5 whitespace-nowrap text-xs text-slate-500">
                                    <i data-lucide="cake" class="h-3.5 w-3.5 text-slate-400"></i>
                                    {{ $user->kota_lahir ?: '-' }}
                                    @if($user->tanggal_lahir)
                                        <span class="text-slate-300">·</span> {{ $user->tanggal_lahir->format('d-m-Y') }}
                                    @endif
                                </p>
                            </td>

                            {{-- MASA KERJA: masuk → keluar --}}
                            <td class="px-4 py-3.5 align-middle">
                                <div class="flex items-center gap-2 whitespace-nowrap text-xs">
                                    <div>
                                        <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Masuk</p>
                                        <p class="font-medium text-slate-700">{{ $user->tanggal_join ? $user->tanggal_join->format('d-m-Y') : '-' }}</p>
                                    </div>
                                    <i data-lucide="arrow-right" class="h-3.5 w-3.5 shrink-0 text-slate-300"></i>
                                    <div>
                                        <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Keluar</p>
                                        <p class="font-medium text-slate-700">{{ $user->tanggal_berakhir_join ? $user->tanggal_berakhir_join->format('d-m-Y') : '-' }}</p>
                                    </div>
                                </div>
                            </td>

                            {{-- STATUS --}}
                            <td class="px-4 py-3.5 align-middle">
                                @if($user->status_aktif)
                                    <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-green-50 px-2.5 py-1 text-[11px] font-semibold text-green-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-red-50 px-2.5 py-1 text-[11px] font-semibold text-red-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>
                                        Nonaktif
                                    </span>
                                @endif
                            </td>

                            {{-- AKSI --}}
                            <td class="py-3.5 pl-4 pr-6 text-right align-middle">
                                @if($canUpdate)
                                    <a
                                        href="{{ route('master.users.edit', $user) }}"
                                        class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-slate-800"
                                    >
                                        <i data-lucide="settings-2" class="h-3.5 w-3.5"></i>
                                        <span>Kelola</span>
                                    </a>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-16 text-center">
                                <div class="flex flex-col items-center gap-2 text-slate-400">
                                    <span class="flex h-16 w-16 items-center justify-center rounded-3xl bg-slate-50">
                                        <i data-lucide="users" class="h-8 w-8"></i>
                                    </span>
                                    <p class="text-sm">{{ $hasFilter ? 'Tidak ditemukan user sesuai filter.' : 'Belum ada data user.' }}</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- ========================================== --}}
        {{-- KARTU (HP & tablet)                         --}}
        {{-- ========================================== --}}
        <div class="divide-y divide-slate-100 lg:hidden">
            @forelse($users as $user)
                <article class="p-4 sm:px-6">
                    <div class="flex items-start gap-3">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-900 text-sm font-bold text-brand-300">
                            {{ strtoupper(substr($user->nama_user ?? '?', 0, 1)) }}
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-slate-900">{{ $user->nama_user }}</p>
                                    <p class="mt-0.5 flex min-w-0 items-center gap-2 text-xs text-slate-500">
                                        <span class="shrink-0 rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] font-semibold text-slate-700">{{ $user->nik }}</span>
                                        <span class="truncate">{{ $user->email ?: '-' }}</span>
                                    </p>
                                </div>

                                @if($user->status_aktif)
                                    <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-green-50 px-2.5 py-1 text-[11px] font-semibold text-green-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span> Aktif
                                    </span>
                                @else
                                    <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-red-50 px-2.5 py-1 text-[11px] font-semibold text-red-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span> Nonaktif
                                    </span>
                                @endif
                            </div>

                            <div class="mt-2.5 flex flex-wrap items-center gap-2">
                                @if($user->role)
                                    <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-1 text-[11px] font-semibold text-blue-700">{{ $user->role->nama_role }}</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-700">Belum ditentukan</span>
                                @endif
                            </div>

                            <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-2 rounded-2xl bg-slate-50 p-3 text-xs">
                                <div>
                                    <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Telepon</dt>
                                    <dd class="mt-0.5 font-medium text-slate-700">{{ $user->nomor_telepon ?: '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Kota / Tgl Lahir</dt>
                                    <dd class="mt-0.5 font-medium text-slate-700">
                                        {{ $user->kota_lahir ?: '-' }}@if($user->tanggal_lahir), {{ $user->tanggal_lahir->format('d-m-Y') }}@endif
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Tanggal Masuk</dt>
                                    <dd class="mt-0.5 font-medium text-slate-700">{{ $user->tanggal_join ? $user->tanggal_join->format('d-m-Y') : '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Tanggal Keluar</dt>
                                    <dd class="mt-0.5 font-medium text-slate-700">{{ $user->tanggal_berakhir_join ? $user->tanggal_berakhir_join->format('d-m-Y') : '-' }}</dd>
                                </div>
                            </dl>

                            @if($canUpdate)
                                <a
                                    href="{{ route('master.users.edit', $user) }}"
                                    class="mt-3 inline-flex h-10 w-full items-center justify-center gap-2 rounded-xl bg-slate-900 text-sm font-semibold text-white transition hover:bg-slate-800"
                                >
                                    <i data-lucide="settings-2" class="h-4 w-4"></i>
                                    <span>Kelola User</span>
                                </a>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="flex flex-col items-center gap-2 px-6 py-14 text-center text-slate-400">
                    <span class="flex h-16 w-16 items-center justify-center rounded-3xl bg-slate-50">
                        <i data-lucide="users" class="h-8 w-8"></i>
                    </span>
                    <p class="text-sm">{{ $hasFilter ? 'Tidak ditemukan user sesuai filter.' : 'Belum ada data user.' }}</p>
                </div>
            @endforelse
        </div>

        {{-- ============================================ --}}
        {{-- PAGINATION (Sebelumnya, Angka, Berikutnya)    --}}
        {{-- ============================================ --}}
        @if($users->hasPages())
            <div class="flex flex-col gap-4 border-t border-slate-100 bg-slate-50/50 p-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">

                {{-- INFORMASI JUMLAH USER --}}
                <p class="text-xs text-slate-500">
                    Menampilkan
                    <span class="font-semibold text-slate-700">{{ $users->firstItem() ?? 0 }}</span>
                    sampai
                    <span class="font-semibold text-slate-700">{{ $users->lastItem() ?? 0 }}</span>
                    dari
                    <span class="font-semibold text-slate-700">{{ $users->total() }}</span>
                    user
                </p>

                {{-- NAVIGASI HALAMAN --}}
                <nav aria-label="Navigasi halaman user" class="flex flex-wrap items-center gap-1.5">

                    {{-- Tombol Sebelumnya --}}
                    @if($users->onFirstPage())
                        <span class="inline-flex cursor-not-allowed items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400 opacity-70">
                            <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            <span class="hidden sm:inline">Sebelumnya</span>
                        </span>
                    @else
                        <a href="{{ $users->previousPageUrl() }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                            <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            <span class="hidden sm:inline">Sebelumnya</span>
                        </a>
                    @endif

                    {{-- Deretan Angka Halaman --}}
                    @foreach ($users->getUrlRange(1, $users->lastPage()) as $page => $url)
                        @if ($page == $users->currentPage())
                            <span class="inline-flex min-w-[36px] items-center justify-center rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="inline-flex min-w-[36px] items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">{{ $page }}</a>
                        @endif
                    @endforeach

                    {{-- Tombol Berikutnya --}}
                    @if($users->hasMorePages())
                        <a href="{{ $users->nextPageUrl() }}" class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-800">
                            <span class="hidden sm:inline">Berikutnya</span>
                            <i data-lucide="chevron-right" class="h-4 w-4"></i>
                        </a>
                    @else
                        <span class="inline-flex cursor-not-allowed items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400 opacity-70">
                            <span class="hidden sm:inline">Berikutnya</span>
                            <i data-lucide="chevron-right" class="h-4 w-4"></i>
                        </span>
                    @endif

                </nav>
            </div>
        @endif

    </section>

</div>
@endsection


@push('scripts')
    @include('partials.motion')

    {{-- JAVASCRIPT SALIN PASSWORD --}}
    <script>
    document.addEventListener('DOMContentLoaded', function () {

        /**
         * Menyalin teks ke clipboard.
         * Fallback digunakan apabila Clipboard API tidak tersedia.
         */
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

        /**
         * Salin satu password sementara.
         */
        document.querySelectorAll('.copy-password').forEach(function (button) {
            button.addEventListener('click', async function () {
                const password = this.dataset.password || '';
                const berhasil = await copyText(password);

                if (!berhasil) {
                    alert('Password gagal disalin.');
                    return;
                }

                const originalHTML = this.innerHTML;

                this.innerHTML =
                    '<i data-lucide="check" class="w-3 h-3"></i>' +
                    '<span>Tersalin</span>';

                this.disabled = true;

                if (window.lucide) {
                    window.lucide.createIcons();
                }

                setTimeout(() => {
                    this.innerHTML = originalHTML;
                    this.disabled = false;

                    if (window.lucide) {
                        window.lucide.createIcons();
                    }
                }, 1500);
            });
        });

        /**
         * Salin semua NIK, nama user, dan password.
         */
        const copyAllButton = document.getElementById('copy-all-passwords');

        if (copyAllButton) {
            copyAllButton.addEventListener('click', async function () {
                const rows = document.querySelectorAll('.temporary-password');
                const lines = [];

                rows.forEach(function (element) {
                    const password = element.dataset.password || '';
                    const row = element.closest('tr');

                    if (!row) {
                        return;
                    }

                    const nik =
                        row.querySelector('td:nth-child(1)')
                            ?.innerText.trim() ?? '-';

                    const nama =
                        row.querySelector('td:nth-child(2)')
                            ?.innerText.trim() ?? '-';

                    lines.push(
                        'NIK: ' + nik +
                        ' | Nama: ' + nama +
                        ' | Password: ' + password
                    );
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

                this.innerHTML =
                    '<i data-lucide="check" class="w-3.5 h-3.5"></i>' +
                    '<span>Semua Tersalin</span>';

                this.disabled = true;

                if (window.lucide) {
                    window.lucide.createIcons();
                }

                setTimeout(() => {
                    this.innerHTML = originalHTML;
                    this.disabled = false;

                    if (window.lucide) {
                        window.lucide.createIcons();
                    }
                }, 1800);
            });
        }

    });
    </script>
@endpush