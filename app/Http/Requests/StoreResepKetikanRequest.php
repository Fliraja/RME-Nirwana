<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Validator;

/**
 * Resep dari kotak ketik bebas. Hasil baca di browser tidak dipercaya: kode barang dan batas kolom
 * Khanza dicek ulang di sini, stok dan barang ganda di ResepService.
 */
class StoreResepKetikanRequest extends FormRequest
{
    /** Login dijaga multi.auth dan pasien ranap dijaga kunci.ranap, sama dengan endpoint resep ralan lain. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'no_rawat'                     => 'required|string|exists:reg_periksa,no_rawat',
            'obat'                         => 'nullable|array|max:50|required_without:racikan',
            'obat.*.kode_obat'             => 'required|string|max:15',
            'obat.*.jumlah'                => 'required|numeric|min:1',
            'obat.*.aturan_pakai'          => 'required|string|max:150',
            'racikan'                      => 'nullable|array|max:20',
            'racikan.*.nama_racik'         => 'required|string|max:100',
            'racikan.*.kd_racik'           => 'required|string|exists:metode_racik,kd_racik',
            'racikan.*.jml_dr'             => 'required|integer|min:1|max:999',
            'racikan.*.aturan_pakai'       => 'required|string|max:150',
            'racikan.*.detail'             => 'required|array|min:1|max:20',
            'racikan.*.detail.*.kode_brng' => 'required|string|max:15',
            'racikan.*.detail.*.p1'        => 'required|numeric|gt:0',
            'racikan.*.detail.*.p2'        => 'required|numeric|gt:0',
            'racikan.*.detail.*.kandungan' => 'nullable|string|max:10',
        ];
    }

    public function messages(): array
    {
        return [
            'no_rawat.exists'                    => 'Kunjungan tidak ditemukan.',
            'obat.required_without'              => 'Belum ada obat atau racikan yang bisa dikirim.',
            'obat.max'                           => 'Satu kiriman paling banyak 50 obat.',
            'obat.*.jumlah.*'                    => 'Jumlah obat minimal 1.',
            'obat.*.aturan_pakai.required'       => 'Aturan pakai wajib diisi.',
            'obat.*.aturan_pakai.max'            => 'Aturan pakai paling banyak 150 karakter.',
            'racikan.max'                        => 'Satu kiriman paling banyak 20 racikan.',
            'racikan.*.nama_racik.*'             => 'Nama racikan wajib diisi, paling banyak 100 karakter.',
            'racikan.*.kd_racik.*'               => 'Bentuk racikan belum dipilih atau tidak dikenal.',
            'racikan.*.jml_dr.*'                 => 'Jumlah racikan harus bilangan bulat 1 sampai 999.',
            'racikan.*.aturan_pakai.required'    => 'Aturan pakai wajib diisi.',
            'racikan.*.aturan_pakai.max'         => 'Aturan pakai paling banyak 150 karakter.',
            'racikan.*.detail.required'          => 'Tambahkan minimal satu bahan.',
            'racikan.*.detail.max'               => 'Satu racikan paling banyak 20 bahan.',
            'racikan.*.detail.*.p1.*'            => 'Dosis bahan harus lebih dari 0.',
            'racikan.*.detail.*.p2.*'            => 'Dosis bahan harus lebih dari 0.',
            'racikan.*.detail.*.kandungan.max'   => 'Kandungan bahan paling banyak 10 karakter.',
        ];
    }

    /** Satu query untuk semua barang; aturan exists per elemen berarti satu query per barang. */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $kode = $this->kodeBarang();
            $barang = DB::table('databarang')->whereIn('kode_brng', array_values($kode))->get(['kode_brng', 'nama_brng', 'status'])->keyBy('kode_brng');
            foreach ($kode as $isian => $k) {
                $b = $barang->get($k);
                if (!$b) {
                    $validator->errors()->add($isian, 'Obat tidak ditemukan di daftar. Muat ulang halaman lalu pilih lagi.');
                } elseif ($b->status !== '1') {
                    $validator->errors()->add($isian, trim($b->nama_brng) . ' sudah tidak aktif. Pilih obat lain.');
                }
            }
        }];
    }

    /** @return array<string, string> nama isian ke kode barang */
    private function kodeBarang(): array
    {
        $kode = [];
        foreach ($this->input('obat') ?? [] as $i => $o) {
            $kode["obat.{$i}.kode_obat"] = $o['kode_obat'];
        }
        foreach ($this->input('racikan') ?? [] as $i => $r) {
            foreach ($r['detail'] as $j => $d) {
                $kode["racikan.{$i}.detail.{$j}.kode_brng"] = $d['kode_brng'];
            }
        }

        return $kode;
    }

    /** Bentuk yang diterima ResepService::tambahObat. */
    public function obat(): array
    {
        return array_values($this->validated('obat') ?? []);
    }

    /** Bentuk yang diterima ResepService::tambahRacikan, satu per racikan. */
    public function racikan(): array
    {
        return array_map(fn ($r) => [
            'nama_racik'   => $r['nama_racik'],
            'kd_racik'     => $r['kd_racik'],
            'jml_dr'       => (int) $r['jml_dr'],
            'aturan_pakai' => $r['aturan_pakai'],
            'detail'       => array_map(fn ($b) => [
                'kode_brng' => $b['kode_brng'],
                'p1'        => (float) $b['p1'],
                'p2'        => (float) $b['p2'],
                'kandungan' => (string) ($b['kandungan'] ?? ''),
            ], array_values($r['detail'])),
        ], array_values($this->validated('racikan') ?? []));
    }

    /** Hanya ingatan untuk klik berikutnya: yang bentuknya salah dilewati, tidak menggagalkan resep. */
    public function padanan(): array
    {
        $kiriman = $this->input('padanan');
        $sah = [];
        foreach (is_array($kiriman) ? array_slice($kiriman, 0, 200) : [] as $p) {
            $kunci = $p['kunci'] ?? null;
            $dosis = $p['dosis'] ?? '';
            $kode = $p['kode_brng'] ?? null;
            if (is_string($kunci) && is_string($dosis) && is_string($kode)
                && preg_match('/^[a-z0-9-]{1,60}$/D', $kunci) && preg_match('/^[0-9.]{0,10}$/D', $dosis)) {
                $sah[] = ['kunci' => $kunci, 'dosis' => $dosis, 'kode_brng' => $kode];
            }
        }

        return $sah;
    }
}
