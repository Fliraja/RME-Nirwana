<?php

namespace App\Services\Berkas;

use App\Models\RmeResumeRalan;
use App\Support\TindakLanjutResolver;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SumberResumeRalan implements SumberBerkas
{
    /**
     * Kolom resume_pasien yang dicetak dan ditulis dokter. Kode ICD (kd_*), rincian biaya kasir, dan kotak TTV
     * tidak ikut: diisi pihak lain setelah dokter memverifikasi, jadi tidak membuat kertas "berubah".
     */
    private const KOLOM = [
        'keluhan_utama', 'jalannya_penyakit', 'pemeriksaan_penunjang', 'hasil_laborat',
        'diagnosa_utama', 'diagnosa_sekunder', 'diagnosa_sekunder2', 'diagnosa_sekunder3', 'diagnosa_sekunder4',
        'prosedur_utama', 'prosedur_sekunder', 'prosedur_sekunder2', 'prosedur_sekunder3', 'obat_pulang',
    ];

    public function __construct(private TindakLanjutResolver $tindakLanjut) {}

    public function jenis(): string
    {
        return 'resume_ralan';
    }

    public function nama(): string
    {
        return 'Resume Medis Rawat Jalan';
    }

    public function labelTanda(): string
    {
        return 'Diverifikasi dokter';
    }

    public function keadaan(string $noRawat): ?KeadaanBerkas
    {
        $resume = DB::table('resume_pasien')->where('no_rawat', $noRawat)->first();
        if (!$resume) {
            return null;
        }

        $meta = RmeResumeRalan::find($noRawat);
        $final = $meta?->status === 'diverifikasi';
        $nilai = array_map(fn (string $k) => $resume->{$k}, self::KOLOM);
        $nilai[] = $this->tindakLanjut->tentukan($noRawat, $meta)['label'];
        $nilai[] = $final ? $meta->diverifikasi_oleh : '';

        return new KeadaanBerkas(
            $final,
            KeadaanBerkas::sidikDari($nilai),
            $final ? $meta->diverifikasi_oleh : null,
            $final ? $meta->diverifikasi_pada : null,
        );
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
