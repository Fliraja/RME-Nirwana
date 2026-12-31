<?php

namespace App\Http\Requests\Rujukan;

use Illuminate\Foundation\Http\FormRequest;

class StoreRujukanEksternalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'no_rawat'        => ['required', 'string', 'exists:reg_periksa,no_rawat'],
            'tanggal_rujukan' => ['required', 'date'],
            'nama_rs'         => ['required', 'string', 'max:150'],
            'poli_tujuan'     => ['nullable', 'string', 'max:100'],
            'dokter_tujuan'   => ['nullable', 'string', 'max:100'],
            'diagnosa'        => ['required', 'string', 'max:500'],
            'deskripsi'       => ['required', 'string', 'max:1500'],
            'terapi'          => ['nullable', 'string', 'max:1500'],
            'penunjang'       => ['nullable', 'string', 'max:1500'],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal_rujukan.required' => 'Tanggal rujukan wajib diisi.',
            'tanggal_rujukan.date'     => 'Format tanggal rujukan tidak valid.',
            'nama_rs.required'         => 'Nama rumah sakit tujuan wajib diisi.',
            'nama_rs.max'              => 'Nama rumah sakit paling banyak 150 karakter.',
            'poli_tujuan.max'          => 'Poli tujuan paling banyak 100 karakter.',
            'dokter_tujuan.max'        => 'Dokter tujuan paling banyak 100 karakter.',
            'diagnosa.required'        => 'Diagnosa wajib diisi.',
            'diagnosa.max'             => 'Diagnosa paling banyak 500 karakter.',
            'deskripsi.required'       => 'Deskripsi / alasan rujukan wajib diisi.',
            'deskripsi.max'            => 'Deskripsi paling banyak 1500 karakter.',
            'terapi.max'               => 'Terapi paling banyak 1500 karakter.',
            'penunjang.max'            => 'Penunjang paling banyak 1500 karakter.',
        ];
    }
}
