<?php

namespace App\Services\Rujukan;

use App\Services\Ranap\ResumeRanapReferensi;
use App\Support\ResumeFormat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Mengumpulkan bahan auto-fill (diagnosa, terapi, penunjang, dan data VClaim/rujuk Khanza)
 * untuk form tambah baru Rujukan Internal dan Rujukan Eksternal. Read-only.
 */
class RujukanAutofillService
{
    public function untuk(string $noRawat): array
    {
        $reg = DB::table('reg_periksa')->where('no_rawat', $noRawat)->first(['status_lanjut']);
        $ranap = $reg && strtolower((string) $reg->status_lanjut) === 'ranap';
        $eksternal = $this->dataEksternalKhanza($noRawat);

        return [
            'diagnosa'  => Str::limit($this->diagnosa($noRawat, $ranap, $eksternal['diagnosa']), 500, ''),
            'terapi'    => Str::limit($this->terapi($noRawat, $ranap), 1500, ''),
            'penunjang' => Str::limit($this->penunjang($noRawat, $ranap), 1500, ''),
            'eksternal' => [
                'tanggal_rujukan' => $eksternal['tanggal_rujukan'] ?: now()->toDateString(),
                'nama_rs'         => $eksternal['nama_rs'],
                'poli_tujuan'     => $eksternal['poli_tujuan'],
            ],
        ];
    }

    /** @return list<string> */
    public function saranRs(int $batas = 150): array
    {
        $daftar = collect();

        try {
            $daftar = $daftar->merge(
                DB::table('rme_rujukan_eksternal')
                    ->select('nama_rs', DB::raw('COUNT(*) as jml'))
                    ->whereNotNull('nama_rs')
                    ->where('nama_rs', '!=', '')
                    ->groupBy('nama_rs')
                    ->orderByDesc('jml')
                    ->limit($batas)
                    ->pluck('nama_rs')
            );
        } catch (Throwable) {
        }

        try {
            $daftar = $daftar->merge(
                DB::table('bridging_rujukan_bpjs')
                    ->select('nm_ppkDirujuk', DB::raw('COUNT(*) as jml'))
                    ->whereNotNull('nm_ppkDirujuk')
                    ->where('nm_ppkDirujuk', '!=', '')
                    ->groupBy('nm_ppkDirujuk')
                    ->orderByDesc('jml')
                    ->limit($batas)
                    ->pluck('nm_ppkDirujuk')
            );
        } catch (Throwable) {
        }

        try {
            $daftar = $daftar->merge(
                DB::table('rujuk')
                    ->select('rujuk_ke', DB::raw('COUNT(*) as jml'))
                    ->whereNotNull('rujuk_ke')
                    ->where('rujuk_ke', '!=', '')
                    ->groupBy('rujuk_ke')
                    ->orderByDesc('jml')
                    ->limit($batas)
                    ->pluck('rujuk_ke')
            );
        } catch (Throwable) {
        }

        return $daftar
            ->map(fn ($v) => trim((string) $v))
            ->filter(fn ($v) => $v !== '' && $v !== '-')
            ->unique(fn ($v) => mb_strtolower($v))
            ->take($batas)
            ->values()
            ->all();
    }

    private function diagnosa(string $noRawat, bool $ranap, string $fallbackVclaim): string
    {
        $kolomDx = ['diagnosa_utama', 'diagnosa_sekunder', 'diagnosa_sekunder2', 'diagnosa_sekunder3', 'diagnosa_sekunder4'];
        $tabelResume = $ranap ? 'resume_pasien_ranap' : 'resume_pasien';

        try {
            $resume = DB::table($tabelResume)->where('no_rawat', $noRawat)->first($kolomDx);
            if ($resume) {
                $daftar = array_values(array_filter(array_map(fn ($k) => self::isi($resume->{$k} ?? ''), $kolomDx), 'strlen'));
                if ($daftar !== []) {
                    return implode('; ', $daftar);
                }
            }
        } catch (Throwable) {
        }

        if ($ranap) {
            $cppt = DB::table('pemeriksaan_ranap as x')
                ->join('dokter as d', 'd.kd_dokter', '=', 'x.nip')
                ->where('x.no_rawat', $noRawat)
                ->orderByDesc('x.tgl_perawatan')->orderByDesc('x.jam_rawat')
                ->value('x.penilaian');
            if (self::isi($cppt) !== '') {
                return self::isi($cppt);
            }
        } else {
            $soap = DB::table('pemeriksaan_ralan')
                ->where('no_rawat', $noRawat)
                ->orderByDesc('tgl_perawatan')->orderByDesc('jam_rawat')
                ->value('penilaian');
            if (self::isi($soap) !== '') {
                return self::isi($soap);
            }
        }

        return $fallbackVclaim;
    }

    private function terapi(string $noRawat, bool $ranap): string
    {
        try {
            if ($ranap) {
                $resume = DB::table('resume_pasien_ranap')->where('no_rawat', $noRawat)->first(['obat_di_rs', 'obat_pulang']);
                $gabung = array_filter([self::isi($resume->obat_di_rs ?? ''), self::isi($resume->obat_pulang ?? '')], 'strlen');
                if ($gabung !== []) {
                    return implode("\n", $gabung);
                }
            } else {
                $obatPulang = DB::table('resume_pasien')->where('no_rawat', $noRawat)->value('obat_pulang');
                if (self::isi($obatPulang) !== '') {
                    return self::isi($obatPulang);
                }
            }
        } catch (Throwable) {
        }

        $obat = DB::table('detail_pemberian_obat as o')
            ->join('databarang as b', 'b.kode_brng', '=', 'o.kode_brng')
            ->where('o.no_rawat', $noRawat)
            ->groupBy('o.kode_brng', 'b.nama_brng', 'b.kode_sat')
            ->orderBy('b.nama_brng')
            ->get(['b.nama_brng', 'b.kode_sat', DB::raw('SUM(o.jml) as jml')])
            ->reject(fn ($o) => preg_match(ResumeRanapReferensi::BUKAN_OBAT, (string) $o->nama_brng))
            ->map(function ($o) {
                $jml = rtrim(rtrim(number_format((float) $o->jml, 2, ',', '.'), '0'), ',');

                return trim((string) $o->nama_brng) . ' (' . $jml . ' ' . trim((string) $o->kode_sat) . ')';
            })
            ->values()
            ->all();

        return implode("\n", $obat);
    }

    private function penunjang(string $noRawat, bool $ranap): string
    {
        $tabelResume = $ranap ? 'resume_pasien_ranap' : 'resume_pasien';
        try {
            $resume = DB::table($tabelResume)->where('no_rawat', $noRawat)->first(['hasil_laborat', 'pemeriksaan_penunjang']);
            $dariResume = array_filter([
                self::isi($resume->hasil_laborat ?? ''),
                self::isi($resume->pemeriksaan_penunjang ?? ''),
            ], 'strlen');
            if ($dariResume !== []) {
                return implode("\n", $dariResume);
            }
        } catch (Throwable) {
        }

        $bagian = [];

        $lab = DB::table('detail_periksa_lab as d')
            ->join('template_laboratorium as t', function ($j) {
                $j->on('t.id_template', '=', 'd.id_template')->on('t.kd_jenis_prw', '=', 'd.kd_jenis_prw');
            })
            ->where('d.no_rawat', $noRawat)
            ->orderBy('d.tgl_periksa')->orderBy('d.jam')->orderBy('t.urut')
            ->get(['t.Pemeriksaan', 'd.nilai', 't.satuan', 'd.nilai_rujukan'])
            ->map(fn ($r) => ResumeFormat::barisLab((string) $r->Pemeriksaan, (string) $r->nilai, (string) $r->satuan, (string) $r->nilai_rujukan))
            ->filter()
            ->values()
            ->all();
        if ($lab !== []) {
            $bagian[] = 'Lab: ' . implode(', ', array_slice($lab, 0, 12));
        }

        $rad = DB::table('hasil_radiologi')
            ->where('no_rawat', $noRawat)
            ->orderBy('tgl_periksa')->orderBy('jam')
            ->pluck('hasil')
            ->map(fn ($h) => self::isi($h))
            ->filter()
            ->values()
            ->all();
        if ($rad !== []) {
            $bagian[] = 'Radiologi: ' . implode("\n", $rad);
        }

        return implode("\n", $bagian);
    }

    /** @return array{tanggal_rujukan: string, nama_rs: string, poli_tujuan: string, diagnosa: string} */
    private function dataEksternalKhanza(string $noRawat): array
    {
        try {
            $vclaim = DB::table('bridging_sep as s')
                ->join('bridging_rujukan_bpjs as r', 'r.no_sep', '=', 's.no_sep')
                ->where('s.no_rawat', $noRawat)
                ->orderByDesc('r.tglRujukan')
                ->first(['r.tglRujukan', 'r.nm_ppkDirujuk', 'r.nama_poliRujukan', 'r.nama_diagRujukan']);

            if ($vclaim) {
                return [
                    'tanggal_rujukan' => self::tanggalValid($vclaim->tglRujukan),
                    'nama_rs'         => self::isi($vclaim->nm_ppkDirujuk),
                    'poli_tujuan'     => self::isi($vclaim->nama_poliRujukan),
                    'diagnosa'        => self::isi($vclaim->nama_diagRujukan),
                ];
            }
        } catch (Throwable) {
        }

        try {
            $rujuk = DB::table('rujuk')
                ->where('no_rawat', $noRawat)
                ->orderByDesc('tgl_rujuk')
                ->first(['tgl_rujuk', 'rujuk_ke', 'keterangan_diagnosa']);

            if ($rujuk) {
                return [
                    'tanggal_rujukan' => self::tanggalValid($rujuk->tgl_rujuk),
                    'nama_rs'         => self::isi($rujuk->rujuk_ke),
                    'poli_tujuan'     => '',
                    'diagnosa'        => self::isi($rujuk->keterangan_diagnosa),
                ];
            }
        } catch (Throwable) {
        }

        return [
            'tanggal_rujukan' => '',
            'nama_rs'         => '',
            'poli_tujuan'     => '',
            'diagnosa'        => '',
        ];
    }

    private static function isi($nilai): string
    {
        $teks = trim((string) $nilai);

        return $teks === '-' ? '' : $teks;
    }

    private static function tanggalValid(?string $tgl): string
    {
        $tgl = trim((string) $tgl);

        return ($tgl !== '' && !str_starts_with($tgl, '0000')) ? substr($tgl, 0, 10) : '';
    }
}
