@extends('layouts.app')

@php
    use App\Support\Formatter;

    $akunAktif = auth()->user()->isActive();
    $siap = $akunAktif && !$sesiAktif && !$sesiShiftIni && $jadwalCheckIn;
    $subjudul = match (true) {
        $sesiAktif !== null => now()->lessThan($sesiAktif->shift_selesai_at) ? 'Sesi shift Anda sedang berjalan' : 'Shift selesai, jangan lupa check out',
        $sesiShiftIni !== null => 'Shift ini sudah ditutup',
        $siap => 'Pilih mesin, lalu mulai shift',
        default => 'Belum bisa check in saat ini',
    };
@endphp

@section('title', 'Check In')
@section('heading', 'Check In')
@section('subheading', $subjudul)
@section('bare_content', '1')

@section('content')
<div class="lap">
    @unless($akunAktif)
        <div class="l-note k-note" role="alert">
            <x-ph name="warning" weight="fill" />
            <div><b>Akun Anda nonaktif</b><p>Check in baru bisa dilakukan setelah admin mengaktifkan akun Anda kembali.</p></div>
        </div>
    @endunless

    @if($sesiAktif)
        <x-kerja.sesi :sesi="$sesiAktif"><x-kerja.aksi-sesi :sesi="$sesiAktif" /></x-kerja.sesi>
    @else
        <div class="l-two l-atas">
            @if($sesiShiftIni)
                <section class="l-card">
                    <ul class="k-list">
                        <li>
                            <span class="d-ic green"><x-ph name="check-circle" weight="duotone" /></span>
                            <span>
                                <b>{{ Formatter::shift($sesiShiftIni->shift?->nama_shift) }} sudah ditutup</b>
                                <small>{{ $sesiShiftIni->mesin?->nama_mesin ?? 'Mesin tidak ditemukan' }}, {{ $sesiShiftIni->check_in_at->format('H:i') }} sampai {{ $sesiShiftIni->check_out_at?->format('H:i') ?? '-' }}. Check in ulang di shift yang sama tidak bisa dilakukan.</small>
                            </span>
                        </li>
                    </ul>
                    <dl class="k-mini">
                        <div><dt>Produksi</dt><dd>{{ Formatter::angka($sesiShiftIni->dataMesin->sum('jumlah_produksi')) }}</dd></div>
                        <div><dt>Reject</dt><dd>{{ Formatter::angka($sesiShiftIni->dataMesin->sum('jumlah_reject')) }}</dd></div>
                    </dl>
                    @access('operator.machine_data')
                        <a class="l-btn k-lanjut" href="{{ route('operator.machine-usage.show', $sesiShiftIni) }}">Lihat hasilnya</a>
                    @endaccess
                </section>
            @elseif($siap)
                <section class="l-card" data-segarkan="{{ $jadwalCheckIn['check_in_ditutup_at']->toIso8601String() }}">
                    <div class="k-hero">
                        <div class="k-top">
                            <div>
                                <h2>{{ Formatter::shift($jadwalCheckIn['shift']->nama_shift) }}</h2>
                                <p><i style="background:{{ $jadwalCheckIn['shift']->warna ?? '#6366f1' }}"></i>{{ $jadwalCheckIn['shift_mulai_at']->format('H:i') }} sampai {{ $jadwalCheckIn['shift_selesai_at']->format('H:i') }}, {{ $jadwalCheckIn['tanggal_shift']->locale('id')->isoFormat('D MMMM') }}</p>
                            </div>
                            <div class="k-left">
                                <small>Check in ditutup dalam</small>
                                <b data-sisa="{{ $jadwalCheckIn['check_in_ditutup_at']->toIso8601String() }}">{{ Formatter::sisaWaktu($jadwalCheckIn['check_in_ditutup_at']) }}</b>
                                <small>pukul {{ $jadwalCheckIn['check_in_ditutup_at']->format('H:i') }}</small>
                            </div>
                        </div>
                    </div>

                    @if($mesinOptions->isEmpty())
                        <div class="l-empty"><b>Belum ada mesin di line Anda</b>Hubungi Data Entry untuk mengatur penempatan line, lalu buka halaman ini lagi.</div>
                    @else
                        @if($qrNotice)
                            <div @class(['k-pesan', 'salah' => $qrNotice['type'] !== 'success']) role="status">
                                <x-ph :name="$qrNotice['type'] === 'success' ? 'check-circle' : 'warning'" weight="fill" />{{ $qrNotice['message'] }}
                            </div>
                        @endif

                        <form method="POST" action="{{ route('operator.checkin.store') }}" class="k-form" data-periksa="checkin"
                              data-lookup="{{ route('operator.checkin.lookup', ['token' => '__TOKEN__']) }}">
                            <script>document.currentScript.parentElement.dataset.siap = '';</script>
                            @csrf
                            <input type="hidden" name="qr_token" value="{{ old('id_mesin') ? old('qr_token') : $qrTokenTerpilih }}">
                            <div class="l-field">
                                <label class="l-label" for="id_mesin">Mesin yang Anda pegang</label>
                                <div class="k-asli">
                                    <select class="l-in" name="id_mesin" id="id_mesin" required>
                                        <option value="">Pilih mesin</option>
                                        @foreach($mesinOptions as $m)
                                            @php
                                                $kode = Formatter::kodeMesin($m->kode_mesin, $m->id_line_produksi);
                                                $pemegang = $mesinDipakai[$m->id_mesin] ?? null;
                                            @endphp
                                            <option value="{{ $m->id_mesin }}" data-kode="{{ $m->kode_mesin }}" data-nama="{{ $m->nama_mesin }}"
                                                    data-awalan="{{ $kode['label'] }}" data-nada="{{ $kode['nada'] }}" data-line="{{ $m->line?->nama_line_produksi }}"
                                                    @if($pemegang) data-dipakai="{{ $pemegang }}" disabled @endif
                                                    @selected(!$pemegang && (string) old('id_mesin', $mesinTerpilihId) === (string) $m->id_mesin)>{{ $m->kode_mesin }} - {{ $m->nama_mesin }}@if($pemegang) (Dipakai {{ $pemegang }})@endif</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="k-mach">
                                    <div class="k-mesin" data-mesin-kerja></div>
                                    <button type="button" class="l-btn" data-scan><x-ph name="qr-code" />Scan QR</button>
                                </div>
                                <x-laporan.galat untuk="id_mesin" />
                            </div>
                            <button type="submit" class="l-btn dark k-save"><x-ph name="sign-in" />Check in sekarang</button>
                        </form>
                        <p class="d-note">Setelah shift selesai ada waktu {{ (int) config('laporin.operator_shift.checkout_grace_minutes', 30) }} menit untuk check out. Lewat dari itu, sesi ditutup otomatis dan data tidak bisa diisi lagi.</p>
                    @endif
                </section>
            @elseif($akunAktif && $jadwalIni)
                <section class="l-card l-empty">
                    <b>Check in {{ Formatter::shift($jadwalIni['shift']->nama_shift) }} sudah ditutup</b>
                    Batasnya pukul {{ $jadwalIni['check_in_ditutup_at']->format('H:i') }}, {{ (int) config('laporin.operator_shift.checkin_close_after_minutes', 60) }} menit setelah shift dimulai.
                </section>
            @else
                <section class="l-card l-empty" @if($jadwalBerikutnya) data-segarkan="{{ $jadwalBerikutnya['check_in_dibuka_at']->toIso8601String() }}" @endif>
                    <b>Tidak ada shift yang bisa di-check in</b>
                    Check in dibuka {{ (int) config('laporin.operator_shift.checkin_open_before_minutes', 60) }} menit sebelum shift dimulai.
                </section>
            @endif

            <x-kerja.shift-berikut :jadwal="$jadwalBerikutnya" />
        </div>
    @endif

    <x-kerja.riwayat :riwayat="$riwayat" class="k-gap" />
</div>

@if($siap && $mesinOptions->isNotEmpty())
    <x-laporan.ikon-skrip :ikon="['magnifying-glass' => 'regular', 'caret-right' => 'regular', 'check-circle' => 'fill', 'camera' => 'regular', 'qr-code' => 'regular']" />
    @push('scripts')
        <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js" defer></script>
    @endpush
@endif
@endsection
