<section class="l-card" id="ambil">
    <div class="l-head">
        <div><h2>Ambil laporan ini</h2><p>Masukkan password akun Anda. Setelah diambil, laporan menjadi tanggung jawab Anda.</p></div>
    </div>
    <form method="POST" action="{{ route('teknisi.laporan.take', $laporan) }}" data-periksa="ambil">
        @csrf
        <div class="l-field">
            <label class="l-label" for="password_pengambilan">Password akun</label>
            <input class="l-in" type="password" id="password_pengambilan" name="password" @if(session('demo')) value="{{ \App\Support\Demo\DataDemo::SANDI }}" @endif required autocomplete="current-password" aria-describedby="galat-password">
            <p class="l-err" id="galat-password" data-galat="password" role="alert">{{ $errors->first('password') ?: $errors->first('laporan') }}</p>
        </div>
        <div class="l-actions"><button type="submit" class="l-btn dark">Ambil laporan</button></div>
    </form>
</section>
