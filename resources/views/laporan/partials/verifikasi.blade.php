<section class="l-card" id="verifikasi">
    <div class="l-head">
        <div>
            <h2>{{ $canVerifyAwal ? 'Verifikasi Awal Laporan' : 'Verifikasi Akhir Perbaikan' }}</h2>
            <p>{{ $canVerifyAwal ? 'Pastikan laporan jelas dan urgensinya tepat sebelum dikirim ke Teknisi.' : 'Periksa hasil perbaikan di riwayat proses sebelum menutup laporan.' }}</p>
        </div>
    </div>
    <form method="POST" action="{{ route($canVerifyAwal ? 'leader.laporan.verify' : 'leader.laporan.finalVerify', $laporan) }}" data-periksa="verifikasi" data-jenis="{{ $canVerifyAwal ? 'awal' : 'akhir' }}">
        @csrf
        @if($canVerifyAwal)
            <x-laporan.opsi-urgensi :nilai="old('tingkat_urgensi', $laporan->tingkat_urgensi)" />
        @endif

        <fieldset class="l-field">
            <legend class="l-label">Keputusan</legend>
            <div class="l-opts two">
                <label class="l-opt" style="--c:#10b981">
                    <input type="radio" name="hasil_verifikasi" value="disetujui" @checked(old('hasil_verifikasi') === 'disetujui') required><i></i>
                    <span><b>Setujui</b><small>{{ $canVerifyAwal ? 'Kirim ke antrean Teknisi' : 'Perbaikan tuntas, tutup laporan' }}</small></span>
                </label>
                <label class="l-opt" style="--c:#ef4444">
                    <input type="radio" name="hasil_verifikasi" value="ditolak" @checked(old('hasil_verifikasi') === 'ditolak') required><i></i>
                    <span><b>Tolak</b><small>{{ $canVerifyAwal ? 'Kembalikan ke Operator' : 'Kembalikan ke Teknisi' }}</small></span>
                </label>
            </div>
            <x-laporan.galat untuk="hasil_verifikasi" />
        </fieldset>

        <div class="l-field">
            <label class="l-label" for="catatan_verifikasi">Catatan <span>(wajib jika menolak)</span></label>
            <textarea class="l-in" id="catatan_verifikasi" name="catatan_verifikasi" rows="3" maxlength="500" placeholder="Jelaskan apa yang perlu diperbaiki" aria-describedby="galat-catatan_verifikasi">{{ old('catatan_verifikasi') }}</textarea>
            <x-laporan.galat untuk="catatan_verifikasi" />
        </div>

        <div class="l-actions"><button type="submit" class="l-btn dark">Simpan verifikasi</button></div>
    </form>
</section>
