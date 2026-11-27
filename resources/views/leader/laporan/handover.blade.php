@extends('layouts.app')

@section('title', 'Alihkan Teknisi')
@section('heading', 'Alihkan Teknisi')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')

@php
    $card = 'rounded-3xl border border-slate-200/70 bg-white shadow-sm';

    $input = 'w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900';

    $statusLabel = ucwords(str_replace(
        '_',
        ' ',
        $laporan->status_laporan
    ));

    // Informasi penempatan laporan
    $namaLine = $laporan->line?->kode_line ?? '-';
    $namaGedung = $laporan->line?->gedung?->nama_gedung ?? '-';
@endphp

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- HERO --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-blue-50/60 p-5 shadow-sm sm:p-8 lg:p-10">

        <div data-parallax="-40"
             class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 rounded-full bg-blue-200/50 blur-3xl sm:h-72 sm:w-72">
        </div>

        <div data-parallax="30"
             class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-emerald-200/40 blur-3xl sm:h-72 sm:w-72">
        </div>

        <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">

            <div class="max-w-2xl">

                <div data-reveal
                     class="glass-chip inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 py-1.5 pl-3 pr-4 text-xs font-medium text-slate-600">

                    <i data-lucide="repeat-2" class="h-3.5 w-3.5"></i>

                    Pengalihan Penanggung Jawab
                </div>

                <h2 data-split
                    class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">

                    Alihkan Teknisi
                </h2>

                <p data-reveal
                   class="mt-3 max-w-2xl text-sm text-slate-500 sm:text-base">

                    Pilih teknisi pengganti yang sesuai dengan line produksi
                    untuk melanjutkan penanganan laporan kerusakan.
                </p>

            </div>

            <a href="{{ route('leader.laporan.show', $laporan->id_laporan_kerusakan) }}"
               data-reveal
               class="inline-flex shrink-0 items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">

                <i data-lucide="arrow-left" class="h-4 w-4"></i>

                <span>Kembali ke Detail</span>
            </a>

        </div>
    </section>


    {{-- INFORMASI LAPORAN --}}
    <section class="{{ $card }}">

        <div class="border-b border-slate-100 p-5 sm:p-6">

            <div class="flex items-center gap-2">

                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                    <i data-lucide="clipboard-list" class="h-5 w-5"></i>
                </div>

                <div>
                    <h3 class="text-base font-bold text-slate-900">
                        Informasi Laporan
                    </h3>

                    <p class="text-xs text-slate-500">
                        Detail laporan yang akan dialihkan.
                    </p>
                </div>

            </div>

        </div>

        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6 lg:grid-cols-3">

            {{-- NOMOR TIKET --}}
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                    Nomor Tiket
                </p>

                <p class="mt-2 text-sm font-bold text-slate-900">
                    {{ $laporan->nomor_tiket ?? 'Laporan #' . $laporan->getKey() }}
                </p>
            </div>

            {{-- MESIN --}}
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                    Mesin
                </p>

                <p class="mt-2 text-sm font-semibold text-slate-900">
                    {{ $laporan->mesin?->nama_mesin ?? '-' }}
                </p>
            </div>

            {{-- PELAPOR --}}
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                    Pelapor
                </p>

                <p class="mt-2 text-sm font-semibold text-slate-900">
                    {{ $laporan->user?->nama_user ?? '-' }}
                </p>
            </div>

            {{-- GEDUNG --}}
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                    Gedung
                </p>

                <p class="mt-2 text-sm font-semibold text-slate-900">
                    {{ $namaGedung }}
                </p>
            </div>

            {{-- LINE --}}
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                    Line Produksi
                </p>

                <p class="mt-2 text-sm font-semibold text-slate-900">
                    {{ $namaLine }}
                </p>
            </div>

            {{-- STATUS --}}
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                    Status Laporan
                </p>

                <div class="mt-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span>
                        {{ $statusLabel }}
                    </span>
                </div>
            </div>

        </div>
    </section>


    {{-- TEKNISI AKTIF --}}
    <section class="{{ $card }}">

        <div class="p-5 sm:p-6">

            <div class="flex items-center gap-2">

                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                    <i data-lucide="user-round" class="h-5 w-5"></i>
                </div>

                <div>
                    <h3 class="text-base font-bold text-slate-900">
                        Teknisi Saat Ini
                    </h3>

                    <p class="text-xs text-slate-500">
                        Teknisi yang sedang bertanggung jawab atas laporan.
                    </p>
                </div>

            </div>

            <div class="mt-5 flex items-center gap-4 rounded-2xl border border-slate-200 bg-slate-50/70 p-4">

                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-blue-100 text-sm font-bold uppercase text-blue-700">
                    {{ strtoupper(substr($laporan->teknisiAktif?->nama_user ?? 'T', 0, 1)) }}
                </div>

                <div class="min-w-0">
                    <p class="text-sm font-bold text-slate-900">
                        {{ $laporan->teknisiAktif?->nama_user ?? 'Teknisi tidak ditemukan' }}
                    </p>

                    <p class="mt-1 text-xs text-slate-500">
                        Teknisi aktif / penanggung jawab saat ini
                    </p>
                </div>

                <div class="ml-auto">
                    <span class="rounded-full bg-amber-100 px-3 py-1.5 text-xs font-semibold text-amber-700">
                        Sebelumnya
                    </span>
                </div>

            </div>

        </div>
    </section>


    {{-- FORM PENGALIHAN --}}
    <section class="{{ $card }}">

        <div class="border-b border-slate-100 p-5 sm:p-6">

            <div class="flex items-center gap-2">

                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                    <i data-lucide="users-round" class="h-5 w-5"></i>
                </div>

                <div>
                    <h3 class="text-base font-bold text-slate-900">
                        Teknisi Pengganti
                    </h3>

                    <p class="text-xs text-slate-500">
                        Tentukan teknisi baru untuk menangani laporan ini.
                    </p>
                </div>

            </div>

        </div>

        <div class="p-5 sm:p-6">

            @if(session('success'))
                <div class="mb-5 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700">

                    <i data-lucide="check-circle" class="mt-0.5 h-5 w-5 shrink-0"></i>

                    <p>{{ session('success') }}</p>

                </div>
            @endif

            @if($errors->any())
                <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">

                    <div class="flex items-center gap-2 font-semibold">
                        <i data-lucide="alert-circle" class="h-4 w-4"></i>
                        Periksa kembali data pengalihan.
                    </div>

                    <ul class="mt-2 list-inside list-disc space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>

                </div>
            @endif


            @if($teknisi->isEmpty())

                <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5">

                    <div class="flex items-start gap-3">

                        <i data-lucide="alert-triangle" class="mt-0.5 h-5 w-5 shrink-0 text-amber-600"></i>

                        <div>
                            <h4 class="text-sm font-bold text-amber-900">
                                Teknisi pengganti belum tersedia
                            </h4>

                            <p class="mt-1 text-sm leading-relaxed text-amber-800">
                                Belum ditemukan teknisi lain yang memiliki penempatan aktif
                                pada line produksi laporan ini dan memiliki izin melakukan perbaikan.
                            </p>
                        </div>

                    </div>

                </div>

            @else

                <form method="POST"
                      action="{{ route('leader.laporan.handover', $laporan->id_laporan_kerusakan) }}"
                      class="space-y-5">

                    @csrf

                    {{-- PILIH TEKNISI --}}
                    <div>

                        <label for="id_teknisi_baru"
                               class="mb-2 block text-sm font-semibold text-slate-700">

                            Pilih Teknisi Pengganti
                            <span class="text-red-500">*</span>

                        </label>

                        <select name="id_teknisi_baru"
                                id="id_teknisi_baru"
                                required
                                class="{{ $input }}">

                            <option value="">
                                -- Pilih Teknisi --
                            </option>

                            @foreach($teknisi as $user)
                                <option value="{{ $user->id_user }}"
                                    @selected(old('id_teknisi_baru') == $user->id_user)>

                                    {{ $user->nama_user }}
                                    — {{ $namaLine }}
                                    | {{ $namaGedung }}

                                </option>
                            @endforeach

                        </select>

                        <p class="mt-2 text-xs text-slate-500">
                            Setiap teknisi yang ditampilkan memiliki penempatan aktif
                            pada line produksi dan gedung laporan ini.
                        </p>

                        @error('id_teknisi_baru')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror

                    </div>


                    {{-- ALASAN --}}
                    <div>

                        <label for="alasan"
                               class="mb-2 block text-sm font-semibold text-slate-700">

                            Alasan Pengalihan
                            <span class="text-red-500">*</span>

                        </label>

                        <textarea name="alasan"
                                  id="alasan"
                                  rows="4"
                                  maxlength="1000"
                                  required
                                  placeholder="Tuliskan alasan pengalihan teknisi..."
                                  class="{{ $input }}">{{ old('alasan') }}</textarea>

                        <div class="mt-2 flex items-center justify-between">

                            <p class="text-xs text-slate-500">
                                Jelaskan alasan teknisi perlu dialihkan.
                            </p>

                            <p class="text-xs text-slate-400">
                                Maksimal 1000 karakter
                            </p>

                        </div>

                    </div>


                    {{-- INFORMASI --}}
                    <div class="flex items-start gap-3 rounded-xl border border-blue-100 bg-blue-50/70 p-4">

                        <i data-lucide="info" class="mt-0.5 h-5 w-5 shrink-0 text-blue-600"></i>

                        <p class="text-xs leading-relaxed text-blue-800">
                            Setelah pengalihan dikonfirmasi, teknisi baru akan
                            menjadi penanggung jawab laporan sesuai proses
                            pengalihan yang diterapkan oleh sistem.
                        </p>

                    </div>


                    {{-- BUTTON --}}
                    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">

                        <a href="{{ route('leader.laporan.show', $laporan->id_laporan_kerusakan) }}"
                           class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">

                            Batal
                        </a>

                        <button type="submit"
                                onclick="return confirm('Apakah Anda yakin ingin mengalihkan laporan kepada teknisi yang dipilih?')"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-700">

                            <i data-lucide="repeat-2" class="h-4 w-4"></i>

                            Alihkan Teknisi
                        </button>

                    </div>

                </form>

            @endif

        </div>
    </section>

</div>

@endsection

@push('scripts')
    @include('partials.motion')

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof refreshIcons === 'function') {
                refreshIcons();
            }
        });
    </script>
@endpush
