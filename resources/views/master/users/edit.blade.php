@extends('layouts.app')

@php
    use App\Support\Formatter;
    use App\Support\Penempatan;

    $hari = fn ($tanggal) => $tanggal?->locale('id')->isoFormat('D MMM YYYY');
    $sebutan = "{$user->nama_user} ({$user->nik})";
    $bertugas = $user->isActive();
    $kini = $penempatan->filter(fn ($p) => Penempatan::keadaan($p) === 'kini')->values();
    $nanti = $penempatan->filter(fn ($p) => Penempatan::keadaan($p) === 'nanti')->last();
    $akunSendiri = $user->id_user === auth()->id();
@endphp

@section('title', $user->nama_user)
@section('heading', 'Users')
@section('subheading', 'Kelola akun dan penempatan')
@section('bare_content', '1')

@section('content')
<div class="lap">
    <x-konfirmasi-sandi />
    <x-laporan.kembali :url="route('master.users.index')" ke="daftar user" />

    <section class="l-hero u-hero">
        <div class="l-hero-tags">
            <x-status-tag :badge="Formatter::statusUserBadge($user->status_aktif)" />
            <x-status-tag :badge="Formatter::roleBadge($user->role?->nama_role ?? 'Belum ada role')" />
        </div>
        <h2>{{ $user->nama_user }}</h2>
        <dl>
            <div><dt>NIK</dt><dd>{{ $user->nik }}</dd></div>
            <div><dt>Telepon</dt><dd>{{ $user->nomor_telepon ?: 'Belum diisi' }}</dd></div>
            <div class="lebar"><dt>Email</dt><dd>{{ $user->email ?: 'Belum diisi' }}</dd></div>
            <div class="lebar"><dt>Lahir</dt><dd>{{ implode(', ', array_filter([$user->kota_lahir, $hari($user->tanggal_lahir)])) ?: 'Belum diisi' }}</dd></div>
        </dl>
        <p class="kecil">Data di atas hanya bisa diubah oleh {{ Str::before($user->nama_user, ' ') }} sendiri lewat halaman Profil. NIK tidak bisa diubah.</p>
    </section>

    <div class="l-two">
        <div class="u-col">
            @if($jenis)
                <section class="l-card">
                    <div class="l-head"><h2>Penempatan line</h2></div>

                    <div @class(['u-kini', 'mati' => !$bertugas, 'kosong' => $bertugas && $kini->isEmpty()])>
                        <span class="d-ic"><x-ph name="map-pin" weight="duotone" /></span>
                        <span>
                            @if(!$bertugas)
                                <b>Tidak ditempatkan</b><small>Aktifkan user dulu untuk menempatkannya di line.</small>
                            @elseif($kini->isNotEmpty())
                                <b>{{ $kini->map(fn ($p) => $p->line?->nama_line_produksi ?? '-')->implode(', ') }}</b>
                                <small>{{ $kini[0]->line?->gedung?->nama_gedung ?? 'Tanpa gedung' }}, sejak {{ $hari($kini[0]->tanggal_bergabung) }}</small>
                            @else
                                <b>Belum ada di line mana pun</b>
                                <small>
                                    @if($nanti)
                                        Mulai {{ $hari($nanti->tanggal_bergabung) }} di {{ $nanti->line?->nama_line_produksi ?? '-' }}.
                                    @elseif($jenis === 'operator')
                                        Belum bisa check in sebelum ditempatkan.
                                    @else
                                        Tentukan line tempat user ini bertugas.
                                    @endif
                                </small>
                            @endif
                        </span>
                        @if($bertugas)
                            <button type="button" class="l-btn dark" data-buka-panel="panel-tempat" aria-haspopup="dialog">
                                <x-ph :name="$kini->isEmpty() ? 'plus' : 'swap'" />{{ $kini->isEmpty() ? 'Tempatkan di line' : 'Pindahkan line' }}
                            </button>
                        @endif
                    </div>

                    @if($penempatan->isNotEmpty())
                        <div class="u-jejak">
                            <h3>Riwayat</h3>
                            <ul>
                                @foreach($penempatan as $p)
                                    @php
                                        $keadaan = Penempatan::keadaan($p);
                                        $line = $p->line?->nama_line_produksi ?? '-';
                                    @endphp
                                    <li class="{{ $keadaan }}">
                                        <i></i>
                                        <div>
                                            <b>{{ $line }}</b>
                                            @if($keadaan === 'kini')<em>Sekarang</em>@elseif($keadaan === 'nanti')<em>Terjadwal</em>@endif
                                            <small>
                                                @if($keadaan === 'nanti')
                                                    Mulai {{ $hari($p->tanggal_bergabung) }}
                                                @elseif($keadaan === 'batal')
                                                    Batal sebelum mulai, {{ $hari($p->tanggal_bergabung) }}
                                                @else
                                                    {{ $hari($p->tanggal_bergabung) }} sampai {{ $hari($p->tanggal_berakhir) ?? 'sekarang' }}@if($p->tanggal_bergabung), {{ Penempatan::lama($p->tanggal_bergabung, $p->tanggal_berakhir) }}@endif
                                                @endif
                                            </small>
                                        </div>
                                        <form method="POST" action="{{ route('master.users.penempatan.destroy', [$user, $p->id]) }}" data-periksa="hapus-tempat" data-nama="{{ $user->nama_user }}" data-line="{{ $line }}" data-kembali="{{ Penempatan::sebelum($user, $penempatan, $p)?->line?->nama_line_produksi }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="l-x" aria-label="Hapus penempatan {{ $line }}" title="Hapus penempatan"><x-ph name="trash" /></button>
                                        </form>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </section>

                @if($bertugas)
                    @include('master.users.partials.panel-tempat')
                @endif
            @endif

            <form method="POST" action="{{ route('master.users.update', $user) }}" class="l-card" data-periksa="kerja" data-nama="{{ $user->nama_user }}" data-aktif="{{ (int) $user->status_aktif }}" data-role="{{ $user->id_role }}">
                @csrf
                @method('PUT')
                <div class="l-head"><h2>Role dan masa kerja</h2></div>
                <div class="l-field">
                    <label class="l-label" for="id_role">Role</label>
                    <div class="u-ik">
                        <x-ph name="shield-check" />
                        <select class="l-in" name="id_role" id="id_role" @disabled($roleTerkunci !== null) aria-describedby="galat-id_role" @error('id_role') aria-invalid="true" @enderror>
                            @unless($user->id_role)<option value="">Pilih role</option>@endunless
                            @foreach($roles as $role)
                                <option value="{{ $role->id_role }}" @selected((string) old('id_role', $user->id_role) === (string) $role->id_role)>{{ $role->nama_role }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if($roleTerkunci)<p class="l-help">{{ $roleTerkunci }}</p>@endif
                    <x-laporan.galat untuk="id_role" />
                </div>
                <x-user.masa-kerja :user="$user" />
                <div class="l-actions"><button type="submit" class="l-btn dark m-save">Simpan perubahan</button></div>
            </form>
        </div>

        <div class="u-col">
            <form method="POST" action="{{ route('master.users.reset-password', $user) }}" class="l-card" id="reset-password" data-periksa="reset-sandi" data-nama="{{ $user->nama_user }}" autocomplete="off">
                @csrf
                <div class="l-head"><div><h2>Reset password</h2><p>Untuk user yang lupa password. Ia akan diminta membuat password sendiri saat login.</p></div></div>
                <x-user.sandi nama="password_baru" label="Password baru" />
                <div class="l-actions"><button type="submit" class="l-btn dark m-save">Reset password</button></div>
            </form>

            <section class="l-card m-bahaya">
                <form method="POST" action="{{ route('master.users.destroy', $user) }}" data-periksa="arsip-user" data-nama="{{ $sebutan }}">
                    @csrf
                    @method('DELETE')
                    <b>Arsipkan user</b>
                    <p>
                        @if($akunSendiri)
                            Anda tidak bisa mengarsipkan akun sendiri.
                        @elseif($user->status_aktif)
                            Hanya untuk user nonaktif. Ubah statusnya ke Nonaktif lebih dulu.
                        @else
                            User hilang dari daftar, tetapi datanya tetap tersimpan dan bisa dikembalikan dari Arsip User.
                        @endif
                    </p>
                    <button type="submit" class="l-btn" @disabled($akunSendiri || $user->status_aktif)><x-ph name="archive" />Arsipkan</button>
                </form>
            </section>
        </div>
    </div>
</div>
@endsection
