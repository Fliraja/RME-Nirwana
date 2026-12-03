<?php

namespace App\Services\Berkas;

use App\Models\RmeResumeRanap;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SumberResumeRanap implements SumberBerkas
{
    public function jenis(): string
    {
        return 'resume_ranap';
    }

    public function nama(): string
    {
        return 'Resume Medis Rawat Inap';
    }

    public function labelTanda(): string
    {
        return 'Ditandai selesai';
    }

    public function keadaan(string $noRawat): ?KeadaanBerkas
    {
        $resume = DB::table('resume_pasien_ranap')->where('no_rawat', $noRawat)->first();
        if (!$resume) {
            return null;
        }

        // Semua isian resume kecuali kode ICD (kd_diagnosa_*, kd_prosedur_*) yang bisa diisi casemix setelah dokter selesai.
        $isi = array_filter((array) $resume, fn ($k) => $k !== 'no_rawat' && !preg_match('/^kd_(diagnosa|prosedur)_/', $k), ARRAY_FILTER_USE_KEY);
        ksort($isi);

        $meta = RmeResumeRanap::find($noRawat);
        $final = $meta?->status === 'selesai';
        $isi['selesai_oleh'] = $final ? $meta->selesai_oleh : '';

        return new KeadaanBerkas(
            $final,
            KeadaanBerkas::sidikDari($isi),
            $final ? $meta->selesai_oleh : null,
            $final ? $meta->selesai_pada : null,
        );
    }

    public function pelayanan(string $noRawat): array
    {
        $kamar = DB::table('kamar_inap')->where('no_rawat', $noRawat)
            ->orderBy('tgl_masuk')->orderBy('jam_masuk')->get(['tgl_masuk', 'tgl_keluar']);
        $mulai = $kamar->first()?->tgl_masuk ?? DB::table('reg_periksa')->where('no_rawat', $noRawat)->value('tgl_registrasi');
        $keluar = $kamar->last()?->tgl_keluar;

        return [
            'mulai' => $mulai ? Carbon::parse($mulai) : null,
            'akhir' => $keluar && $keluar !== '0000-00-00' ? Carbon::parse($keluar) : null,
            'unit'  => 'Rawat inap',
        ];
    }
}
