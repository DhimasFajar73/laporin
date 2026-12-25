<?php

namespace App\Http\Requests\Teknisi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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