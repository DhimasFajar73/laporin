@extends('layouts.app')

@section('title', 'Users')
@section('heading', 'Users')
@section('subheading', 'Akun, role, dan penempatan line')
@section('bare_content', '1')

@section('content')
@php
    use App\Support\DaftarLaporan;
    use App\Support\DaftarUser;
    use App\Support\Formatter;

    $filter = ['role_id' => DaftarUser::role($roles, request('role_id'))];
    $bolehUbah = auth()->user()->hasPermission('user.update');
@endphp

<div class="lap">
    @if($jumlahTertunda)
        <section class="u-pw u-kurang">
            <span class="d-ic"><x-ph name="warning" weight="duotone" /></span>
            <span><b>{{ $jumlahTertunda }} user dari Excel belum masuk</b>Ada data yang kosong atau salah.</span>
            <a class="l-btn" href="{{ route('master.users.import.create') }}#lengkapi">Lengkapi</a>
        </section>
    @endif

    @if($passwordSementara->isNotEmpty())
        <section class="u-pw">
            <span class="d-ic"><x-ph name="key" weight="duotone" /></span>
            <span><b>{{ $passwordSementara->count() }} password sementara belum dibagikan</b>Dibuat otomatis saat import Excel.</span>
            <button type="button" class="l-btn" data-buka-panel="panel-sandi" aria-haspopup="dialog">Lihat password</button>
        </section>

        <template id="panel-sandi" data-judul="Password sementara">
            <div>
                <table class="u-tabel">
                    <thead><tr><th scope="col">NIK</th><th scope="col">Nama</th><th scope="col">Password</th><th scope="col"><span class="sr-only">Salin</span></th></tr></thead>
                    <tbody>
                        @foreach($passwordSementara as $item)
                            <tr data-sandi="{{ json_encode([$item['nik'], $item['nama_user'], $item['password']]) }}">
                                <td>{{ $item['nik'] }}</td>
                                <td>{{ $item['nama_user'] }}</td>
                                <td><code>{{ $item['password'] }}</code></td>
                                <td><button type="button" class="l-btn sm" data-salin-sandi="satu" aria-label="Salin data {{ $item['nama_user'] }}"><x-ph name="copy" /><span>Salin</span></button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <p class="u-ket">Tempel ke Excel, Word, atau email: langsung jadi tabel. Di WhatsApp: NIK, nama, dan password tersusun per baris.</p>
                <p class="u-ket">User diminta menggantinya saat pertama login. Hapus daftar ini setelah semua password dibagikan.</p>
            </div>
            <footer>
                @if($bolehUbah)
                    <form method="POST" action="{{ route('master.users.temporary-passwords.clear') }}" data-periksa="hapus-sandi">
                        @csrf
                        <button type="submit" class="l-btn">Hapus daftar</button>
                    </form>
                @endif
                <button type="button" class="l-btn dark" data-salin-sandi="semua"><x-ph name="copy" /><span>Salin semua</span></button>
            </footer>
        </template>
    @endif

    <section class="l-daftar{{ $bolehUbah ? '' : ' m-diam' }}" data-total="{{ $users->total() }}" data-satuan="user">
        <div class="l-card l-list">
            <x-laporan.saringan :action="route('master.users.index')" :tab="$tab" :filter="$filter" cari="Cari nama, NIK, email, atau telepon" label-cari="Cari user">
                <div class="push">
                    @if($bolehUbah)
                        <a class="l-btn" href="{{ route('master.users.import.create') }}"><x-ph name="upload-simple" />Import</a>
                    @endif
                    <a class="l-btn" href="{{ route('master.users.export', array_filter(request()->only(['search', 'role_id', 'status']), 'filled')) }}"><x-ph name="download-simple" />Export</a>
                    @access('user.create')
                        <a class="l-btn dark" href="{{ route('master.users.create') }}"><x-ph name="plus" />Tambah user</a>
                    @endaccess
                </div>
            </x-laporan.saringan>

            <x-laporan.kerangka-baris class="l-muat" />

            <div class="l-rows" aria-live="polite" data-total-baru="{{ $users->total() }}">
                @if($users->isEmpty())
                    <div class="l-empty">
                        @if(DaftarLaporan::tersaring($filter, $tab))
                            <b>Tidak ada user yang cocok</b>Ubah kata kunci, status, atau role.<br>
                            <a class="l-btn" href="{{ route('master.users.index') }}">Hapus filter</a>
                        @else
                            <b>Belum ada user</b>User yang ditambahkan muncul di sini.
                        @endif
                    </div>
                @else
                    <table class="l-table">
                        <thead>
                            <tr>
                                <th scope="col">User</th>
                                <th scope="col">Role</th>
                                <th scope="col">Line sekarang</th>
                                <th scope="col">Kontak</th>
                                <th scope="col" class="opt">Masuk</th>
                                <th scope="col">Status</th>
                                @if($bolehUbah)<th scope="col"><span class="sr-only">Buka</span></th>@endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($users as $u)
                                <tr @if($bolehUbah) data-href="{{ route('master.users.edit', $u) }}" @endif>
                                    <td>
                                        <div class="u-nm">
                                            <x-laporan.inisial :nama="$u->nama_user" />
                                            <span>@if($bolehUbah)<a href="{{ route('master.users.edit', $u) }}">{{ $u->nama_user }}</a>@else<b>{{ $u->nama_user }}</b>@endif<small>{{ $u->nik }}</small></span>
                                        </div>
                                    </td>
                                    <td>@if($u->role)<x-status-tag :badge="Formatter::roleBadge($u->role->nama_role)" />@else<span class="u-belum"><x-ph name="warning" />Belum ada role</span>@endif</td>
                                    <td><x-user.tempat :user="$u" :tempat="$tempat[$u->id_user]" /></td>
                                    <td>@if($u->nomor_telepon){{ $u->nomor_telepon }}@else<span class="u-abu">Belum diisi</span>@endif<small class="u-email">{{ $u->email ?: 'Email belum diisi' }}</small></td>
                                    <td class="nw opt">{{ $u->tanggal_join?->locale('id')->isoFormat('D MMM YYYY') ?? 'Belum diisi' }}</td>
                                    <td><x-status-tag :badge="Formatter::statusUserBadge($u->status_aktif)" /></td>
                                    @if($bolehUbah)<td class="act"><x-ph name="caret-right" /></td>@endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <ul class="l-cards">
                        @foreach($users as $u)
                            <li class="l-rc u-rc" @if($bolehUbah) data-href="{{ route('master.users.edit', $u) }}" @endif>
                                <div class="l-rc-m">
                                    <x-laporan.inisial :nama="$u->nama_user" />
                                    <span><b>@if($bolehUbah)<a href="{{ route('master.users.edit', $u) }}">{{ $u->nama_user }}</a>@else{{ $u->nama_user }}@endif</b><small>{{ $u->nik }}</small></span>
                                    <x-status-tag :badge="Formatter::statusUserBadge($u->status_aktif)" />
                                </div>
                                <x-user.tempat :user="$u" :tempat="$tempat[$u->id_user]" kartu />
                                <div class="u-bawah">
                                    <x-status-tag :badge="Formatter::roleBadge($u->role?->nama_role ?? 'Belum ada role')" />
                                    <span>{{ $u->nomor_telepon }}</span>
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    <x-laporan.halaman :laporan="$users" satuan="user" />
                @endif
            </div>
        </div>
    </section>
</div>
@endsection
