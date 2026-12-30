@props(['jadwal'])

@if($jadwal)
    <section class="l-card">
        <div class="l-head"><h2>Shift berikutnya</h2></div>
        <ul class="k-list">
            <li>
                <span class="d-ic indigo"><x-ph name="calendar-check" weight="duotone" /></span>
                <span>
                    <b>{{ \App\Support\Formatter::shift($jadwal['shift']->nama_shift) }}</b>
                    <small>{{ $jadwal['tanggal_shift']->locale('id')->isoFormat('dddd, D MMMM') }}, {{ $jadwal['shift_mulai_at']->format('H:i') }} sampai {{ $jadwal['shift_selesai_at']->format('H:i') }}. Check in dibuka pukul {{ $jadwal['check_in_dibuka_at']->format('H:i') }}.</small>
                </span>
            </li>
        </ul>
        <a class="l-btn k-save" href="{{ route('shift-rotation.saya') }}">Lihat jadwal saya</a>
    </section>
@else
    <section class="l-card">
        <div class="l-head"><h2>Shift berikutnya</h2></div>
        <p class="l-help">Belum ada shift dalam tujuh hari ke depan. Pastikan Anda sudah masuk grup rotasi dan ditempatkan di line.</p>
        <a class="l-btn k-save" href="{{ route('shift-rotation.saya') }}">Lihat jadwal saya</a>
    </section>
@endif
