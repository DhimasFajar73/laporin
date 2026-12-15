@extends('layouts.app')

@section('title', 'Role & Hak Akses')
@section('heading', 'Role & Hak Akses')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- ============================================ --}}
    {{-- HERO                                          --}}
    {{-- ============================================ --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-blue-50/60 p-5 shadow-sm sm:p-8 lg:p-10">
        <div data-parallax="-40" class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 rounded-full bg-blue-200/50 blur-3xl sm:h-72 sm:w-72"></div>
        <div data-parallax="30" class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-emerald-200/40 blur-3xl sm:h-72 sm:w-72"></div>
        <div data-parallax="-20" class="pointer-events-none absolute left-10 top-10 h-32 w-32 rounded-full bg-purple-200/40 blur-2xl"></div>

        <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <div data-reveal class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 px-3 py-1.5 text-xs font-medium text-slate-600 backdrop-blur-md">
                    <i data-lucide="shield" class="h-3.5 w-3.5"></i>
                    {{ $roles->total() }} role terdaftar
                </div>

                <h2 data-split class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    Role & Hak Akses
                </h2>
                <p data-reveal class="mt-3 text-sm text-slate-500 sm:text-base">
                    Hak akses disimpan pada kolom <code class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-xs font-mono">roles.hak_akses</code> sebagai token profile/permission.
                </p>
            </div>

            @if(auth()->user()->hasPermission('role.create'))
                <a data-reveal href="{{ route('master.roles.create') }}"
                   class="inline-flex shrink-0 items-center justify-center gap-2 self-start rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-slate-900/15 transition hover:-translate-y-0.5 hover:bg-slate-800 lg:self-auto">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    <span>Tambah Role</span>
                </a>
            @endif
        </div>
    </section>

    {{-- ============================================ --}}
    {{-- MAIN CARD                                     --}}
    {{-- ============================================ --}}
    <section class="rounded-3xl border border-slate-200/70 bg-white shadow-sm">
        <div class="p-4 sm:p-6">

            {{-- SEARCH --}}
            <form method="GET" action="{{ route('master.roles.index') }}" class="mb-6 rounded-2xl border border-slate-200 bg-slate-50/50 p-3">
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    <div class="relative flex-1">
                        <i data-lucide="search" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input type="text" name="search" value="{{ $search }}"
                               placeholder="Cari nama role, deskripsi, atau hak akses..."
                               autocomplete="off"
                               class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-11 pr-4 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <button type="submit" class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-slate-900 px-6 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">
                            <i data-lucide="search" class="h-4 w-4"></i>
                            <span>Cari</span>
                        </button>

                        @if($search !== '')
                            <a href="{{ route('master.roles.index') }}" title="Reset"
                               class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white p-2.5 text-slate-500 transition hover:bg-slate-100 hover:text-slate-900">
                                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </form>

            {{-- TABEL ROLE --}}
            <div class="-mx-4 overflow-x-auto border-t border-slate-100 sm:mx-0">
                <table class="table-standard w-full min-w-[800px] text-sm sm:min-w-0">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Role</th>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Hak Akses</th>
                            <th class="px-4 py-3 text-center text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Pengguna</th>
                            <th class="px-4 py-3 text-right text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($roles as $role)
                            <tr class="border-t border-slate-100 transition hover:bg-slate-50/60">
                                {{-- ROLE + DESKRIPSI --}}
                                <td class="px-4 py-4 align-middle">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900 text-brand-300">
                                            <i data-lucide="shield" class="h-5 w-5"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="truncate font-semibold text-slate-900">{{ $role->nama_role }}</div>
                                            @if($role->deskripsi)
                                                <div class="text-xs text-slate-500 mt-0.5 truncate max-w-[250px]" title="{{ $role->deskripsi }}">
                                                    {{ $role->deskripsi }}
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                {{-- HAK AKSES --}}
                                <td class="px-4 py-4 align-middle">
                                    @if($role->hak_akses)
                                        <code class="inline-block px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 text-xs font-mono max-w-[250px] truncate" title="{{ $role->hak_akses }}">
                                            {{ $role->hak_akses }}
                                        </code>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-semibold text-amber-700">
                                            Belum diatur
                                        </span>
                                    @endif
                                </td>

                                {{-- PENGGUNA --}}
                                <td class="px-4 py-4 align-middle text-center">
                                    @if($role->users_count > 0)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold bg-blue-50 text-blue-700">
                                            <i data-lucide="users" class="h-3 w-3"></i>
                                            {{ $role->users_count }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-500">
                                            0
                                        </span>
                                    @endif
                                </td>

                                {{-- AKSI --}}
                                <td class="px-4 py-4 align-middle text-right">
                                    <div class="inline-flex items-center gap-2">
                                        @if(auth()->user()->hasPermission('role.update'))
                                            <a href="{{ route('master.roles.edit', $role) }}" class="inline-flex items-center gap-1 rounded-xl bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-slate-800">
                                                <i data-lucide="settings-2" class="h-3 w-3"></i>
                                                <span>Edit</span>
                                            </a>
                                        @endif

                                        @if(
                                            auth()->user()->hasPermission('role.delete')
                                            && $role->id_role !== auth()->user()->id_role
                                            && $role->users_count === 0
                                        )
                                            <form method="POST" action="{{ route('master.roles.destroy', $role) }}" onsubmit="return confirm('Hapus role ini?');" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex items-center gap-1 rounded-xl border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-100">
                                                    <i data-lucide="trash-2" class="h-3 w-3"></i>
                                                    <span>Hapus</span>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-14 text-center">
                                    <div class="flex flex-col items-center gap-2 text-slate-400">
                                        <span class="flex h-16 w-16 items-center justify-center rounded-3xl bg-slate-50">
                                            <i data-lucide="shield-off" class="h-8 w-8"></i>
                                        </span>
                                        <p class="text-sm">
                                            @if($search !== '')
                                                Role "<strong class="text-slate-600">{{ $search }}</strong>" tidak ditemukan.
                                            @else
                                                Belum ada data role.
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
            @if($roles->hasPages())
                <div class="mt-5 flex flex-col gap-4 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-slate-500">
                        Menampilkan <span class="font-semibold text-slate-700">{{ $roles->firstItem() ?? 0 }}</span>
                        sampai <span class="font-semibold text-slate-700">{{ $roles->lastItem() ?? 0 }}</span>
                        dari <span class="font-semibold text-slate-700">{{ $roles->total() }}</span> role
                    </p>

                    <nav aria-label="Navigasi halaman role" class="flex flex-wrap items-center gap-2">
                        @if($roles->onFirstPage())
                            <span class="inline-flex cursor-not-allowed items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400">
                                <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            </span>
                        @else
                            <a href="{{ $roles->appends(request()->query())->previousPageUrl() }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            </a>
                        @endif

                        <div class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-1.5">
                            <span class="text-xs text-slate-500">Hal</span>
                            <input type="number" id="page-input" value="{{ $roles->currentPage() }}" min="1" max="{{ $roles->lastPage() }}"
                                   onkeypress="if(event.key === 'Enter') { event.preventDefault(); goToPage(this.value, {{ $roles->lastPage() }}); }"
                                   class="w-12 border-0 bg-transparent p-0 text-center text-xs font-bold text-slate-900 focus:outline-none focus:ring-0 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                            <span class="text-xs text-slate-500">dari {{ $roles->lastPage() }}</span>
                            <button type="button" onclick="goToPage(document.getElementById('page-input').value, {{ $roles->lastPage() }})" class="ml-1 rounded-lg bg-slate-100 p-1 text-slate-600 hover:bg-slate-200 hover:text-slate-900 transition">
                                <i data-lucide="corner-down-left" class="h-3 w-3"></i>
                            </button>
                        </div>

                        @if($roles->hasMorePages())
                            <a href="{{ $roles->appends(request()->query())->nextPageUrl() }}" class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-800">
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
    <script>
        function goToPage(page, maxPage) {
            let targetPage = parseInt(page);
            if (isNaN(targetPage) || targetPage < 1) targetPage = 1;
            if (targetPage > maxPage) targetPage = maxPage;

            const url = new URL(window.location.href);
            url.searchParams.set('page', targetPage);
            window.location.href = url.toString();
        }
    </script>
@endpush