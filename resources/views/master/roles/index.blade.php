@extends('layouts.app')

@section('title', 'Role & Hak Akses')
@section('heading', 'Role & Hak Akses')

@section('content')

{{-- ============================================ --}}
{{-- PAGE HEADER                                   --}}
{{-- ============================================ --}}
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5 sm:mb-6">
    <div>
        <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Role & Hak Akses</h2>
        <p class="text-sm text-slate-500 mt-1">
            Hak akses disimpan pada kolom <code class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-xs font-mono">roles.hak_akses</code> sebagai token profile/permission.
        </p>
    </div>

    @if(auth()->user()->hasPermission('role.create'))
        <a href="{{ route('master.roles.create') }}"
           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl
                  bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition shrink-0">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah Role</span>
        </a>
    @endif
</div>

{{-- Catatan: Alert success & errors sudah ditangani global di layouts/app.blade.php --}}


{{-- ============================================ --}}
{{-- MAIN CARD                                     --}}
{{-- ============================================ --}}
<div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">

    <div class="p-4 sm:p-5">

        {{-- ============================================ --}}
        {{-- SEARCH                                        --}}
        {{-- ============================================ --}}
        <form method="GET" action="{{ route('master.roles.index') }}" class="mb-5">

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">

                <div class="relative flex-1">
                    <i data-lucide="search" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari nama role, deskripsi, atau hak akses..."
                        autocomplete="off"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm
                               focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition"
                    >
                </div>

                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl
                               bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition shrink-0">
                    <i data-lucide="search" class="w-4 h-4"></i>
                    <span>Cari</span>
                </button>

                @if($search !== '')
                    <a href="{{ route('master.roles.index') }}"
                       class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl
                              border border-slate-200 bg-white text-sm font-semibold text-slate-600
                              hover:bg-slate-50 transition shrink-0">
                        <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                        <span>Reset</span>
                    </a>
                @endif

            </div>
        </form>


        {{-- ============================================ --}}
        {{-- TABEL ROLE                                    --}}
        {{-- ============================================ --}}
        <div class="overflow-x-auto -mx-4 sm:mx-0 border-t border-slate-100">
            <table class="w-full text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="text-left py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Role</th>
                        <th class="text-left py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Hak Akses</th>
                        <th class="text-center py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Pengguna</th>
                        <th class="text-right py-3 px-3 sm:px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($roles as $role)
                        <tr class="border-t border-slate-100 hover:bg-slate-50/60 transition">

                            {{-- ROLE + DESKRIPSI --}}
                            <td class="py-3 px-3 sm:px-4 align-top">
                                <div class="flex items-start gap-3 min-w-0">
                                    <div class="w-9 h-9 rounded-lg bg-slate-900 flex items-center justify-center shrink-0">
                                        <i data-lucide="shield" class="w-4 h-4 text-brand-300"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="font-semibold text-slate-900 whitespace-nowrap">
                                            {{ $role->nama_role }}
                                        </div>
                                        @if($role->deskripsi)
                                            <div class="text-xs text-slate-500 mt-0.5 max-w-xs truncate">
                                                {{ $role->deskripsi }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            {{-- HAK AKSES --}}
                            <td class="py-3 px-3 sm:px-4 align-top">
                                @if($role->hak_akses)
                                    <code class="inline-block px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-mono
                                                 max-w-[280px] truncate"
                                          title="{{ $role->hak_akses }}">
                                        {{ $role->hak_akses }}
                                    </code>
                                @else
                                    <span class="text-slate-400 text-xs">-</span>
                                @endif
                            </td>

                            {{-- PENGGUNA --}}
                            <td class="py-3 px-3 sm:px-4 align-top text-center">
                                @if($role->users_count > 0)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold
                                                 bg-blue-50 text-blue-700">
                                        <i data-lucide="users" class="w-3 h-3"></i>
                                        {{ $role->users_count }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold
                                                 bg-slate-100 text-slate-500">
                                        0
                                    </span>
                                @endif
                            </td>

                            {{-- AKSI --}}
                            <td class="py-3 px-3 sm:px-4 align-top text-right">
                                <div class="inline-flex items-center gap-2">

                                    @if(auth()->user()->hasPermission('role.update'))
                                        <a href="{{ route('master.roles.edit', $role) }}"
                                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold
                                                  bg-slate-900 text-white hover:bg-slate-800 transition">
                                            <i data-lucide="settings-2" class="w-3 h-3"></i>
                                            <span>Edit</span>
                                        </a>
                                    @endif

                                    @if(
                                        auth()->user()->hasPermission('role.delete')
                                        && $role->id_role !== auth()->user()->id_role
                                        && $role->users_count === 0
                                    )
                                        <form method="POST"
                                              action="{{ route('master.roles.destroy', $role) }}"
                                              onsubmit="return confirm('Hapus role ini?');"
                                              class="inline">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold
                                                           bg-red-50 text-red-700 border border-red-200
                                                           hover:bg-red-100 transition">
                                                <i data-lucide="trash-2" class="w-3 h-3"></i>
                                                <span>Hapus</span>
                                            </button>
                                        </form>
                                    @endif

                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-12 text-center">
                                <div class="flex flex-col items-center gap-2 text-slate-400">
                                    <i data-lucide="shield-off" class="w-10 h-10"></i>
                                    <p class="text-sm">
                                        @if($search !== '')
                                            Role "<strong class="text-slate-600">{{ $search }}</strong>" tidak ditemukan.
                                        @else
                                            Belum ada role.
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
        @if($roles->hasPages())
            <div class="mt-5 flex flex-col gap-4 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">

                {{-- INFORMASI JUMLAH ROLE --}}
                <p class="text-xs text-slate-500">
                    Menampilkan
                    <span class="font-semibold text-slate-700">{{ $roles->firstItem() ?? 0 }}</span>
                    sampai
                    <span class="font-semibold text-slate-700">{{ $roles->lastItem() ?? 0 }}</span>
                    dari
                    <span class="font-semibold text-slate-700">{{ $roles->total() }}</span>
                    role
                </p>

                {{-- NAVIGASI HALAMAN --}}
                <nav aria-label="Navigasi halaman role" class="flex flex-wrap items-center gap-1.5">

                    {{-- Tombol Sebelumnya --}}
                    @if($roles->onFirstPage())
                        <span class="inline-flex cursor-not-allowed items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400 opacity-70">
                            <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            <span class="hidden sm:inline">Sebelumnya</span>
                        </span>
                    @else
                        <a href="{{ $roles->appends(request()->query())->previousPageUrl() }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                            <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            <span class="hidden sm:inline">Sebelumnya</span>
                        </a>
                    @endif

                    {{-- Deretan Angka Halaman --}}
                    @foreach ($roles->appends(request()->query())->getUrlRange(1, $roles->lastPage()) as $page => $url)
                        @if ($page == $roles->currentPage())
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
                    @if($roles->hasMorePages())
                        <a href="{{ $roles->appends(request()->query())->nextPageUrl() }}" class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-800">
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

@endsection