<?php

namespace App\Services\Berkas;

use App\Services\Igd\AsesmenIgdService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/** Asesmen IGD tidak punya status final: baris yang tersimpan oleh dokter dianggap sudah ditandatangani. */
class SumberAsesmenIgd implements SumberBerkas
{
    public function __construct(private AsesmenIgdService $asesmen) {}

    public function jenis(): string
    {
        return 'asesmen_igd';
    }

    public function nama(): string
    {
        return 'Penilaian Awal Medis IGD';
    }

    public function labelTanda(): string
    {
        return 'Ditulis dokter';
    }

    public function keadaan(string $noRawat): ?KeadaanBerkas
    {
        $baris = DB::table('penilaian_medis_igd')->where('no_rawat', $noRawat)->first();
        if (!$baris) {
            return null;
        }

        return new KeadaanBerkas(true, $this->asesmen->sidik($baris), $baris->kd_dokter, Carbon::parse($baris->tanggal));
    }

    public function pelayanan(string $noRawat): array
    {
        $tgl = DB::table('reg_periksa')->where('no_rawat', $noRawat)->value('tgl_registrasi');

        return ['mulai' => $tgl ? Carbon::parse($tgl) : null, 'akhir' => null, 'unit' => 'IGD'];
    }
}
