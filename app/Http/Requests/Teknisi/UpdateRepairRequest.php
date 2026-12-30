<?php

namespace App\Http\Requests\Teknisi;

use App\Support\Formatter;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateRepairRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()
            && $this->user()->hasPermission('laporan.repair');
    }

    public function rules(): array
    {
        return [
            'status_pekerjaan' => [
                'required',
                Rule::in(array_keys(config('laporin.repair_update_statuses', []))),
            ],

            'tindakan' => [
                'nullable',
                'required_if:status_pekerjaan,selesai',
                'string',
                'max:1000',
            ],

            'sparepart_diganti' => [
                'nullable',
                'string',
                'max:1000',
            ],

            'catatan' => [
                'nullable',
                'string',
                'max:1000',
            ],

            'waktu_mulai' => [
                'nullable',
                'date',
                'required_with:waktu_selesai',
            ],

            'waktu_selesai' => [
                'nullable',
                'date',
                'after_or_equal:waktu_mulai',
            ],
        ];
    }

    /**
     * Waktu yang mustahil merusak hitungan lama perbaikan. Waktu mulai boleh
     * sebelum laporan dibuat, karena teknisi kadang sudah menangani lebih dulu.
     *
     * @return array<int, \Closure>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->hasAny(['waktu_mulai', 'waktu_selesai'])) {
                return;
            }

            // Isian hanya sampai menit, dan jam perangkat bisa sedikit lebih cepat.
            $batas = now()->addMinutes(5);

            foreach (['waktu_mulai' => 'Waktu mulai', 'waktu_selesai' => 'Waktu selesai'] as $kolom => $nama) {
                if ($this->filled($kolom) && Carbon::parse($this->input($kolom))->gt($batas)) {
                    $validator->errors()->add($kolom, "{$nama} belum terjadi. Periksa lagi tanggal dan jamnya.");

                    return;
                }
            }

            $dilaporkan = $this->route('laporan')?->tanggal_lapor;

            if ($dilaporkan && $this->filled('waktu_selesai')
                && Carbon::parse($this->input('waktu_selesai'))->lt($dilaporkan->copy()->startOfMinute())) {
                $validator->errors()->add('waktu_selesai', 'Waktu selesai tidak boleh sebelum laporan dibuat, ' . Formatter::tanggal($dilaporkan) . '.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'status_pekerjaan.required' => 'Status pekerjaan wajib dipilih.',
            'status_pekerjaan.in' => 'Status pekerjaan tidak valid.',
            'tindakan.required_if' => 'Tulis tindakan yang dilakukan sebelum menyelesaikan perbaikan.',
            'waktu_mulai.date' => 'Format tanggal dan waktu mulai tidak valid.',
            'waktu_mulai.required_with' => 'Waktu mulai wajib diisi jika waktu selesai diisi.',
            'waktu_selesai.date' => 'Format tanggal dan waktu selesai tidak valid.',
            'waktu_selesai.after_or_equal' => 'Tanggal dan waktu selesai tidak boleh lebih awal dari tanggal dan waktu mulai.',
        ];
    }
}