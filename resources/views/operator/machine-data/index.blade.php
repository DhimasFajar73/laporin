@extends('layouts.app')

@section('title', 'Data Mesin per Jam')
@section('heading', 'Data Mesin per Jam')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')
@php
    $card = 'rounded-3xl border border-slate-200/70 bg-white shadow-sm';
    $shift = $sesi->shift;
    $warnaShift = $shift->warna ?? '#6366f1';
    $slotAktif = old('jam_ke', $slotSekarang['jam_ke'] ?? null);
    $sisaMenit = max(0, (int) now()->diffInMinutes($sesi->batas_check_out_at, false));
@endphp

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- ============ HERO ============ --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-emerald-50/60 p-5 shadow-sm sm:p-8 lg:p-10">
        <div data-parallax="-40" class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 rounded-full bg-emerald-200/50 blur-3xl sm:h-72 sm:w-72"></div>
        <div data-parallax="30" class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-indigo-200/40 blur-3xl"></div>

        <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <a href="{{ route('operator.checkin.index') }}" data-reveal
                   class="glass-chip inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 py-1.5 pl-1.5 pr-4 text-xs font-medium text-slate-600 transition hover:bg-white hover:text-slate-900">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-slate-900"><i data-lucide="arrow-left" class="h-3.5 w-3.5 text-white"></i></span>
                    Kembali ke Check In
                </a>

                <h2 data-split class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    Data Mesin per Jam
                </h2>
                <p data-reveal class="mt-3 text-sm text-slate-500 sm:text-base">
                    Isi hasil produksi dan reject mesin <span class="font-semibold text-slate-700">{{ $mesin->nama_mesin }}</span> untuk setiap jam selama sesi shift aktif.
                </p>
                <div data-reveal class="mt-3 flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white/80 px-3 py-1.5 text-xs font-semibold text-slate-700">
                        <i data-lucide="cpu" class="h-3.5 w-3.5 text-indigo-500"></i>
                        {{ $mesin->nama_mesin }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white/80 px-3 py-1.5 text-xs font-medium text-slate-600">
                        {{ $mesin->kode_mesin }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white/80 px-3 py-1.5 text-xs font-medium text-slate-600">
                        <i data-lucide="git-branch" class="h-3.5 w-3.5 text-slate-400"></i>
                        {{ $mesin->line->nama_line_produksi ?? '-' }}
                    </span>
                </div>
            </div>

            <div data-reveal class="glass-chip flex items-center gap-4 self-start rounded-3xl border border-white/80 bg-white/70 px-4 py-3 shadow-sm lg:self-auto">
                <span class="flex h-11 w-11 items-center justify-center rounded-2xl text-white" style="background: {{ $warnaShift }};">
                    <i data-lucide="clock" class="h-5 w-5"></i>
                </span>
                <div class="leading-tight">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Sesi Aktif</p>
                    <p class="text-base font-extrabold text-slate-900">{{ $shift->nama_shift }}</p>
                    <p class="text-xs font-medium tabular-nums text-slate-500">
                        {{ substr($shift->jam_mulai, 0, 5) }} &ndash; {{ substr($shift->jam_selesai, 0, 5) }}
                        &bull; sisa {{ $sisaMenit }} mnt
                    </p>
                </div>
            </div>
        </div>
    </section>

    @if($errors->any())
        <div data-reveal class="rounded-2xl border border-rose-100 bg-rose-50 p-4 text-sm text-rose-700">
            <div class="flex items-start gap-3">
                <i data-lucide="alert-circle" class="mt-0.5 h-5 w-5 shrink-0"></i>
                <div>
                    <p class="font-semibold">Data belum bisa disimpan.</p>
                    <ul class="mt-1 list-inside list-disc space-y-0.5 text-xs">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    {{-- ============ RINGKASAN ============ --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <div data-reveal class="{{ $card }} p-4 sm:p-5">
            <div class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                <i data-lucide="list-checks" class="h-3.5 w-3.5"></i> Entri
            </div>
            <p class="mt-2 text-2xl font-black tabular-nums text-slate-900">{{ number_format($ringkasan['entri']) }}</p>
        </div>
        <div data-reveal class="{{ $card }} p-4 sm:p-5">
            <div class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                <i data-lucide="package" class="h-3.5 w-3.5"></i> Produksi
            </div>
            <p class="mt-2 text-2xl font-black tabular-nums text-slate-900">{{ number_format($ringkasan['produksi']) }}</p>
        </div>
        <div data-reveal class="{{ $card }} p-4 sm:p-5">
            <div class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                <i data-lucide="package-x" class="h-3.5 w-3.5"></i> Reject
            </div>
            <p class="mt-2 text-2xl font-black tabular-nums text-rose-600">{{ number_format($ringkasan['reject']) }}</p>
        </div>
        <div data-reveal class="{{ $card }} p-4 sm:p-5">
            <div class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                <i data-lucide="percent" class="h-3.5 w-3.5"></i> Reject Rate
            </div>
            <p class="mt-2 text-2xl font-black tabular-nums text-amber-600">{{ $ringkasan['reject_rate'] }}<span class="text-sm">%</span></p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-3 lg:gap-6">

        {{-- ============ FORM INPUT ============ --}}
        <section data-reveal class="{{ $card }} overflow-hidden lg:col-span-1">
            <div class="border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white p-4 sm:p-5">
                <h3 class="text-base font-extrabold text-slate-900">Input Data Mesin</h3>
                <p class="mt-0.5 text-xs text-slate-500">Pilih jam slot, lalu isi hasil produksi mesin sesi ini.</p>
            </div>

            <form method="POST" action="{{ route('operator.machine-data.store') }}" class="space-y-4 p-4 sm:p-5">
                @csrf

                <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Mesin Sesi Ini</p>
                    <div class="mt-1 flex items-center gap-2">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-slate-900 text-white">
                            <i data-lucide="cpu" class="h-4 w-4"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-extrabold text-slate-900">{{ $mesin->nama_mesin }}</p>
                            <p class="truncate text-[11px] text-slate-500">
                                {{ $mesin->kode_mesin }} &bull; {{ $mesin->line->nama_line_produksi ?? '-' }}
                            </p>
                        </div>
                    </div>
                </div>

                <div>
                    <label for="jam_ke" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500">Jam Slot</label>
                    <select name="jam_ke" id="jam_ke" required
                            class="h-11 w-full rounded-2xl border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10">
                        @foreach($slots as $slot)
                            @php $sudahMulai = $slot['mulai']->lessThanOrEqualTo(now()); @endphp
                            <option value="{{ $slot['jam_ke'] }}"
                                    {{ (string) $slotAktif === (string) $slot['jam_ke'] ? 'selected' : '' }}
                                    {{ $sudahMulai ? '' : 'disabled' }}>
                                Jam ke-{{ $slot['jam_ke'] }} &bull; {{ $slot['label'] }}{{ $sudahMulai ? '' : ' (belum dimulai)' }}
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1.5 text-[11px] text-slate-400">Slot baru bisa diisi setelah jamnya dimulai.</p>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="jumlah_produksi" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500">Produksi</label>
                        <input type="number" name="jumlah_produksi" id="jumlah_produksi" min="0" max="1000000" required
                               value="{{ old('jumlah_produksi', 0) }}"
                               class="h-11 w-full rounded-2xl border border-slate-200 bg-white px-3 text-sm font-semibold tabular-nums text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10">
                    </div>
                    <div>
                        <label for="jumlah_reject" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500">Reject</label>
                        <input type="number" name="jumlah_reject" id="jumlah_reject" min="0" max="1000000" required
                               value="{{ old('jumlah_reject', 0) }}"
                               class="h-11 w-full rounded-2xl border border-slate-200 bg-white px-3 text-sm font-semibold tabular-nums text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10">
                    </div>
                </div>

                <div>
                    <label for="kondisi_mesin" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500">Kondisi Mesin</label>
                    <select name="kondisi_mesin" id="kondisi_mesin"
                            class="h-11 w-full rounded-2xl border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10">
                        <option value="">- Tidak diisi -</option>
                        @foreach($kondisiOptions as $nilai => $label)
                            <option value="{{ $nilai }}" {{ old('kondisi_mesin') === $nilai ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="catatan" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500">Catatan</label>
                    <textarea name="catatan" id="catatan" rows="2" maxlength="1000"
                              placeholder="Opsional, mis. kendala singkat"
                              class="w-full rounded-2xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10">{{ old('catatan') }}</textarea>
                </div>

                <button type="submit"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-slate-900/10 transition hover:-translate-y-0.5 hover:bg-slate-800">
                    <i data-lucide="save" class="h-4 w-4"></i>
                    <span>Simpan Data Mesin</span>
                </button>
            </form>
        </section>

        {{-- ============ TABEL DATA ============ --}}
        <section data-reveal class="{{ $card }} overflow-hidden lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-4 sm:p-5">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900">Data Tersimpan</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Hanya data pada sesi shift ini yang ditampilkan.</p>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-600">
                    <i data-lucide="database" class="h-3.5 w-3.5"></i>
                    {{ $records->count() }} entri
                </span>
            </div>

            <div class="overflow-x-auto p-3 sm:p-5">
                <table class="table-standard w-full text-left text-sm">
                    <thead>
                        <tr>
                            <th>Jam</th>
                            <th>Mesin</th>
                            <th>Produksi</th>
                            <th>Reject</th>
                            <th>Kondisi</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $record)
                            <tr>
                                <td class="whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 font-bold text-slate-900">
                                        <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-slate-900 text-[10px] font-black text-white">{{ $record->jam_ke }}</span>
                                        <span class="text-xs font-medium text-slate-500">
                                            {{ $record->slot_mulai_at->format('H:i') }}&ndash;{{ $record->slot_selesai_at->format('H:i') }}
                                        </span>
                                    </span>
                                </td>
                                <td>
                                    <p class="font-semibold text-slate-900">{{ $record->mesin->nama_mesin ?? '-' }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $record->line->nama_line_produksi ?? '-' }}</p>
                                </td>
                                <td class="whitespace-nowrap tabular-nums font-semibold text-slate-700">{{ number_format($record->jumlah_produksi) }}</td>
                                <td class="whitespace-nowrap tabular-nums font-semibold {{ $record->jumlah_reject > 0 ? 'text-rose-600' : 'text-slate-500' }}">
                                    {{ number_format($record->jumlah_reject) }}
                                </td>
                                <td>
                                    @if($record->kondisi_mesin)
                                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-600">
                                            {{ $kondisiOptions[$record->kondisi_mesin] ?? $record->kondisi_mesin }}
                                        </span>
                                    @else
                                        <span class="text-xs text-slate-400">&ndash;</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    <a href="{{ route('operator.machine-data.edit', $record) }}"
                                       class="inline-flex h-8 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-2.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-slate-900"
                                       title="Edit data">
                                        <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                        <span class="hidden sm:inline">Edit</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center">
                                    <div class="flex flex-col items-center gap-2 py-10">
                                        <div class="flex h-14 w-14 items-center justify-center rounded-2xl border border-slate-100 bg-slate-50">
                                            <i data-lucide="clipboard-x" class="h-7 w-7 text-slate-400"></i>
                                        </div>
                                        <p class="text-sm font-semibold text-slate-600">Belum ada data mesin pada sesi ini.</p>
                                        <p class="text-xs text-slate-400">Gunakan formulir di samping untuk mulai mengisi.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

</div>
@endsection

@push('scripts')
    @include('partials.motion')
@endpush
