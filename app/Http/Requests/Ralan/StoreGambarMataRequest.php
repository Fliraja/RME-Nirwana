<?php

namespace App\Http\Requests\Ralan;

use Illuminate\Foundation\Http\FormRequest;

class StoreGambarMataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'no_rawat'   => ['required', 'string', 'exists:reg_periksa,no_rawat'],
            'gambar'     => ['required', 'file', 'mimes:png', 'max:2048', 'dimensions:width=800,height=500'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'template'   => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'gambar.required'   => 'Gambar coretan wajib dikirim.',
            'gambar.mimes'      => 'Gambar harus berformat PNG.',
            'gambar.max'        => 'Ukuran gambar maksimal 2 MB.',
            'gambar.dimensions' => 'Ukuran gambar harus 800x500 piksel.',
            'keterangan.max'    => 'Keterangan maksimal 1000 karakter.',
        ];
    }
}
