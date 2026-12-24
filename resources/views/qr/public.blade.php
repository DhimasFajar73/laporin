@extends('layouts.qr')

@section('title', 'Info Mesin')
@section('heading', 'Info Mesin')

@section('content')

@php
    $user = auth()->user();

    $isAuthenticated = auth()->check();

    $canManageMachine = $isAuthenticated
        && $user->hasPermission('mesin.update');

    $lookupLabel = ($lookupMethod ?? 'qr') === 'manual'
        ? 'Pencarian kode mesin'
        : 'Hasil pemindaian QR Code';

    $kondisiClass = match ($mesin->kondisi_mesin) {
        'baik' => 'bg-green-50 text-green-700 border-green-200',
        'rusak_ringan' => 'bg-amber-50 text-amber-700 border-amber-200',
        'rusak_berat' => 'bg-red-50 text-red-700 border-red-200',
        'maintenance' => 'bg-blue-50 text-blue-700 border-blue-200',
        default => 'bg-slate-100 text-slate-700 border-slate-200',
    };
@endphp

<div class="max-w-2xl mx-auto">

    {{-- HEADER HALAMAN --}}
    <div class="mb-5">
        <div class="flex items-center gap-2 text-xs text-slate-400 mb-2">
            <i data-lucide="qr-code" class="w-4 h-4"></i>
            <span>{{ $lookupLabel }}</span>
        </div>

        <h2 class="text-xl sm:text-2xl font-bold text-slate-900">
            Informasi Mesin
        </h2>

        <p class="text-sm text-slate-500 mt-1">
            {{ $laporanBerjalan
                ? 'Kerusakan mesin ini sudah dilaporkan dan belum selesai.'
                : 'Periksa informasi mesin sebelum membuat laporan kerusakan.' }}
        </p>
    </div>

    {{-- CARD MESIN --}}
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">

        {{-- IDENTITAS MESIN --}}
        <div class="bg-gradient-to-br from-slate-900 to-slate-700 p-6 sm:p-8 text-white">

            <div class="flex items-center gap-3 mb-4">
                <div class="w-12 h-12 rounded-xl bg-white/10 flex items-center justify-center shrink-0">
                    <i data-lucide="cpu" class="w-6 h-6"></i>
                </div>

                <div class="min-w-0">
                    <p class="text-xs font-semibold text-slate-300 uppercase tracking-wider">
                        Kode Mesin
                    </p>

                    <h1 class="text-2xl sm:text-3xl font-bold font-mono break-words">
                        {{ $mesin->kode_mesin }}
                    </h1>
                </div>
            </div>

            <p class="text-slate-200 text-sm sm:text-base">
                {{ $mesin->nama_mesin }}
            </p>

        </div>

        {{-- DETAIL MESIN --}}
        <div class="p-5 sm:p-8">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">

                {{-- LINE PRODUKSI --}}
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">
                        Line Produksi
                    </p>

                    <div class="flex items-center gap-2 text-slate-900">
                        <i data-lucide="git-branch" class="w-4 h-4 text-slate-400 shrink-0"></i>

                        <span class="font-medium">
                            {{ $mesin->line?->nama_line_produksi ?? '-' }}
                        </span>
                    </div>
                </div>

                {{-- GEDUNG --}}
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">
                        Gedung
                    </p>

                    <div class="flex items-center gap-2 text-slate-900">
                        <i data-lucide="building-2" class="w-4 h-4 text-slate-400 shrink-0"></i>

                        <span class="font-medium">
                            {{ $mesin->line?->gedung?->nama_gedung ?? '-' }}
                        </span>
                    </div>
                </div>

                {{-- KONDISI --}}
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">
                        Kondisi Mesin
                    </p>

                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border {{ $kondisiClass }}">
                        {{ ucfirst(str_replace('_', ' ', $mesin->kondisi_mesin)) }}
                    </span>
                </div>

                {{-- TANGGAL INSTALASI --}}
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">
                        Tanggal Instalasi
                    </p>

                    <div class="flex items-center gap-2 text-slate-900">
                        <i data-lucide="calendar" class="w-4 h-4 text-slate-400 shrink-0"></i>

                        <span class="font-medium">
                            {{ $mesin->tanggal_instalasi?->format('d M Y') ?? '-' }}
                        </span>
                    </div>
                </div>

            </div>

            {{-- AKSI BERDASARKAN HAK AKSES --}}
            <div class="mt-7 pt-6 border-t border-slate-100 space-y-3">

                {{-- LAPORAN BERJALAN: tampil juga sebelum login, tanpa isi laporan --}}
                @if($laporanBerjalan)
                    <div class="rounded-xl bg-amber-50 border border-amber-200 p-4">
                        <div class="flex items-start gap-3">
                            <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-600 shrink-0 mt-0.5"></i>

                            <div class="text-sm text-amber-800">
                                <p class="font-semibold">Mesin ini sudah dilaporkan</p>
                                <p class="mt-1">
                                    Status: {{ $laporanBerjalan->statusLabel() }}<br>
                                    Dilaporkan: {{ $laporanBerjalan->tanggal_lapor?->format('d M Y, H:i') ?? '-' }}
                                </p>
                                <p class="mt-1">
                                    Anda tidak perlu melapor lagi. Laporan baru dapat dibuat setelah laporan ini selesai.
                                </p>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- GUEST: LOGIN --}}
                @guest
                    @unless($laporanBerjalan)
                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-4">
                            <div class="flex items-start gap-3">
                                <i data-lucide="info" class="w-5 h-5 text-slate-500 shrink-0 mt-0.5"></i>

                                <p class="text-sm text-slate-600">
                                    Login ke LaporIN untuk membuat laporan kerusakan
                                    atau mengakses fitur sesuai hak akses akun Anda.
                                    Setelah login, Anda akan diarahkan kembali ke
                                    informasi mesin ini.
                                </p>
                            </div>
                        </div>
                    @endunless

                    <a
                        href="{{ route('login', [
                            'redirect' => route('qr.handle', $mesin->qr_token, false)
                        ]) }}"
                        @class([
                            'flex items-center justify-center gap-2 w-full px-4 rounded-xl font-semibold transition',
                            'py-3 bg-slate-900 text-white hover:bg-slate-800' => !$laporanBerjalan,
                            'py-2.5 text-sm bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' => $laporanBerjalan,
                        ])
                    >
                        <i data-lucide="log-in" class="w-4 h-4"></i>
                        <span>{{ $laporanBerjalan ? 'Login ke LaporIN' : 'Login untuk Melaporkan Kerusakan' }}</span>
                    </a>
                @endguest

                {{-- OPERATOR / PENGGUNA DENGAN IZIN MEMBUAT LAPORAN --}}
                @auth
                    @if($laporanBerjalan)
                        @can('view', $laporanBerjalan)
                            <a
                                href="{{ route('laporan.show', $laporanBerjalan->id_laporan_kerusakan) }}"
                                class="flex items-center justify-center gap-2 w-full py-3 px-4
                                       bg-slate-900 text-white rounded-xl font-semibold
                                       hover:bg-slate-800 transition"
                            >
                                <i data-lucide="file-text" class="w-4 h-4"></i>
                                <span>Lihat Laporan {{ $laporanBerjalan->nomor_tiket }}</span>
                            </a>
                        @endcan
                    @endif

                    @if($diLuarLine)
                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-4">
                            <div class="flex items-start gap-3">
                                <i data-lucide="info" class="w-5 h-5 text-slate-500 shrink-0 mt-0.5"></i>

                                <p class="text-sm text-slate-600">
                                    Mesin ini bukan di line penempatan Anda, jadi Anda tidak dapat
                                    melaporkan kerusakan atau check in di sini. Jika penempatan Anda
                                    sudah berubah, hubungi Data Entry.
                                </p>
                            </div>
                        </div>
                    @endif

                    @if($bolehLapor)
                        <div class="rounded-xl bg-blue-50 border border-blue-100 p-4">
                            <div class="flex items-start gap-3">
                                <i data-lucide="clipboard-list" class="w-5 h-5 text-blue-600 shrink-0 mt-0.5"></i>

                                <p class="text-sm text-blue-800">
                                    Pastikan mesin yang ditampilkan sesuai dengan mesin
                                    yang mengalami kerusakan sebelum membuat laporan.
                                </p>
                            </div>
                        </div>

                        <a
                            href="{{ route('laporan.create', [
                                'mesin' => $mesin->id_mesin
                            ]) }}"
                            class="flex items-center justify-center gap-2 w-full py-3 px-4
                                   bg-slate-900 text-white rounded-xl font-semibold
                                   hover:bg-slate-800 transition"
                        >
                            <i data-lucide="file-plus-2" class="w-4 h-4"></i>
                            <span>Laporkan Kerusakan Mesin Ini</span>
                        </a>
                    @endif

                    @if($bolehCheckIn)
                        <a
                            href="{{ route('operator.checkin.index', ['qr_token' => $mesin->qr_token]) }}"
                            class="flex items-center justify-center gap-2 w-full py-3 px-4
                                   bg-white text-slate-700 border border-slate-200
                                   rounded-xl font-semibold hover:bg-slate-50 transition"
                        >
                            <i data-lucide="log-in" class="w-4 h-4"></i>
                            <span>Check In di Mesin Ini</span>
                        </a>
                    @endif

                    {{-- MAINTENANCE SUPPORT / PENGELOLA MESIN --}}
                    @if($canManageMachine)
                        <a
                            href="{{ route('mesin.edit', $mesin) }}"
                            class="flex items-center justify-center gap-2 w-full py-3 px-4
                                   bg-white text-slate-700 border border-slate-200
                                   rounded-xl font-semibold hover:bg-slate-50 transition"
                        >
                            <i data-lucide="settings-2" class="w-4 h-4"></i>
                            <span>Edit Data Mesin</span>
                        </a>
                    @endif

                    {{-- PENGGUNA YANG HANYA DAPAT MELIHAT INFORMASI --}}
                    @unless($bolehLapor || $bolehCheckIn || $diLuarLine || $laporanBerjalan || $canManageMachine)
                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-4">
                            <div class="flex items-start gap-3">
                                <i data-lucide="shield-check" class="w-5 h-5 text-slate-500 shrink-0 mt-0.5"></i>

                                <p class="text-sm text-slate-600">
                                    Informasi mesin ditampilkan sesuai akses akun Anda.
                                    Tidak ada tindakan lanjutan yang tersedia pada halaman ini.
                                </p>
                            </div>
                        </div>
                    @endunless

                    <a
                        href="{{ route('qr.scan') }}"
                        class="flex items-center justify-center gap-2 w-full py-2.5 px-4
                               bg-white text-slate-600 border border-slate-200
                               rounded-xl text-sm font-semibold hover:bg-slate-50 transition"
                    >
                        <i data-lucide="scan-line" class="w-4 h-4"></i>
                        <span>Kembali ke Scanner</span>
                    </a>
                @endauth

            </div>

        </div>
    </div>

    {{-- FOOTER --}}
    <p class="text-center text-xs text-slate-400 mt-6">
        Powered by LaporIN — Sistem Monitoring dan Pelaporan Kerusakan Infrastruktur Industri
    </p>

</div>

@endsection
