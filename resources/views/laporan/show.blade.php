@extends('layouts.app')

@section('title', 'Detail Laporan')
@section('heading', 'Detail Laporan')

@section('content')

@php
    // Warna badge urgensi
    $urgensi = strtolower($laporan->tingkat_urgensi ?? '');

    if (str_contains($urgensi, 'kritis')) {
        $urgensiClass = 'bg-red-50 text-red-700 border-red-200';
        $urgensiDot = 'bg-red-500';
    } elseif (str_contains($urgensi, 'tinggi')) {
        $urgensiClass = 'bg-orange-50 text-orange-700 border-orange-200';
        $urgensiDot = 'bg-orange-500';
    } elseif (str_contains($urgensi, 'sedang')) {
        $urgensiClass = 'bg-amber-50 text-amber-700 border-amber-200';
        $urgensiDot = 'bg-amber-500';
    } elseif (str_contains($urgensi, 'rendah')) {
        $urgensiClass = 'bg-green-50 text-green-700 border-green-200';
        $urgensiDot = 'bg-green-500';
    } else {
        $urgensiClass = 'bg-slate-100 text-slate-700 border-slate-200';
        $urgensiDot = 'bg-slate-400';
    }

    // Warna badge status
    $statusClass = 'bg-blue-50 text-blue-700';
    $statusDot = 'bg-blue-500';

    switch ($laporan->status_laporan) {
        case 'selesai':
            $statusClass = 'bg-green-50 text-green-700';
            $statusDot = 'bg-green-500';
            break;

        case 'ditolak_leader':
            $statusClass = 'bg-red-50 text-red-700';
            $statusDot = 'bg-red-500';
            break;

        case 'menunggu_verifikasi_leader':
        case 'menunggu_verifikasi_selesai':
            $statusClass = 'bg-amber-50 text-amber-700';
            $statusDot = 'bg-amber-500';
            break;
    }

    // ROLE & PERMISSION USER
    $user = auth()->user();
    $hakAkses = $user->role?->hak_akses ?? '';

    $isTeknisi = $hakAkses === 'teknisi';

    $bisaVerifikasiAwal = $user->hasPermission('laporan.verify');
    $bisaVerifikasiAkhir = $user->hasPermission('laporan.final_verify');

    // Status aktif teknisi
    $statusAktifTeknisi = [
        'diambil_teknisi',
        'dalam_pengecekan',
        'menunggu_sparepart',
        'sedang_diperbaiki',
        'perbaikan_ulang',
    ];

    $lastRiwayat = $laporan->riwayatPerbaikan()
        ->latest('id_riwayat')
        ->first();

    $isCurrentTeknisi = $lastRiwayat
        && (int) $lastRiwayat->id_user === (int) $user->id_user;

    // TEKNISI: Bisa mengambil laporan?
    $canTake = $isTeknisi
        && $laporan->status_laporan === 'disetujui_leader';

    // TEKNISI: Bisa memperbarui perbaikan?
    $canUpdatePerbaikan = $isTeknisi
        && in_array($laporan->status_laporan, $statusAktifTeknisi, true)
        && $isCurrentTeknisi;

    // LEADER: Verifikasi awal
    $canVerifyAwal = $bisaVerifikasiAwal
        && $laporan->status_laporan === 'menunggu_verifikasi_leader';

    // LEADER: Verifikasi akhir
    $canVerifyAkhir = $bisaVerifikasiAkhir
        && $laporan->status_laporan === 'menunggu_verifikasi_selesai';

    // ============================================
    // GABUNGKAN TIMELINE (Verifikasi + Perbaikan)
    // ============================================
    $timeline = collect();

    // 1. Masukkan data verifikasi
    foreach ($laporan->verifikasi as $v) {
        $timeline->push([
            'type' => 'verifikasi',
            'date' => $v->created_at,
            'data' => $v,
        ]);
    }

    // 2. Masukkan data perbaikan
    foreach ($laporan->riwayatPerbaikan as $r) {
        $timeline->push([
            'type' => 'perbaikan',
            'date' => $r->created_at,
            'data' => $r,
        ]);
    }

    // 3. Urutkan berdasarkan tanggal (terlama ke terbaru)
    $timeline = $timeline->sortBy('date')->values();
@endphp


{{-- ============================================ --}}
{{-- PAGE HEADER --}}
{{-- ============================================ --}}
<div class="mb-5 sm:mb-6">

    <div class="flex items-center gap-2 mb-2">
        <a href="{{ route('laporan.index') }}"
           class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-slate-200 bg-white text-slate-500 hover:bg-slate-50 hover:text-slate-900 transition">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
        </a>

        <span class="text-xs font-medium text-slate-400">
            Kembali ke riwayat laporan
        </span>
    </div>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <div class="w-8 h-8 rounded-lg bg-slate-900 flex items-center justify-center shrink-0">
                    <i data-lucide="ticket" class="w-4 h-4 text-brand-300"></i>
                </div>

                <h2 class="text-xl sm:text-2xl font-bold text-slate-900 font-mono">
                    {{ $laporan->nomor_tiket }}
                </h2>
            </div>

            <p class="text-sm text-slate-500 mt-1">
                Detail laporan dan riwayat proses.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border {{ $urgensiClass }}">
                <span class="w-1.5 h-1.5 rounded-full {{ $urgensiDot }}"></span>
                {{ $laporan->urgencyLabel() }}
            </span>

            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold {{ $statusClass }}">
                <span class="w-1.5 h-1.5 rounded-full {{ $statusDot }}"></span>
                {{ $laporan->statusLabel() }}
            </span>
        </div>
    </div>
</div>

{{-- ============================================ --}}
{{-- TOMBOL PERBAIKI JIKA DITOLAK LEADER --}}
{{-- ============================================ --}}
@if(
    (int) $laporan->id_user === (int) $user->id_user
    && $laporan->status_laporan === 'ditolak_leader'
)
    <div class="mb-5 p-4 rounded-xl bg-amber-50 border border-amber-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex items-start gap-3">
            <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-600 shrink-0 mt-0.5"></i>

            <div>
                <strong class="block text-sm text-amber-900">
                    Laporan ditolak oleh Leader
                </strong>

                <p class="text-xs text-amber-700 mt-0.5">
                    Silakan perbaiki laporan Anda lalu kirim ulang.
                </p>
            </div>
        </div>

        <a href="{{ route('laporan.edit', $laporan) }}"
           class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl shrink-0 bg-amber-600 text-white text-sm font-semibold hover:bg-amber-700 transition">
            <i data-lucide="pencil" class="w-4 h-4"></i>
            <span>Perbaiki Laporan</span>
        </a>
    </div>
@endif


{{-- ============================================ --}}
{{-- GRID: INFORMASI LAPORAN + TIMELINE TERPADU --}}
{{-- ============================================ --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-5 mb-4 sm:mb-5">

    {{-- CARD: INFORMASI LAPORAN --}}
    <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">

        <div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex items-center gap-2">
            <div class="w-8 h-8 rounded-lg bg-blue-100 flex items-center justify-center shrink-0">
                <i data-lucide="info" class="w-4 h-4 text-blue-600"></i>
            </div>

            <h3 class="font-bold text-slate-900">Informasi Laporan</h3>
        </div>

        <div class="p-4 sm:p-5">
            <dl class="space-y-3.5 text-sm">

                <div class="flex flex-col sm:flex-row sm:items-start gap-1 sm:gap-4">
                    <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider sm:w-32 sm:shrink-0">
                        Pelapor
                    </dt>
                    <dd class="text-slate-900 font-medium">
                        {{ $laporan->user?->nama_user ?? '-' }}
                    </dd>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-start gap-1 sm:gap-4">
                    <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider sm:w-32 sm:shrink-0">
                        Mesin
                    </dt>
                    <dd class="flex items-center gap-1.5 text-slate-700">
                        <i data-lucide="cpu" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                        <span>{{ $laporan->mesin?->nama_mesin ?? '-' }}</span>
                    </dd>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-start gap-1 sm:gap-4">
                    <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider sm:w-32 sm:shrink-0">
                        Line
                    </dt>
                    <dd class="flex items-center gap-1.5 text-slate-700">
                        <i data-lucide="git-branch" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                        <span>{{ $laporan->line?->nama_line_produksi ?? '-' }}</span>
                    </dd>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-start gap-1 sm:gap-4">
                    <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider sm:w-32 sm:shrink-0">
                        Tanggal Lapor
                    </dt>
                    <dd class="flex items-center gap-1.5 text-slate-700">
                        <i data-lucide="calendar" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                        <span>{{ $laporan->tanggal_lapor?->format('d-m-Y H:i') ?? '-' }}</span>
                    </dd>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-start gap-1 sm:gap-4">
                    <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider sm:w-32 sm:shrink-0">
                        Tingkat Urgensi
                    </dt>

                    <dd>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border
                            {{ $urgensiClass }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $urgensiDot }}"></span>
                            {{ $laporan->urgencyLabel() }}
                        </span>
                    </dd>
                </div>

                <div class="pt-3 border-t border-slate-100">
                    <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                        Deskripsi Kerusakan
                    </dt>
                    <dd class="text-slate-700 leading-relaxed whitespace-pre-line">
                        {{ $laporan->deskripsi_kerusakan ?: '-' }}
                    </dd>
                </div>

            </dl>
        </div>
    </div>


    {{-- CARD: TIMELINE TERPADU (VERIFIKASI + PERBAIKAN) --}}
    <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">

        <div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex items-center gap-2">
            <div class="w-8 h-8 rounded-lg bg-emerald-100 flex items-center justify-center shrink-0">
                <i data-lucide="history" class="w-4 h-4 text-emerald-600"></i>
            </div>

            <div>
                <h3 class="font-bold text-slate-900">Riwayat & Timeline</h3>
                <p class="text-xs text-slate-500">Alur proses laporan dari awal hingga akhir.</p>
            </div>
        </div>

        <div class="p-4 sm:p-5">
            <div class="relative border-l-2 border-slate-200 ml-3 space-y-6">
                @forelse($timeline as $item)
                    @php
                        $isVerifikasi = $item['type'] === 'verifikasi';
                        $data = $item['data'];
                    @endphp

                    <div class="relative pl-6">
                        {{-- Dot Icon --}}
                        <div class="absolute -left-[17px] top-0.5 w-8 h-8 rounded-full flex items-center justify-center border-4 border-white
                            {{ $isVerifikasi ? ($data->hasil_verifikasi === 'disetujui' ? 'bg-emerald-100' : 'bg-red-100') : 'bg-purple-100' }}">
                            <i data-lucide="{{ $isVerifikasi ? ($data->hasil_verifikasi === 'disetujui' ? 'check' : 'x') : 'wrench' }}"
                               class="w-3.5 h-3.5 {{ $isVerifikasi ? ($data->hasil_verifikasi === 'disetujui' ? 'text-emerald-600' : 'text-red-600') : 'text-purple-600' }}"></i>
                        </div>

                        {{-- Konten --}}
                        <div>
                            <div class="flex flex-wrap items-center gap-2 mb-1">
                                <strong class="text-sm text-slate-900">
                                    @if($isVerifikasi)
                                        {{ $data->jenis_verifikasi === 'verifikasi_awal' ? 'Verifikasi Awal' : 'Verifikasi Akhir' }}
                                    @else
                                        {{ config('laporin.repair_statuses.' . $data->status_pekerjaan, $data->status_pekerjaan) }}
                                    @endif
                                </strong>

                                @if($isVerifikasi)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $data->hasil_verifikasi === 'disetujui' ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700' }}">
                                        {{ ucfirst($data->hasil_verifikasi) }}
                                    </span>
                                @endif
                            </div>

                            <div class="flex items-center gap-2 text-xs text-slate-600 mb-2">
                                <span>oleh <strong class="text-slate-800">{{ $isVerifikasi ? ($data->leader?->nama_user ?? '-') : ($data->teknisi?->nama_user ?? '-') }}</strong></span>
                                {{-- BADGE ROLE --}}
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider
                                    {{ $isVerifikasi ? 'bg-emerald-50 text-emerald-700' : 'bg-purple-50 text-purple-700' }}">
                                    {{ $isVerifikasi ? 'Leader' : 'Teknisi' }}
                                </span>
                            </div>

                            {{-- Detail Verifikasi --}}
                            @if($isVerifikasi && $data->catatan_verifikasi)
                                <p class="text-xs text-slate-600 italic bg-slate-50 p-2 rounded-lg border border-slate-100">
                                    "{{ $data->catatan_verifikasi }}"
                                </p>
                            @endif

                            {{-- Detail Perbaikan --}}
                            @if(!$isVerifikasi)
                                <div class="mt-2 space-y-1.5">
                                    @if($data->tindakan)
                                        <div class="flex gap-2 text-xs">
                                            <span class="font-semibold text-slate-500 shrink-0">Tindakan:</span>
                                            <span class="text-slate-700">{{ $data->tindakan }}</span>
                                        </div>
                                    @endif

                                    @if($data->sparepart_diganti)
                                        <div class="flex gap-2 text-xs">
                                            <span class="font-semibold text-slate-500 shrink-0">Sparepart:</span>
                                            <span class="text-slate-700">{{ $data->sparepart_diganti }}</span>
                                        </div>
                                    @endif

                                    @if($data->catatan)
                                        <div class="flex gap-2 text-xs">
                                            <span class="font-semibold text-slate-500 shrink-0">Catatan:</span>
                                            <span class="text-slate-700 italic">"{{ $data->catatan }}"</span>
                                        </div>
                                    @endif
                                </div>
                            @endif

                            {{-- Waktu --}}
                            @if($data->created_at)
                                <p class="text-[10px] text-slate-400 mt-2">
                                    {{ $data->created_at->format('d-m-Y H:i') }}
                                </p>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="py-8 text-center pl-6">
                        <div class="flex flex-col items-center gap-2 text-slate-400">
                            <i data-lucide="clock" class="w-8 h-8"></i>
                            <p class="text-sm">Belum ada riwayat proses.</p>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

</div>

{{-- ============================================ --}}
{{-- CARD: TEKNISI - KONFIRMASI AMBIL LAPORAN --}}
{{-- ============================================ --}}
@if($canTake)
    <div class="rounded-2xl bg-blue-50 border border-blue-200 overflow-hidden mb-4 sm:mb-5">

        <div class="p-4 sm:p-5">
            <div class="flex items-start gap-3 mb-4">
                <div class="w-10 h-10 rounded-xl bg-blue-100 flex items-center justify-center shrink-0">
                    <i data-lucide="hand" class="w-5 h-5 text-blue-600"></i>
                </div>

                <div>
                    <p class="font-semibold text-blue-900">
                        Konfirmasi Pengambilan Laporan
                    </p>

                    <p class="text-xs text-blue-700 mt-1">
                        Laporan sudah disetujui Leader. Masukkan password akun
                        Anda untuk mengonfirmasi pengambilan dan mulai mengerjakan laporan.
                    </p>
                </div>
            </div>

            <form
                method="POST"
                action="{{ route('teknisi.laporan.take', $laporan) }}"
                class="space-y-3"
            >
                @csrf

                <div>
                    <label
                        for="password_pengambilan"
                        class="block text-xs font-semibold text-slate-700 mb-2"
                    >
                        Password Akun
                        <span class="text-red-500">*</span>
                    </label>

                    <input
                        type="password"
                        id="password_pengambilan"
                        name="password"
                        required
                        autocomplete="current-password"
                        placeholder="Masukkan password akun Anda"
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-white text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                    >

                    @error('password')
                        <p class="text-xs text-red-600 mt-1.5">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                @error('laporan')
                    <p class="text-xs text-red-600">
                        {{ $message }}
                    </p>
                @enderror

                <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-1">
                    <a
                        href="{{ route('teknisi.laporan.index') }}"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-semibold text-slate-600 hover:bg-slate-100 transition"
                    >
                        <i data-lucide="arrow-left" class="w-4 h-4"></i>
                        <span>Kembali</span>
                    </a>

                    <button
                        type="submit"
                        onclick="return confirm('Pastikan laporan ini akan Anda ambil. Lanjutkan?');"
                        class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700 transition"
                    >
                        <i data-lucide="shield-check" class="w-4 h-4"></i>
                        <span>Konfirmasi Pengambilan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif

{{-- ============================================ --}}
{{-- CARD: LEADER - VERIFIKASI AWAL --}}
{{-- ============================================ --}}
@if($canVerifyAwal)
    <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden mb-4 sm:mb-5">

        <div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex items-center gap-2">
            <div class="w-8 h-8 rounded-lg bg-amber-100 flex items-center justify-center shrink-0">
                <i data-lucide="shield-check" class="w-4 h-4 text-amber-600"></i>
            </div>

            <div>
                <h3 class="font-bold text-slate-900">Verifikasi Awal Laporan</h3>
                <p class="text-xs text-slate-500">
                    Periksa laporan ini. Setujui jika valid, tolak jika perlu perbaikan dari Operator.
                </p>
            </div>
        </div>

        <form method="POST" action="{{ route('leader.laporan.verify', $laporan) }}" class="p-4 sm:p-5">
            @csrf
            
            {{-- PILIH TINGKAT URGENSI --}}
            <div class="mb-4">
                <label for="urgensi_verifikasi_awal"
                    class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Tingkat Urgensi
                    <span class="text-red-500">*</span>
                </label>

                <div class="relative">
                    <i data-lucide="alert-triangle"
                    class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>

                    <select name="tingkat_urgensi"
                            id="urgensi_verifikasi_awal"
                            required
                            class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-orange-500">
                        @foreach(config('laporin.urgencies', []) as $key => $label)
                            <option value="{{ $key }}"
                                @selected(old('tingkat_urgensi', $laporan->tingkat_urgensi) === $key)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @error('tingkat_urgensi')
                    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                @enderror

                <p class="text-xs text-slate-500 mt-1.5">
                    Urgensi baru disimpan jika laporan disetujui. Jika ditolak,
                    tingkat urgensi tetap seperti sebelumnya.
                </p>
            </div>

            <div class="mb-4">
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Hasil Verifikasi <span class="text-red-500">*</span>
                </label>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="relative flex items-center gap-3 p-4 rounded-xl border-2 border-slate-200 bg-white cursor-pointer hover:border-emerald-300 has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50 transition">
                        <input type="radio" name="hasil_verifikasi" value="disetujui" class="peer sr-only" required>

                        <span class="w-5 h-5 rounded-full border-2 border-slate-300 flex items-center justify-center shrink-0 peer-checked:border-emerald-500 peer-checked:bg-emerald-500">
                            <span class="w-2 h-2 rounded-full bg-white"></span>
                        </span>

                        <div>
                            <p class="font-semibold text-slate-900 text-sm">Setujui</p>
                            <p class="text-xs text-slate-500 mt-0.5">Laporan valid, kirim ke antrean Teknisi</p>
                        </div>
                    </label>

                    <label class="relative flex items-center gap-3 p-4 rounded-xl border-2 border-slate-200 bg-white cursor-pointer hover:border-red-300 has-[:checked]:border-red-500 has-[:checked]:bg-red-50 transition">
                        <input type="radio" name="hasil_verifikasi" value="ditolak" class="peer sr-only" required>

                        <span class="w-5 h-5 rounded-full border-2 border-slate-300 flex items-center justify-center shrink-0 peer-checked:border-red-500 peer-checked:bg-red-500">
                            <span class="w-2 h-2 rounded-full bg-white"></span>
                        </span>

                        <div>
                            <p class="font-semibold text-slate-900 text-sm">Tolak</p>
                            <p class="text-xs text-slate-500 mt-0.5">Laporan perlu diperbaiki Operator</p>
                        </div>
                    </label>
                </div>

                @error('hasil_verifikasi')
                    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-4">
                <label for="catatan_verifikasi" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Catatan Verifikasi
                </label>

                <div class="relative">
                    <i data-lucide="message-square" class="absolute left-3.5 top-3.5 w-4 h-4 text-slate-400 pointer-events-none"></i>

                    <textarea name="catatan_verifikasi"
                              id="catatan_verifikasi"
                              rows="3"
                              maxlength="500"
                              placeholder="Catatan tambahan (wajib jika menolak laporan)."
                              class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition resize-none">{{ old('catatan_verifikasi') }}</textarea>
                </div>

                @error('catatan_verifikasi')
                    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2">
                <button type="submit"
                        onclick="return confirm('Yakin ingin menyimpan verifikasi ini?');"
                        class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span>Simpan Verifikasi</span>
                </button>
            </div>
        </form>
    </div>
@endif


{{-- ============================================ --}}
{{-- CARD: LEADER - VERIFIKASI AKHIR --}}
{{-- ============================================ --}}
@if($canVerifyAkhir)
    <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden mb-4 sm:mb-5">

        <div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex items-center gap-2">
            <div class="w-8 h-8 rounded-lg bg-emerald-100 flex items-center justify-center shrink-0">
                <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600"></i>
            </div>

            <div>
                <h3 class="font-bold text-slate-900">Verifikasi Akhir Perbaikan</h3>
                <p class="text-xs text-slate-500">
                    Periksa hasil perbaikan Teknisi. Setujui jika sudah selesai, tolak jika perlu perbaikan ulang.
                </p>
            </div>
        </div>

        <form method="POST" action="{{ route('leader.laporan.finalVerify', $laporan) }}" class="p-4 sm:p-5">
            @csrf

            <div class="mb-4">
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Hasil Verifikasi <span class="text-red-500">*</span>
                </label>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="relative flex items-center gap-3 p-4 rounded-xl border-2 border-slate-200 bg-white cursor-pointer hover:border-emerald-300 has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50 transition">
                        <input type="radio" name="hasil_verifikasi" value="disetujui" class="peer sr-only" required>

                        <span class="w-5 h-5 rounded-full border-2 border-slate-300 flex items-center justify-center shrink-0 peer-checked:border-emerald-500 peer-checked:bg-emerald-500">
                            <span class="w-2 h-2 rounded-full bg-white"></span>
                        </span>

                        <div>
                            <p class="font-semibold text-slate-900 text-sm">Selesai</p>
                            <p class="text-xs text-slate-500 mt-0.5">Perbaikan tuntas, tutup tiket</p>
                        </div>
                    </label>

                    <label class="relative flex items-center gap-3 p-4 rounded-xl border-2 border-slate-200 bg-white cursor-pointer hover:border-amber-300 has-[:checked]:border-amber-500 has-[:checked]:bg-amber-50 transition">
                        <input type="radio" name="hasil_verifikasi" value="ditolak" class="peer sr-only" required>

                        <span class="w-5 h-5 rounded-full border-2 border-slate-300 flex items-center justify-center shrink-0 peer-checked:border-amber-500 peer-checked:bg-amber-500">
                            <span class="w-2 h-2 rounded-full bg-white"></span>
                        </span>

                        <div>
                            <p class="font-semibold text-slate-900 text-sm">Perbaikan Ulang</p>
                            <p class="text-xs text-slate-500 mt-0.5">Belum tuntas, kembalikan ke Teknisi</p>
                        </div>
                    </label>
                </div>

                @error('hasil_verifikasi')
                    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-4">
                <label for="catatan_verifikasi_akhir" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Catatan Verifikasi
                </label>

                <div class="relative">
                    <i data-lucide="message-square" class="absolute left-3.5 top-3.5 w-4 h-4 text-slate-400 pointer-events-none"></i>

                    <textarea name="catatan_verifikasi"
                              id="catatan_verifikasi_akhir"
                              rows="3"
                              maxlength="500"
                              placeholder="Catatan tambahan (wajib jika perbaikan ulang)."
                              class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition resize-none">{{ old('catatan_verifikasi') }}</textarea>
                </div>

                @error('catatan_verifikasi')
                    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2">
                <button type="submit"
                        onclick="return confirm('Yakin ingin menyimpan verifikasi ini?');"
                        class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span>Simpan Verifikasi</span>
                </button>
            </div>
        </form>
    </div>
@endif


{{-- ============================================ --}}
{{-- CARD: FORM UPDATE STATUS PERBAIKAN TEKNISI --}}
{{-- ============================================ --}}
@if($canUpdatePerbaikan)
    <div id="perbaikan" class="rounded-2xl bg-white border border-slate-200 overflow-hidden scroll-mt-20 mb-4 sm:mb-5">

        <div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex items-center gap-2">
            <div class="w-8 h-8 rounded-lg bg-indigo-100 flex items-center justify-center shrink-0">
                <i data-lucide="edit-3" class="w-4 h-4 text-indigo-600"></i>
            </div>

            <div>
                <h3 class="font-bold text-slate-900">Update Status Perbaikan</h3>
                <p class="text-xs text-slate-500">
                    Perbarui progres pekerjaan Anda. Setelah status <strong>Selesai</strong>, laporan akan dikirim ke Leader untuk verifikasi akhir.
                </p>
            </div>
        </div>

        <form method="POST" action="{{ route('teknisi.laporan.update', $laporan) }}" class="p-4 sm:p-5">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                {{-- STATUS PEKERJAAN --}}
                <div class="md:col-span-2">
                    <label for="status_pekerjaan" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                        Status Pekerjaan <span class="text-red-500">*</span>
                    </label>

                    <div class="relative">
                        <i data-lucide="activity" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none z-10"></i>

                        <select name="status_pekerjaan"
                                id="status_pekerjaan"
                                required
                                class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition appearance-none">
                            <option value="">-- Pilih Status --</option>

                            @foreach(config('laporin.repair_statuses') as $key => $label)
                                <option value="{{ $key }}" @selected(old('status_pekerjaan') === $key)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>

                        <i data-lucide="chevron-down" class="absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                    </div>

                    @error('status_pekerjaan')
                        <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                {{-- TINDAKAN --}}
                <div class="md:col-span-2">
                    <label for="tindakan" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                        Tindakan yang Dilakukan
                    </label>

                    <div class="relative">
                        <i data-lucide="clipboard-list" class="absolute left-3.5 top-3.5 w-4 h-4 text-slate-400 pointer-events-none"></i>

                        <textarea name="tindakan"
                                  id="tindakan"
                                  rows="3"
                                  placeholder="Contoh: Pengecekan rangkaian kelistrikan, penggantian bearing, dll."
                                  class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition resize-none">{{ old('tindakan') }}</textarea>
                    </div>

                    @error('tindakan')
                        <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                {{-- SPAREPART --}}
                <div class="md:col-span-2">
                    <label for="sparepart_diganti" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                        Sparepart yang Diganti
                    </label>

                    <div class="relative">
                        <i data-lucide="package" class="absolute left-3.5 top-3.5 w-4 h-4 text-slate-400 pointer-events-none"></i>

                        <textarea name="sparepart_diganti"
                                  id="sparepart_diganti"
                                  rows="2"
                                  placeholder="Contoh: Bearing 6204, V-belt A45, dll. Kosongkan jika tidak ada."
                                  class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition resize-none">{{ old('sparepart_diganti') }}</textarea>
                    </div>

                    @error('sparepart_diganti')
                        <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                {{-- WAKTU MULAI --}}
                <div>
                    <label for="waktu_mulai" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                        Waktu Mulai
                    </label>

                    <div class="relative">
                        <i data-lucide="play-circle" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>

                        <input type="datetime-local"
                               name="waktu_mulai"
                               id="waktu_mulai"
                               value="{{ old('waktu_mulai', now()->format('Y-m-d\TH:i')) }}"
                               class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition">
                    </div>

                    <p class="text-xs text-slate-400 mt-1.5">Default: sekarang.</p>

                    @error('waktu_mulai')
                        <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                {{-- WAKTU SELESAI --}}
                <div>
                    <label for="waktu_selesai" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                        Waktu Selesai
                    </label>

                    <div class="relative">
                        <i data-lucide="check-circle" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>

                        <input type="datetime-local"
                               name="waktu_selesai"
                               id="waktu_selesai"
                               value="{{ old('waktu_selesai') }}"
                               class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition">
                    </div>

                    <p class="text-xs text-slate-400 mt-1.5">Isi jika status = Selesai.</p>

                    @error('waktu_selesai')
                        <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                {{-- CATATAN --}}
                <div class="md:col-span-2">
                    <label for="catatan" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                        Catatan Tambahan
                    </label>

                    <div class="relative">
                        <i data-lucide="message-square" class="absolute left-3.5 top-3.5 w-4 h-4 text-slate-400 pointer-events-none"></i>

                        <textarea name="catatan"
                                  id="catatan"
                                  rows="2"
                                  placeholder="Catatan tambahan (opsional)."
                                  class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition resize-none">{{ old('catatan') }}</textarea>
                    </div>

                    @error('catatan')
                        <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

            </div>

            <div class="mt-4 rounded-xl bg-amber-50 border border-amber-200 px-4 py-3">
                <div class="flex items-start gap-2">
                    <i data-lucide="info" class="w-4 h-4 text-amber-600 shrink-0 mt-0.5"></i>

                    <p class="text-xs text-amber-800">
                        Jika Anda memilih status <strong>Selesai</strong>, laporan akan otomatis dikirim ke Leader Area untuk <strong>verifikasi akhir</strong>.
                    </p>
                </div>
            </div>

            <div class="mt-5 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2">
                <a href="{{ route('teknisi.laporan.index') }}"
                   class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-semibold text-slate-600 hover:bg-slate-100 transition">
                    <i data-lucide="x" class="w-4 h-4"></i>
                    <span>Kembali</span>
                </a>

                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span>Simpan Update</span>
                </button>
            </div>
        </form>
    </div>
@endif

@endsection