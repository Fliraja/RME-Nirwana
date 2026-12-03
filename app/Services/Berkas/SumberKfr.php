<?php

namespace App\Services\Berkas;

use App\Models\RmeKfr;
use App\Services\Ralan\KfrService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Dua PDF KFR (formulir asesmen dan lembar uji fungsi) dari satu formulir tersimpan. Masing-masing disidik
 * hanya dari isian yang ia cetak, supaya mengubah kesimpulan uji fungsi tidak membuat formulir asesmen "berubah".
 * Isi SOAP ikut disidik karena dicetak saat cetak; kode ICD casemix tidak.
 */
class SumberKfr implements SumberBerkas
{
    private const JENIS = [
        'kfr_asesmen'    => 'Formulir Asesmen Layanan KFR',
        'kfr_uji_fungsi' => 'Lembar Hasil Uji Fungsi KFR',
    ];

    public function __construct(private string $jenis, private KfrService $kfr)
    {
        if (!isset(self::JENIS[$jenis])) {
            throw new InvalidArgumentException("Jenis berkas KFR tidak dikenal: {$jenis}");
        }
    }

    public function jenis(): string
    {
        return $this->jenis;
    }

    public function nama(): string
    {
        return self::JENIS[$this->jenis];
    }

    public function labelTanda(): string
    {
        return 'Disimpan dokter';
    }

    public function keadaan(string $noRawat): ?KeadaanBerkas
    {
        $form = RmeKfr::find($noRawat);
        $data = $form ? $this->kfr->dataPdf($noRawat) : null;
        if (!$data) {
            return null;
        }

        $kdDokter = $data['dokter']?->kd_dokter;
        $soap = $data['soap'];
        $isian = $data['kfr'];
        $nilai = $this->jenis === 'kfr_uji_fungsi'
            ? [$soap['pemeriksaan'], $isian['diagnosis_fungsional'], $isian['kesimpulan'], $isian['rekomendasi']]
            : [$soap['anamnesa'], $soap['pemeriksaan'], $soap['diagnosis'], $soap['tatalaksana'], $data['frekuensi'], $data['durasi'],
               $isian['diagnosa_fungsi'], $isian['penunjang'], $isian['target'], $isian['edukasi'], $isian['suspek'], $isian['ket_suspek']];
        $nilai[] = $kdDokter;

        return new KeadaanBerkas(true, KeadaanBerkas::sidikDari($nilai), $kdDokter, $form->disimpan_pada);
    }

    public function pelayanan(string $noRawat): array
    {
        $reg = DB::table('reg_periksa as r')->leftJoin('poliklinik as p', 'p.kd_poli', '=', 'r.kd_poli')
            ->where('r.no_rawat', $noRawat)->first(['r.tgl_registrasi', 'p.nm_poli']);

        return [
            'mulai' => $reg ? Carbon::parse($reg->tgl_registrasi) : null,
            'akhir' => null,
            'unit'  => $reg->nm_poli ?? '-',
        ];
    }
}
