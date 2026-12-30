@props(['nilai'])
<fieldset class="l-field">
    <legend class="l-label">Tingkat urgensi</legend>
    <div class="l-opts">
        @foreach(array_reverse(config('laporin.urgencies', []), true) as $kunci => $label)
            <label class="l-opt" style="--c:{{ \App\Support\Formatter::urgensiBadge($kunci)['hex'] }}">
                <input type="radio" name="tingkat_urgensi" value="{{ $kunci }}" @checked($nilai === $kunci) required><i></i><b>{{ $label }}</b>
            </label>
        @endforeach
    </div>
    <x-laporan.galat untuk="tingkat_urgensi" />
</fieldset>
