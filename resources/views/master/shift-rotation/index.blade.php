@extends('layouts.app')

@section('title', 'Rotasi Shift')
@section('heading', 'Rotasi Shift')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')

@php
    $bolehTambah = auth()->user()->hasPermission('shift_rotation.create');
    $formTerbuka = $errors->any() || old('nama_jadwal') !== null;
@endphp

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
                    <i data-lucide="repeat" class="h-3.5 w-3.5"></i>
                    {{ $jadwal->total() }} jadwal rotasi terdaftar
                </div>

                <h2 data-split class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    Rotasi Shift
                </h2>
                <p data-reveal class="mt-3 text-sm text-slate-500 sm:text-base">
                    Atur jadwal kerja, hari libur, urutan shift, dan tanggal mulai rotasi.
                </p>
            </div>

            @if($bolehTambah)
                <button type="button" id="tombol-form-jadwal" data-reveal
                        aria-expanded="{{ $formTerbuka ? 'true' : 'false' }}"
                        aria-controls="kartu-form-jadwal"
                        class="inline-flex shrink-0 items-center justify-center gap-2 self-start rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-slate-900/15 transition hover:-translate-y-0.5 hover:bg-slate-800 lg:self-auto">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    <span>Tambah Jadwal</span>
                </button>
            @endif
        </div>
    </section>

    {{-- ============================================ --}}
    {{-- NOTIFIKASI                                    --}}
    {{-- ============================================ --}}
    @if(session('success'))
        <div class="flex items-start gap-3 rounded-2xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            <i data-lucide="check-circle-2" class="mt-0.5 h-4 w-4 shrink-0"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <div class="mb-1 flex items-center gap-2 font-semibold">
                <i data-lucide="alert-circle" class="h-4 w-4 shrink-0"></i>
                Jadwal belum bisa disimpan
            </div>
            <ul class="list-inside list-disc space-y-0.5 text-xs">
                @foreach($errors->all() as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ============================================ --}}
    {{-- FORM TAMBAH JADWAL                            --}}
    {{-- ============================================ --}}
    @if($bolehTambah)
        <section id="kartu-form-jadwal"
                 class="{{ $formTerbuka ? '' : 'hidden' }} rounded-3xl border border-slate-200/70 bg-white shadow-sm">
            <div class="p-4 sm:p-6">
                <div class="mb-5 flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Tambah Jadwal Rotasi</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Satu jadwal berlaku untuk satu grup anggota.</p>
                    </div>
                    <button type="button" id="tombol-tutup-form" title="Tutup"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-900">
                        <i data-lucide="x" class="h-4 w-4"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('master.shift-rotation.store') }}" id="form-jadwal" class="space-y-5">
                    @csrf

                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">

                        {{-- Nama Jadwal --}}
                        <div class="lg:col-span-2">
                            <label for="nama_jadwal" class="mb-1.5 block text-xs font-semibold text-slate-600">Nama Jadwal / Grup</label>
                            <input id="nama_jadwal" name="nama_jadwal" type="text" maxlength="100"
                                   value="{{ old('nama_jadwal') }}" placeholder="Contoh: Grup Produksi A" required
                                   class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                            @error('nama_jadwal')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>

                        {{-- Status --}}
                        <div>
                            <label for="status_aktif" class="mb-1.5 block text-xs font-semibold text-slate-600">Status Jadwal</label>
                            <select id="status_aktif" name="status_aktif" required
                                    class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                                <option value="1" {{ old('status_aktif', '1') == '1' ? 'selected' : '' }}>Aktif</option>
                                <option value="0" {{ old('status_aktif') === '0' ? 'selected' : '' }}>Nonaktif</option>
                            </select>
                            @error('status_aktif')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>

                        {{-- Hari Kerja --}}
                        <div>
                            <label for="interval_hari" class="mb-1.5 block text-xs font-semibold text-slate-600">Jumlah Hari Kerja</label>
                            <input id="interval_hari" name="interval_hari" type="number" min="1"
                                   value="{{ old('interval_hari', 6) }}" placeholder="Contoh: 6" required
                                   class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                            <p class="mt-1 text-xs text-slate-400">Hari bekerja sebelum masa libur.</p>
                            @error('interval_hari')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>

                        {{-- Hari Libur --}}
                        <div>
                            <label for="jumlah_hari_libur" class="mb-1.5 block text-xs font-semibold text-slate-600">Jumlah Hari Libur</label>
                            <input id="jumlah_hari_libur" name="jumlah_hari_libur" type="number" min="0"
                                   value="{{ old('jumlah_hari_libur', 2) }}" placeholder="Contoh: 2" required
                                   class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                            <p class="mt-1 text-xs text-slate-400">Hari istirahat sebelum ganti ke shift berikutnya.</p>
                            @error('jumlah_hari_libur')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>

                        {{-- Tanggal Mulai --}}
                        <div>
                            <label for="tanggal_mulai" class="mb-1.5 block text-xs font-semibold text-slate-600">Tanggal Mulai Jadwal</label>
                            <input id="tanggal_mulai" name="tanggal_mulai" type="date"
                                   value="{{ old('tanggal_mulai') }}" required
                                   class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                            <p class="mt-1 text-xs text-slate-400">Awal siklus rotasi untuk seluruh grup.</p>
                            @error('tanggal_mulai')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    {{-- Urutan Shift --}}
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/50 p-3 sm:p-4">
                        <p class="text-xs font-semibold text-slate-600">Urutan Shift</p>
                        <p class="mt-0.5 mb-3 text-xs text-slate-400">
                            Centang shift yang dipakai, lalu atur urutannya dengan tombol naik dan turun. Shift pertama dipakai lebih dulu.
                        </p>

                        <div class="grid gap-4 lg:grid-cols-2">
                            {{-- Pilihan shift --}}
                            <div id="pilihan-shift"
                                 data-urutan-lama="{{ json_encode(array_map('strval', (array) old('urutan_shift', []))) }}"
                                 class="space-y-2">
                                @forelse($shifts as $shift)
                                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 bg-white p-3 transition hover:bg-slate-50">
                                        <input type="checkbox"
                                               class="pilih-shift h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-900"
                                               value="{{ $shift->id_shift }}"
                                               data-nama="{{ $shift->nama_shift }}"
                                               data-jam="{{ substr($shift->jam_mulai, 0, 5) }}–{{ substr($shift->jam_selesai, 0, 5) }}"
                                               data-warna="{{ $shift->warna }}"
                                               @checked(in_array((string) $shift->id_shift, array_map('strval', (array) old('urutan_shift', []))))>

                                        @if($shift->warna)
                                            <span class="h-4 w-4 shrink-0 rounded-md border border-slate-200" style="background-color: {{ $shift->warna }};"></span>
                                        @endif

                                        <span class="min-w-0 flex-1 truncate text-sm font-medium text-slate-900">{{ $shift->nama_shift }}</span>

                                        <span class="shrink-0 rounded-lg bg-slate-100 px-2 py-1 font-mono text-[11px] font-semibold text-slate-600">
                                            {{ substr($shift->jam_mulai, 0, 5) }}–{{ substr($shift->jam_selesai, 0, 5) }}
                                        </span>
                                    </label>
                                @empty
                                    <p class="rounded-xl border border-dashed border-slate-200 bg-white p-4 text-center text-xs text-slate-400">
                                        Belum ada shift aktif. Tambahkan shift terlebih dahulu.
                                    </p>
                                @endforelse
                            </div>

                            {{-- Urutan terpilih --}}
                            <div>
                                <p class="mb-2 text-xs font-semibold text-slate-600">Urutan rotasi terpilih</p>
                                <ol id="urutan-shift-terpilih" class="space-y-2">
                                    <li class="rounded-xl border border-dashed border-slate-200 bg-white p-4 text-center text-xs text-slate-400">
                                        Belum ada shift yang dipilih.
                                    </li>
                                </ol>
                            </div>
                        </div>

                        <div id="input-urutan-shift"></div>
                        @error('urutan_shift')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
                        @error('urutan_shift.*')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    {{-- Contoh Pola --}}
                    <div class="flex flex-col gap-2 rounded-2xl border border-slate-200 bg-white p-3 sm:flex-row sm:items-center sm:justify-between sm:p-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-semibold text-slate-600">Pola siklus</span>
                            <span id="pola-kerja" class="inline-flex items-center gap-1.5 rounded-full bg-green-50 px-2.5 py-1 text-[11px] font-semibold text-green-700">
                                <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>
                                <span data-nilai>{{ old('interval_hari', 6) }}</span> hari kerja
                            </span>
                            <span id="pola-libur" class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600">
                                <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                                <span data-nilai>{{ old('jumlah_hari_libur', 2) }}</span> hari libur
                            </span>
                        </div>
                        <p class="text-xs text-slate-400">Setelah kerja dan libur selesai, anggota pindah ke shift berikutnya.</p>
                    </div>

                    {{-- Tombol --}}
                    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <button type="button" id="tombol-batal-form"
                                class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                            Batal
                        </button>
                        <button type="submit"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-6 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">
                            <i data-lucide="save" class="h-4 w-4"></i>
                            <span>Simpan Jadwal</span>
                        </button>
                    </div>
                </form>
            </div>
        </section>
    @endif

    {{-- ============================================ --}}
    {{-- DAFTAR JADWAL                                 --}}
    {{-- ============================================ --}}
    <section class="rounded-3xl border border-slate-200/70 bg-white shadow-sm">
        <div class="p-4 sm:p-6">

            <div class="-mx-4 overflow-x-auto sm:mx-0">
                <table class="table-standard w-full min-w-[960px] text-sm sm:min-w-0">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Jadwal</th>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Siklus</th>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Urutan Shift</th>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Tanggal Mulai</th>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Anggota</th>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Status</th>
                            <th class="px-4 py-3 text-right text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($jadwal as $item)
                            <tr class="border-t border-slate-100 transition hover:bg-slate-50/60">
                                {{-- NAMA JADWAL --}}
                                <td class="px-4 py-4 align-middle">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900 text-brand-300">
                                            <i data-lucide="repeat" class="h-5 w-5"></i>
                                        </div>
                                        <span class="truncate font-semibold text-slate-900">{{ $item->nama_jadwal }}</span>
                                    </div>
                                </td>

                                {{-- SIKLUS --}}
                                <td class="px-4 py-4 align-middle">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-green-50 px-2.5 py-1 text-[10px] font-semibold text-green-700 whitespace-nowrap">
                                            <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>
                                            {{ $item->interval_hari }} kerja
                                        </span>
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-600 whitespace-nowrap">
                                            <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                                            {{ $item->jumlah_hari_libur ?? 0 }} libur
                                        </span>
                                    </div>
                                </td>

                                {{-- URUTAN SHIFT --}}
                                <td class="px-4 py-4 align-middle">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @forelse($item->urutan_shift ?? [] as $index => $idShift)
                                            @php
                                                $namaShift = $shifts->firstWhere('id_shift', (int) $idShift);
                                            @endphp

                                            <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 whitespace-nowrap">
                                                <span class="text-slate-400">{{ $index + 1 }}</span>
                                                @if($namaShift?->warna)
                                                    <span class="h-3 w-3 rounded border border-slate-200" style="background-color: {{ $namaShift->warna }};"></span>
                                                @endif
                                                {{ $namaShift?->nama_shift ?? 'Shift ID '.$idShift }}
                                            </span>
                                        @empty
                                            <span class="text-sm text-slate-400">-</span>
                                        @endforelse
                                    </div>
                                </td>

                                {{-- TANGGAL MULAI --}}
                                <td class="px-4 py-4 align-middle">
                                    <div class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-mono font-semibold text-slate-700 whitespace-nowrap">
                                        <i data-lucide="calendar" class="h-3.5 w-3.5 text-slate-400"></i>
                                        {{ \Carbon\Carbon::parse($item->tanggal_mulai)->format('d-m-Y') }}
                                    </div>
                                </td>

                                {{-- ANGGOTA --}}
                                <td class="px-4 py-4 align-middle">
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-2.5 py-1 text-[10px] font-semibold text-indigo-700 whitespace-nowrap">
                                        <i data-lucide="users" class="h-3 w-3"></i>
                                        {{ $item->anggota->count() }} orang
                                    </span>
                                </td>

                                {{-- STATUS --}}
                                <td class="px-4 py-4 align-middle">
                                    @if($item->status_aktif)
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-green-50 px-2.5 py-1 text-[10px] font-semibold text-green-700 whitespace-nowrap">
                                            <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-2.5 py-1 text-[10px] font-semibold text-red-700 whitespace-nowrap">
                                            <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>

                                {{-- AKSI --}}
                                <td class="px-4 py-4 align-middle text-right">
                                    <div class="inline-flex items-center gap-2">
                                        @if(auth()->user()->hasPermission('shift_rotation.assign'))
                                            <a href="{{ route('master.shift-rotation.anggota', $item) }}"
                                               class="inline-flex items-center gap-1 rounded-xl bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white whitespace-nowrap transition hover:bg-slate-800">
                                                <i data-lucide="users" class="h-3 w-3"></i>
                                                <span>Kelola Anggota</span>
                                            </a>
                                        @endif

                                        @if(auth()->user()->hasPermission('shift_rotation.delete'))
                                            <form method="POST" action="{{ route('master.shift-rotation.destroy', $item) }}"
                                                  onsubmit="return confirm('Hapus jadwal rotasi ini? Seluruh anggota pada grup rotasi ini juga akan dihapus.');"
                                                  class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="inline-flex items-center gap-1 rounded-xl border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 whitespace-nowrap transition hover:bg-red-100">
                                                    <i data-lucide="trash-2" class="h-3 w-3"></i>
                                                    <span>Hapus</span>
                                                </button>
                                            </form>
                                        @endif

                                        @if(!auth()->user()->hasPermission('shift_rotation.assign') && !auth()->user()->hasPermission('shift_rotation.delete'))
                                            <span class="text-sm text-slate-400">-</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-14 text-center">
                                    <div class="flex flex-col items-center gap-2 text-slate-400">
                                        <span class="flex h-16 w-16 items-center justify-center rounded-3xl bg-slate-50">
                                            <i data-lucide="repeat" class="h-8 w-8"></i>
                                        </span>
                                        <p class="text-sm">Belum ada jadwal rotasi shift.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- PAGINATION --}}
            @if($jadwal->hasPages())
                <div class="mt-5 flex flex-col gap-4 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-slate-500">
                        Menampilkan <span class="font-semibold text-slate-700">{{ $jadwal->firstItem() ?? 0 }}</span>
                        sampai <span class="font-semibold text-slate-700">{{ $jadwal->lastItem() ?? 0 }}</span>
                        dari <span class="font-semibold text-slate-700">{{ $jadwal->total() }}</span> jadwal
                    </p>

                    <nav aria-label="Navigasi halaman jadwal rotasi" class="flex flex-wrap items-center gap-2">
                        @if($jadwal->onFirstPage())
                            <span class="inline-flex cursor-not-allowed items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400">
                                <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            </span>
                        @else
                            <a href="{{ $jadwal->appends(request()->query())->previousPageUrl() }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            </a>
                        @endif

                        <div class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-1.5">
                            <span class="text-xs text-slate-500">Hal</span>
                            <input type="number" id="page-input" value="{{ $jadwal->currentPage() }}" min="1" max="{{ $jadwal->lastPage() }}"
                                   onkeypress="if(event.key === 'Enter') { event.preventDefault(); goToPage(this.value, {{ $jadwal->lastPage() }}); }"
                                   class="w-12 border-0 bg-transparent p-0 text-center text-xs font-bold text-slate-900 focus:outline-none focus:ring-0 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                            <span class="text-xs text-slate-500">dari {{ $jadwal->lastPage() }}</span>
                            <button type="button" onclick="goToPage(document.getElementById('page-input').value, {{ $jadwal->lastPage() }})" class="ml-1 rounded-lg bg-slate-100 p-1 text-slate-600 hover:bg-slate-200 hover:text-slate-900 transition">
                                <i data-lucide="corner-down-left" class="h-3 w-3"></i>
                            </button>
                        </div>

                        @if($jadwal->hasMorePages())
                            <a href="{{ $jadwal->appends(request()->query())->nextPageUrl() }}" class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-800">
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

        document.addEventListener('DOMContentLoaded', function () {
            // ---------- Buka / tutup form ----------
            const kartuForm = document.getElementById('kartu-form-jadwal');
            const tombolBuka = document.getElementById('tombol-form-jadwal');

            function aturForm(buka) {
                if (!kartuForm) return;
                kartuForm.classList.toggle('hidden', !buka);
                if (tombolBuka) tombolBuka.setAttribute('aria-expanded', buka ? 'true' : 'false');
                if (buka) {
                    kartuForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    const nama = document.getElementById('nama_jadwal');
                    if (nama) nama.focus({ preventScroll: true });
                }
            }

            if (tombolBuka) {
                tombolBuka.addEventListener('click', function () {
                    aturForm(kartuForm.classList.contains('hidden'));
                });
            }

            ['tombol-tutup-form', 'tombol-batal-form'].forEach(function (id) {
                const el = document.getElementById(id);
                if (el) el.addEventListener('click', function () { aturForm(false); });
            });

            // ---------- Urutan shift ----------
            const pilihanShift = document.getElementById('pilihan-shift');
            const daftarUrutan = document.getElementById('urutan-shift-terpilih');
            const inputUrutan = document.getElementById('input-urutan-shift');

            if (!pilihanShift) return;

            const form = pilihanShift.closest('form');
            const checkboxShift = Array.from(pilihanShift.querySelectorAll('.pilih-shift'));

            // Pulihkan pilihan dan urutan lama jika validasi sebelumnya gagal.
            let urutanLama = [];
            try {
                urutanLama = JSON.parse(pilihanShift.dataset.urutanLama || '[]');
            } catch (e) {
                urutanLama = [];
            }

            let urutan = urutanLama.filter(function (id) {
                return checkboxShift.some(function (cb) { return cb.value === id; });
            });

            checkboxShift.forEach(function (cb) {
                if (cb.checked && !urutan.includes(cb.value)) urutan.push(cb.value);
            });

            function buatKosong() {
                const kosong = document.createElement('li');
                kosong.className = 'rounded-xl border border-dashed border-slate-200 bg-white p-4 text-center text-xs text-slate-400';
                kosong.textContent = 'Belum ada shift yang dipilih.';
                return kosong;
            }

            function renderUrutan() {
                daftarUrutan.innerHTML = '';
                inputUrutan.innerHTML = '';

                if (urutan.length === 0) {
                    daftarUrutan.appendChild(buatKosong());
                }

                urutan.forEach(function (idShift, index) {
                    const checkbox = checkboxShift.find(function (item) { return item.value === idShift; });
                    if (!checkbox) return;

                    const item = document.createElement('li');
                    item.className = 'flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-3';

                    const kiri = document.createElement('div');
                    kiri.className = 'flex min-w-0 items-center gap-3';

                    const nomor = document.createElement('span');
                    nomor.className = 'flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-slate-900 text-xs font-bold text-white';
                    nomor.textContent = String(index + 1);
                    kiri.appendChild(nomor);

                    if (checkbox.dataset.warna) {
                        const warna = document.createElement('span');
                        warna.className = 'h-4 w-4 shrink-0 rounded-md border border-slate-200';
                        warna.style.backgroundColor = checkbox.dataset.warna;
                        kiri.appendChild(warna);
                    }

                    const info = document.createElement('div');
                    info.className = 'min-w-0';

                    const nama = document.createElement('p');
                    nama.className = 'truncate text-sm font-semibold text-slate-900';
                    nama.textContent = checkbox.dataset.nama;

                    const jam = document.createElement('p');
                    jam.className = 'font-mono text-[11px] text-slate-500';
                    jam.textContent = checkbox.dataset.jam;

                    info.append(nama, jam);
                    kiri.appendChild(info);

                    const tombol = document.createElement('div');
                    tombol.className = 'flex shrink-0 gap-1';

                    [
                        { label: '↑', tujuan: index - 1, teks: 'Naikkan urutan' },
                        { label: '↓', tujuan: index + 1, teks: 'Turunkan urutan' }
                    ].forEach(function (aksi) {
                        const button = document.createElement('button');
                        button.type = 'button';
                        button.textContent = aksi.label;
                        button.title = aksi.teks;
                        button.setAttribute('aria-label', aksi.teks);
                        button.className = 'rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-sm text-slate-700 transition hover:bg-slate-100';
                        button.disabled = aksi.tujuan < 0 || aksi.tujuan >= urutan.length;

                        if (button.disabled) {
                            button.classList.add('opacity-40', 'cursor-not-allowed');
                        }

                        button.addEventListener('click', function () {
                            const sementara = urutan[index];
                            urutan[index] = urutan[aksi.tujuan];
                            urutan[aksi.tujuan] = sementara;
                            renderUrutan();
                        });

                        tombol.appendChild(button);
                    });

                    item.append(kiri, tombol);
                    daftarUrutan.appendChild(item);

                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = 'urutan_shift[]';
                    hidden.value = idShift;
                    inputUrutan.appendChild(hidden);
                });

                checkboxShift.forEach(function (cb) {
                    cb.checked = urutan.includes(cb.value);
                });
            }

            checkboxShift.forEach(function (cb) {
                cb.addEventListener('change', function () {
                    if (cb.checked) {
                        if (!urutan.includes(cb.value)) urutan.push(cb.value);
                    } else {
                        urutan = urutan.filter(function (id) { return id !== cb.value; });
                    }
                    renderUrutan();
                });
            });

            // ---------- Pola siklus (ikut berubah saat input diisi) ----------
            const inputKerja = form.querySelector('[name="interval_hari"]');
            const inputLibur = form.querySelector('[name="jumlah_hari_libur"]');
            const polaKerja = document.querySelector('#pola-kerja [data-nilai]');
            const polaLibur = document.querySelector('#pola-libur [data-nilai]');

            function perbaruiPola() {
                if (polaKerja) polaKerja.textContent = inputKerja.value || '0';
                if (polaLibur) polaLibur.textContent = inputLibur.value || '0';
            }

            inputKerja.addEventListener('input', perbaruiPola);
            inputLibur.addEventListener('input', perbaruiPola);

            // ---------- Validasi sebelum menyimpan ----------
            form.addEventListener('submit', function (event) {
                const interval = parseInt(inputKerja.value, 10);
                const hariLibur = parseInt(inputLibur.value, 10);

                if (!Number.isInteger(interval) || interval < 1) {
                    event.preventDefault();
                    alert('Jumlah hari kerja minimal 1 hari.');
                    return;
                }

                if (!Number.isInteger(hariLibur) || hariLibur < 0) {
                    event.preventDefault();
                    alert('Jumlah hari libur tidak boleh negatif.');
                    return;
                }

                if (urutan.length === 0) {
                    event.preventDefault();
                    alert('Pilih minimal satu shift untuk urutan rotasi.');
                }
            });

            renderUrutan();
        });
    </script>
@endpush