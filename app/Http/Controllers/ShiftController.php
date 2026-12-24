<?php

namespace App\Http\Controllers;

use App\Models\JadwalRotasiShift;
use App\Models\Shift;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ShiftController extends Controller
{
    private const SUDAH_DIPAKAI = ['leaders', 'teknisis', 'operators', 'sesiOperator', 'riwayatPersonel'];

    public function index()
    {
        $shifts = Shift::query()
            ->withExists(self::SUDAH_DIPAKAI)
            ->orderByDesc('status_aktif')
            ->orderBy('jam_mulai')
            ->orderBy('nama_shift')
            ->get();
        $grup = JadwalRotasiShift::orderBy('nama_jadwal')->get();

        return view('master.shifts.index', [
            'shifts' => $shifts,
            'pemakai' => $shifts->mapWithKeys(fn ($shift) => [$shift->id_shift => $grup->filter->memakai($shift)->values()]),
            'terkunci' => $shifts->filter(fn ($shift) => collect(self::SUDAH_DIPAKAI)
                ->contains(fn ($relasi) => $shift->{str($relasi)->snake() . '_exists'}))
                ->pluck('id_shift')->all(),
        ]);
    }

    /** Formulirnya berupa panel di halaman daftar. */
    public function create()
    {
        return redirect()->route('master.shifts.index', ['tambah' => 1]);
    }

    public function store(Request $request)
    {
        $shift = Shift::create($this->validated($request));

        AuditLogger::write('Menambah shift', 'shifts', $shift->id_shift, null, $shift->toArray());

        return redirect()
            ->route('master.shifts.index')
            ->with('success', "{$shift->nama_shift} ditambahkan.");
    }

    public function update(Request $request, Shift $shift)
    {
        $data = $this->validated($request, $shift);
        $grup = $this->grupPemakai($shift)->where('status_aktif', true);

        if (!$data['status_aktif'] && $grup->isNotEmpty()) {
            throw ValidationException::withMessages([
                'status_aktif' => "Masih dipakai di {$grup->implode('nama_jadwal', ', ')}. Keluarkan dulu dari urutan shift grup itu.",
            ]);
        }

        $before = $shift->toArray();
        $shift->update($data);

        AuditLogger::write('Mengubah shift', 'shifts', $shift->id_shift, $before, $shift->fresh()->toArray());

        return redirect()
            ->route('master.shifts.index')
            ->with('success', "{$shift->nama_shift} diubah.");
    }

    public function destroy(Shift $shift)
    {
        $grup = $this->grupPemakai($shift);

        if ($grup->isNotEmpty()) {
            return back()->with('error', "{$shift->nama_shift} masih dipakai di {$grup->implode('nama_jadwal', ', ')}. Keluarkan dulu dari urutan shift grup itu.");
        }

        foreach (self::SUDAH_DIPAKAI as $relasi) {
            if ($shift->{$relasi}()->exists()) {
                return back()->with('error', "{$shift->nama_shift} sudah pernah dipakai, jadi tidak bisa dihapus. Ubah statusnya menjadi Nonaktif.");
            }
        }

        $before = $shift->toArray();
        $shift->delete();

        AuditLogger::write('Menghapus shift', 'shifts', $shift->id_shift, $before, null);

        return redirect()
            ->route('master.shifts.index')
            ->with('success', "{$shift->nama_shift} dihapus.");
    }

    private function grupPemakai(Shift $shift)
    {
        return JadwalRotasiShift::orderBy('nama_jadwal')->get()->filter->memakai($shift);
    }

    private function validated(Request $request, ?Shift $shift = null): array
    {
        return $request->validate([
            'nama_shift' => ['required', 'string', 'max:50', Rule::unique('shifts', 'nama_shift')->ignore($shift)],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'different:jam_mulai'],
            'warna' => ['required', 'regex:/^#[0-9a-f]{6}$/i'],
            'status_aktif' => ['required', 'boolean'],
        ], [
            'nama_shift.required' => 'Nama shift wajib diisi.',
            'nama_shift.max' => 'Nama shift paling banyak 50 karakter.',
            'nama_shift.unique' => 'Nama ini sudah dipakai shift lain.',
            'jam_mulai.*' => 'Isi jam mulai.',
            'jam_selesai.different' => 'Jam selesai tidak boleh sama dengan jam mulai.',
            'jam_selesai.*' => 'Isi jam selesai.',
            'warna.*' => 'Pilih warna shift.',
            'status_aktif.*' => 'Pilih status shift.',
        ]);
    }
}
