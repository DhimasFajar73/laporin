@extends('layouts.app')

@section('content')

<div class="page-head">
    <div>
        <h2>Kelola Anggota Rotasi</h2>
        <p>{{ $jadwal->nama_jadwal }} — interval {{ $jadwal->interval_hari }} hari</p>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success">
        {{ session('success') }}
    </div>
@endif

@if($errors->any())
    <div class="alert alert-danger">
        @foreach($errors->messages() as $field => $pesan)
            <div><strong>{{ $field }}</strong>: {{ $pesan[0] }}</div>
        @endforeach
    </div>
@endif

{{-- HEADER JADWAL --}}
<div class="card" style="margin-bottom: 24px;">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;">
        <div>
            <h3 style="margin:0;">{{ $jadwal->nama_jadwal }}</h3>
            <p class="muted" style="margin:4px 0 0;font-size:13px;">
                Interval rotasi: <strong>{{ $jadwal->interval_hari }} hari</strong> ·
                Tanggal mulai: {{ \Carbon\Carbon::parse($jadwal->tanggal_mulai)->format('d M Y') }}
            </p>
        </div>
        <a href="{{ route('master.shift-rotation.index') }}" class="btn">
            ← Kembali
        </a>
    </div>
</div>

{{-- LIST ANGGOTA TERDAFTAR --}}
<div class="card" style="margin-bottom: 24px;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
        <h3 style="margin:0;">Anggota Terdaftar</h3>
        <span class="badge" style="background:#e0e7ff;color:#3730a3;">
            {{ $jadwal->anggota->count() }} Orang
        </span>
    </div>

    @if($jadwal->anggota->isEmpty())
        <p class="muted" style="text-align:center;padding:24px 0;">
            Belum ada anggota di grup ini. Tambahkan karyawan di form bawah.
        </p>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Role</th>
                        <th>Mulai Rotasi</th>
                        <th>Shift Sekarang</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($jadwal->anggota as $anggota)
                        @php
                            $shift = $shiftSekarang[$anggota->id_anggota_rotasi] ?? null;
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $anggota->user->nama_user ?? '-' }}</strong>
                                <div class="muted" style="font-size:11px;">
                                    NIK: {{ $anggota->user->nik ?? '-' }}
                                </div>
                            </td>
                            <td>{{ $anggota->user->role?->nama_role ?? '-' }}</td>
                            <td>
                                {{ \Carbon\Carbon::parse($anggota->tanggal_mulai_rotasi)->format('d M Y') }}
                            </td>
                            <td>
                                @if(!$anggota->user?->status_aktif)
                                    <span class="muted" style="font-size:11px;">User nonaktif</span>
                                @elseif($shift)
                                    <span class="badge"
                                          style="background:{{ $shift->warna ?? '#6366f1' }};color:#fff;padding:3px 10px;border-radius:999px;font-size:11px;">
                                        {{ $shift->nama_shift }}
                                    </span>
                                    <div class="muted" style="font-size:10px;margin-top:2px;">
                                        {{ substr($shift->jam_mulai, 0, 5) }}–{{ substr($shift->jam_selesai, 0, 5) }}
                                    </div>
                                @else
                                    <span class="muted" style="font-size:11px;">Belum mulai</span>
                                @endif
                            </td>
                            <td>
                                @if($anggota->status_aktif)
                                    <span class="badge badge-success">Aktif</span>
                                @else
                                    <span class="badge badge-danger">Nonaktif</span>
                                @endif
                            </td>
                            <td>
                                @if(auth()->user()->hasPermission('shift_rotation.assign'))
                                    <form action="{{ route('master.shift-rotation.anggota.destroy', [$jadwal, $anggota]) }}"
                                          method="POST"
                                          onsubmit="return confirm('Hapus {{ $anggota->user->nama_user ?? 'anggota ini' }} dari grup rotasi?')"
                                          style="margin:0;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="btn btn-danger"
                                                style="padding:4px 10px;font-size:12px;">
                                            Hapus
                                        </button>
                                    </form>
                                @else
                                    <span class="muted" style="font-size:11px;">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

{{-- FORM TAMBAH ANGGOTA (MULTI SELECT + SORT BY ROLE) --}}
@if(auth()->user()->hasPermission('shift_rotation.assign'))
<div class="card">
    <h3 style="margin-bottom:16px;">Tambah Anggota Baru</h3>

    @if($users->isEmpty())
        <p class="muted" style="text-align:center;padding:16px 0;">
            Semua karyawan aktif sudah terdaftar di grup ini.
        </p>
    @else
        <form action="{{ route('master.shift-rotation.anggota.store', $jadwal) }}"
              method="POST">
            @csrf

            <div class="field" style="margin-bottom:16px;">
                <label for="cari-karyawan">Cari Karyawan</label>
                <input type="text"
                       id="cari-karyawan"
                       placeholder="Ketik nama, NIK, atau role..."
                       style="width:100%;padding:8px 12px;border:1px solid #e2e8f0;border-radius:8px;">
                <small class="muted" style="font-size:11px;">
                    Contoh: <code>kamael</code> · <code>EPE14127</code> · <code>operator</code>
                </small>
            </div>

            <div style="font-size:12px;color:#64748b;margin-bottom:12px;padding:8px 12px;background:#eff6ff;border-radius:8px;">
                Urutan default: <strong>Operator → Leader Area → Teknisi → Maintenance Support → Data Entry → CEO → Lainnya</strong>
            </div>

            <div style="display:flex;align-items:center;gap:8px;margin-bottom:12px;padding:8px 12px;background:#f8fafc;border-radius:8px;">
                <input type="checkbox" id="pilih-semua" style="width:16px;height:16px;cursor:pointer;">
                <label for="pilih-semua" style="cursor:pointer;font-weight:600;font-size:13px;">
                    Pilih Semua (yang tampil)
                </label>
                <span class="muted" style="margin-left:auto;font-size:12px;">
                    <span id="jumlah-terpilih">0</span> dipilih
                </span>
            </div>

            <div id="daftar-karyawan"
                 style="max-height:360px;overflow-y:auto;border:1px solid #e2e8f0;border-radius:8px;padding:8px;">
                @foreach($users as $user)
                    @php
                        $nama = $user->nama_user ?? '';
                        $nik = $user->nik ?? '';
                        $role = $user->role?->nama_role ?? '';

                        $prioritasRole = match (strtolower($role)) {
                            'operator' => 1,
                            'leader area' => 2,
                            'teknisi' => 3,
                            'maintenance support' => 4,
                            'data entry' => 5,
                            'ceo' => 6,
                            default => 99,
                        };

                        $haystack = strtolower(trim($nama . ' ' . $nik . ' ' . $role));
                    @endphp
                    <label class="karyawan-item"
                           data-search="{{ $haystack }}"
                           data-prioritas="{{ $prioritasRole }}"
                           data-nama="{{ strtolower($nama) }}"
                           style="display:flex;align-items:center;gap:12px;padding:10px 12px;border-radius:8px;cursor:pointer;transition:background .15s;"
                           onmouseover="this.style.background='#f1f5f9'"
                           onmouseout="this.style.background='transparent'">
                        <input type="checkbox"
                               name="id_user[]"
                               value="{{ $user->id_user }}"
                               class="pilih-karyawan"
                               @checked(in_array($user->id_user, old('id_user', [])))
                               style="width:16px;height:16px;cursor:pointer;">
                        <div style="flex:1;min-width:0;">
                            <div style="font-weight:600;font-size:14px;">
                                {{ $nama }}
                            </div>
                            <div style="font-size:12px;color:#64748b;">
                                NIK: <span style="font-family:monospace;">{{ $nik ?: '-' }}</span>
                                · {{ $role ?: 'Tanpa Role' }}
                            </div>
                        </div>
                        <span class="badge badge-role"
                              style="font-size:10px;padding:2px 8px;border-radius:999px;background:#e2e8f0;color:#334155;white-space:nowrap;">
                            {{ $role ?: '-' }}
                        </span>
                    </label>
                @endforeach

                <div id="tidak-ada-hasil"
                     style="display:none;text-align:center;padding:24px 12px;color:#94a3b8;font-size:13px;">
                    Tidak ada karyawan yang cocok dengan pencarian.
                </div>
            </div>

            @error('id_user')
                <small style="color:#dc2626;display:block;margin-top:8px;">{{ $message }}</small>
            @enderror
            @error('id_user.*')
                <small style="color:#dc2626;display:block;margin-top:8px;">{{ $message }}</small>
            @enderror

            <div class="field" style="margin-top:20px;">
                <label for="tanggal_mulai_rotasi">Tanggal Mulai Rotasi</label>
                <input type="date"
                       id="tanggal_mulai_rotasi"
                       name="tanggal_mulai_rotasi"
                       value="{{ old('tanggal_mulai_rotasi', now()->format('Y-m-d')) }}"
                       required
                       style="width:100%;padding:8px 12px;border:1px solid #e2e8f0;border-radius:8px;">
                @error('tanggal_mulai_rotasi')
                    <small style="color:#dc2626;display:block;margin-top:4px;">{{ $message }}</small>
                @enderror
            </div>

            <div style="margin-top:20px;">
                <button type="submit" class="btn btn-primary">
                    + Tambah <span id="tombol-jumlah">0</span> ke Grup
                </button>
            </div>
        </form>
    @endif
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const pilihSemua = document.getElementById('pilih-semua');
    const cari = document.getElementById('cari-karyawan');
    const container = document.getElementById('daftar-karyawan');
    const tidakAdaHasil = document.getElementById('tidak-ada-hasil');
    const jumlahTerpilih = document.getElementById('jumlah-terpilih');
    const tombolJumlah = document.getElementById('tombol-jumlah');

    let items = Array.from(document.querySelectorAll('.karyawan-item'));

    items.sort((a, b) => {
        const pA = parseInt(a.dataset.prioritas || '99', 10);
        const pB = parseInt(b.dataset.prioritas || '99', 10);
        if (pA !== pB) return pA - pB;
        const nA = a.dataset.nama || '';
        const nB = b.dataset.nama || '';
        return nA.localeCompare(nB);
    });

    items.forEach(item => container.insertBefore(item, tidakAdaHasil));

    const checkboxes = Array.from(document.querySelectorAll('.pilih-karyawan'));

    function updateCount() {
        const total = checkboxes.filter(c => c.checked).length;
        jumlahTerpilih.textContent = total;
        tombolJumlah.textContent = total;

        const terlihat = checkboxes.filter(c => {
            const item = c.closest('.karyawan-item');
            return item && item.style.display !== 'none';
        });
        const terpilihTerlihat = terlihat.filter(c => c.checked).length;

        if (terlihat.length === 0 || terpilihTerlihat === 0) {
            pilihSemua.checked = false;
            pilihSemua.indeterminate = false;
        } else if (terpilihTerlihat === terlihat.length) {
            pilihSemua.checked = true;
            pilihSemua.indeterminate = false;
        } else {
            pilihSemua.checked = false;
            pilihSemua.indeterminate = true;
        }
    }

    function filterItems() {
        const q = cari.value.toLowerCase().trim();
        const tokens = q.split(/\s+/).filter(Boolean);
        let jumlahTerlihat = 0;

        items.forEach(item => {
            const haystack = item.dataset.search || '';
            const cocok = tokens.every(t => haystack.includes(t));
            if (cocok) {
                item.style.display = 'flex';
                jumlahTerlihat++;
            } else {
                item.style.display = 'none';
            }
        });

        tidakAdaHasil.style.display = jumlahTerlihat === 0 ? 'block' : 'none';
        updateCount();
    }

    checkboxes.forEach(cb => cb.addEventListener('change', updateCount));

    pilihSemua.addEventListener('change', function () {
        checkboxes.forEach(cb => {
            const item = cb.closest('.karyawan-item');
            if (item && item.style.display !== 'none') {
                cb.checked = pilihSemua.checked;
            }
        });
        updateCount();
    });

    cari.addEventListener('input', filterItems);
    filterItems();
});
</script>
@endif

@endsection