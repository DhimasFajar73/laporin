@props(['sesi', 'tautan' => false, 'terpilih' => null])

{{-- Kartu gelap sesi yang sedang berjalan: mesin, sisa waktu, dan strip jam. --}}
@php
    use App\Support\Formatter;

    $sesi->loadMissing(['shift', 'mesin' => fn ($q) => $q->withTrashed(), 'mesin.line', 'dataMesin']);

    $kini = now();
    $lewat = $kini->greaterThanOrEqualTo($sesi->shift_selesai_at);
    $batas = $sesi->batas_check_out_at->format('H:i');
    $akhir = $lewat ? $sesi->batas_check_out_at : $sesi->shift_selesai_at;

    // Halaman dimuat ulang saat jam berikutnya mulai atau shift berakhir.
    $segarkan = collect(\App\Services\OperatorShiftService::buildHourSlots($sesi->shift_mulai_at, $sesi->shift_selesai_at))
        ->pluck('mulai')
        ->push($sesi->shift_selesai_at, $sesi->batas_check_out_at)
        ->first(fn ($waktu) => $waktu->greaterThan($kini));
@endphp

<section class="k-hero" data-segarkan="{{ $segarkan?->toIso8601String() }}">
    <div class="k-top">
        <div>
            <h2>{{ $sesi->mesin?->nama_mesin ?? 'Mesin tidak ditemukan' }}</h2>
            <p>{{ collect([$sesi->mesin?->kode_mesin, $sesi->mesin?->line?->nama_line_produksi])->filter()->implode(', ') ?: '-' }}</p>
            <p><i style="background:{{ $sesi->shift?->warna ?? '#6366f1' }}"></i>{{ Formatter::shift($sesi->shift?->nama_shift) }}, {{ $sesi->shift_mulai_at->format('H:i') }} sampai {{ $sesi->shift_selesai_at->format('H:i') }}. <span class="nw">Check in {{ $sesi->check_in_at->format('H:i') }}</span></p>
        </div>
        <div @class(['k-left', 'warn' => $lewat])>
            <small>{{ $lewat ? 'Ditutup otomatis dalam' : 'Shift selesai dalam' }}</small>
            <b data-sisa="{{ $akhir->toIso8601String() }}">{{ Formatter::sisaWaktu($akhir) }}</b>
            <small>{{ $lewat ? "pukul {$batas}" : "check out paling lambat {$batas}" }}</small>
        </div>
    </div>
    <x-kerja.jam :sesi="$sesi" :tautan="$tautan" :terpilih="$terpilih" />
    {{ $slot }}
</section>
