@extends('layouts.app')

@section('title', 'Master Users')
@section('heading', 'Master Users')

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
@endphp

{{-- ============================================ --}}
{{-- PAGE HEADER --}}
{{-- ============================================ --}}
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5 sm:mb-6">
    <div>
        <h2 class="text-xl sm:text-2xl font-bold text-slate-900">
            Master Users
        </h2>
        <p class="text-sm text-slate-500 mt-1">
            Kelola data pengguna, pencarian, import, dan export data user.
        </p>
    </div>

    @if(auth()->user()->hasPermission('user.create'))
        <a
            href="{{ route('master.users.create') }}"
            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition shrink-0"
        >
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah User</span>
        </a>
    @endif
</div>

{{-- ============================================ --}}
{{-- PASSWORD SEMENTARA USER BARU --}}
{{-- ============================================ --}}
@if($passwordRows->isNotEmpty())
    <div class="mb-5 p-4 sm:p-5 rounded-2xl bg-amber-50 border border-amber-200">

        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 mb-4">
            <div>
                <strong class="text-base font-bold text-amber-900">
                    Password Sementara User Baru
                </strong>

                <p class="text-sm text-amber-700 mt-1">
                    Password ini dibuat otomatis untuk user baru yang kolom Password-nya
                    dikosongkan saat import Excel. Simpan atau salin password ini dan
                    berikan kepada user terkait.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">

                {{-- Salin semua password --}}
                <button
                    type="button"
                    id="copy-all-passwords"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white border border-amber-300 text-xs font-semibold text-amber-800 hover:bg-amber-100 transition"
                >
                    <i data-lucide="copy" class="w-3.5 h-3.5"></i>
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
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white border border-amber-300 text-xs font-semibold text-red-600 hover:bg-red-50 transition"
                    >
                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        <span>Hapus</span>
                    </button>
                </form>
            </div>
        </div>

        {{-- TABEL PASSWORD SEMENTARA --}}
        <div class="overflow-x-auto rounded-xl bg-white border border-amber-200">
            <table class="w-full text-sm">
                <thead class="bg-amber-50">
                    <tr>
                        <th class="text-left py-3 px-4 text-[10px] font-semibold uppercase tracking-wider text-amber-700 whitespace-nowrap">
                            NIK
                        </th>
                        <th class="text-left py-3 px-4 text-[10px] font-semibold uppercase tracking-wider text-amber-700 whitespace-nowrap">
                            Nama User
                        </th>
                        <th class="text-left py-3 px-4 text-[10px] font-semibold uppercase tracking-wider text-amber-700 whitespace-nowrap">
                            Password Sementara
                        </th>
                        <th class="text-right py-3 px-4 text-[10px] font-semibold uppercase tracking-wider text-amber-700 whitespace-nowrap">
                            Aksi
                        </th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($passwordRows as $temporary)
                        <tr class="border-t border-amber-100">

                            {{-- NIK --}}
                            <td class="py-3 px-4 align-middle">
                                <strong class="text-slate-900 whitespace-nowrap">
                                    {{ $temporary['nik'] ?? '-' }}
                                </strong>
                            </td>

                            {{-- NAMA USER --}}
                            <td class="py-3 px-4 align-middle">
                                <span class="text-slate-800 font-medium whitespace-nowrap">
                                    {{ $temporary['nama_user'] ?? '-' }}
                                </span>
                            </td>

                            {{-- PASSWORD SEMENTARA --}}
                            <td class="py-3 px-4 align-middle">
                                <code
                                    class="temporary-password inline-block px-3 py-1.5 rounded-lg bg-slate-100 text-slate-900 text-sm font-mono"
                                    data-password="{{ $temporary['password'] ?? '' }}"
                                >{{ $temporary['password'] ?? '' }}</code>
                            </td>

                            {{-- AKSI --}}
                            <td class="py-3 px-4 align-middle text-right">
                                <button
                                    type="button"
                                    class="copy-password inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 transition"
                                    data-password="{{ $temporary['password'] ?? '' }}"
                                >
                                    <i data-lucide="copy" class="w-3 h-3"></i>
                                    <span>Salin</span>
                                </button>
                            </td>

                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <p class="text-xs text-amber-700 mt-3 leading-relaxed">
            Daftar password tersimpan mengikuti mekanisme penyimpanan password sementara
            di aplikasi. Setelah password diberikan kepada user atau tidak lagi diperlukan,
            gunakan tombol <strong>Hapus</strong>.
        </p>

    </div>
@endif

{{-- ============================================ --}}
{{-- MAIN CARD --}}
{{-- ============================================ --}}
<div class="rounded-2xl bg-white border border-slate-200">
    <div class="p-4 sm:p-5">

        {{-- ============================================ --}}
        {{-- TOOLBAR: EXPORT DAN IMPORT --}}
        {{-- ============================================ --}}
        <div class="flex flex-col sm:flex-row sm:items-center gap-3 sm:gap-4 mb-5">

            {{-- EXPORT EXCEL --}}
            @if(auth()->user()->hasPermission('user.read'))
                <a
                    href="{{ route('master.users.export', request()->query()) }}"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition shrink-0"
                >
                    <i data-lucide="download" class="w-4 h-4"></i>
                    <span>Export Excel</span>
                </a>
            @endif

            {{-- IMPORT EXCEL --}}
            @if(auth()->user()->hasPermission('user.update'))
                <form
                    action="{{ route('master.users.import') }}"
                    method="POST"
                    enctype="multipart/form-data"
                    class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 flex-1"
                >
                    @csrf

                    <label class="flex-1 flex items-center gap-2 px-3 py-2.5 rounded-xl border border-dashed border-slate-300 bg-slate-50 cursor-pointer hover:border-slate-400 hover:bg-slate-100 transition">
                        <i data-lucide="file-up" class="w-4 h-4 text-slate-400 shrink-0"></i>

                        <input
                            type="file"
                            name="file"
                            accept=".xlsx,.xls,.csv"
                            required
                            class="text-xs text-slate-600 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-900 file:text-white hover:file:bg-slate-800 file:cursor-pointer cursor-pointer w-full"
                        >
                    </label>

                    <button
                        type="submit"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition shrink-0"
                    >
                        <i data-lucide="upload" class="w-4 h-4"></i>
                        <span>Import Excel</span>
                    </button>
                </form>
            @endif

        </div>

        {{-- ============================================ --}}
        {{-- INFORMASI FORMAT EXCEL --}}
        {{-- ============================================ --}}
        <details class="mb-5 rounded-xl bg-slate-50 border border-slate-200 overflow-hidden group">
            <summary class="flex items-center justify-between gap-3 px-4 py-3 cursor-pointer hover:bg-slate-100 transition">
                <div class="flex items-center gap-2">
                    <i data-lucide="info" class="w-4 h-4 text-slate-500"></i>
                    <span class="text-sm font-semibold text-slate-700">
                        Panduan Format Excel User
                    </span>
                </div>

                <i
                    data-lucide="chevron-down"
                    class="w-4 h-4 text-slate-400 group-open:rotate-180 transition-transform"
                ></i>
            </summary>

            <div class="px-4 pb-4 border-t border-slate-200 pt-3">

                {{-- NAMA KOLOM --}}
                <div class="p-3 rounded-lg bg-white border border-slate-100 mb-3">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2">
                        Nama kolom Excel
                    </p>

                    <p class="text-xs text-slate-700 leading-relaxed font-mono break-words">
                        NIK | Nama User | Email | Role | Nomor Telepon | Tanggal Lahir |
                        Kota Lahir | Password | Wajib Ganti Password | Tanggal Join |
                        Tanggal Keluar | Status | Alasan Nonaktif
                    </p>
                </div>

                <ul class="text-xs text-slate-600 space-y-2 leading-relaxed">

                    <li class="flex gap-2">
                        <span class="text-slate-400">•</span>
                        <span>
                            <strong>Nama User:</strong>
                            wajib diisi untuk setiap baris user yang akan diimpor.
                        </span>
                    </li>

                    <li class="flex gap-2">
                        <span class="text-slate-400">•</span>
                        <span>
                            <strong>Role:</strong>
                            wajib untuk user baru dan harus sama dengan nama role yang
                            sudah terdaftar. Jika NIK cocok dengan user lama dan Role
                            dikosongkan, role yang lama dipertahankan.
                        </span>
                    </li>

                    <li class="flex gap-2">
                        <span class="text-slate-400">•</span>
                        <span>
                            <strong>NIK:</strong>
                            boleh dikosongkan, diisi
                            <code class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700">EPE</code>
                            sebagai penanda lama, atau diisi sama dengan prefix Pengaturan
                            NIK. Sistem akan membuat NIK otomatis berdasarkan prefix dan
                            jumlah digit yang dikonfigurasi. NIK lain yang diisi akan
                            dipakai sebagai NIK user.
                        </span>
                    </li>

                    <li class="flex gap-2">
                        <span class="text-slate-400">•</span>
                        <span>
                            <strong>Password:</strong>
                            opsional. Untuk user baru, jika dikosongkan sistem membuat
                            password sementara otomatis dan menandai user agar wajib
                            mengganti password. Untuk user lama, jika dikosongkan password
                            lama tetap dipakai.
                        </span>
                    </li>

                    <li class="flex gap-2">
                        <span class="text-slate-400">•</span>
                        <span>
                            <strong>Email, Nomor Telepon, Tanggal Lahir, dan Kota Lahir:</strong>
                            opsional. Jika dikosongkan pada user lama, nilai yang tersimpan
                            tidak dihapus.
                        </span>
                    </li>

                    <li class="flex gap-2">
                        <span class="text-slate-400">•</span>
                        <span>
                            <strong>Tanggal Join dan Tanggal Keluar:</strong>
                            opsional. Format tanggal yang disarankan adalah
                            <code class="px-1 py-0.5 rounded bg-slate-100">YYYY-MM-DD</code>,
                            misalnya
                            <code class="px-1 py-0.5 rounded bg-slate-100">2026-10-11</code>.
                            Tanggal keluar tidak boleh lebih awal dari tanggal join.
                        </span>
                    </li>

                    <li class="flex gap-2">
                        <span class="text-slate-400">•</span>
                        <span>
                            <strong>Status:</strong>
                            boleh dikosongkan. User baru akan Aktif secara default,
                            sedangkan status user lama dipertahankan. Nilai yang didukung
                            antara lain Aktif/Nonaktif atau 1/0. Jika status Nonaktif,
                            kolom Alasan Nonaktif wajib diisi kecuali user lama sudah
                            mempunyai alasan.
                        </span>
                    </li>

                    <li class="flex gap-2">
                        <span class="text-slate-400">•</span>
                        <span>
                            <strong>Wajib Ganti Password:</strong>
                            opsional. Bisa menggunakan Ya/Tidak atau 1/0. Jika password
                            sementara dibuat otomatis, nilainya otomatis Ya.
                        </span>
                    </li>

                    <li class="flex gap-2">
                        <span class="text-slate-400">•</span>
                        <span>
                            <strong>Alasan Nonaktif:</strong>
                            opsional jika status bukan Nonaktif; wajib diisi ketika
                            menonaktifkan user yang belum memiliki alasan nonaktif.
                        </span>
                    </li>

                    <li class="flex gap-2">
                        <span class="text-slate-400">•</span>
                        <span>
                            Untuk memperbarui user lama, gunakan NIK yang sudah terdaftar.
                            Baris dengan NIK baru akan diproses sebagai user baru.
                        </span>
                    </li>

                    <li class="flex gap-2">
                        <span class="text-slate-400">•</span>
                        <span>
                            Password tidak ditampilkan saat Export Excel demi keamanan.
                        </span>
                    </li>

                </ul>
            </div>
        </details>

        {{-- ============================================ --}}
        {{-- SEARCH DAN FILTER --}}
        {{-- ============================================ --}}
        <form
            method="GET"
            action="{{ route('master.users.index') }}"
            class="mb-5"
        >
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">

                {{-- PENCARIAN --}}
                <div class="relative lg:col-span-2">
                    <i
                        data-lucide="search"
                        class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"
                    ></i>

                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari NIK, nama, email, telepon, kota, atau role..."
                        autocomplete="off"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition"
                    >
                </div>

                {{-- FILTER ROLE --}}
                <div class="relative">
                    <i
                        data-lucide="key-round"
                        class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none z-10"
                    ></i>

                    <select
                        name="role_id"
                        class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition appearance-none"
                    >
                        <option value="">Semua Role</option>

                        @foreach($roles as $role)
                            <option
                                value="{{ $role->id_role }}"
                                {{ (string) $roleId === (string) $role->id_role ? 'selected' : '' }}
                            >
                                {{ $role->nama_role }}
                            </option>
                        @endforeach
                    </select>
                    <i data-lucide="chevron-down" class="absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                </div>

                {{-- FILTER STATUS --}}
                <div class="relative">
                    <i
                        data-lucide="activity"
                        class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none z-10"
                    ></i>

                    <select
                        name="status"
                        class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition appearance-none"
                    >
                        <option value="">Semua Status</option>

                        <option
                            value="aktif"
                            {{ $status === 'aktif' ? 'selected' : '' }}
                        >
                            Aktif
                        </option>

                        <option
                            value="nonaktif"
                            {{ $status === 'nonaktif' ? 'selected' : '' }}
                        >
                            Nonaktif
                        </option>
                    </select>
                    <i data-lucide="chevron-down" class="absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                </div>

            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 mt-3">

                <button
                    type="submit"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition"
                >
                    <i data-lucide="search" class="w-4 h-4"></i>
                    <span>Cari</span>
                </button>

                @if(
                    $search !== '' ||
                    ($roleId !== null && $roleId !== '') ||
                    ($status !== null && $status !== '')
                )
                    <a
                        href="{{ route('master.users.index') }}"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-semibold text-slate-600 hover:bg-slate-50 transition"
                    >
                        <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                        <span>Reset</span>
                    </a>
                @endif

            </div>
        </form>

        {{-- ============================================ --}}
        {{-- TABEL USER --}}
        {{-- ============================================ --}}
        <div class="overflow-x-auto -mx-4 sm:mx-0 border-t border-slate-100">
            <table class="w-full text-sm min-w-[1100px] sm:min-w-0">

                <thead class="bg-slate-50">
                    <tr>
                        <th class="text-left py-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                            NIK
                        </th>
                        <th class="text-left py-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                            Nama User
                        </th>
                        <th class="text-left py-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                            Email
                        </th>
                        <th class="text-left py-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                            Role
                        </th>
                        <th class="text-left py-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                            Telepon
                        </th>
                        <th class="text-left py-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                            Tanggal Lahir
                        </th>
                        <th class="text-left py-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                            Kota Lahir
                        </th>
                        <th class="text-left py-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                            Tanggal Masuk
                        </th>
                        <th class="text-left py-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                            Tanggal Keluar
                        </th>
                        <th class="text-left py-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                            Status
                        </th>
                        <th class="text-right py-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                            Aksi
                        </th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($users as $user)
                        <tr class="border-t border-slate-100 hover:bg-slate-50/60 transition">

                            {{-- NIK --}}
                            <td class="py-3 px-3 align-middle">
                                <strong class="text-slate-900 whitespace-nowrap">
                                    {{ $user->nik }}
                                </strong>
                            </td>

                            {{-- NAMA USER --}}
                            <td class="py-3 px-3 align-middle">
                                <div class="flex items-center gap-2 min-w-0">
                                    <div class="w-8 h-8 rounded-lg bg-slate-900 flex items-center justify-center text-brand-300 font-semibold text-xs shrink-0">
                                        {{ strtoupper(substr($user->nama_user ?? '?', 0, 1)) }}
                                    </div>

                                    <span class="text-slate-800 font-medium truncate">
                                        {{ $user->nama_user }}
                                    </span>
                                </div>
                            </td>

                            {{-- EMAIL --}}
                            <td class="py-3 px-3 align-middle text-slate-600">
                                {{ $user->email ?: '-' }}
                            </td>

                            {{-- ROLE --}}
                            <td class="py-3 px-3 align-middle">
                                @if($user->role)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-semibold bg-blue-50 text-blue-700 whitespace-nowrap">
                                        {{ $user->role->nama_role }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 whitespace-nowrap">
                                        Belum ditentukan
                                    </span>
                                @endif
                            </td>

                            {{-- TELEPON --}}
                            <td class="py-3 px-3 align-middle text-slate-600 whitespace-nowrap">
                                {{ $user->nomor_telepon ?: '-' }}
                            </td>

                            {{-- TANGGAL LAHIR --}}
                            <td class="py-3 px-3 align-middle text-slate-600 whitespace-nowrap">
                                {{ $user->tanggal_lahir ? $user->tanggal_lahir->format('d-m-Y') : '-' }}
                            </td>

                            {{-- KOTA LAHIR --}}
                            <td class="py-3 px-3 align-middle text-slate-600">
                                {{ $user->kota_lahir ?: '-' }}
                            </td>

                            {{-- TANGGAL JOIN --}}
                            <td class="py-3 px-3 align-middle text-slate-600 whitespace-nowrap">
                                {{ $user->tanggal_join ? $user->tanggal_join->format('d-m-Y') : '-' }}
                            </td>

                            {{-- TANGGAL KELUAR --}}
                            <td class="py-3 px-3 align-middle text-slate-600 whitespace-nowrap">
                                {{ $user->tanggal_berakhir_join ? $user->tanggal_berakhir_join->format('d-m-Y') : '-' }}
                            </td>

                            {{-- STATUS --}}
                            <td class="py-3 px-3 align-middle">
                                @if($user->status_aktif)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold bg-green-50 text-green-700 whitespace-nowrap">
                                        <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold bg-red-50 text-red-700 whitespace-nowrap">
                                        <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                        Nonaktif
                                    </span>
                                @endif
                            </td>

                            {{-- AKSI --}}
                            <td class="py-3 px-3 align-middle text-right">
                                @if(auth()->user()->hasPermission('user.update'))
                                    <a
                                        href="{{ route('master.users.edit', $user) }}"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-900 text-white hover:bg-slate-800 transition"
                                    >
                                        <i data-lucide="settings-2" class="w-3 h-3"></i>
                                        <span>Kelola</span>
                                    </a>
                                @else
                                    <span class="text-slate-400 text-xs">-</span>
                                @endif
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="py-12 text-center">
                                <div class="flex flex-col items-center gap-2 text-slate-400">
                                    <i data-lucide="users" class="w-10 h-10"></i>

                                    <p class="text-sm">
                                        @if(
                                            $search !== '' ||
                                            ($roleId !== null && $roleId !== '') ||
                                            ($status !== null && $status !== '')
                                        )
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

        {{-- ============================================ --}}
        {{-- PAGINATION (REVISI: Sebelumnya, Angka, Berikutnya) --}}
        {{-- ============================================ --}}
        @if($users->hasPages())
            <div class="mt-5 flex flex-col gap-4 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">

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
                            <span class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white min-w-[36px]">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $url }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 min-w-[36px]">
                                {{ $page }}
                            </a>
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

    </div>
</div>

{{-- ============================================ --}}
{{-- JAVASCRIPT SALIN PASSWORD --}}
{{-- ============================================ --}}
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

@endsection