@extends('layouts.app')

@section('title', 'Detail Laporan')
@section('heading', 'Detail Laporan')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')

@php
    // ==== Logika tombol kembali (dinamis berdasarkan role & query string) ====
    $backUrl = route('laporan.index'); // Default fallback

    if (request('from') === 'history') {
        $backUrl = route('leader.laporan.history');
    } elseif (request('from') === 'index') {
        $backUrl = route('leader.laporan.index');
    } elseif (auth()->user()->hasPermission('laporan.repair')) {
        $backUrl = route('teknisi.laporan.index');
    } elseif (auth()->user()->hasPermission('laporan.verify')) {
        $backUrl = route('leader.laporan.index'); // Fallback
    }

    // ==== Urgensi ====
    $urgensi = strtolower($laporan->tingkat_urgensi ?? '');
    if (str_contains($urgensi, 'kritis')) { $urgensiClass = 'bg-red-50 text-red-700 border-red-200'; $urgensiDot = 'bg-red-500'; }
    elseif (str_contains($urgensi, 'tinggi')) { $urgensiClass = 'bg-orange-50 text-orange-700 border-orange-200'; $urgensiDot = 'bg-orange-500'; }
    elseif (str_contains($urgensi, 'sedang')) { $urgensiClass = 'bg-amber-50 text-amber-700 border-amber-200'; $urgensiDot = 'bg-amber-500'; }
    elseif (str_contains($urgensi, 'rendah')) { $urgensiClass = 'bg-green-50 text-green-700 border-green-200'; $urgensiDot = 'bg-green-500'; }
    else { $urgensiClass = 'bg-slate-100 text-slate-700 border-slate-200'; $urgensiDot = 'bg-slate-400'; }

    // ==== Status ====
    $statusClass = 'bg-blue-50 text-blue-700'; $statusDot = 'bg-blue-500';
    switch ($laporan->status_laporan) {
        case 'selesai': $statusClass = 'bg-green-50 text-green-700'; $statusDot = 'bg-green-500'; break;
        case 'ditolak_leader': $statusClass = 'bg-red-50 text-red-700'; $statusDot = 'bg-red-500'; break;
        case 'menunggu_verifikasi_leader':
        case 'menunggu_verifikasi_selesai': $statusClass = 'bg-amber-50 text-amber-700'; $statusDot = 'bg-amber-500'; break;
        case 'perbaikan_ulang': $statusClass = 'bg-red-50 text-red-700'; $statusDot = 'bg-red-500'; break;
    }

    // ==== Hak akses (DIPERBAIKI) ====
    $user = auth()->user();
    $isTeknisi = $user->hasPermission('laporan.repair');
    $bisaVerifikasiAwal = $user->hasPermission('laporan.verify');
    $bisaVerifikasiAkhir = $user->hasPermission('laporan.final_verify');

    $statusAktifTeknisi = ['diambil_teknisi', 'dalam_pengecekan', 'menunggu_sparepart', 'sedang_diperbaiki', 'perbaikan_ulang'];
    
    $lastRiwayat = $laporan->riwayatPerbaikan()->latest('id_riwayat')->first();
    $isCurrentTeknisi = $laporan->id_teknisi_aktif !== null
        ? (int) $laporan->id_teknisi_aktif === (int) $user->id_user
        : ($lastRiwayat && (int) $lastRiwayat->id_user === (int) $user->id_user);

    $canTake = $isTeknisi && $laporan->status_laporan === 'disetujui_leader';
    
    // SYARAT MUTLAK: Harus Teknisi, Status Valid, DAN Harus Dia Yang Memegang Tiket
    $canUpdatePerbaikan = $isTeknisi && in_array($laporan->status_laporan, $statusAktifTeknisi, true) && $isCurrentTeknisi;
    
    $canVerifyAwal = $bisaVerifikasiAwal && $laporan->status_laporan === 'menunggu_verifikasi_leader';
    $canVerifyAkhir = $bisaVerifikasiAkhir
        && $laporan->status_laporan === 'menunggu_verifikasi_selesai'
        && $laporan->isFinalVerificationOwner((int) $user->id_user);

    // ==== Timeline ====
    $timeline = collect();
    foreach ($laporan->verifikasi as $v) { $timeline->push(['type' => 'verifikasi', 'date' => $v->created_at, 'data' => $v]); }
    foreach ($laporan->riwayatPerbaikan as $r) { $timeline->push(['type' => 'perbaikan', 'date' => $r->created_at, 'data' => $r]); }
    $timeline = $timeline->sortBy('date')->values();
@endphp

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- ============================================ --}}
    {{-- HERO                                          --}}
    {{-- ============================================ --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-blue-50/60 p-5 shadow-sm sm:p-8 lg:p-10">
        <div class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 rounded-full bg-blue-200/50 blur-3xl sm:h-72 sm:w-72"></div>
        <div class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-emerald-200/40 blur-3xl sm:h-72 sm:w-72"></div>

        <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <div class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 px-3 py-1.5 text-xs font-medium text-slate-600 backdrop-blur-md mb-3">
                    <i data-lucide="ticket" class="h-3.5 w-3.5"></i>
                    Detail Tiket
                </div>

                <h2 class="text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl font-mono">
                    {{ $laporan->nomor_tiket }}
                </h2>
                <p class="mt-3 text-sm text-slate-500 sm:text-base">
                    Detail laporan dan riwayat proses.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-semibold border {{ $urgensiClass }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $urgensiDot }}"></span>
                    {{ $laporan->urgencyLabel() }}
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-semibold {{ $statusClass }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $statusDot }}"></span>
                    {{ $laporan->statusLabel() }}
                </span>
                <a href="{{ $backUrl }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
                    <i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali
                </a>
            </div>
        </div>
    </section>

    {{-- GRID: INFORMASI & TIMELINE --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-5">
        {{-- CARD: INFORMASI LAPORAN --}}
        <section class="rounded-3xl border border-slate-200/70 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50/50 px-4 py-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900">
                        <i data-lucide="info" class="h-5 w-5 text-brand-300"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Informasi Laporan</h3>
                        <p class="text-sm text-slate-500">Detail mesin dan deskripsi.</p>
                    </div>
                </div>
            </div>
            <div class="p-4 sm:p-6">
                <dl class="space-y-4 text-sm">
                    <div class="flex flex-col sm:flex-row sm:items-start gap-1 sm:gap-4">
                        <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider sm:w-32 sm:shrink-0">Pelapor</dt>
                        <dd class="text-slate-900 font-medium">{{ $laporan->user?->nama_user ?? '-' }}</dd>
                    </div>
                    <div class="flex flex-col sm:flex-row sm:items-start gap-1 sm:gap-4">
                        <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider sm:w-32 sm:shrink-0">Produk</dt>
                        <dd class="flex items-center gap-1.5 text-slate-700"><i data-lucide="package" class="h-3.5 w-3.5 text-slate-400 shrink-0"></i><span>{{ $laporan->produk ?: '-' }}</span></dd>
                    </div>
                    <div class="flex flex-col sm:flex-row sm:items-start gap-1 sm:gap-4">
                        <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider sm:w-32 sm:shrink-0">Mesin</dt>
                        <dd class="flex items-center gap-1.5 text-slate-700"><i data-lucide="cpu" class="h-3.5 w-3.5 text-slate-400 shrink-0"></i><span>{{ $laporan->mesin?->nama_mesin ?? '-' }}</span></dd>
                    </div>
                    <div class="flex flex-col sm:flex-row sm:items-start gap-1 sm:gap-4">
                        <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider sm:w-32 sm:shrink-0">Line</dt>
                        <dd class="flex items-center gap-1.5 text-slate-700"><i data-lucide="git-branch" class="h-3.5 w-3.5 text-slate-400 shrink-0"></i><span>{{ $laporan->line?->nama_line_produksi ?? '-' }}</span></dd>
                    </div>
                    <div class="flex flex-col sm:flex-row sm:items-start gap-1 sm:gap-4">
                        <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider sm:w-32 sm:shrink-0">Tanggal Lapor</dt>
                        <dd class="flex items-center gap-1.5 text-slate-700"><i data-lucide="calendar" class="h-3.5 w-3.5 text-slate-400 shrink-0"></i><span>{{ $laporan->tanggal_lapor?->format('d-m-Y H:i') ?? '-' }}</span></dd>
                    </div>
                    <div class="pt-4 border-t border-slate-100">
                        <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Deskripsi Kerusakan</dt>
                        <dd class="text-slate-700 leading-relaxed whitespace-pre-line bg-slate-50 p-3 rounded-xl border border-slate-100">{{ $laporan->deskripsi_kerusakan ?: '-' }}</dd>
                    </div>
                </dl>
            </div>
        </section>

        {{-- CARD: TIMELINE --}}
        <section class="rounded-3xl border border-slate-200/70 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50/50 px-4 py-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900">
                        <i data-lucide="history" class="h-5 w-5 text-brand-300"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Riwayat & Timeline</h3>
                        <p class="text-sm text-slate-500">Alur proses laporan dari awal hingga akhir.</p>
                    </div>
                </div>
            </div>
            <div class="p-4 sm:p-6">
                <div class="relative border-l-2 border-slate-200 ml-3 space-y-6">
                    @forelse($timeline as $item)
                        @php $isVerifikasi = $item['type'] === 'verifikasi'; $data = $item['data']; @endphp
                        <div class="relative pl-6">
                            <div class="absolute -left-[17px] top-0.5 flex h-8 w-8 items-center justify-center rounded-full border-4 border-white {{ $isVerifikasi ? ($data->hasil_verifikasi === 'disetujui' ? 'bg-emerald-100' : 'bg-red-100') : 'bg-purple-100' }}">
                                <i data-lucide="{{ $isVerifikasi ? ($data->hasil_verifikasi === 'disetujui' ? 'check' : 'x') : 'wrench' }}" class="h-3.5 w-3.5 {{ $isVerifikasi ? ($data->hasil_verifikasi === 'disetujui' ? 'text-emerald-600' : 'text-red-600') : 'text-purple-600' }}"></i>
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2 mb-1">
                                    <strong class="text-sm text-slate-900">
                                        @if($isVerifikasi) {{ $data->jenis_verifikasi === 'verifikasi_awal' ? 'Verifikasi Awal' : 'Verifikasi Akhir' }}
                                        @else {{ config('laporin.repair_statuses.' . $data->status_pekerjaan, $data->status_pekerjaan) }} @endif
                                    </strong>
                                    @if($isVerifikasi)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $data->hasil_verifikasi === 'disetujui' ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700' }}">{{ ucfirst($data->hasil_verifikasi) }}</span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-2 text-xs text-slate-600 mb-2">
                                    <span>oleh <strong class="text-slate-800">{{ $isVerifikasi ? ($data->leader?->nama_user ?? '-') : ($data->teknisi?->nama_user ?? '-') }}</strong></span>
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider {{ $isVerifikasi ? 'bg-emerald-50 text-emerald-700' : 'bg-purple-50 text-purple-700' }}">{{ $isVerifikasi ? 'Leader' : 'Teknisi' }}</span>
                                </div>
                                @if($isVerifikasi && $data->catatan_verifikasi)
                                    <p class="text-xs text-slate-600 italic bg-slate-50 p-2 rounded-lg border border-slate-100">"{{ $data->catatan_verifikasi }}"</p>
                                @endif
                                @if(!$isVerifikasi)
                                    <div class="mt-2 space-y-1.5 bg-slate-50 p-3 rounded-lg border border-slate-100">
                                        @if($data->tindakan) <div class="flex gap-2 text-xs"><span class="font-semibold text-slate-500 shrink-0">Tindakan:</span><span class="text-slate-700">{{ $data->tindakan }}</span></div> @endif
                                        @if($data->sparepart_diganti) <div class="flex gap-2 text-xs"><span class="font-semibold text-slate-500 shrink-0">Sparepart:</span><span class="text-slate-700">{{ $data->sparepart_diganti }}</span></div> @endif
                                        @if($data->catatan) <div class="flex gap-2 text-xs"><span class="font-semibold text-slate-500 shrink-0">Catatan:</span><span class="text-slate-700 italic">"{{ $data->catatan }}"</span></div> @endif
                                    </div>
                                @endif
                                @if($data->created_at) <p class="text-[10px] text-slate-400 mt-2">{{ $data->created_at->format('d-m-Y H:i') }}</p> @endif
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center pl-6">
                            <div class="flex flex-col items-center gap-2 text-slate-400">
                                <i data-lucide="clock" class="h-8 w-8"></i><p class="text-sm">Belum ada riwayat proses.</p>
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>
        </section>
    </div>

    {{-- LAMPIRAN --}}
    <section class="rounded-3xl border border-slate-200/70 bg-white shadow-sm overflow-hidden">
        <div class="border-b border-slate-100 bg-slate-50/50 px-4 py-4 sm:px-6">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100">
                    <i data-lucide="paperclip" class="h-5 w-5 text-emerald-600"></i>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Lampiran Pendukung</h3>
                    <p class="text-sm text-slate-500">Foto atau dokumen yang diunggah pelapor.</p>
                </div>
            </div>
        </div>
        <div class="p-4 sm:p-6">
            @if ($laporan->lampiran->isNotEmpty())
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach ($laporan->lampiran as $lampiran)
                        <a href="{{ route('laporan.lampiran', [$laporan, $lampiran]) }}" target="_blank"
                           class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 transition hover:border-slate-300 hover:bg-white">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white border border-slate-200">
                                <i data-lucide="{{ str_contains((string) $lampiran->file_type, 'image') ? 'image' : 'file-text' }}" class="h-4 w-4 text-slate-500"></i>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-semibold text-slate-900">{{ basename($lampiran->file_path) }}</span>
                                <span class="block text-[11px] text-slate-400">{{ $lampiran->file_type ?: 'Berkas' }}</span>
                            </span>
                            <i data-lucide="eye" class="h-4 w-4 shrink-0 text-slate-400"></i>
                        </a>
                    @endforeach
                </div>
            @else
                <div class="py-6 text-center text-slate-400">
                    <i data-lucide="paperclip" class="mx-auto mb-2 h-8 w-8"></i>
                    <p class="text-sm">Tidak ada lampiran pada laporan ini.</p>
                </div>
            @endif
        </div>
    </section>

    {{-- ACTION FORMS (Teknisi & Leader) --}}

    @if($canTake)
        <section class="rounded-3xl border border-blue-200 bg-blue-50 shadow-sm overflow-hidden">
            <div class="border-b border-blue-200 px-4 py-4 sm:px-6 flex items-center gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-100">
                    <i data-lucide="hand" class="h-5 w-5 text-blue-600"></i>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-blue-900">Konfirmasi Pengambilan Laporan</h3>
                    <p class="text-sm text-blue-700">Masukkan password akun Anda untuk mulai mengerjakan laporan.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('teknisi.laporan.take', $laporan) }}" class="p-4 sm:p-6">
                @csrf
                <div class="max-w-md">
                    <label for="password_pengambilan" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-blue-800">Password Akun <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <i data-lucide="lock" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input type="password" id="password_pengambilan" name="password" required autocomplete="current-password" placeholder="Masukkan password akun Anda"
                               class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                    </div>
                    @error('password') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                    @error('laporan') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="mt-6 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3">
                    <a href="{{ $backUrl }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                        <i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali
                    </a>
                    <button type="submit" onclick="return confirm('Pastikan laporan ini akan Anda ambil. Lanjutkan?');" class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-6 py-2.5 text-sm font-semibold text-white shadow-lg shadow-blue-600/15 transition hover:-translate-y-0.5 hover:bg-blue-700">
                        <i data-lucide="shield-check" class="h-4 w-4"></i> Konfirmasi Pengambilan
                    </button>
                </div>
            </form>
        </section>
    @endif

    @if($canVerifyAwal || $canVerifyAkhir)
        <section class="rounded-3xl border border-slate-200/70 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50/50 px-4 py-4 sm:px-6 flex items-center gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900">
                    <i data-lucide="shield-check" class="h-5 w-5 text-brand-300"></i>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-slate-900">{{ $canVerifyAwal ? 'Verifikasi Awal Laporan' : 'Verifikasi Akhir Perbaikan' }}</h3>
                    <p class="text-sm text-slate-500">{{ $canVerifyAwal ? 'Periksa laporan ini. Setujui jika valid, tolak jika perlu perbaikan.' : 'Periksa hasil perbaikan Teknisi. Setujui jika sudah selesai.' }}</p>
                </div>
            </div>
            <form method="POST" action="{{ $canVerifyAwal ? route('leader.laporan.verify', $laporan) : route('leader.laporan.finalVerify', $laporan) }}" class="p-4 sm:p-6 lg:p-8">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    @if($canVerifyAwal)
                    <div class="md:col-span-2">
                        <label for="urgensi_verifikasi_awal" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">Tingkat Urgensi <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <i data-lucide="alert-triangle" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400 z-10"></i>
                            <select name="tingkat_urgensi" id="urgensi_verifikasi_awal" required class="w-full appearance-none rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-10 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                                @foreach(config('laporin.urgencies', []) as $key => $label)
                                    <option value="{{ $key }}" @selected(old('tingkat_urgensi', $laporan->tingkat_urgensi) === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <i data-lucide="chevron-down" class="pointer-events-none absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        </div>
                        @error('tingkat_urgensi') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                    </div>
                    @endif

                    <div class="md:col-span-2">
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">Hasil Verifikasi <span class="text-red-500">*</span></label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label class="relative flex items-center gap-3 p-4 rounded-xl border-2 border-slate-200 bg-white cursor-pointer hover:border-emerald-300 has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50 transition">
                                <input type="radio" name="hasil_verifikasi" value="disetujui" class="peer sr-only" required>
                                <span class="h-5 w-5 rounded-full border-2 border-slate-300 flex items-center justify-center shrink-0 peer-checked:border-emerald-500 peer-checked:bg-emerald-500"><span class="h-2 w-2 rounded-full bg-white"></span></span>
                                <div><p class="font-semibold text-slate-900 text-sm">Setujui</p><p class="text-xs text-slate-500 mt-0.5">{{ $canVerifyAwal ? 'Laporan valid, kirim ke Teknisi' : 'Perbaikan tuntas, tutup tiket' }}</p></div>
                            </label>
                            <label class="relative flex items-center gap-3 p-4 rounded-xl border-2 border-slate-200 bg-white cursor-pointer hover:border-red-300 has-[:checked]:border-red-500 has-[:checked]:bg-red-50 transition">
                                <input type="radio" name="hasil_verifikasi" value="ditolak" class="peer sr-only" required>
                                <span class="h-5 w-5 rounded-full border-2 border-slate-300 flex items-center justify-center shrink-0 peer-checked:border-red-500 peer-checked:bg-red-500"><span class="h-2 w-2 rounded-full bg-white"></span></span>
                                <div><p class="font-semibold text-slate-900 text-sm">Tolak</p><p class="text-xs text-slate-500 mt-0.5">{{ $canVerifyAwal ? 'Perlu diperbaiki Operator' : 'Belum tuntas, kembalikan ke Teknisi' }}</p></div>
                            </label>
                        </div>
                        @error('hasil_verifikasi') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="md:col-span-2">
                        <label for="catatan_verifikasi" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">Catatan Verifikasi</label>
                        <div class="relative">
                            <i data-lucide="message-square" class="pointer-events-none absolute left-4 top-3.5 h-4 w-4 text-slate-400"></i>
                            <textarea name="catatan_verifikasi" id="catatan_verifikasi" rows="3" maxlength="500" placeholder="Catatan tambahan (wajib jika menolak)."
                                      class="w-full resize-none rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">{{ old('catatan_verifikasi') }}</textarea>
                        </div>
                        @error('catatan_verifikasi') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="mt-6 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3">
                    <button type="submit" onclick="return confirm('Yakin ingin menyimpan verifikasi ini?');" class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-6 py-2.5 text-sm font-semibold text-white shadow-lg shadow-slate-900/15 transition hover:-translate-y-0.5 hover:bg-slate-800">
                        <i data-lucide="save" class="h-4 w-4 text-brand-300"></i> Simpan Verifikasi
                    </button>
                </div>
            </form>
        </section>
    @endif

    {{-- HANYA RENDER JIKA DIA ADALAH TEKNISI YANG MEMEGANG TIKET INI --}}
    @if($canUpdatePerbaikan)
        <section id="perbaikan" class="rounded-3xl border border-slate-200/70 bg-white shadow-sm overflow-hidden scroll-mt-20">
            <div class="border-b border-slate-100 bg-slate-50/50 px-4 py-4 sm:px-6 flex items-center gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100">
                    <i data-lucide="edit-3" class="h-5 w-5 text-indigo-600"></i>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Update Status Perbaikan</h3>
                    <p class="text-sm text-slate-500">Perbarui progres pekerjaan Anda. Status <strong>Selesai</strong> akan mengirim laporan ke Leader.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('teknisi.laporan.update', $laporan) }}" class="p-4 sm:p-6 lg:p-8">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="md:col-span-2">
                        <label for="status_pekerjaan" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">Status Pekerjaan <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <i data-lucide="activity" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400 z-10"></i>
                            <select name="status_pekerjaan" id="status_pekerjaan" required class="w-full appearance-none rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-10 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                                <option value="">-- Pilih Status --</option>
                                @foreach(config('laporin.repair_statuses') as $key => $label)
                                    @if($key !== 'pending')
                                        <option value="{{ $key }}" @selected(old('status_pekerjaan') === $key)>{{ $label }}</option>
                                    @endif
                                @endforeach
                            </select>
                            <i data-lucide="chevron-down" class="pointer-events-none absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        </div>
                        @error('status_pekerjaan') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="md:col-span-2">
                        <label for="tindakan" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">Tindakan yang Dilakukan</label>
                        <div class="relative">
                            <i data-lucide="clipboard-list" class="pointer-events-none absolute left-4 top-3.5 h-4 w-4 text-slate-400"></i>
                            <textarea name="tindakan" id="tindakan" rows="3" placeholder="Contoh: Pengecekan rangkaian kelistrikan, penggantian bearing, dll."
                                      class="w-full resize-none rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">{{ old('tindakan') }}</textarea>
                        </div>
                        @error('tindakan') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="md:col-span-2">
                        <label for="sparepart_diganti" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">Sparepart yang Diganti</label>
                        <div class="relative">
                            <i data-lucide="package" class="pointer-events-none absolute left-4 top-3.5 h-4 w-4 text-slate-400"></i>
                            <textarea name="sparepart_diganti" id="sparepart_diganti" rows="2" placeholder="Contoh: Bearing 6204, V-belt A45, dll. Kosongkan jika tidak ada."
                                      class="w-full resize-none rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">{{ old('sparepart_diganti') }}</textarea>
                        </div>
                        @error('sparepart_diganti') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="waktu_mulai" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">Waktu Mulai</label>
                        <div class="relative">
                            <i data-lucide="play-circle" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                            <input type="datetime-local" name="waktu_mulai" id="waktu_mulai" value="{{ old('waktu_mulai', now()->format('Y-m-d\TH:i')) }}"
                                   class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                        </div>
                        @error('waktu_mulai') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="waktu_selesai" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">Waktu Selesai</label>
                        <div class="relative">
                            <i data-lucide="check-circle" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                            <input type="datetime-local" name="waktu_selesai" id="waktu_selesai" value="{{ old('waktu_selesai') }}"
                                   class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                        </div>
                        @error('waktu_selesai') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="md:col-span-2">
                        <label for="catatan" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">Catatan Tambahan</label>
                        <div class="relative">
                            <i data-lucide="message-square" class="pointer-events-none absolute left-4 top-3.5 h-4 w-4 text-slate-400"></i>
                            <textarea name="catatan" id="catatan" rows="2" placeholder="Catatan tambahan (opsional)."
                                      class="w-full resize-none rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">{{ old('catatan') }}</textarea>
                        </div>
                        @error('catatan') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4">
                    <div class="flex items-start gap-2">
                        <i data-lucide="info" class="h-4 w-4 text-amber-600 shrink-0 mt-0.5"></i>
                        <p class="text-xs text-amber-800">Jika Anda memilih status <strong>Selesai</strong>, laporan akan otomatis dikirim ke Leader Area untuk <strong>verifikasi akhir</strong>.</p>
                    </div>
                </div>
                <div class="mt-6 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3">
                    <a href="{{ $backUrl }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                        <i data-lucide="x" class="h-4 w-4"></i> Kembali
                    </a>
                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-6 py-2.5 text-sm font-semibold text-white shadow-lg shadow-slate-900/15 transition hover:-translate-y-0.5 hover:bg-slate-800">
                        <i data-lucide="save" class="h-4 w-4 text-brand-300"></i> Simpan Update
                    </button>
                </div>
            </form>
        </section>
    @endif

</div>
@endsection

@push('scripts')
    @include('partials.motion')
@endpush