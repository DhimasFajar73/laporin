<section class="l-card" id="perbaikan">
    <div class="l-head">
        <div>
            <h2>Update Status Perbaikan</h2>
            <p>Perbarui progres pekerjaan Anda. Pilih Selesai untuk mengirim laporan ke Leader guna verifikasi akhir.</p>
        </div>
    </div>
    <form method="POST" action="{{ route('teknisi.laporan.update', $laporan) }}" data-periksa="perbaikan">
        @csrf
        <fieldset class="l-field">
            <legend class="l-label">Status Pekerjaan</legend>
            <div class="l-opts">
                @foreach(config('laporin.repair_update_statuses', []) as $kunci => $label)
                    <label class="l-opt" style="--c:{{ \App\Support\Formatter::statusLaporanBadge($kunci)['hex'] }}">
                        <input type="radio" name="status_pekerjaan" value="{{ $kunci }}" @checked(old('status_pekerjaan') === $kunci) required><i></i><b>{{ $label }}</b>
                    </label>
                @endforeach
            </div>
            <x-laporan.galat untuk="status_pekerjaan" />
        </fieldset>

        <div class="l-field">
            <label class="l-label" for="tindakan">Tindakan yang Dilakukan <span>(wajib jika selesai)</span></label>
            <textarea class="l-in" id="tindakan" name="tindakan" rows="3" maxlength="1000" placeholder="Contoh: memeriksa kelistrikan, mengganti bearing">{{ old('tindakan') }}</textarea>
            <x-laporan.galat untuk="tindakan" />
        </div>

        <div class="l-field">
            <label class="l-label" for="sparepart_diganti">Sparepart yang Diganti <span>(opsional)</span></label>
            <textarea class="l-in" id="sparepart_diganti" name="sparepart_diganti" rows="2" maxlength="1000" placeholder="Contoh: bearing 6204, V-belt A45">{{ old('sparepart_diganti') }}</textarea>
            <x-laporan.galat untuk="sparepart_diganti" />
        </div>

        <div class="l-fields">
            <div class="l-field">
                <label class="l-label" for="waktu_mulai">Waktu Mulai</label>
                <input class="l-in" type="datetime-local" id="waktu_mulai" name="waktu_mulai" value="{{ old('waktu_mulai', ($laporan->mulaiPerbaikan() ?? now())->format('Y-m-d\TH:i')) }}">
                <x-laporan.galat untuk="waktu_mulai" />
            </div>
            <div class="l-field">
                <label class="l-label" for="waktu_selesai">Waktu Selesai <span>(opsional)</span></label>
                <input class="l-in" type="datetime-local" id="waktu_selesai" name="waktu_selesai" value="{{ old('waktu_selesai') }}">
                <x-laporan.galat untuk="waktu_selesai" />
            </div>
        </div>

        <div class="l-field">
            <label class="l-label" for="catatan">Catatan Tambahan <span>(opsional)</span></label>
            <textarea class="l-in" id="catatan" name="catatan" rows="2" maxlength="1000" placeholder="Informasi tambahan untuk Leader">{{ old('catatan') }}</textarea>
            <x-laporan.galat untuk="catatan" />
        </div>

        <div class="l-actions"><button type="submit" class="l-btn dark">Simpan Update</button></div>
    </form>
</section>
