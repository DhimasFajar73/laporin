@extends('layouts.qr')

@section('title', 'Scan QR mesin')

@section('content')
    <h1 class="q-j">Scan QR mesin</h1>

    {{-- __TOKEN__ diganti token hasil pindaian oleh resources/js/mesin.js. --}}
    <section class="l-card" data-pindai="{{ $context === 'checkin' ? route('operator.checkin.index', ['qr_token' => '__TOKEN__']) : route('qr.handle', '__TOKEN__') }}">
        <div class="k-cam"><x-ph name="camera" /><div id="pembaca-qr"></div></div>
        <p role="status">Kamera belum aktif.</p>
        <button type="button" class="l-btn dark q-kamera"><x-ph name="camera" /><span>Nyalakan kamera</span></button>
    </section>

    <form method="POST" action="{{ route('qr.handle.manual') }}" class="l-card" data-periksa="cari-mesin">
        @csrf
        @if($context === 'checkin')
            <input type="hidden" name="context" value="checkin">
        @endif
        <label class="l-label" for="kode_mesin">QR rusak atau kamera tidak bisa?</label>
        <div class="q-kode">
            <input class="l-in" type="text" name="kode_mesin" id="kode_mesin" value="{{ old('kode_mesin') }}" maxlength="30" placeholder="Ketik kode, contoh CNC-01" autocomplete="off" required aria-describedby="galat-kode_mesin" @error('kode_mesin') aria-invalid="true" @enderror>
            <button type="submit" class="l-btn dark">Buka</button>
        </div>
        <x-laporan.galat untuk="kode_mesin" />
    </form>
@endsection

@push('scripts')
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js" defer></script>
@endpush
