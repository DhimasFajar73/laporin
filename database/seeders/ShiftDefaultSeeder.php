<?php

namespace Database\Seeders;

use App\Models\Shift;
use Illuminate\Database\Seeder;

class ShiftDefaultSeeder extends Seeder
{
    public function run(): void
    {
        $shifts = [
            [
                'nama_shift' => 'Shift Normal',
                'jam_mulai' => '08:00:00',
                'jam_selesai' => '17:00:00',
                'warna' => '#64748B',
            ],
            [
                'nama_shift' => 'Shift Pagi',
                'jam_mulai' => '06:45:00',
                'jam_selesai' => '14:45:00',
                'warna' => '#F59E0B',
            ],
            [
                'nama_shift' => 'Shift Second',
                'jam_mulai' => '14:45:00',
                'jam_selesai' => '22:45:00',
                'warna' => '#8B5CF6',
            ],
            [
                'nama_shift' => 'Shift Malam',
                'jam_mulai' => '22:45:00',
                'jam_selesai' => '06:45:00',
                'warna' => '#4338CA',
            ],
        ];

        foreach ($shifts as $data) {
            Shift::firstOrCreate(
                ['nama_shift' => $data['nama_shift']],
                array_merge($data, ['status_aktif' => true])
            );
        }
    }
}
