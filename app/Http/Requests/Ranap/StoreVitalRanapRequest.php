<?php

namespace App\Http\Requests\Ranap;

use App\Support\BatasIsianPemeriksaan as Batas;
use Illuminate\Foundation\Http\FormRequest;

class StoreVitalRanapRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Penghitung di browser menghitung baris baru 1 karakter, tetapi jQuery mengirimnya sebagai CRLF. */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('keluhan_ttv'))) {
            $this->merge(['keluhan_ttv' => str_replace("\r\n", "\n", $this->input('keluhan_ttv'))]);
        }
    }

    public function rules(): array
    {
        return [
            'no_rawat'               => 'required|string',
            'kesadaran'              => 'nullable|string|max:30',
            'sbar'                   => 'nullable|string',
            'mode_edit_ttv'          => 'nullable|in:0,1',
            'tgl_perawatan_edit_ttv' => 'nullable|date_format:Y-m-d',
            'jam_rawat_edit_ttv'     => 'nullable|date_format:H:i:s',
        ] + Batas::aturan(Batas::TTV + ['alergi' => Batas::ALERGI_RANAP, 'keluhan_ttv' => Batas::KELUHAN_TTV]);
    }

    public function attributes(): array
    {
        return Batas::label();
    }
}
