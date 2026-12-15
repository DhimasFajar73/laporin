@extends('layouts.app')

@section('title', 'Arsip User')
@section('heading', 'Arsip User')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')

@php
    $card = 'rounded-3xl border border-slate-200/70 bg-white shadow-sm';
    $th = 'whitespace-nowrap px-3 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500';
@endphp

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- HERO --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-amber-50/60 p-5 shadow-sm sm:p-8 lg:p-10">

        <div data-parallax="-40" class="pointer-events-none absolute -right-10 -top-16 h-56 w-56 rounded-full bg-amber-200/50 blur-3xl sm:h-72 sm:w-72"></div>
        <div data-parallax="30" class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-orange-200/40 blur-3xl sm:h-72 sm:w-72"></div>
        <div data-parallax="-20" class="pointer-events-none absolute left-10 top-10 h-32 w-32 rounded-full bg-blue-200/40 blur-2xl"></div>

        <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">

            <div class="max-w-2xl">

                <div data-reveal class="glass-chip inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 px-3 py-1.5 text-xs font-medium text-slate-600">
                    <i data-lucide="archive" class="h-3.5 w-3.5"></i>
                    {{ $users->total() }} user diarsipkan
                </div>

                <h2 data-split class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    Arsip User
                </h2>

                <p data-reveal class="mt-3 text-sm text-slate-500 sm:text-base">
                    Daftar seluruh user dari berbagai role yang telah diarsipkan.
                    User dapat dikembalikan ke daftar Master Users kapan saja.
                </p>

            </div>

            <a data-reveal
               href="{{ route('master.users.index') }}"
               class="inline-flex shrink-0 items-center justify-center gap-2 self-start rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-slate-900/15 transition hover:-translate-y-0.5 hover:bg-slate-800 lg:self-auto">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                <span>Kembali ke Master Users</span>
            </a>

        </div>
    </section>

    {{-- NOTIFIKASI BERHASIL --}}
    @if(session('success'))
        <div data-reveal class="flex items-start gap-3 rounded-2xl border border-green-200 bg-green-50 p-4 text-green-800">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-green-100">
                <i data-lucide="check-circle-2" class="h-5 w-5 text-green-600"></i>
            </span>

            <div>
                <p class="text-sm font-semibold">Berhasil</p>
                <p class="mt-1 text-sm text-green-700">{{ session('success') }}</p>
            </div>
        </div>
    @endif

    {{-- NOTIFIKASI ERROR --}}
    @if(session('error'))
        <div data-reveal class="flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 text-red-800">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-red-100">
                <i data-lucide="alert-circle" class="h-5 w-5 text-red-600"></i>
            </span>

            <div>
                <p class="text-sm font-semibold">Terjadi Kesalahan</p>
                <p class="mt-1 text-sm text-red-700">{{ session('error') }}</p>
            </div>
        </div>
    @endif

    {{-- NOTIFIKASI VALIDASI --}}
    @if($errors->any())
        <div data-reveal class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <p class="mb-2 font-semibold">Tidak dapat memproses permintaan:</p>
            <ul class="list-inside list-disc space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- INFORMASI ARSIP --}}
    <section data-reveal class="rounded-3xl border border-amber-200 bg-amber-50 p-4 sm:p-5">

        <div class="flex items-start gap-3">

            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-amber-100">
                <i data-lucide="info" class="h-5 w-5 text-amber-600"></i>
            </span>

            <div>
                <h3 class="text-sm font-bold text-amber-900">
                    Informasi Arsip User
                </h3>

                <p class="mt-1 text-sm leading-relaxed text-amber-800">
                    User yang berada di halaman ini telah diarsipkan menggunakan mekanisme soft delete.
                    Data user tidak dihapus secara permanen. Gunakan tombol
                    <strong>Kembalikan</strong> untuk mengembalikan data ke daftar Master Users.
                </p>

                <p class="mt-2 text-xs text-amber-700">
                    Mengembalikan user tidak otomatis mengubah statusnya menjadi Aktif.
                    Status user tetap Nonaktif setelah dikembalikan.
                </p>
            </div>

        </div>
    </section>

    {{-- TABEL ARSIP --}}
    <section data-reveal class="{{ $card }}">

        <div class="p-4 sm:p-6">

            <div class="mb-5 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">

                <div>
                    <h3 class="text-base font-bold text-slate-900">
                        Daftar User Diarsipkan
                    </h3>

                    <p class="mt-1 text-xs text-slate-500">
                        Data seluruh role yang telah masuk ke arsip.
                    </p>
                </div>

                <span class="inline-flex w-fit items-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-700">
                    <i data-lucide="archive" class="h-4 w-4"></i>
                    {{ $users->total() }} Data Arsip
                </span>

            </div>

            <div class="-mx-4 overflow-x-auto border-t border-slate-100 sm:mx-0">

                <table class="table-standard w-full min-w-[950px] text-sm">

                    <thead class="bg-slate-50">
                        <tr>
                            <th class="{{ $th }}">NIK</th>
                            <th class="{{ $th }}">Nama User</th>
                            <th class="{{ $th }}">Email</th>
                            <th class="{{ $th }}">Role</th>
                            <th class="{{ $th }}">Tanggal Nonaktif</th>
                            <th class="{{ $th }}">Tanggal Diarsipkan</th>
                            <th class="{{ $th }}">Status</th>
                            <th class="{{ $th }} text-right">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($users as $user)

                            <tr class="border-t border-slate-100 transition hover:bg-slate-50/60">

                                {{-- NIK --}}
                                <td class="whitespace-nowrap px-3 py-3 align-middle">
                                    <strong class="text-slate-900">
                                        {{ $user->nik ?: '-' }}
                                    </strong>
                                </td>

                                {{-- NAMA USER --}}
                                <td class="px-3 py-3 align-middle">
                                    <div class="flex min-w-0 items-center gap-2">

                                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-slate-900 text-xs font-semibold text-brand-300">
                                            {{ strtoupper(substr($user->nama_user ?? '?', 0, 1)) }}
                                        </div>

                                        <span class="truncate font-medium text-slate-800">
                                            {{ $user->nama_user }}
                                        </span>

                                    </div>
                                </td>

                                {{-- EMAIL --}}
                                <td class="px-3 py-3 align-middle text-slate-600">
                                    {{ $user->email ?: '-' }}
                                </td>

                                {{-- ROLE --}}
                                <td class="px-3 py-3 align-middle">
                                    <span class="inline-flex items-center whitespace-nowrap rounded-full bg-blue-50 px-2.5 py-1 text-[10px] font-semibold text-blue-700">
                                        {{ $user->role->nama_role ?? 'Belum ditentukan' }}
                                    </span>
                                </td>

                                {{-- TANGGAL NONAKTIF --}}
                                <td class="whitespace-nowrap px-3 py-3 align-middle text-slate-600">
                                    {{ $user->tanggal_nonaktif ? \Carbon\Carbon::parse($user->tanggal_nonaktif)->format('d-m-Y') : '-' }}
                                </td>

                                {{-- TANGGAL DIARSIPKAN --}}
                                <td class="whitespace-nowrap px-3 py-3 align-middle text-slate-600">
                                    {{ $user->deleted_at ? $user->deleted_at->format('d-m-Y H:i') : '-' }}
                                </td>

                                {{-- STATUS --}}
                                <td class="px-3 py-3 align-middle">
                                    <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-red-50 px-2.5 py-1 text-[10px] font-semibold text-red-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>
                                        Diarsipkan
                                    </span>
                                </td>

                                {{-- AKSI --}}
                                <td class="px-3 py-3 text-right align-middle">

                                    @if(auth()->user()->hasPermission('user.update'))

                                        <form action="{{ route('master.users.restore', $user->id_user) }}"
                                              method="POST"
                                              class="inline-block"
                                              onsubmit="return confirm('Kembalikan user ini ke daftar Master Users?');">

                                            @csrf
                                            @method('PUT')

                                            <button type="submit"
                                                    title="Kembalikan User"
                                                    style="display: inline-flex !important; visibility: visible !important; opacity: 1 !important; position: relative; z-index: 10; background-color: #16a34a; color: #ffffff;"
                                                    class="items-center justify-center gap-2 rounded-xl border border-green-700 px-4 py-2 text-xs font-bold shadow-sm transition hover:bg-green-700">

                                                <i data-lucide="undo-2"
                                                   class="h-4 w-4 shrink-0"></i>

                                                <span class="whitespace-nowrap">
                                                    Kembalikan
                                                </span>

                                            </button>

                                        </form>

                                    @else

                                        <span class="text-xs text-slate-400">-</span>

                                    @endif

                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="8" class="py-16 text-center">

                                    <div class="flex flex-col items-center gap-3 text-slate-400">

                                        <span class="flex h-20 w-20 items-center justify-center rounded-3xl bg-slate-50">
                                            <i data-lucide="archive-x" class="h-9 w-9"></i>
                                        </span>

                                        <div>
                                            <p class="text-sm font-semibold text-slate-600">
                                                Belum Ada User di Arsip
                                            </p>

                                            <p class="mt-1 text-xs text-slate-400">
                                                User yang diarsipkan akan muncul di halaman ini.
                                            </p>
                                        </div>

                                        <a href="{{ route('master.users.index') }}"
                                           class="mt-2 inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
                                            Kembali ke Master Users
                                        </a>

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
                        user diarsipkan
                    </p>

                    <nav aria-label="Navigasi halaman arsip user" class="flex flex-wrap items-center gap-2">

                        {{-- SEBELUMNYA --}}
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

                        {{-- NOMOR HALAMAN --}}
                        <div class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-1.5">

                            <span class="text-xs text-slate-500">Hal</span>

                            <input type="number"
                                   id="archive-page-input"
                                   value="{{ $users->currentPage() }}"
                                   min="1"
                                   max="{{ $users->lastPage() }}"
                                   onkeypress="if(event.key === 'Enter') { event.preventDefault(); goToArchivePage(this.value, {{ $users->lastPage() }}); }"
                                   class="w-12 border-0 bg-transparent p-0 text-center text-xs font-bold text-slate-900 focus:outline-none focus:ring-0 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">

                            <span class="text-xs text-slate-500">
                                dari {{ $users->lastPage() }}
                            </span>

                            <button type="button"
                                    onclick="goToArchivePage(document.getElementById('archive-page-input').value, {{ $users->lastPage() }})"
                                    class="ml-1 rounded-lg bg-slate-100 p-1 text-slate-600 transition hover:bg-slate-200 hover:text-slate-900">
                                <i data-lucide="corner-down-left" class="h-3 w-3"></i>
                            </button>

                        </div>

                        {{-- BERIKUTNYA --}}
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

    {{-- SCRIPT PAGINATION --}}
    <script>
        function goToArchivePage(page, maxPage) {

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
