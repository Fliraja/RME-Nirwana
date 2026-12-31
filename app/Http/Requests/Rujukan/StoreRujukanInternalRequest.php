<?php

namespace App\Http\Requests\Rujukan;

use Illuminate\Foundation\Http\FormRequest;

class StoreRujukanInternalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'no_rawat'       => ['required', 'string', 'exists:reg_periksa,no_rawat'],
            'id'             => ['nullable', 'integer'],
            'kd_poli_tujuan' => ['required', 'string', 'max:5', 'exists:poliklinik,kd_poli'],
            'diagnosa'       => ['required', 'string', 'max:500'],
            'deskripsi'      => ['required', 'string', 'max:1500'],
            'terapi'         => ['nullable', 'string', 'max:1500'],
            'penunjang'      => ['nullable', 'string', 'max:1500'],
        ];
    }

    public function messages(): array
    {
        return [
            'kd_poli_tujuan.required' => 'Pilih poliklinik tujuan terlebih dahulu.',
            'kd_poli_tujuan.exists'   => 'Poliklinik tujuan tidak ditemukan.',
            'diagnosa.required'       => 'Diagnosa wajib diisi.',
            'diagnosa.max'            => 'Diagnosa paling banyak 500 karakter.',
            'deskripsi.required'      => 'Deskripsi / alasan rujukan wajib diisi.',
            'deskripsi.max'           => 'Deskripsi paling banyak 1500 karakter.',
            'terapi.max'              => 'Terapi paling banyak 1500 karakter.',
            'penunjang.max'           => 'Penunjang paling banyak 1500 karakter.',
        ];
    }
}
