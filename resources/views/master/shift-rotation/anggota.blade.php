@extends('layouts.app')

@php
    use App\Models\Shift;
    use App\Support\Formatter;

    $akun = auth()->user();
    $bolehIsi = $akun->hasPermission('shift_rotation.assign');
    [, $teks] = $giliran->kini();
    $kini = $giliran->pada(today());
    $tanggal = fn ($t) => $t->locale('id')->isoFormat('D MMM YYYY');
@endphp

@section('title', $jadwal->nama_jadwal)
@section('heading', 'Rotasi Shift')
@section('subheading', 'Anggota dan jadwal grup')
@section('bare_content', '1')

@section('content')
<div class="lap">
    <x-laporan.kembali :url="route('master.shift-rotation.index')" ke="semua grup" />

    <section class="l-hero j-hero">
        <div class="l-hero-tags">
            <x-status-tag :badge="Formatter::statusUserBadge($jadwal->status_aktif)" />
            @if($akun->hasPermission('shift_rotation.update'))
                <a class="l-btn" href="{{ route('master.shift-rotation.edit', $jadwal) }}"><x-ph name="pencil-simple" />Ubah jadwal</a>
            @endif
        </div>
        <h2>{{ $jadwal->nama_jadwal }}</h2>
        <p>@if($kini)Hari ini <b>{{ $kini instanceof Shift ? $teks : 'libur' }}</b>{{ $kini instanceof Shift ? ', ' . $kini->rentangJam() : '' }}. @endif{{ $giliran->kalimat() }}</p>
        <x-jadwal.siklus :giliran="$giliran" />
    </section>

    <div class="l-two">
        <section class="l-card j-tabel">
            <div class="l-head">
                <h2>{{ $anggota->count() }} anggota</h2>
                @if($bolehIsi)
                    <button type="button" class="l-btn dark" data-buka-panel="panel-orang" aria-haspopup="dialog"><x-ph name="user-plus" />Tambah anggota</button>
                @endif
            </div>
            @if($anggota->isEmpty())
                <div class="l-empty"><b>Belum ada anggota</b>Tambahkan orang yang bekerja dengan jadwal ini.</div>
            @else
                @if($anggota->count() > 6)
                    <div class="l-search j-cari">
                        <x-ph name="magnifying-glass" />
                        <input class="l-in" type="search" data-cari-anggota placeholder="Cari nama, NIK, atau role" aria-label="Cari anggota" autocomplete="off">
                    </div>
                @endif
                <table class="l-table">
                    <thead><tr><th scope="col">Nama</th><th scope="col">Role</th><th scope="col">Ikut sejak</th><th scope="col">Hari ini</th>@if($bolehIsi)<th scope="col"><span class="sr-only">Aksi</span></th>@endif</tr></thead>
                    <tbody>
                        @foreach($anggota as $a)
                            <tr data-anggota="{{ mb_strtolower("{$a->user->nama_user} {$a->user->nik} {$a->user->role?->nama_role}") }}">
                                <td><div class="u-nm"><x-laporan.inisial :nama="$a->user->nama_user" /><span><b>{{ $a->user->nama_user }}</b><small>{{ $a->user->nik }}</small></span></div></td>
                                <td><x-status-tag :badge="Formatter::roleBadge($a->user->role?->nama_role ?? 'Belum ada role')" /></td>
                                <td class="nw">{{ $tanggal($a->tanggal_mulai_rotasi) }}</td>
                                <td><x-jadwal.hari-ini :anggota="$a" :giliran="$hariIni[$a->id_anggota_rotasi]" /></td>
                                @if($bolehIsi)<td class="act">@include('master.shift-rotation.partials.keluarkan')</td>@endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <ul class="l-cards">
                    @foreach($anggota as $a)
                        <li class="l-rc" data-anggota="{{ mb_strtolower("{$a->user->nama_user} {$a->user->nik} {$a->user->role?->nama_role}") }}">
                            <div class="l-rc-m">
                                <x-laporan.inisial :nama="$a->user->nama_user" />
                                <span><b>{{ $a->user->nama_user }}</b><small>{{ $a->user->nik }}, {{ $a->user->role?->nama_role ?? 'Belum ada role' }}</small></span>
                                @if($bolehIsi)@include('master.shift-rotation.partials.keluarkan')@endif
                            </div>
                            <dl>
                                <div><dt>Hari ini</dt><dd><x-jadwal.hari-ini :anggota="$a" :giliran="$hariIni[$a->id_anggota_rotasi]" /></dd></div>
                                <div><dt>Ikut sejak</dt><dd>{{ $tanggal($a->tanggal_mulai_rotasi) }}</dd></div>
                            </dl>
                        </li>
                    @endforeach
                </ul>
                <div class="l-empty" data-anggota-kosong hidden><b>Tidak ada yang cocok</b>Ubah kata kunci.</div>
            @endif
        </section>

        <div class="u-col">
            <section class="l-card">
                <div class="l-head"><h2>Empat minggu ke depan</h2></div>
                <div class="j-tgl">
                    @for($i = 0; $i < 7; $i++)<small>{{ today()->addDays($i)->locale('id')->isoFormat('ddd') }}</small>@endfor
                    @for($i = 0; $i < 28; $i++)
                        @php
                            $hari = today()->addDays($i);
                            $shift = $giliran->pada($hari);
                            $ada = $shift instanceof Shift;
                        @endphp
                        <div @class(['off' => $shift && !$ada, 'lewat' => !$shift, 'hari' => $i === 0]) @if($ada) style="--c:{{ $shift->warnaTampil() }}" @endif title="{{ $hari->locale('id')->isoFormat('dddd, D MMMM') }}">
                            <b>{{ $hari->day }}</b><span>{{ $ada ? $shift->namaPendek() : ($shift ? 'Libur' : '-') }}</span>
                        </div>
                    @endfor
                </div>
            </section>

            @if($akun->hasPermission('shift_rotation.delete'))
                <section class="l-card m-bahaya">
                    <form method="POST" action="{{ route('master.shift-rotation.destroy', $jadwal) }}" data-periksa="hapus-grup" data-nama="{{ $jadwal->nama_jadwal }}" data-anggota="{{ $anggota->count() }}">
                        @csrf
                        @method('DELETE')
                        <b>Hapus grup</b>
                        <p>{{ $anggota->isEmpty() ? 'Grup ini belum punya anggota.' : "{$anggota->count()} anggota kehilangan jadwalnya. Untuk menghentikan sementara, ubah status grup menjadi Nonaktif." }}</p>
                        <button type="submit" class="l-btn"><x-ph name="trash" />Hapus grup</button>
                    </form>
                </section>
            @endif
        </div>
    </div>

    @if($bolehIsi)
        @include('master.shift-rotation.partials.panel-orang', ['judul' => 'Tambah anggota', 'orang' => $users, 'pilihanGrup' => collect([$jadwal])])
    @endif
</div>
@endsection
