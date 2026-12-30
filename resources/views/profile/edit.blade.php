@extends('layouts.app')

@section('title', 'Profil')
@section('heading', 'Profil')
@section('subheading', 'Data diri, kabar laporan, dan password')
@section('bare_content', '1')

@section('content')
@php
    use App\Support\Formatter;
    use App\Support\Perangkat;

    $hariIni = today()->toDateString();
    $tempat = $penempatan->filter(fn ($p) => !$p->tanggal_berakhir || $p->tanggal_berakhir->toDateString() >= $hariIni);
    $sandiGagal = $errors->hasAny(['password_lama', 'password']);
@endphp

<div class="lap">
    <section class="l-hero p-hero">
        <button type="button" class="p-foto" data-buka="panel-foto" aria-haspopup="dialog" aria-label="Ganti foto profil">
            <x-akun.foto :user="$user" /><i><x-ph name="camera" /></i>
        </button>
        <div>
            <h2>{{ $user->nama_user }}</h2>
            <p>{{ $user->role?->nama_role ?? 'Belum ada role' }}</p>
            <dl>
                <div><dt>NIK</dt><dd>{{ $user->nik }}</dd></div>
                @if($user->tanggal_join)<div><dt>Bergabung</dt><dd>{{ Formatter::hari($user->tanggal_join) }}</dd></div>@endif
                @if($tempat->isNotEmpty())<div><dt>Penempatan</dt><dd>{{ $tempat->pluck('id_line_produksi')->unique()->count() }} line</dd></div>@endif
            </dl>
        </div>
    </section>

    <div class="l-two">
        <div>
            <form class="l-card" method="POST" action="{{ route('profile.update') }}" data-periksa="data-diri">
                @csrf
                @method('PUT')
                <div class="l-head"><div><h2>Data diri</h2><p>Nama, NIK, dan role diubah oleh Data Entry.</p></div></div>
                <div class="l-fields">
                    @foreach([
                        ['email', 'Email', 'envelope-simple', 'email', 'nama@perusahaan.com', 'maxlength=150 autocomplete=email'],
                        ['nomor_telepon', 'Nomor telepon', 'phone', 'tel', '081234567890', 'maxlength=30 autocomplete=tel'],
                        ['tanggal_lahir', 'Tanggal lahir', 'cake', 'date', '', 'max=' . today()->subDay()->toDateString()],
                        ['kota_lahir', 'Kota lahir', 'map-pin', 'text', 'Contoh: Bekasi', 'maxlength=50'],
                    ] as [$nama, $label, $ikon, $jenis, $contoh, $atribut])
                        @php $asal = $nama === 'tanggal_lahir' ? $user->tanggal_lahir?->format('Y-m-d') : $user->$nama; @endphp
                        <div class="l-field">
                            <label class="l-label" for="{{ $nama }}">{{ $label }}</label>
                            <div class="u-ik">
                                <x-ph :name="$ikon" />
                                <input class="l-in" type="{{ $jenis }}" name="{{ $nama }}" id="{{ $nama }}" value="{{ old($nama, $asal) }}" data-asal="{{ $asal }}" placeholder="{{ $contoh }}" {{ $atribut }} aria-describedby="galat-{{ $nama }}" @error($nama) aria-invalid="true" @enderror>
                            </div>
                            <x-laporan.galat :untuk="$nama" />
                        </div>
                    @endforeach
                </div>
                <div class="l-actions">
                    <button type="button" class="l-btn" data-batal-ubah hidden>Batalkan</button>
                    <button type="submit" class="l-btn dark" data-simpan-ubah>Simpan</button>
                </div>
            </form>

            <section class="l-card" id="notification-channels"
                     data-webpush-enabled="{{ $webPushConfigured ? '1' : '0' }}"
                     data-vapid-public-key="{{ $webPushPublicKey }}"
                     data-webpush-subscribe-url="{{ route('profile.webpush.store') }}">
                <div class="l-head"><div><h2>Kabar laporan</h2><p>Pilih tempat menerima kabar selain di dalam aplikasi.</p></div></div>
                <ul class="p-kanal">
                    <li>
                        <span class="d-ic amber"><x-ph name="bell" weight="duotone" /></span>
                        <span><b>Di aplikasi</b><small>Muncul di lonceng dan halaman Notifikasi.</small></span>
                        <em><x-ph name="check" />Selalu aktif</em>
                    </li>
                    <li>
                        <span class="d-ic sky"><x-ph name="telegram-logo" weight="duotone" /></span>
                        @if(!$telegramConfigured)
                            <span><b>Telegram</b><small>Admin belum menyalakan kabar lewat Telegram.</small></span>
                            <span class="status-tag bg-slate-200 text-slate-700">Belum tersedia</span>
                        @elseif($telegramConnection)
                            <span><b>Telegram</b><small>Terhubung{{ $telegramConnection->username ? ' ke @' . $telegramConnection->username : '' }} sejak {{ Formatter::hari($telegramConnection->connected_at ?? $telegramConnection->created_at) }}.</small></span>
                            <form method="POST" action="{{ route('profile.telegram.disconnect') }}" data-periksa="putus-telegram">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="l-btn sm">Putuskan</button>
                            </form>
                        @else
                            <span><b>Telegram</b><small>Kabar dikirim ke chat pribadi Anda.</small></span>
                            <button type="button" class="l-btn sm dark" data-buka="panel-telegram" aria-haspopup="dialog">Hubungkan</button>
                        @endif
                    </li>
                    <li>
                        <span class="d-ic indigo"><x-ph name="desktop" weight="duotone" /></span>
                        @if($webPushConfigured)
                            <span><b>Browser ini</b><small id="webpush-status" aria-live="polite">Memeriksa browser ini</small></span>
                            <label class="p-saklar"><input type="checkbox" role="switch" id="webpush-enable-btn" aria-label="Kabar di browser ini" aria-describedby="webpush-status" disabled><i></i></label>
                        @else
                            <span><b>Browser ini</b><small>Admin belum menyalakan kabar lewat browser.</small></span>
                            <span class="status-tag bg-slate-200 text-slate-700">Belum tersedia</span>
                        @endif
                    </li>
                </ul>
                @if($webPushConfigured && $webPushSubscriptions->isNotEmpty())
                    <div id="webpush-lain">
                        <h3 class="p-jd">Perangkat lain yang menerima kabar</h3>
                        <ul class="p-kanal">
                            @foreach($webPushSubscriptions as $perangkat)
                                <li data-endpoint-hash="{{ hash('sha256', $perangkat->endpoint) }}" data-url="{{ route('profile.webpush.destroy', $perangkat) }}">
                                    <span class="d-ic netral"><x-ph :name="Perangkat::ikon($perangkat->user_agent)" weight="duotone" /></span>
                                    <span><b>{{ Perangkat::nama($perangkat->user_agent) }}</b><small>Sejak {{ Formatter::hari($perangkat->created_at) }}</small></span>
                                    <button type="button" class="l-btn sm js-webpush-delete">Hentikan</button>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </section>
        </div>

        <div>
            <section class="l-card">
                <div class="l-head"><h2>Penempatan</h2></div>
                @if($tempat->isEmpty())
                    <p class="l-help">Anda belum ditempatkan di line. Bila seharusnya sudah, hubungi Data Entry.</p>
                @else
                    <ul class="p-baris">
                        @foreach($tempat as $p)
                            <li>
                                <span class="d-ic sky"><x-ph name="factory" weight="duotone" /></span>
                                <span>
                                    <b>{{ $p->line?->nama_line_produksi ?? 'Line tidak ditemukan' }}</b>
                                    @if($p->line?->gedung)<small>{{ $p->line->gedung->nama_gedung }}</small>@endif
                                    @if($p->tanggal_bergabung)<small>{{ $p->tanggal_bergabung->toDateString() > $hariIni ? 'Mulai' : 'Sejak' }} {{ Formatter::hari($p->tanggal_bergabung) }}</small>@endif
                                </span>
                            </li>
                        @endforeach
                    </ul>
                    <p class="p-info">Penempatan diubah oleh Data Entry.</p>
                @endif
            </section>
            <section class="l-card">
                <div class="l-head"><div><h2>Password</h2><p>Jangan pakai password yang sama dengan akun lain.</p></div></div>
                <button type="button" class="l-btn p-penuh" data-buka="panel-sandi" aria-haspopup="dialog"><x-ph name="lock-key" />Ganti password</button>
            </section>
        </div>
    </div>

    <dialog class="l-sheet" id="panel-sandi" aria-labelledby="judul-sandi" @if($sandiGagal || session('buka_password')) data-buka-awal @endif>
        <header><h2 id="judul-sandi">Ganti password</h2><button type="button" class="l-x" data-tutup aria-label="Tutup"><x-ph name="x" /></button></header>
        <div class="l-sheet-b"><x-akun.ganti-sandi label="Password sekarang" /></div>
        <footer><button type="button" class="l-btn" data-tutup>Batal</button><button type="submit" class="l-btn dark" form="form-sandi">Simpan password</button></footer>
    </dialog>

    <dialog class="l-sheet" id="panel-foto" aria-labelledby="judul-foto" @error('foto_profil') data-buka-awal @enderror>
        <header><h2 id="judul-foto">Foto profil</h2><button type="button" class="l-x" data-tutup aria-label="Tutup"><x-ph name="x" /></button></header>
        <div class="l-sheet-b">
            <form method="POST" action="{{ route('profile.foto.update') }}" enctype="multipart/form-data" id="form-foto" class="p-atur" data-periksa="foto">
                @csrf
                <x-akun.foto :user="$user" class="p-besar" data-pratinjau-foto />
                <label class="l-btn"><x-ph name="camera" />Pilih foto<input type="file" name="foto_profil" accept="image/jpeg,image/png,image/webp" class="sr-only"></label>
                <p>JPG, PNG, atau WebP, paling besar 2 MB.</p>
                <x-laporan.galat untuk="foto_profil" />
            </form>
        </div>
        <footer>
            @if($user->foto_profil)
                <form method="POST" action="{{ route('profile.foto.delete') }}" data-periksa="hapus-foto">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="l-btn p-merah"><x-ph name="trash" />Hapus foto</button>
                </form>
            @else
                <button type="button" class="l-btn" data-tutup>Batal</button>
            @endif
            <button type="submit" class="l-btn dark" form="form-foto" data-simpan-foto disabled>Simpan foto</button>
        </footer>
    </dialog>

    @if($telegramConfigured && !$telegramConnection)
        <dialog class="l-sheet" id="panel-telegram" aria-labelledby="judul-telegram" data-tautan="{{ route('profile.telegram.link') }}" data-status="{{ route('profile.telegram.status') }}">
            <header><h2 id="judul-telegram">Hubungkan Telegram</h2><button type="button" class="l-x" data-tutup aria-label="Tutup"><x-ph name="x" /></button></header>
            <div class="l-sheet-b">
                <ol class="p-langkah">
                    <li><b>Buka bot LaporIN</b>Tombol di bawah membuka Telegram.</li>
                    <li><b>Tekan Start</b>Bot membalas bahwa akun Anda terhubung.</li>
                    <li><b>Kembali ke sini</b>Halaman ini berubah sendiri menjadi terhubung.</li>
                </ol>
                <div class="u-kena" aria-live="polite"><i class="p-putar" hidden></i><x-ph name="clock" /><span data-keterangan>Menyiapkan tautan</span></div>
            </div>
            <footer><button type="button" class="l-btn" data-tutup>Batal</button><a class="l-btn dark" target="_blank" rel="noopener noreferrer" aria-disabled="true" data-tautan-bot><x-ph name="telegram-logo" />Buka Telegram</a></footer>
        </dialog>
    @endif
</div>
@endsection
