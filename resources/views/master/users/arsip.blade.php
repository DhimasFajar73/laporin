@extends('layouts.app')

@section('title', 'Arsip User')
@section('heading', 'Arsip user')
@section('subheading', 'Akun yang sudah dikeluarkan dari daftar')
@section('bare_content', '1')

@section('content')
@php
    use App\Support\DaftarLaporan;
    use App\Support\DaftarUser;
    use App\Support\Formatter;

    $filter = ['role_id' => DaftarUser::role($roles, request('role_id'))];
    $bolehKembalikan = auth()->user()->hasPermission('user.update');
@endphp

<div class="lap">
    <section class="l-daftar m-diam" data-total="{{ $users->total() }}" data-satuan="user">
        <div class="l-card l-list">
            <x-laporan.saringan :action="route('master.users.arsip')" :filter="$filter" cari="Cari nama atau NIK" label-cari="Cari user di arsip" />
            <x-laporan.kerangka-baris class="l-muat" />

            <div class="l-rows" aria-live="polite" data-total-baru="{{ $users->total() }}">
                @if($users->isEmpty())
                    <div class="l-empty">
                        @if(DaftarLaporan::tersaring($filter))
                            <b>Tidak ada user yang cocok</b>Ubah kata kunci atau filter role.<br>
                            <a class="l-btn" href="{{ route('master.users.arsip') }}">Hapus filter</a>
                        @else
                            <b>Arsip kosong</b>User yang diarsipkan muncul di sini.
                        @endif
                    </div>
                @else
                    <table class="l-table">
                        <thead>
                            <tr>
                                <th scope="col">User</th>
                                <th scope="col">Role</th>
                                <th scope="col">Nonaktif sejak</th>
                                <th scope="col">Diarsipkan</th>
                                @if($bolehKembalikan)<th scope="col"><span class="sr-only">Aksi</span></th>@endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($users as $u)
                                <tr>
                                    <td><div class="u-nm"><x-laporan.inisial :nama="$u->nama_user" /><span><b>{{ $u->nama_user }}</b><small>{{ $u->nik }}</small></span></div></td>
                                    <td><x-status-tag :badge="Formatter::roleBadge($u->role?->nama_role ?? 'Belum ada role')" /></td>
                                    <td>{{ $u->tanggal_nonaktif?->locale('id')->isoFormat('D MMM YYYY') ?? 'Belum diketahui' }}<small>{{ Str::limit($u->alasan_nonaktif, 60) }}</small></td>
                                    <td class="nw">{{ Formatter::tanggal($u->deleted_at) }}</td>
                                    @if($bolehKembalikan)<td class="act"><x-user.kembalikan :user="$u" class="sm" /></td>@endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <ul class="l-cards">
                        @foreach($users as $u)
                            <li class="l-rc u-rc">
                                <div class="l-rc-m">
                                    <x-laporan.inisial :nama="$u->nama_user" />
                                    <span><b>{{ $u->nama_user }}</b><small>{{ $u->nik }}</small></span>
                                    <x-status-tag :badge="Formatter::roleBadge($u->role?->nama_role ?? 'Belum ada role')" />
                                </div>
                                <dl>
                                    <div><dt>Nonaktif sejak</dt><dd>{{ $u->tanggal_nonaktif?->locale('id')->isoFormat('D MMM YYYY') ?? '-' }}</dd></div>
                                    <div><dt>Diarsipkan</dt><dd>{{ $u->deleted_at->locale('id')->isoFormat('D MMM YYYY') }}</dd></div>
                                </dl>
                                @if($bolehKembalikan)<x-user.kembalikan :user="$u" />@endif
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
