@extends('layouts.app')

@php
    use App\Support\HakAkses;

    $izin = config('laporin.permissions', []);
    $profil = config('laporin.access_profiles', []);
    $grup = config('laporin.permission_groups', []);

    $token = old('hak_akses', $role ? $role->accessTokens() : ['dashboard.view']);
    $token = is_array($token) ? array_filter($token, 'is_string') : [];
    $dariProfil = collect($profil)->only($token)->flatMap(fn ($p) => $p['permissions'])->unique()->all();
    $jumlahUser = $role?->users_count ?? 0;
    $dipakai = $role && $role->users()->withTrashed()->exists();
@endphp

@section('title', $role ? $role->nama_role : 'Tambah role')
@section('heading', $role ? 'Role & Hak Akses' : 'Tambah role')
@section('subheading', $role ? 'Hak akses satu role' : 'Tentukan apa yang boleh dibuka')
@section('bare_content', '1')

@section('content')
<div class="lap">
    <x-konfirmasi-sandi />
    <x-laporan.kembali :url="route('master.roles.index')" ke="semua role" />
    <x-laporan.ikon-skrip :ikon="['info' => 'regular', 'warning' => 'regular']" />

    @if($terkunci)
        <div class="u-pw r-kunci">
            <span class="d-ic"><x-ph name="lock-key" weight="duotone" /></span>
            <span><b>Ini role yang sedang Anda pakai</b>Hanya bisa dilihat, supaya Anda tidak kehilangan akses sendiri. Minta user dengan role lain yang boleh mengubah role.</span>
        </div>
    @endif

    <form method="POST" action="{{ $role ? route('master.roles.update', $role) : route('master.roles.store') }}" id="form-role" class="l-two l-atas r-form"
          data-periksa="role" data-user="{{ $jumlahUser }}" @if($role) data-awal="{{ json_encode($role->expandedPermissions()) }}" @endif novalidate>
        @csrf
        @if($role) @method('PUT') @endif

        <div class="u-col">
            <section class="l-card">
                <fieldset class="l-fields" @disabled($terkunci)>
                    <x-master.isian nama="nama_role" label="Nama role" ikon="identification-card" :nilai="old('nama_role', $role?->nama_role)" contoh="Contoh: Admin Gudang" maks="50" :galat="$errors->first('nama_role')" />
                    <x-master.isian nama="deskripsi" label="Keterangan" ikon="text-align-left" :nilai="old('deskripsi', $role?->deskripsi)" contoh="Tugas singkat role ini" maks="255" opsional :galat="$errors->first('deskripsi')" />
                </fieldset>
            </section>

            <section class="l-card">
                <div class="l-head"><div><h2>Profil siap pakai</h2><p>Paket izin untuk tugas yang umum. Boleh lebih dari satu, boleh juga tidak dipilih.</p></div></div>
                <div class="r-profil">
                    @foreach($profil as $kunci => $satu)
                        <label class="l-opt" style="--c:#65a30d">
                            <input type="checkbox" name="hak_akses[]" value="{{ $kunci }}" data-profil="{{ json_encode($satu['permissions']) }}" @checked(in_array($kunci, $token, true)) @disabled($terkunci)>
                            <span><b>{{ $satu['label'] }}</b><small>{{ HakAkses::PROFIL[$kunci] ?? count($satu['permissions']) . ' izin' }}</small></span>
                            <em><x-ph name="check" /></em>
                        </label>
                    @endforeach
                </div>
            </section>

            <section class="l-card">
                <div class="l-head"><div><h2>Izin per bagian</h2><p>Izin bergembok berasal dari profil di atas. Selain itu bisa dinyalakan dan dimatikan sendiri.</p></div></div>
                <div class="r-izin">
                    @foreach($grup as $kunci => $satu)
                        @php
                            [$ikon, $nada, $sebutan] = HakAkses::BAGIAN[$kunci] ?? ['key', 'netral', $satu['label']];
                            // Dashboard punya belasan izin, jadi dilipat.
                            [$luar, $kepala] = $kunci === 'dashboard' ? ['details', 'summary'] : ['section', 'header'];
                        @endphp
                        <{{ $luar }} data-bagian="{{ $kunci }}" data-sebutan="{{ $sebutan }}">
                            <{{ $kepala }}><span class="d-ic {{ $nada }}"><x-ph :name="$ikon" weight="duotone" /></span><b>{{ $sebutan }}</b><small data-jumlah></small>@if($luar === 'details')<x-ph name="caret-down" />@endif</{{ $kepala }}>
                            <div class="r-pil">
                                @foreach($satu['permissions'] as $p)
                                    @php $kunciProfil = in_array($p, $dariProfil, true); @endphp
                                    <label title="{{ $izin[$p] ?? $p }}" @class(['kunci' => $kunciProfil])>
                                        <input type="checkbox" name="hak_akses[]" value="{{ $p }}" data-izin data-induk="{{ HakAkses::induk($p) }}" data-pendek="{{ HakAkses::pendek($p) }}" @if(in_array($p, $token, true)) data-sendiri @endif
                                               @checked($kunciProfil || in_array($p, $token, true)) @disabled($terkunci || $kunciProfil)>
                                        <span><x-ph name="plus" /><x-ph name="check" /><x-ph name="lock-simple" weight="fill" />{{ HakAkses::pendek($p) }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </{{ $luar }}>
                    @endforeach
                </div>
                <p class="l-err" id="galat-hak_akses" data-galat="hak_akses" role="alert">{{ $errors->first('hak_akses') ?: $errors->first('hak_akses.*') }}</p>
            </section>
        </div>

        <aside class="l-card r-hasil" data-lenis-prevent>
            <div class="l-head"><h2>Role ini bisa membuka</h2></div>
            <div data-hasil aria-live="polite"></div>
            @unless($terkunci)
                <div class="l-actions">
                    <a class="l-btn" href="{{ route('master.roles.index') }}">Batal</a>
                    <button type="submit" class="l-btn dark">{{ $role ? 'Simpan role' : 'Tambah role' }}</button>
                </div>
                @if($role && auth()->user()->hasPermission('role.delete'))
                    @if($dipakai)
                        <p class="r-catat">Role ini dipakai {{ $jumlahUser ? "{$jumlahUser} user" : 'user di arsip' }}, jadi tidak bisa dihapus. Pindahkan usernya ke role lain dulu.</p>
                    @else
                        <button type="submit" form="hapus-role" class="l-btn r-hapus"><x-ph name="trash" />Hapus role</button>
                    @endif
                @endif
            @endunless
        </aside>
    </form>

    @if($role && !$terkunci && !$dipakai && auth()->user()->hasPermission('role.delete'))
        <form method="POST" action="{{ route('master.roles.destroy', $role) }}" id="hapus-role" data-periksa="hapus-role" data-nama="{{ $role->nama_role }}">
            @csrf
            @method('DELETE')
        </form>
    @endif
</div>
@endsection
