@props(['sesi'])

{{-- Tombol pada sesi aktif. Konfirmasi check out ada di resources/js/laporan.js. --}}
<div class="k-act">
    @access('operator.machine_data')
        <a class="l-btn k-lime" href="{{ route('operator.machine-data.index') }}"><x-ph name="clipboard-text" />Isi data mesin</a>
    @endaccess
    @access('operator.checkin')
        <form method="POST" action="{{ route('operator.checkin.checkout') }}" data-periksa="checkout"
              data-belum="{{ app(\App\Services\OperatorShiftService::class)->emptyHourCount($sesi) }}">
            @csrf
            <button type="submit" class="l-btn k-ghost"><x-ph name="sign-out" />Check out</button>
        </form>
    @endaccess
</div>
