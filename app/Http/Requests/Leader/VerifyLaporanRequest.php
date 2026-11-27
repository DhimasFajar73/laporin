<?php

namespace App\Http\Requests\Leader;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyLaporanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()
            && $this->user()->hasPermission('laporan.verify');
    }

    public function rules(): array
    {
        $isInitialVerification = $this->route()->getActionMethod() === 'verify';

        return [
            'hasil_verifikasi' => [
                'required',
                Rule::in(['disetujui', 'ditolak']),
            ],

            'tingkat_urgensi' => [
                $isInitialVerification ? 'required' : 'nullable',
                Rule::in(array_keys(config('laporin.urgencies', []))),
            ],

            'catatan_verifikasi' => [
                'required_if:hasil_verifikasi,ditolak',
                'nullable',
                'string',
                'max:500',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'hasil_verifikasi.required' => 'Hasil verifikasi wajib dipilih.',
            'hasil_verifikasi.in' => 'Hasil verifikasi tidak valid.',
            'tingkat_urgensi.required' => 'Tingkat urgensi wajib dipilih.',
            'tingkat_urgensi.in' => 'Tingkat urgensi tidak valid.',
            'catatan_verifikasi.required_if' => 'Catatan wajib diisi jika laporan ditolak.',
            'catatan_verifikasi.max' => 'Catatan verifikasi maksimal 500 karakter.',
        ];
    }
}