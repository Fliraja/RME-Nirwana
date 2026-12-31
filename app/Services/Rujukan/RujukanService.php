<?php

namespace App\Services\Rujukan;

use App\Models\RmeRujukanEksternal;
use App\Models\RmeRujukanInternal;
use App\Services\Ranap\ResumeRanapService;
use App\Support\TanggalLahir;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class RujukanService
{
    public const PESAN_TIDAK_BERHAK = 'Anda tidak berhak mengubah rujukan untuk kunjungan ini.';

    public function __construct(
        private RujukanAutofillService $autofill,
        private ResumeRanapService $resumeRanap
    ) {}

    public function bolehMenulis(string $noRawat, ?string $kdDokter): bool
    {
        if (!$kdDokter) {
            return false;
        }

        $reg = DB::table('reg_periksa')->where('no_rawat', $noRawat)->first(['status_lanjut', 'kd_dokter']);
        if (!$reg) {
            return false;
        }

        if (strtolower((string) $reg->status_lanjut) === 'ranap') {
            return $this->resumeRanap->bolehMenulis($noRawat, $kdDokter);
        }

        return (string) $reg->kd_dokter === $kdDokter;
    }

    public function dataPanel(string $noRawat, ?string $kdDokter): array
    {
        $reg = DB::table('reg_periksa')->where('no_rawat', $noRawat)->first(['status_lanjut', 'kd_poli']);
        $isRanap = $reg && strtolower((string) $reg->status_lanjut) === 'ranap';
        $poliIgd = (string) config('rme.igd.kd_poli', 'IGDK');

        $daftarPoli = DB::table('poliklinik')
            ->where('status', '1')
            ->where('kd_poli', '!=', $poliIgd)
            ->when(!$isRanap && $reg?->kd_poli, fn ($q) => $q->where('kd_poli', '!=', $reg->kd_poli))
            ->orderBy('nm_poli')
            ->get(['kd_poli', 'nm_poli']);

        $internal = $this->ambilInternal($noRawat);
        $eksternal = $this->ambilEksternal($noRawat);
        $boleh = $this->bolehMenulis($noRawat, $kdDokter);

        return [
            'noRawat'      => $noRawat,
            'bolehMenulis' => $boleh,
            'internal'     => $internal,
            'eksternal'    => $eksternal,
            'daftarPoli'   => $daftarPoli,
            'autofill'     => $boleh ? $this->autofill->untuk($noRawat) : null,
            'saranRs'      => $boleh ? $this->autofill->saranRs() : [],
        ];
    }

    public function simpanInternal(string $noRawat, ?int $id, array $data, string $kdDokter): RmeRujukanInternal
    {
        if (!$this->bolehMenulis($noRawat, $kdDokter)) {
            throw new AuthorizationException(self::PESAN_TIDAK_BERHAK);
        }

        $reg = DB::table('reg_periksa')->where('no_rawat', $noRawat)->first(['status_lanjut', 'kd_poli']);
        $kdPoliTujuan = trim((string) $data['kd_poli_tujuan']);

        if ($reg && strtolower((string) $reg->status_lanjut) !== 'ranap' && $kdPoliTujuan === (string) $reg->kd_poli) {
            throw ValidationException::withMessages([
                'kd_poli_tujuan' => ['Poli tujuan tidak boleh sama dengan poli asal kunjungan.'],
            ]);
        }

        $duplikat = RmeRujukanInternal::query()
            ->where('no_rawat', $noRawat)
            ->where('kd_poli_tujuan', $kdPoliTujuan)
            ->when($id, fn ($q) => $q->where('id', '!=', $id))
            ->exists();

        if ($duplikat) {
            throw ValidationException::withMessages([
                'kd_poli_tujuan' => ['Rujukan internal ke poli tersebut sudah ada pada kunjungan ini.'],
            ]);
        }

        $atribut = [
            'no_rawat'       => $noRawat,
            'kd_poli_tujuan' => $kdPoliTujuan,
            'kd_dokter'      => $kdDokter,
            'diagnosa'       => trim((string) $data['diagnosa']),
            'deskripsi'      => trim((string) $data['deskripsi']),
            'terapi'         => self::opsional($data['terapi'] ?? null),
            'penunjang'      => self::opsional($data['penunjang'] ?? null),
        ];

        if ($id) {
            $baris = RmeRujukanInternal::query()->where('id', $id)->where('no_rawat', $noRawat)->firstOrFail();
            $baris->fill($atribut)->save();

            return $baris;
        }

        return RmeRujukanInternal::create($atribut);
    }

    public function hapusInternal(int $id, string $kdDokter): string
    {
        $baris = RmeRujukanInternal::findOrFail($id);
        if (!$this->bolehMenulis($baris->no_rawat, $kdDokter)) {
            throw new AuthorizationException(self::PESAN_TIDAK_BERHAK);
        }

        $noRawat = $baris->no_rawat;
        $baris->delete();

        return $noRawat;
    }

    public function simpanEksternal(string $noRawat, array $data, string $kdDokter): RmeRujukanEksternal
    {
        if (!$this->bolehMenulis($noRawat, $kdDokter)) {
            throw new AuthorizationException(self::PESAN_TIDAK_BERHAK);
        }

        $namaRs = trim((string) $data['nama_rs']);

        return DB::transaction(function () use ($noRawat, $data, $kdDokter, $namaRs) {
            $baris = RmeRujukanEksternal::updateOrCreate(
                ['no_rawat' => $noRawat],
                [
                    'tanggal_rujukan' => (string) $data['tanggal_rujukan'],
                    'nama_rs'         => $namaRs,
                    'poli_tujuan'     => self::opsional($data['poli_tujuan'] ?? null),
                    'dokter_tujuan'   => self::opsional($data['dokter_tujuan'] ?? null),
                    'kd_dokter'       => $kdDokter,
                    'diagnosa'        => trim((string) $data['diagnosa']),
                    'deskripsi'       => trim((string) $data['deskripsi']),
                    'terapi'          => self::opsional($data['terapi'] ?? null),
                    'penunjang'       => self::opsional($data['penunjang'] ?? null),
                ]
            );

            $this->sinkronResumeRalan($noRawat, $namaRs);

            return $baris;
        });
    }

    public function hapusEksternal(string $noRawat, string $kdDokter): void
    {
        if (!$this->bolehMenulis($noRawat, $kdDokter)) {
            throw new AuthorizationException(self::PESAN_TIDAK_BERHAK);
        }

        RmeRujukanEksternal::query()->where('no_rawat', $noRawat)->delete();
    }

    /** @return list<string> daftar nama poli tujuan rujukan internal untuk PDF Resume */
    public function namaPoliInternal(string $noRawat): array
    {
        try {
            return DB::table('rme_rujukan_internal as ri')
                ->join('poliklinik as p', 'p.kd_poli', '=', 'ri.kd_poli_tujuan')
                ->where('ri.no_rawat', $noRawat)
                ->orderBy('ri.id')
                ->pluck('p.nm_poli')
                ->map(fn ($n) => trim((string) $n))
                ->filter()
                ->values()
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    public function dataPdfInternal(int $id): ?array
    {
        $baris = RmeRujukanInternal::with(['poliTujuan', 'dokter'])->find($id);
        if (!$baris) {
            return null;
        }

        $reg = $this->dataKunjungan($baris->no_rawat);
        if (!$reg) {
            return null;
        }

        return [
            'rujukan'        => $baris,
            'reg'            => $reg,
            'namaPoliTujuan' => trim((string) ($baris->poliTujuan->nm_poli ?? $baris->kd_poli_tujuan)),
            'unitAsal'       => strtolower((string) $reg->status_lanjut) === 'ranap' ? 'Rawat Inap' : trim((string) ($reg->nm_poli ?? 'Poliklinik')),
            'namaDokter'     => trim((string) ($baris->dokter->nm_dokter ?? $baris->kd_dokter)),
            'tglLahir'       => TanggalLahir::format($reg->tgl_lahir) ?: '-',
            'umur'           => trim(($reg->umurdaftar ?? '') . ' ' . ($reg->sttsumur ?? '')),
            'tglRujukan'     => $baris->dibuat_pada ? Carbon::parse($baris->dibuat_pada)->translatedFormat('d F Y') : Carbon::now()->translatedFormat('d F Y'),
            'tglCetak'       => Carbon::now()->format('d/m/Y H.i'),
        ];
    }

    public function dataPdfEksternal(string $noRawat): ?array
    {
        $baris = RmeRujukanEksternal::with('dokter')->where('no_rawat', $noRawat)->first();
        if (!$baris) {
            return null;
        }

        $reg = $this->dataKunjungan($noRawat);
        if (!$reg) {
            return null;
        }

        $dokterTujuan = trim((string) ($baris->dokter_tujuan ?? ''));
        $poliTujuan = trim((string) ($baris->poli_tujuan ?? ''));
        if ($dokterTujuan !== '' && $poliTujuan !== '') {
            $tujuanYth = "{$dokterTujuan} ({$poliTujuan})";
        } elseif ($dokterTujuan !== '') {
            $tujuanYth = $dokterTujuan;
        } elseif ($poliTujuan !== '') {
            $tujuanYth = "TS Dokter {$poliTujuan}";
        } else {
            $tujuanYth = 'TS Dokter Jaga / Poliklinik';
        }

        return [
            'rujukan'    => $baris,
            'reg'        => $reg,
            'tujuanYth'  => $tujuanYth,
            'unitAsal'   => strtolower((string) $reg->status_lanjut) === 'ranap' ? 'Rawat Inap' : trim((string) ($reg->nm_poli ?? 'Poliklinik')),
            'namaDokter' => trim((string) ($baris->dokter->nm_dokter ?? $baris->kd_dokter)),
            'tglLahir'   => TanggalLahir::format($reg->tgl_lahir) ?: '-',
            'umur'       => trim(($reg->umurdaftar ?? '') . ' ' . ($reg->sttsumur ?? '')),
            'tglRujukan' => Carbon::parse($baris->tanggal_rujukan)->translatedFormat('d F Y'),
            'tglCetak'   => Carbon::now()->format('d/m/Y H.i'),
        ];
    }

    private function ambilInternal(string $noRawat)
    {
        try {
            return RmeRujukanInternal::with(['poliTujuan', 'dokter'])
                ->where('no_rawat', $noRawat)
                ->orderBy('id')
                ->get();
        } catch (Throwable) {
            return collect();
        }
    }

    private function ambilEksternal(string $noRawat): ?RmeRujukanEksternal
    {
        try {
            return RmeRujukanEksternal::with('dokter')
                ->where('no_rawat', $noRawat)
                ->first();
        } catch (Throwable) {
            return null;
        }
    }

    private function sinkronResumeRalan(string $noRawat, string $namaRs): void
    {
        try {
            $reg = DB::table('reg_periksa')->where('no_rawat', $noRawat)->first(['status_lanjut']);
            if (!$reg || strtolower((string) $reg->status_lanjut) === 'ranap') {
                return;
            }

            if (DB::table('rme_resume_ralan')->where('no_rawat', $noRawat)->exists()) {
                DB::table('rme_resume_ralan')->where('no_rawat', $noRawat)->update([
                    'tindak_lanjut'     => 'dirujuk',
                    'tgl_kontrol'       => null,
                    'ket_tindak_lanjut' => Str::limit($namaRs, 100, ''),
                ]);
            }
        } catch (Throwable) {
        }
    }

    private function dataKunjungan(string $noRawat): ?object
    {
        return DB::table('reg_periksa as r')
            ->join('pasien as p', 'p.no_rkm_medis', '=', 'r.no_rkm_medis')
            ->leftJoin('poliklinik as pl', 'pl.kd_poli', '=', 'r.kd_poli')
            ->leftJoin('penjab as pj', 'pj.kd_pj', '=', 'r.kd_pj')
            ->where('r.no_rawat', $noRawat)
            ->first([
                'r.no_rawat',
                'r.tgl_registrasi',
                'r.status_lanjut',
                'r.no_rkm_medis',
                'r.umurdaftar',
                'r.sttsumur',
                'p.nm_pasien',
                'p.jk',
                'p.tgl_lahir',
                'pl.nm_poli',
                'pj.png_jawab',
            ]);
    }

    private static function opsional($nilai): ?string
    {
        $teks = trim((string) ($nilai ?? ''));

        return $teks === '' ? null : $teks;
    }
}
