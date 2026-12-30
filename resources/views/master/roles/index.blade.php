@extends('layouts.app')

@php
    use App\Support\HakAkses;

    $akun = auth()->user();
    $tag = $akun->hasPermission('role.update') ? 'a' : 'div';
@endphp

@section('title', 'Role & Hak Akses')
@section('heading', 'Role & Hak Akses')
@section('subheading', 'Siapa boleh membuka apa')
@section('bare_content', '1')

@section('content')
<div class="lap">
    <div class="j-atas">
        <p>{{ $roles->count() }} role</p>
        @access('role.create')
            <a class="l-btn dark" href="{{ route('master.roles.create') }}"><x-ph name="plus" />Tambah role</a>
        @endaccess
    </div>

    <div class="r-kisi">
        @foreach($roles as $role)
            <{{ $tag }} class="r-kartu" @if($tag === 'a') href="{{ route('master.roles.edit', $role) }}" @endif>
                <header>
                    <h2>{{ $role->nama_role }}</h2>
                    @if((int) $akun->id_role === (int) $role->id_role)<span class="r-saya">Role Anda</span>@endif
                </header>
                <p>{{ $role->deskripsi ?: 'Tanpa keterangan' }}</p>
                <ul class="r-modul" aria-label="Bagian yang bisa dibuka">
                    @forelse(HakAkses::bagian($role->expandedPermissions()) as $bagian)
                        @php [$ikon, $nada, $sebutan] = HakAkses::BAGIAN[$bagian]; @endphp
                        <li><span class="d-ic {{ $nada }}"><x-ph :name="$ikon" weight="duotone" /></span>{{ $sebutan }}</li>
                    @empty
                        <li class="kosong">Belum punya izin</li>
                    @endforelse
                </ul>
                <footer><span @class(['u-abu' => !$role->users_count])><x-ph name="users" />{{ $role->users_count ? "{$role->users_count} user" : 'Belum dipakai' }}</span></footer>
            </{{ $tag }}>
        @endforeach
    </div>
</div>
@endsection
