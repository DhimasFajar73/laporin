@props(['mati' => false, 'fokus' => true])
<div class="l-field">
    <label class="l-label" for="nik">NIK</label>
    <div class="u-ik mk-nik">
        <x-ph name="identification-card" />
        <input class="l-in" type="text" name="nik" id="nik" value="{{ old('nik') }}" maxlength="20" placeholder="Contoh: EPE01" autocomplete="username" autocapitalize="characters" spellcheck="false" required aria-describedby="galat-nik" @disabled($mati) @if($fokus && !$mati) autofocus @endif>
    </div>
    <p class="l-err" id="galat-nik" data-galat="nik" role="alert"></p>
</div>
