@extends('layouts.app')

@section('content')

<div class="page-head">
    <div>
        <h2>Kalender Jadwal Rotasi</h2>
        <p>Jadwal shift semua anggota per grup rotasi, 7 hari ke depan.</p>
    </div>
</div>

{{-- Filter grup rotasi --}}
<div class="card" style="margin-bottom:20px;">
    <form method="GET" style="display:flex;gap:12px;align-items:end;flex-wrap:wrap;">
        <div class="field" style="flex:1;min-width:220px;">
            <label for="jadwal">Filter Grup Rotasi</label>
            <select id="jadwal" name="jadwal" onchange="this.form.submit()">
                <option value="">— Semua Grup —</option>
                @foreach($jadwalAktif as $j)
                    <option value="{{ $j->id_jadwal_rotasi }}"
                        {{ (int) $jadwalDipilih === $j->id_jadwal_rotasi ? 'selected' : '' }}>
                        {{ $j->nama_jadwal }}
                    </option>
                @endforeach
            </select>
        </div>
        @if($jadwalDipilih)
            <a href="{{ route('master.kalender-jadwal.index') }}" class="btn">
                ✕ Reset
            </a>
        @endif
    </form>
</div>

{{-- Kalender --}}
@if(count($kalender) === 0)
    <div class="card">
        <p class="muted" style="text-align:center;padding:32px 0;">
            Belum ada anggota di grup rotasi mana pun.
        </p>
    </div>
@else
    <div class="card">
        <div style="overflow-x:auto;">
            <table class="table" style="min-width:920px;">
                <thead>
                    <tr>
                        <th style="min-width:200px;">Nama</th>
                        <th style="min-width:150px;">Grup</th>
                        @for($i = 0; $i < 7; $i++)
                            @php $tgl = \Carbon\Carbon::today()->addDays($i); @endphp
                            <th style="text-align:center;min-width:80px;">
                                {{ $tgl->translatedFormat('D') }}<br>
                                <span style="font-size:10px;opacity:.6;">{{ $tgl->format('d/m') }}</span>
                            </th>
                        @endfor
                    </tr>
                </thead>
                <tbody>
                    @foreach($kalender as $row)
                        <tr>
                            <td>
                                <strong>{{ $row['anggota']->user->nama_user ?? '-' }}</strong>
                                <div class="muted" style="font-size:11px;">
                                    NIK: {{ $row['anggota']->user->nik ?? '-' }}
                                    @if(!$row['anggota']->user?->status_aktif)
                                        <span style="color:#dc2626;">· User nonaktif</span>
                                    @endif
                                </div>
                            </td>
                            <td style="font-size:12px;">{{ $row['jadwal']->nama_jadwal }}</td>
                            @foreach($row['hari'] as $item)
                                <td style="text-align:center;padding:6px 4px;">
                                    @if($item['shift'])
                                        <span style="display:inline-block;padding:4px 8px;border-radius:6px;background:{{ $item['shift']->warna ?? '#6366f1' }};color:#fff;font-size:10px;font-weight:600;white-space:nowrap;">
                                            {{ $item['shift']->nama_shift }}
                                        </span>
                                    @else
                                        <span class="muted" style="font-size:10px;">—</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

@endsection