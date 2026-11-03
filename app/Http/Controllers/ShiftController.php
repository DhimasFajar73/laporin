<?php

namespace App\Http\Controllers;

use App\Models\Shift;
use App\Support\AuditLogger;
use Illuminate\Http\Request;

class ShiftController extends Controller
{
    public function index(Request $request)
    {
        $search = trim($request->input('search', ''));

        $shifts = Shift::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_shift', 'like', "%{$search}%")
                        ->orWhere('jam_mulai', 'like', "%{$search}%")
                        ->orWhere('jam_selesai', 'like', "%{$search}%")
                        ->orWhere('warna', 'like', "%{$search}%");
                });
            })
            ->orderBy('nama_shift')
            ->paginate(12)
            ->withQueryString();

        return view('master.shifts.index', compact('shifts', 'search'));
    }

    public function create()
    {
        return view('master.shifts.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_shift' => ['required', 'string', 'max:50'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i'],
            'warna' => ['nullable', 'string', 'size:7'],
            'status_aktif' => ['nullable', 'boolean'],
        ]);

        $data['status_aktif'] = $request->boolean('status_aktif');

        $shift = Shift::create($data);

        AuditLogger::write(
            'Menambah shift',
            'shifts',
            $shift->id_shift,
            null,
            $shift->toArray()
        );

        return redirect()
            ->route('master.shifts.index')
            ->with('success', 'Shift berhasil ditambahkan.');
    }

    public function edit(Shift $shift)
    {
        return view('master.shifts.edit', compact('shift'));
    }

    public function update(Request $request, Shift $shift)
    {
        $data = $request->validate([
            'nama_shift' => ['required', 'string', 'max:50'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i'],
            'warna' => ['nullable', 'string', 'size:7'],
            'status_aktif' => ['nullable', 'boolean'],
        ]);

        $data['status_aktif'] = $request->boolean('status_aktif');

        $before = $shift->toArray();
        $shift->update($data);

        AuditLogger::write(
            'Mengubah shift',
            'shifts',
            $shift->id_shift,
            $before,
            $shift->fresh()->toArray()
        );

        return redirect()
            ->route('master.shifts.index')
            ->with('success', 'Shift berhasil diperbarui.');
    }

    public function destroy(Shift $shift)
    {
        if ($shift->leaders()->exists() || $shift->teknisis()->exists()) {
            return back()->withErrors([
                'shift' => 'Shift masih digunakan pada penugasan.',
            ]);
        }

        $before = $shift->toArray();
        $shift->delete();

        AuditLogger::write(
            'Menghapus shift',
            'shifts',
            $shift->id_shift,
            $before,
            null
        );

        return redirect()
            ->route('master.shifts.index')
            ->with('success', 'Shift berhasil dihapus.');
    }
}