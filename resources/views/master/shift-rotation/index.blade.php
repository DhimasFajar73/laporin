@extends('layouts.app')

@section('content')
<div class="page-head">
    <div>
        <h2>Rotasi Shift</h2>
        <p>Atur jadwal, interval, urutan shift, dan tanggal mulai rotasi.</p>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success">
        {{ session('success') }}
    </div>
@endif

{{-- ⬇️ ERROR DETAIL: nama field + pesan, biar ketahuan dari mana --}}
@if($errors->any())
    <div class="alert alert-danger">
        @foreach($errors->messages() as $field => $pesan)
            <div><strong>{{ $field }}</strong>: {{ $pesan[0] }}</div>
        @endforeach
    </div>
@endif

{{-- Form tambah jadwal --}}
@if(auth()->user()->hasPermission('shift_rotation.create'))
<div class="card" style="margin-bottom: 24px;">
    <h3>Tambah Jadwal Rotasi</h3>

    <form method="POST"
          action="{{ route('master.shift-rotation.store') }}"
          class="form-grid">
        @csrf

        <div class="field">
            <label for="nama_jadwal">Nama Jadwal</label>
            <input
                id="nama_jadwal"
                name="nama_jadwal"
                type="text"
                maxlength="255"
                value="{{ old('nama_jadwal') }}"
                placeholder="Contoh: Rotasi Tim Produksi"
                required
            >
        </div>

        <div class="field">
            <label for="interval_hari">Interval Rotasi (hari)</label>
            <input
                id="interval_hari"
                name="interval_hari"
                type="number"
                min="1"
                value="{{ old('interval_hari', 7) }}"
                required
            >
            <small class="muted">
                Contoh: 7 berarti berganti shift setiap 7 hari.
            </small>
        </div>

        <div class="field">
            <label for="tanggal_mulai">Tanggal Mulai Jadwal</label>
            <input
                id="tanggal_mulai"
                name="tanggal_mulai"
                type="date"
                value="{{ old('tanggal_mulai') }}"
                required
            >
        </div>

        <div class="field">
            <label for="status_aktif">Status Jadwal</label>
            <select id="status_aktif" name="status_aktif" required>
                <option value="1"
                    {{ old('status_aktif', '1') == '1' ? 'selected' : '' }}>
                    Aktif
                </option>
                <option value="0"
                    {{ old('status_aktif') === '0' ? 'selected' : '' }}>
                    Nonaktif
                </option>
            </select>
        </div>
        
        <div class="field">
            <label>Urutan Shift</label>

            <div class="rounded-xl border border-slate-200 p-3">
                <p class="text-xs text-slate-500 mb-3">
                    Centang shift yang ingin digunakan, lalu atur urutannya dengan tombol naik dan turun.
                </p>

                <div id="pilihan-shift" class="space-y-2">
                    @foreach($shifts as $shift)
                        <label class="flex items-center gap-3 rounded-lg border border-slate-200 p-3 cursor-pointer hover:bg-slate-50">
                            <input
                                type="checkbox"
                                class="pilih-shift"
                                value="{{ $shift->id_shift }}"
                                data-nama="{{ $shift->nama_shift }}"
                                data-jam="{{ substr($shift->jam_mulai, 0, 5) }}–{{ substr($shift->jam_selesai, 0, 5) }}"
                                @checked(in_array((string) $shift->id_shift, array_map('strval', old('urutan_shift', []))))
                            >
                            <span class="text-sm font-medium">
                                {{ $shift->nama_shift }}
                                <span class="text-xs text-slate-500">
                                    ({{ substr($shift->jam_mulai, 0, 5) }}–{{ substr($shift->jam_selesai, 0, 5) }})
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="mt-4">
                <p class="text-sm font-semibold mb-2">Urutan Rotasi Terpilih</p>

                <ol id="urutan-shift-terpilih" class="space-y-2">
                    <li id="urutan-kosong" class="text-xs text-slate-500">
                        Belum ada shift yang dipilih.
                    </li>
                </ol>
            </div>

            <div id="input-urutan-shift"></div>

            <p class="text-xs text-slate-500 mt-2">
                Shift pada urutan pertama akan digunakan terlebih dahulu. Gunakan tombol ↑ dan ↓ untuk mengatur urutan.
            </p>
        </div>

        <div class="field">
            <button type="submit" class="btn btn-primary">
                Simpan Jadwal
            </button>
        </div>
    </form>
</div>
@endif

{{-- Daftar jadwal --}}
<div class="card">
    <h3>Daftar Jadwal Rotasi</h3>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Nama Jadwal</th>
                    <th>Interval</th>
                    <th>Urutan Shift</th>
                    <th>Tanggal Mulai</th>
                    <th>Anggota</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($jadwal as $item)
                    <tr>
                        <td>
                            <strong>{{ $item->nama_jadwal }}</strong>
                        </td>
                        <td>{{ $item->interval_hari }} hari</td>
                        <td>
                            @foreach($item->urutan_shift ?? [] as $index => $idShift)
                                @php
                                    $namaShift = $shifts->firstWhere(
                                        'id_shift',
                                        (int) $idShift
                                    );
                                @endphp
                                {{ $index + 1 }}.
                                {{ $namaShift?->nama_shift ?? 'Shift ID '.$idShift }}
                                @if(!$loop->last)<br>@endif
                            @endforeach
                        </td>
                        <td>
                            {{ \Carbon\Carbon::parse($item->tanggal_mulai)->format('d-m-Y') }}
                        </td>
                        <td>
                            <span class="badge" style="background:#e0e7ff;color:#3730a3;">
                                {{ $item->anggota->count() }} Orang
                            </span>
                        </td>
                        <td>
                            @if($item->status_aktif)
                                <span class="badge badge-success">Aktif</span>
                            @else
                                <span class="badge badge-danger">Nonaktif</span>
                            @endif
                        </td>
                        <td>
                            @if(auth()->user()->hasPermission('shift_rotation.assign'))
                                <a href="{{ route('master.shift-rotation.anggota', $item) }}"
                                   class="btn btn-primary"
                                   style="display:inline-flex;align-items:center;gap:6px;padding:6px 12px;font-size:12px;white-space:nowrap;">
                                    <i data-lucide="users" class="w-3 h-3"></i>
                                    Kelola Anggota
                                </a>
                            @else
                                <span class="muted" style="font-size:11px;">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty text-center">
                            Belum ada jadwal rotasi shift.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $jadwal->links() }}
</div>


<script>
document.addEventListener('DOMContentLoaded', function () {
    const pilihanShift = document.getElementById('pilihan-shift');
    const daftarUrutan = document.getElementById('urutan-shift-terpilih');
    const inputUrutan = document.getElementById('input-urutan-shift');
    const form = pilihanShift.closest('form');

    let urutan = [];

    const checkboxShift = Array.from(
        pilihanShift.querySelectorAll('.pilih-shift')
    );

    // Pulihkan pilihan lama jika validasi form sebelumnya gagal.
    const pilihanLama = checkboxShift
        .filter(checkbox => checkbox.checked)
        .map(checkbox => checkbox.value);

    urutan = pilihanLama;

    function renderUrutan() {
        daftarUrutan.innerHTML = '';
        inputUrutan.innerHTML = '';

        if (urutan.length === 0) {
            const kosong = document.createElement('li');
            kosong.className = 'text-xs text-slate-500';
            kosong.textContent = 'Belum ada shift yang dipilih.';
            daftarUrutan.appendChild(kosong);
        }

        urutan.forEach((idShift, index) => {
            const checkbox = checkboxShift.find(item => item.value === idShift);

            if (!checkbox) return;

            const item = document.createElement('li');
            item.className =
                'flex items-center justify-between gap-3 rounded-lg border border-slate-200 p-3';

            const info = document.createElement('div');

            const nama = document.createElement('p');
            nama.className = 'text-sm font-semibold';
            nama.textContent = (index + 1) + '. ' + checkbox.dataset.nama;

            const jam = document.createElement('p');
            jam.className = 'text-xs text-slate-500';
            jam.textContent = checkbox.dataset.jam;

            info.append(nama, jam);

            const tombol = document.createElement('div');
            tombol.className = 'flex gap-1 shrink-0';

            [
                { label: '↑', tujuan: index - 1, teks: 'Naikkan urutan' },
                { label: '↓', tujuan: index + 1, teks: 'Turunkan urutan' }
            ].forEach(aksi => {
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = aksi.label;
                button.title = aksi.teks;
                button.className =
                    'rounded-lg border border-slate-200 px-3 py-1.5 text-sm hover:bg-slate-100';
                button.disabled =
                    aksi.tujuan < 0 || aksi.tujuan >= urutan.length;

                if (button.disabled) {
                    button.classList.add('opacity-40', 'cursor-not-allowed');
                }

                button.addEventListener('click', function () {
                    const sementara = urutan[index];
                    urutan[index] = urutan[aksi.tujuan];
                    urutan[aksi.tujuan] = sementara;
                    renderUrutan();
                });

                tombol.appendChild(button);
            });

            item.append(info, tombol);
            daftarUrutan.appendChild(item);

            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'urutan_shift[]';
            hidden.value = idShift;
            inputUrutan.appendChild(hidden);
        });

        checkboxShift.forEach(checkbox => {
            checkbox.checked = urutan.includes(checkbox.value);
        });
    }

    checkboxShift.forEach(checkbox => {
        checkbox.addEventListener('change', function () {
            if (checkbox.checked) {
                if (!urutan.includes(checkbox.value)) {
                    urutan.push(checkbox.value);
                }
            } else {
                urutan = urutan.filter(id => id !== checkbox.value);
            }

            renderUrutan();
        });
    });

    form.addEventListener('submit', function (event) {
        if (urutan.length === 0) {
            event.preventDefault();
            alert('Pilih minimal satu shift untuk urutan rotasi.');
        }
    });

    renderUrutan();
});
</script>


@endsection