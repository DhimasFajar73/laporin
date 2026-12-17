<?php

namespace App\Http\Requests\Laporan;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLaporanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->hasPermission('laporan.create');
    }

    public function rules(): array
    {
        return [
            'id_mesin' => ['required', 'integer', 'exists:mesin,id_mesin'],
            // id_line_produksi TIDAK divalidasi — derive dari mesin
            'produk' => ['nullable', 'string', 'max:150'],
            'deskripsi_kerusakan' => ['required', 'string', 'min:10', 'max:2000'],
            'tingkat_urgensi' => [
                'required',
                Rule::in(array_keys(config('laporin.urgencies', []))),
            ],
            'lampiran' => ['nullable', 'array', 'max:10'],
            'lampiran.*' => ['file', 'max:5120', 'mimes:jpg,jpeg,png,pdf,webp'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_mesin.required' => 'Mesin wajib dipilih.',
            'id_mesin.exists' => 'Mesin tidak ditemukan.',
            'produk.max' => 'Nama produk maksimal 150 karakter.',
            'deskripsi_kerusakan.required' => 'Deskripsi kerusakan wajib diisi.',
            'deskripsi_kerusakan.min' => 'Deskripsi kerusakan minimal 10 karakter.',
            'deskripsi_kerusakan.max' => 'Deskripsi kerusakan maksimal 2000 karakter.',
            'tingkat_urgensi.required' => 'Tingkat urgensi wajib dipilih.',
            'tingkat_urgensi.in' => 'Tingkat urgensi tidak valid.',
            'lampiran.array' => 'Format lampiran tidak valid.',
            'lampiran.max' => 'Maksimal 10 file lampiran.',
            'lampiran.*.file' => 'Lampiran harus berupa file.',
            'lampiran.*.max' => 'Ukuran setiap file maksimal 5 MB.',
            'lampiran.*.mimes' => 'Tipe file harus JPG, JPEG, PNG, WEBP, atau PDF.',
        ];
    }
}
