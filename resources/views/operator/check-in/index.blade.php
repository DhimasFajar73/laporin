@extends('layouts.app')

@section('title', 'Check In Operator')
@section('heading', 'Check In Operator')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')
@php
    $authUser = auth()->user();
    $card = 'rounded-3xl border border-slate-200/70 bg-white shadow-sm';
    $warnaShift = $jadwalAktif['shift']->warna ?? '#6366f1';
    $grace = (int) config('laporin.operator_shift.checkout_grace_minutes', 30);
    $punyaJadwal = $jadwalAktif !== null;
    $sesiShiftIni = $sesiShiftIni ?? null;
    $mesinOptions = $mesinOptions ?? collect();
    $sudahLewatToleransi = $sesiAktif
        && now()->greaterThan($sesiAktif->batas_check_out_at);
@endphp

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- ============ HERO ============ --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-indigo-50/60 p-5 shadow-sm sm:p-8 lg:p-10">
        <div data-parallax="-40" class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 rounded-full bg-indigo-200/50 blur-3xl sm:h-72 sm:w-72"></div>
        <div data-parallax="30" class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-emerald-200/40 blur-3xl"></div>

        <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <div data-reveal class="glass-chip inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 px-3 py-1.5 text-xs font-medium text-slate-600">
                    <i data-lucide="fingerprint" class="h-3.5 w-3.5"></i>
                    Sesi Shift Operator
                </div>

                <h2 data-split class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    Check In &amp; Check Out
                </h2>
                <p data-reveal class="mt-3 text-sm text-slate-500 sm:text-base">
                    Check in sesuai jadwal rotasi kamu. Data mesin per jam hanya bisa diisi selama sesi shift masih aktif.
                </p>
            </div>

            <div data-reveal class="glass-chip flex items-center gap-4 self-start rounded-3xl border border-white/80 bg-white/70 px-4 py-3 shadow-sm lg:self-auto">
                <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-slate-900">
                    <i data-lucide="clock" class="h-5 w-5 text-white"></i>
                </span>
                <div class="leading-tight">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Waktu Server</p>
                    <p class="text-xl font-extrabold tabular-nums text-slate-900">
                        <span data-clock="time">{{ now()->format('H:i:s') }}</span>
                        <span class="ml-0.5 text-[10px] font-semibold text-slate-400">WIB</span>
                    </p>
                    <p class="text-xs font-medium text-slate-500">{{ now()->translatedFormat('l, d F Y') }}</p>
                </div>
            </div>
        </div>
    </section>

    @if(!$authUser->isActive())
        <div data-reveal class="flex items-start gap-3 rounded-2xl border border-red-100 bg-red-50 p-4 text-sm text-red-700">
            <i data-lucide="user-x" class="mt-0.5 h-5 w-5 shrink-0"></i>
            <p>Akun kamu sedang <strong>nonaktif</strong>. Check in tidak dapat dilakukan sampai akun diaktifkan kembali oleh admin.</p>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-3 lg:gap-6">

        {{-- ============ KARTU STATUS ============ --}}
        <section data-reveal class="{{ $card }} relative overflow-hidden lg:col-span-2">
            <div class="border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white p-4 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl border border-slate-200 bg-white">
                            <i data-lucide="{{ $sesiAktif ? 'timer-reset' : 'calendar-check-2' }}" class="h-5 w-5 text-indigo-500"></i>
                        </span>
                        <div class="min-w-0">
                            <h3 class="text-lg font-extrabold text-slate-900 sm:text-xl">
                                {{ $sesiAktif ? 'Sesi Shift Aktif' : 'Status Check In' }}
                            </h3>
                            <p class="mt-0.5 text-xs font-medium text-slate-500">
                                {{ $sesiAktif ? 'Selesaikan shift dengan check out manual atau tunggu check out otomatis.' : 'Sesi dibuka sesuai jadwal rotasi shift kamu.' }}
                            </p>
                        </div>
                    </div>

                    @if($sesiAktif)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider text-emerald-700">
                            <span class="h-2 w-2 animate-pulse rounded-full bg-emerald-500"></span>
                            Aktif
                        </span>
                    @elseif($sesiShiftIni)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-600">
                            <span class="h-2 w-2 rounded-full bg-slate-400"></span>
                            Sesi Ditutup
                        </span>
                    @elseif($jadwalCheckIn)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-indigo-100 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider text-indigo-700">
                            <span class="h-2 w-2 animate-pulse rounded-full bg-indigo-500"></span>
                            Siap Check In
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-600">
                            <span class="h-2 w-2 rounded-full bg-slate-400"></span>
                            Belum Ada Jadwal
                        </span>
                    @endif
                </div>
            </div>

            <div class="p-4 sm:p-6">
                @if($sesiAktif && $punyaJadwal)
                    @php
                        $shift = $jadwalAktif['shift'];
                    @endphp

                    <div class="relative overflow-hidden rounded-3xl p-5 text-white shadow-lg sm:p-6"
                         style="background: linear-gradient(135deg, {{ $warnaShift }}, {{ $warnaShift }}cc); box-shadow: 0 12px 30px -12px {{ $warnaShift }}99;">
                        <div class="pointer-events-none absolute -right-6 -top-6 h-32 w-32 rounded-full bg-white/15 blur-2xl"></div>
                        <div class="pointer-events-none absolute -bottom-8 -left-8 opacity-15"><i data-lucide="clock" class="h-32 w-32"></i></div>

                        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-wider text-white/70">Shift Berjalan</p>
                                <div class="mt-1 text-2xl font-black sm:text-3xl">{{ $shift->nama_shift }}</div>
                                <div class="mt-3 flex flex-wrap items-center gap-2 text-xs font-semibold">
                                    <span class="glass-chip inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1 shadow-sm" style="color: {{ $warnaShift }};">
                                        <i data-lucide="timer" class="h-3.5 w-3.5"></i>
                                        {{ substr($shift->jam_mulai, 0, 5) }} &ndash; {{ substr($shift->jam_selesai, 0, 5) }}
                                    </span>
                                    <span class="glass-chip inline-flex items-center gap-1.5 rounded-full bg-white/20 px-3 py-1 ring-1 ring-white/30">
                                        <i data-lucide="calendar-days" class="h-3.5 w-3.5"></i>
                                        {{ $jadwalAktif['tanggal_shift']->translatedFormat('d M Y') }}
                                    </span>
                                    <span class="glass-chip inline-flex items-center gap-1.5 rounded-full bg-white/20 px-3 py-1 ring-1 ring-white/30">
                                        <i data-lucide="cpu" class="h-3.5 w-3.5"></i>
                                        {{ $sesiAktif->mesin->nama_mesin ?? 'Mesin belum tercatat' }}
                                    </span>
                                </div>
                            </div>

                            <div class="rounded-2xl bg-white/15 p-4 ring-1 ring-white/25 sm:min-w-[190px]">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-white/70">Check Out Otomatis</p>
                                <p class="mt-1 text-lg font-extrabold tabular-nums">
                                    {{ $sesiAktif->batas_check_out_at->format('H:i') }}
                                </p>
                                <p data-countdown="{{ $sesiAktif->batas_check_out_at->toIso8601String() }}" class="mt-1 text-xs font-medium text-white/85">
                                    menghitung&hellip;
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Check In</p>
                            <p class="mt-1 text-sm font-extrabold tabular-nums text-slate-900">{{ $sesiAktif->check_in_at->format('H:i:s') }}</p>
                            <p class="text-[11px] text-slate-500">{{ $sesiAktif->check_in_at->translatedFormat('d M Y') }}</p>
                        </div>
                        <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Durasi</p>
                            <p class="mt-1 text-sm font-extrabold tabular-nums text-slate-900">{{ $sesiAktif->durasiKerjaMenit() }} menit</p>
                            <p class="text-[11px] text-slate-500">sejak check in</p>
                        </div>
                        <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Toleransi</p>
                            <p class="mt-1 text-sm font-extrabold tabular-nums text-slate-900">{{ $grace }} menit</p>
                            <p class="text-[11px] text-slate-500">setelah shift selesai</p>
                        </div>
                    </div>

                    @if($sudahLewatToleransi)
                        <div class="mt-4 flex items-start gap-3 rounded-2xl border border-amber-100 bg-amber-50 p-4 text-sm text-amber-700">
                            <i data-lucide="alert-triangle" class="mt-0.5 h-5 w-5 shrink-0"></i>
                            <p>Batas toleransi sudah lewat. Sesi akan ditutup otomatis oleh sistem.</p>
                        </div>
                    @endif

                    <div class="mt-5 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-end">
                        <a href="{{ route('operator.machine-data.index') }}"
                           class="inline-flex items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                            <i data-lucide="clipboard-list" class="h-4 w-4"></i>
                            <span>Isi Data Mesin</span>
                        </a>

                        <form method="POST" action="{{ route('operator.checkin.checkout') }}"
                              onsubmit="return confirm('Check out sekarang? Input data mesin untuk sesi ini akan ditutup.');">
                            @csrf
                            <button type="submit"
                                    class="inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-rose-600 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-rose-600/20 transition hover:-translate-y-0.5 hover:bg-rose-500 sm:w-auto">
                                <i data-lucide="log-out" class="h-4 w-4"></i>
                                <span>Check Out Sekarang</span>
                            </button>
                        </form>
                    </div>
                @elseif($sesiShiftIni && $jadwalCheckIn)
                    @php
                        $shift = $jadwalCheckIn['shift'];
                        $warna = $shift->warna ?? '#6366f1';
                    @endphp

                    <div class="relative overflow-hidden rounded-3xl border border-slate-200 bg-slate-50 p-5 sm:p-6">
                        <div class="flex items-start gap-3">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl border border-slate-200 bg-white">
                                <i data-lucide="check-check" class="h-5 w-5 text-emerald-500"></i>
                            </span>
                            <div class="min-w-0">
                                <h4 class="text-lg font-extrabold text-slate-900">Sesi Shift Ini Sudah Ditutup</h4>
                                <p class="mt-1 text-sm text-slate-500">
                                    {{ $shift->nama_shift }} &bull; {{ $jadwalCheckIn['tanggal_shift']->translatedFormat('d M Y') }}
                                </p>
                                <p class="mt-1 text-xs font-semibold text-slate-700">
                                    <i data-lucide="cpu" class="mr-1 inline h-3.5 w-3.5 text-slate-400"></i>
                                    {{ $sesiShiftIni->mesin->nama_mesin ?? 'Mesin belum tercatat' }}
                                </p>
                                <p class="mt-3 text-xs text-slate-500">
                                    Check in ulang pada shift yang sama tidak diizinkan. Sesi ditutup pada
                                    <span class="font-semibold text-slate-700">{{ $sesiShiftIni->check_out_at?->format('H:i:s') ?? '-' }}</span>
                                    ({{ strtolower($sesiShiftIni->checkOutJenisLabel()) }}).
                                </p>
                            </div>
                        </div>

                        <div class="mt-5 flex flex-col gap-2 sm:flex-row sm:items-center">
                            <a href="{{ route('shift-rotation.saya') }}"
                               class="inline-flex items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                                <i data-lucide="calendar-days" class="h-4 w-4"></i>
                                <span>Lihat Jadwal Saya</span>
                            </a>
                            @if($jadwalBerikutnya)
                                <span class="inline-flex flex-wrap items-center gap-1.5 rounded-2xl bg-white px-4 py-3 text-xs text-slate-500 ring-1 ring-slate-100">
                                    <i data-lucide="arrow-right" class="h-3.5 w-3.5 text-indigo-500"></i>
                                    Shift berikutnya
                                    <span class="font-bold text-slate-900">{{ $jadwalBerikutnya['shift']->nama_shift }}</span>
                                    <span class="tabular-nums">{{ $jadwalBerikutnya['shift_mulai_at']->translatedFormat('d M H:i') }}</span>
                                </span>
                            @endif
                        </div>
                    </div>
                @elseif($jadwalCheckIn)
                    @php
                        $shift = $jadwalCheckIn['shift'];
                        $warna = $shift->warna ?? '#6366f1';
                    @endphp

                    <div class="relative overflow-hidden rounded-3xl border border-indigo-100 bg-gradient-to-br from-indigo-50 to-white p-5 sm:p-6">
                        <div class="pointer-events-none absolute -right-8 -top-8 h-40 w-40 rounded-full bg-indigo-200/40 blur-2xl"></div>

                        <div class="relative">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-indigo-500">Jadwal Shift Kamu</p>
                            <div class="mt-1 flex flex-wrap items-center gap-3">
                                <h4 class="text-2xl font-black text-slate-900 sm:text-3xl">{{ $shift->nama_shift }}</h4>
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1 text-xs font-bold shadow-sm" style="color: {{ $warna }};">
                                    <i data-lucide="timer" class="h-3.5 w-3.5"></i>
                                    {{ substr($shift->jam_mulai, 0, 5) }} &ndash; {{ substr($shift->jam_selesai, 0, 5) }}
                                </span>
                            </div>

                            <dl class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
                                <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100">
                                    <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Tanggal Shift</dt>
                                    <dd class="mt-1 text-sm font-extrabold text-slate-900">{{ $jadwalCheckIn['tanggal_shift']->translatedFormat('d M Y') }}</dd>
                                </div>
                                <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100">
                                    <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Jam Mulai</dt>
                                    <dd class="mt-1 text-sm font-extrabold tabular-nums text-slate-900">{{ $jadwalCheckIn['shift_mulai_at']->format('H:i') }}</dd>
                                </div>
                                <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100">
                                    <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Check In Ditutup</dt>
                                    <dd class="mt-1 text-sm font-extrabold tabular-nums text-slate-900">{{ $jadwalCheckIn['check_in_ditutup_at']->format('H:i') }}</dd>
                                </div>
                            </dl>

                            <p class="mt-4 flex items-start gap-2 text-xs text-slate-500">
                                <i data-lucide="info" class="mt-0.5 h-4 w-4 shrink-0 text-indigo-400"></i>
                                Pilih mesin yang menjadi tanggung jawabmu. Setelah shift selesai, kamu punya toleransi {{ $grace }} menit untuk check out. Jika tidak, sistem akan check out otomatis dan input data mesin ditutup.
                            </p>

                            @if($mesinOptions->isEmpty())
                                <div class="mt-5 flex items-start gap-3 rounded-2xl border border-amber-100 bg-amber-50 p-4 text-sm text-amber-700">
                                    <i data-lucide="alert-triangle" class="mt-0.5 h-5 w-5 shrink-0"></i>
                                    <p>
                                        Belum ada mesin pada line penempatan aktifmu, sehingga check in belum dapat dilakukan.
                                        Hubungi Data Entry untuk mengatur penempatan line operator.
                                    </p>
                                </div>
                            @else
                                @if(!empty($qrNotice))
                                    <div class="mt-5 flex items-start gap-3 rounded-2xl border p-4 text-sm {{ $qrNotice['type'] === 'success' ? 'border-emerald-100 bg-emerald-50 text-emerald-700' : 'border-rose-100 bg-rose-50 text-rose-700' }}">
                                        <i data-lucide="{{ $qrNotice['type'] === 'success' ? 'qr-code' : 'alert-circle' }}" class="mt-0.5 h-5 w-5 shrink-0"></i>
                                        <p>{{ $qrNotice['message'] }}</p>
                                    </div>
                                @endif

                                <form method="POST" action="{{ route('operator.checkin.store') }}" class="mt-5 space-y-4">
                                    @csrf
                                    <input type="hidden" name="qr_token" id="checkin_qr_token"
                                           value="{{ $qrTokenTerpilih }}">

                                    <div>
                                        <div class="mb-1.5 flex flex-wrap items-center justify-between gap-2">
                                            <label for="id_mesin" class="block text-xs font-bold uppercase tracking-wider text-slate-500">
                                                Mesin Tanggung Jawab
                                            </label>

                                            <button type="button" id="open-checkin-scan"
                                                    class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-[11px] font-bold text-slate-700 transition hover:bg-slate-50">
                                                <i data-lucide="scan-line" class="h-3.5 w-3.5 text-indigo-500"></i>
                                                <span>Scan QR Mesin</span>
                                            </button>
                                        </div>

                                        <select name="id_mesin" id="id_mesin" required
                                                class="h-11 w-full rounded-2xl border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10">
                                            <option value="" disabled {{ old('id_mesin', $mesinTerpilihId) ? '' : 'selected' }}>Pilih mesin&hellip;</option>
                                            @foreach($mesinOptions as $item)
                                                <option value="{{ $item->id_mesin }}" {{ (string) old('id_mesin', $mesinTerpilihId) === (string) $item->id_mesin ? 'selected' : '' }}>
                                                    {{ $item->nama_mesin }} ({{ $item->kode_mesin }}) &mdash; {{ $item->line->nama_line_produksi ?? '-' }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('id_mesin')
                                            <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                                        @enderror
                                        <p class="mt-1.5 text-[11px] text-slate-400">
                                            Hanya mesin pada line penempatan aktifmu yang ditampilkan.
                                        </p>
                                    </div>

                                    <button type="submit"
                                            class="inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-slate-900 px-6 py-3.5 text-sm font-semibold text-white shadow-lg shadow-slate-900/10 transition hover:-translate-y-0.5 hover:bg-slate-800 sm:w-auto">
                                        <i data-lucide="log-in" class="h-4 w-4"></i>
                                        <span>Check In Sekarang</span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="rounded-3xl border border-dashed border-slate-200 bg-slate-50/70 px-6 py-12 text-center">
                        <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-3xl border border-slate-100 bg-white">
                            <i data-lucide="calendar-x" class="h-8 w-8 text-slate-400"></i>
                        </div>
                        <h4 class="text-base font-bold text-slate-900">Belum Ada Shift yang Bisa Di-check In</h4>
                        <p class="mx-auto mt-2 max-w-md text-sm text-slate-500">
                            Check in dibuka {{ (int) config('laporin.operator_shift.checkin_open_before_minutes', 60) }} menit sebelum shift dimulai.
                            Pastikan kamu sudah terdaftar di grup rotasi shift dan memiliki penempatan line aktif.
                        </p>

                        @if($jadwalBerikutnya)
                            <div class="mx-auto mt-5 inline-flex flex-wrap items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm shadow-sm">
                                <i data-lucide="calendar-clock" class="h-4 w-4 text-indigo-500"></i>
                                <span class="text-slate-500">Shift berikutnya:</span>
                                <span class="font-bold text-slate-900">{{ $jadwalBerikutnya['shift']->nama_shift }}</span>
                                <span class="text-slate-400">&bull;</span>
                                <span class="font-semibold tabular-nums text-slate-700">{{ $jadwalBerikutnya['shift_mulai_at']->translatedFormat('d M Y H:i') }}</span>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </section>

        {{-- ============ JADWAL HARI INI ============ --}}
        <section data-reveal class="{{ $card }} overflow-hidden">
            <div class="border-b border-slate-100 p-4 sm:p-6">
                <h3 class="text-sm font-extrabold uppercase tracking-wider text-slate-400">Jadwal Hari Ini</h3>
            </div>

            <div class="space-y-3 p-4 sm:p-6">
                @if($jadwalHariIni)
                    @php $shiftHariIni = $jadwalHariIni['shift']; @endphp
                    <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-2 text-sm font-bold text-slate-900">
                                <span class="h-2.5 w-2.5 rounded-full" style="background: {{ $shiftHariIni->warna ?? '#6366f1' }}"></span>
                                {{ $shiftHariIni->nama_shift }}
                            </span>
                            <span class="rounded-lg border border-slate-100 bg-white px-2 py-0.5 text-xs font-bold tabular-nums text-slate-700">
                                {{ substr($shiftHariIni->jam_mulai, 0, 5) }} &ndash; {{ substr($shiftHariIni->jam_selesai, 0, 5) }}
                            </span>
                        </div>
                        <p class="mt-2 text-xs text-slate-500">
                            Jendela check in {{ $jadwalHariIni['check_in_dibuka_at']->format('H:i') }}
                            &ndash; {{ $jadwalHariIni['check_in_ditutup_at']->format('H:i') }}
                        </p>
                    </div>
                @else
                    <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 p-5 text-center text-sm text-slate-500">
                        <i data-lucide="moon" class="mx-auto mb-2 h-6 w-6 text-slate-400"></i>
                        Tidak ada shift pada tanggal ini.
                    </div>
                @endif

                <div class="rounded-2xl border border-slate-100 p-4">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Sesi Tercatat</p>
                    <p class="mt-1 text-3xl font-black tabular-nums text-slate-900">{{ $totalSesi }}</p>
                    <p class="text-xs text-slate-500">sesi check in sepanjang waktu</p>
                </div>
            </div>
        </section>
    </div>

    {{-- ============ RIWAYAT SESI ============ --}}
    <section data-reveal class="{{ $card }} overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-4 sm:p-6">
            <div>
                <h3 class="text-lg font-extrabold text-slate-900">Riwayat Sesi Shift</h3>
                <p class="mt-0.5 text-xs text-slate-500">Catatan check in dan check out milik kamu.</p>
            </div>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-600">
                <i data-lucide="history" class="h-3.5 w-3.5"></i>
                {{ $riwayat->total() }} sesi
            </span>
        </div>

        <div class="overflow-x-auto p-3 sm:p-5">
            <table class="table-standard w-full text-left text-sm">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Shift</th>
                        <th>Mesin</th>
                        <th>Check In</th>
                        <th>Check Out</th>
                        <th>Durasi</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($riwayat as $sesi)
                        <tr>
                            <td class="whitespace-nowrap font-semibold text-slate-900">
                                {{ \Carbon\Carbon::parse($sesi->tanggal_shift)->translatedFormat('d M Y') }}
                            </td>
                            <td>
                                <span class="inline-flex items-center gap-2 font-medium text-slate-700">
                                    <span class="h-2 w-2 rounded-full" style="background: {{ $sesi->shift->warna ?? '#6366f1' }}"></span>
                                    {{ $sesi->shift->nama_shift ?? '-' }}
                                </span>
                            </td>
                            <td>
                                <p class="font-semibold text-slate-900">{{ $sesi->mesin->nama_mesin ?? '-' }}</p>
                                <p class="text-[11px] text-slate-500">{{ $sesi->mesin->kode_mesin ?? '' }}</p>
                            </td>
                            <td class="whitespace-nowrap tabular-nums text-slate-600">
                                {{ $sesi->check_in_at?->format('H:i:s') ?? '-' }}
                            </td>
                            <td class="whitespace-nowrap tabular-nums text-slate-600">
                                {{ $sesi->check_out_at?->format('H:i:s') ?? '-' }}
                            </td>
                            <td class="whitespace-nowrap tabular-nums text-slate-600">
                                {{ $sesi->durasiKerjaMenit() !== null ? $sesi->durasiKerjaMenit() . ' mnt' : '-' }}
                            </td>
                            <td>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider
                                        {{ $sesi->isAktif() ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $sesi->isAktif() ? 'Aktif' : 'Selesai' }}
                                    </span>
                                    @if($sesi->check_out_jenis)
                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold
                                            {{ $sesi->check_out_jenis === \App\Models\SesiShiftOperator::CHECKOUT_OTOMATIS ? 'bg-amber-100 text-amber-700' : 'bg-indigo-100 text-indigo-700' }}">
                                            {{ $sesi->checkOutJenisLabel() }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center">
                                <div class="flex flex-col items-center gap-2 py-8">
                                    <i data-lucide="inbox" class="h-8 w-8 text-slate-300"></i>
                                    <p class="text-sm font-medium text-slate-500">Belum ada riwayat sesi shift.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($riwayat->hasPages())
            <div class="mt-5 flex flex-col gap-4 border-t border-slate-100 p-4 pt-5 sm:flex-row sm:items-center sm:justify-between sm:p-5">
                <p class="text-xs text-slate-500">
                    Menampilkan <span class="font-semibold text-slate-700">{{ $riwayat->firstItem() ?? 0 }}</span>
                    sampai <span class="font-semibold text-slate-700">{{ $riwayat->lastItem() ?? 0 }}</span>
                    dari <span class="font-semibold text-slate-700">{{ $riwayat->total() }}</span> sesi
                </p>

                <nav aria-label="Navigasi halaman riwayat sesi" class="flex flex-wrap items-center gap-2">
                    @if($riwayat->onFirstPage())
                        <span class="inline-flex cursor-not-allowed items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400">
                            <i data-lucide="chevron-left" class="h-4 w-4"></i>
                        </span>
                    @else
                        <a href="{{ $riwayat->appends(request()->query())->previousPageUrl() }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                            <i data-lucide="chevron-left" class="h-4 w-4"></i>
                        </a>
                    @endif

                    <div class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-1.5">
                        <span class="text-xs text-slate-500">Hal</span>
                        <input type="number" id="page-input" value="{{ $riwayat->currentPage() }}" min="1" max="{{ $riwayat->lastPage() }}"
                               onkeypress="if(event.key === 'Enter') { event.preventDefault(); goToPage(this.value, {{ $riwayat->lastPage() }}); }"
                               class="w-12 border-0 bg-transparent p-0 text-center text-xs font-bold text-slate-900 focus:outline-none focus:ring-0 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                        <span class="text-xs text-slate-500">dari {{ $riwayat->lastPage() }}</span>
                        <button type="button" onclick="goToPage(document.getElementById('page-input').value, {{ $riwayat->lastPage() }})" class="ml-1 rounded-lg bg-slate-100 p-1 text-slate-600 transition hover:bg-slate-200 hover:text-slate-900">
                            <i data-lucide="corner-down-left" class="h-3 w-3"></i>
                        </button>
                    </div>

                    @if($riwayat->hasMorePages())
                        <a href="{{ $riwayat->appends(request()->query())->nextPageUrl() }}" class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-800">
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
    {{-- ============ MODAL SCAN QR CHECK IN ============ --}}
    @if(!$sesiAktif && $jadwalCheckIn && $mesinOptions->isNotEmpty())
        <div id="checkin-qr-modal"
             class="fixed inset-0 z-[60] hidden items-center justify-center bg-slate-900/70 p-4"
             role="dialog" aria-modal="true" aria-labelledby="checkin-qr-title">
            <div class="w-full max-w-md overflow-hidden rounded-3xl bg-white shadow-2xl">
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 p-4 sm:p-5">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-slate-900">
                            <i data-lucide="scan-line" class="h-5 w-5 text-white"></i>
                        </span>
                        <div>
                            <h3 id="checkin-qr-title" class="text-sm font-extrabold text-slate-900">Scan QR Mesin</h3>
                            <p class="text-[11px] text-slate-500">Arahkan kamera ke QR Code pada mesin.</p>
                        </div>
                    </div>

                    <button type="button" id="close-checkin-scan"
                            class="rounded-xl border border-slate-200 bg-white p-2 text-slate-500 transition hover:bg-slate-50"
                            aria-label="Tutup scanner">
                        <i data-lucide="x" class="h-4 w-4"></i>
                    </button>
                </div>

                <div class="p-4 sm:p-5">
                    <div id="checkin-qr-reader" class="min-h-[230px] overflow-hidden rounded-2xl border border-slate-200 bg-slate-900"></div>

                    <div class="mt-3 flex items-start gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5">
                        <span id="checkin-qr-dot" class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-slate-400"></span>
                        <p id="checkin-qr-status" class="text-xs leading-relaxed text-slate-600" role="status" aria-live="polite">
                            Kamera belum aktif. Tekan Mulai Scan.
                        </p>
                    </div>

                    <div class="mt-3 grid grid-cols-2 gap-2">
                        <button type="button" id="start-checkin-scan"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-3 py-2.5 text-xs font-bold text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-50">
                            <i data-lucide="camera" class="h-3.5 w-3.5"></i>
                            <span>Mulai Scan</span>
                        </button>

                        <button type="button" id="stop-checkin-scan" disabled
                                class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-bold text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">
                            <i data-lucide="camera-off" class="h-3.5 w-3.5"></i>
                            <span>Berhenti</span>
                        </button>
                    </div>

                    <p class="mt-3 text-[11px] leading-relaxed text-slate-400">
                        Mesin hasil scan harus sesuai dengan line penempatan aktifmu. Kamera memerlukan HTTPS atau localhost.
                    </p>
                </div>
            </div>
        </div>
    @endif

</div>
@endsection

@push('scripts')
    @include('partials.motion')

    <script>
        (function () {
            function renderCountdowns() {
                document.querySelectorAll('[data-countdown]').forEach(function (el) {
                    var target = new Date(el.getAttribute('data-countdown'));
                    var diff = target.getTime() - Date.now();

                    if (isNaN(target.getTime())) {
                        el.textContent = '';
                        return;
                    }

                    if (diff <= 0) {
                        el.textContent = 'menunggu penutupan otomatis';
                        return;
                    }

                    var menit = Math.floor(diff / 60000);
                    var detik = Math.floor((diff % 60000) / 1000);

                    el.textContent = 'sisa ' + menit + ' mnt ' + String(detik).padStart(2, '0') + ' dtk';
                });
            }

            renderCountdowns();
            setInterval(renderCountdowns, 1000);
        })();

        function goToPage(page, maxPage) {
            let targetPage = parseInt(page);
            if (isNaN(targetPage) || targetPage < 1) targetPage = 1;
            if (targetPage > maxPage) targetPage = maxPage;
            const url = new URL(window.location.href);
            url.searchParams.set('page', targetPage);
            window.location.href = url.toString();
        }
    </script>

    @if(!$sesiAktif && $jadwalCheckIn && $mesinOptions->isNotEmpty())
        <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const modal = document.getElementById('checkin-qr-modal');
                const openButton = document.getElementById('open-checkin-scan');
                const closeButton = document.getElementById('close-checkin-scan');
                const startButton = document.getElementById('start-checkin-scan');
                const stopButton = document.getElementById('stop-checkin-scan');
                const readerElement = document.getElementById('checkin-qr-reader');
                const statusDot = document.getElementById('checkin-qr-dot');
                const statusText = document.getElementById('checkin-qr-status');
                const select = document.getElementById('id_mesin');
                const tokenInput = document.getElementById('checkin_qr_token');

                if (!modal || !openButton || !readerElement || !select) return;

                let applyingScan = false;

                if (select && tokenInput) {
                    select.addEventListener('change', function () {
                        if (!applyingScan) tokenInput.value = '';
                    });
                }

                const lookupUrlTemplate = @json(route('operator.checkin.lookup', ['token' => '__TOKEN__']));

                let scanner = null;
                let running = false;
                let processing = false;

                function setStatus(message, tone) {
                    const tones = {
                        idle: 'bg-slate-400',
                        info: 'bg-blue-500',
                        success: 'bg-emerald-500',
                        error: 'bg-rose-500',
                    };

                    if (statusDot) {
                        statusDot.className = 'mt-1.5 h-2 w-2 shrink-0 rounded-full '
                            + (tones[tone] || tones.idle);
                    }

                    if (statusText) statusText.textContent = message;
                }

                function cameraErrorMessage(error) {
                    const name = error && error.name ? error.name : '';

                    if (name === 'NotAllowedError' || name === 'SecurityError') {
                        return 'Izin kamera ditolak. Izinkan akses kamera pada pengaturan browser, atau pilih mesin lewat daftar.';
                    }

                    if (name === 'NotFoundError' || name === 'OverconstrainedError') {
                        return 'Kamera tidak ditemukan pada perangkat ini. Pilih mesin lewat daftar.';
                    }

                    if (name === 'NotReadableError' || name === 'AbortError') {
                        return 'Kamera sedang digunakan aplikasi lain. Tutup aplikasi tersebut lalu coba lagi.';
                    }

                    return 'Kamera tidak dapat digunakan. Kamera memerlukan HTTPS atau localhost. Pilih mesin lewat daftar bila perlu.';
                }

                function extractToken(value) {
                    const raw = String(value || '').trim();
                    const uuidPattern = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;

                    if (uuidPattern.test(raw)) return raw;

                    try {
                        const url = new URL(raw, window.location.href);
                        const match = url.pathname.match(/^\/qr\/([A-Za-z0-9-]{1,64})\/?$/);
                        if (match) return match[1];
                    } catch (error) {
                        return null;
                    }

                    return null;
                }

                async function stopScanner() {
                    if (!scanner) {
                        running = false;
                        startButton.disabled = false;
                        stopButton.disabled = true;
                        return;
                    }

                    try {
                        await scanner.stop();
                    } catch (error) {
                        // Scanner mungkin sudah berhenti.
                    }

                    try {
                        scanner.clear();
                    } catch (error) {
                        // Tidak ada elemen yang perlu dibersihkan.
                    }

                    scanner = null;
                    running = false;
                    startButton.disabled = false;
                    stopButton.disabled = true;
                }

                function closeModal() {
                    stopScanner();
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                    setStatus('Kamera belum aktif. Tekan Mulai Scan.', 'idle');
                }

                async function handleScanSuccess(decodedText) {
                    if (processing) return;

                    const token = extractToken(decodedText);

                    if (!token) {
                        setStatus('QR tidak dikenali. Pastikan memindai QR Code resmi mesin LaporIN.', 'error');
                        return;
                    }

                    processing = true;
                    setStatus('Membaca QR Code...', 'info');

                    await stopScanner();

                    try {
                        const response = await fetch(
                            lookupUrlTemplate.replace('__TOKEN__', encodeURIComponent(token)),
                            {
                                headers: {
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                },
                                credentials: 'same-origin',
                            }
                        );

                        const payload = await response.json().catch(function () {
                            return {};
                        });

                        if (!response.ok) {
                            setStatus(
                                payload.message
                                    || 'QR Code tidak valid atau mesin tidak ditemukan.',
                                'error'
                            );
                            processing = false;
                            return;
                        }

                        const optionExists = Array.from(select.options).some(function (option) {
                            return String(option.value) === String(payload.id_mesin);
                        });

                        if (!optionExists) {
                            setStatus(
                                'Mesin ini tidak dapat digunakan untuk Check In.',
                                'error'
                            );
                            processing = false;
                            return;
                        }

                        select.value = String(payload.id_mesin);
                        applyingScan = true;
                        select.dispatchEvent(new Event('change', { bubbles: true }));
                        applyingScan = false;

                        if (tokenInput) tokenInput.value = token;

                        setStatus(
                            'Mesin terpilih: ' + payload.nama_mesin
                                + ' (' + payload.kode_mesin + '). Lanjutkan Check In.',
                            'success'
                        );

                        window.setTimeout(function () {
                            closeModal();
                        }, 900);
                    } catch (error) {
                        setStatus(
                            'Tidak dapat memverifikasi QR Code. Periksa koneksi lalu coba lagi.',
                            'error'
                        );

                        processing = false;
                    }
                }

                async function startScanner() {
                    if (running) return;

                    if (!window.isSecureContext) {
                        setStatus('Kamera memerlukan HTTPS atau localhost. Pilih mesin lewat daftar bila perlu.', 'error');
                        return;
                    }

                    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                        setStatus('Browser tidak menyediakan akses kamera. Pilih mesin lewat daftar.', 'error');
                        return;
                    }

                    if (typeof Html5Qrcode === 'undefined') {
                        setStatus('Library scanner gagal dimuat. Periksa koneksi lalu muat ulang halaman.', 'error');
                        return;
                    }

                    processing = false;
                    startButton.disabled = true;
                    stopButton.disabled = true;
                    setStatus('Meminta izin kamera...', 'info');

                    scanner = new Html5Qrcode('checkin-qr-reader', { verbose: false });

                    const config = {
                        fps: 10,
                        qrbox: { width: 220, height: 220 },
                        aspectRatio: 1.0,
                    };

                    const onFrameError = function () {
                        // Gagal membaca satu frame adalah hal normal.
                    };

                    try {
                        await scanner.start(
                            { facingMode: { exact: 'environment' } },
                            config,
                            handleScanSuccess,
                            onFrameError
                        );
                    } catch (error) {
                        try {
                            await scanner.start(
                                { facingMode: 'environment' },
                                config,
                                handleScanSuccess,
                                onFrameError
                            );
                        } catch (error2) {
                            try {
                                await scanner.start(
                                    {},
                                    config,
                                    handleScanSuccess,
                                    onFrameError
                                );
                            } catch (error3) {
                                setStatus(cameraErrorMessage(error3), 'error');
                                await stopScanner();
                                return;
                            }
                        }
                    }

                    running = true;
                    startButton.disabled = true;
                    stopButton.disabled = false;
                    setStatus('Kamera aktif. Arahkan ke QR Code pada mesin.', 'success');
                }

                openButton.addEventListener('click', function () {
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                    setStatus('Kamera belum aktif. Tekan Mulai Scan.', 'idle');
                });

                closeButton && closeButton.addEventListener('click', closeModal);

                modal.addEventListener('click', function (event) {
                    if (event.target === modal) closeModal();
                });

                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                        closeModal();
                    }
                });

                startButton.addEventListener('click', startScanner);

                stopButton.addEventListener('click', function () {
                    stopScanner();
                    setStatus('Kamera dihentikan. Tekan Mulai Scan untuk memindai lagi.', 'idle');
                });

                window.addEventListener('pagehide', function () {
                    if (scanner) scanner.stop().catch(function () {});
                });
            });
        </script>
    @endif
@endpush
