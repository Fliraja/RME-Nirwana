<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Racikan dari ralan, ranap, dan IGD. Batas mengikuti kolom Khanza (resep_dokter_racikan,
 * resep_dokter_racikan_detail); MySQL sesi non-strict memotong diam-diam, jadi panjangnya dicek di sini.
 * Jumlah bahan (jml) tidak diterima dari klien: ResepService menghitungnya dari p1/p2 x jml_dr.
 */
class StoreRacikanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $detail = $this->input('detail');
        if (is_array($detail)) {
            $detail = array_map(fn ($d) => is_array($d) ? ['kandungan' => (string) ($d['kandungan'] ?? '')] + $d : $d, $detail);
        }

        $this->merge([
            'keterangan' => trim((string) $this->input('keterangan', '')) ?: '-',
            'detail'     => $detail,
        ]);
    }

    public function rules(): array
    {
        return [
            'no_rawat'           => 'required|string',
            'nama_racik'         => 'required|string|max:100',
            'kd_racik'           => 'required|string|exists:metode_racik,kd_racik',
            'jml_dr'             => 'required|integer|min:1|max:999',
            'aturan_pakai'       => 'required|string|max:150',
            'keterangan'         => 'string|max:50',
            'detail'             => 'required|array|min:1|max:20',
            'detail.*.kode_brng' => 'required|string|max:15',
            'detail.*.p1'        => 'required|numeric|gt:0',
            'detail.*.p2'        => 'required|numeric|gt:0',
            'detail.*.kandungan' => 'nullable|string|max:10',
        ];
    }

    public function messages(): array
    {
        return [
            'aturan_pakai.required' => 'Aturan pakai wajib diisi.',
            'aturan_pakai.max'      => 'Aturan pakai paling banyak 150 karakter.',
            'nama_racik.required'   => 'Nama racikan wajib diisi.',
            'nama_racik.max'        => 'Nama racikan paling banyak 100 karakter.',
            'kd_racik.exists'       => 'Bentuk racikan tidak dikenal.',
            'jml_dr.integer'        => 'Jumlah racikan harus bilangan bulat.',
            'jml_dr.min'            => 'Jumlah racikan minimal 1.',
            'keterangan.max'        => 'Catatan untuk apotek paling banyak 50 karakter.',
            'detail.required'       => 'Tambahkan minimal satu bahan.',
            'detail.max'            => 'Satu racikan paling banyak 20 bahan.',
            'detail.*.p1.gt'        => 'Dosis bahan harus lebih dari 0.',
            'detail.*.p2.gt'        => 'Dosis bahan harus lebih dari 0.',
            'detail.*.kandungan.max' => 'Kandungan bahan paling banyak 10 karakter.',
        ];
    }

    /** Bentuk yang diterima ResepService::tambahRacikan. */
    public function racikan(): array
    {
        $d = $this->validated();

        return [
            'nama_racik'   => $d['nama_racik'],
            'kd_racik'     => $d['kd_racik'],
            'jml_dr'       => (int) $d['jml_dr'],
            'aturan_pakai' => $d['aturan_pakai'],
            'keterangan'   => $d['keterangan'],
            'detail'       => array_map(fn ($b) => [
                'kode_brng' => $b['kode_brng'],
                'p1'        => (float) $b['p1'],
                'p2'        => (float) $b['p2'],
                'kandungan' => (string) ($b['kandungan'] ?? ''),
            ], $d['detail']),
        ];
    }
}
