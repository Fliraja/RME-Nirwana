<?php

namespace App\Services\Kunjungan;

use App\Models\RegPeriksa;
use App\Services\Ranap\ResumeRanapReferensi;
use App\Support\ResumeFormat;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Riwayat kunjungan satu pasien untuk tab Riwayat (IGD, ralan, ranap) dan PDF riwayat.
 * Isi klinis diambil dari tempat yang benar per jenis kunjungan: SOAP poli, asesmen IGD,
 * atau kamar_inap + CPPT dokter untuk rawat inap. Satu set query per halaman, bukan per kunjungan.
 */
class RiwayatKunjungan
{
    public function halaman(string $noRkmMedis, int $perHalaman = 5, string $namaHalaman = 'riwayat_page'): LengthAwarePaginator
    {
        $halaman = $this->dasar($noRkmMedis)->paginate($perHalaman, ['*'], $namaHalaman);
        $halaman->setCollection($this->susun($halaman->getCollection()));

        return $halaman;
    }

    /** Untuk PDF: n kunjungan terakhir tanpa halaman. */
    public function terakhir(string $noRkmMedis, int $jumlah = 5): Collection
    {
        return $this->susun($this->dasar($noRkmMedis)->limit($jumlah)->get());
    }

    /**
     * Kunjungan sebelumnya ke dokter dan poli yang sama, terbaru yang punya obat non-racikan,
     * untuk panel "Salin resep terakhir".
     * Hanya memuat obat; dicari di 10 kunjungan terakhir supaya pasien lama tidak memberatkan tab Resep.
     */
    public function resepTerakhir(RegPeriksa $kunjungan): ?object
    {
        $reg = $this->dasar($kunjungan->no_rkm_medis)
            ->where('no_rawat', '!=', $kunjungan->no_rawat)
            ->where('status_lanjut', '!=', 'Ranap')
            ->where('kd_dokter', $kunjungan->kd_dokter)
            ->where('kd_poli', $kunjungan->kd_poli)
            ->limit(10)
            ->get();
        if ($reg->isEmpty()) {
            return null;
        }
        $obat = $this->obatDanSalin($reg->pluck('no_rawat')->all())['obat_salin'];
        $r = $reg->first(fn ($r) => $obat->get($r->no_rawat, collect())->isNotEmpty());

        return $r ? (object) [
            'no_rawat'   => $r->no_rawat,
            'tanggal'    => $r->tgl_registrasi,
            'unit'       => trim($r->poliklinik->nm_poli ?? 'Poli'),
            'dokter'     => $r->dokter->nm_dokter ?? null,
            'obat_salin' => $obat->get($r->no_rawat)->all(),
        ] : null;
    }

    private function dasar(string $noRkmMedis)
    {
        return RegPeriksa::with(['poliklinik', 'dokter'])
            ->where('no_rkm_medis', $noRkmMedis)
            ->where('stts', '!=', 'Batal')
            ->orderByDesc('tgl_registrasi')
            ->orderByDesc('jam_reg');
    }

    private function susun(Collection $reg): Collection
    {
        $no = $reg->pluck('no_rawat')->all();
        if (!$no) {
            return collect();
        }

        $soap = DB::table('pemeriksaan_ralan')->whereIn('no_rawat', $no)
            ->orderBy('tgl_perawatan')->orderBy('jam_rawat')->get()->keyBy('no_rawat');
        $igd = DB::table('penilaian_medis_igd as m')->leftJoin('dokter as d', 'd.kd_dokter', '=', 'm.kd_dokter')
            ->whereIn('m.no_rawat', $no)->orderBy('m.tanggal')->get(['m.*', 'd.nm_dokter'])->keyBy('no_rawat');
        $kamar = DB::table('kamar_inap')->whereIn('no_rawat', $no)
            ->orderBy('tgl_masuk')->orderBy('jam_masuk')->get()->groupBy('no_rawat');
        $dpjp = DB::table('dpjp_ranap as p')->join('dokter as d', 'd.kd_dokter', '=', 'p.kd_dokter')
            ->whereIn('p.no_rawat', $no)->orderBy('d.nm_dokter')->get(['p.no_rawat', 'd.nm_dokter'])->groupBy('no_rawat');
        $cppt = $this->cpptDokter($no);
        $lab = $this->lab($no);
        $radiologi = $this->radiologi($no);
        ['obat' => $obat, 'obat_salin' => $obatSalin] = $this->obatDanSalin($no);
        ['internal' => $rujukanInternal, 'eksternal' => $rujukanEksternal] = $this->rujukan($no);

        return $reg->map(function ($r) use ($soap, $igd, $kamar, $dpjp, $cppt, $lab, $radiologi, $obat, $obatSalin, $rujukanInternal, $rujukanEksternal) {
            $n = $r->no_rawat;
            $jenis = $r->status_lanjut === 'Ranap' ? 'ranap'
                : ($r->kd_poli === config('rme.igd.kd_poli') ? 'igd' : 'poli');

            return (object) [
                'no_rawat'          => $n,
                'tanggal'           => $r->tgl_registrasi,
                'jenis'             => $jenis,
                'unit'              => match ($jenis) {
                    'ranap' => 'Rawat inap',
                    'igd'   => 'IGD',
                    default => trim($r->poliklinik->nm_poli ?? 'Poli'),
                },
                'dokter'            => $r->dokter->nm_dokter ?? null,
                'lewat_igd'         => $r->kd_poli === config('rme.igd.kd_poli'),
                'soap'              => $this->soap($soap->get($n)),
                'igd'               => $this->asesmenIgd($igd->get($n)),
                'ranap'             => $jenis === 'ranap' ? $this->ranap($kamar->get($n, collect()), $dpjp->get($n, collect()), $cppt->get($n, collect())) : null,
                'lab'               => $lab->get($n, ['jumlah' => 0, 'luar' => [], 'per_tanggal' => []]),
                'radiologi'         => $radiologi->get($n, collect())->all(),
                'obat'              => $obat->get($n, collect())->all(),
                'obat_salin'        => $obatSalin->get($n, collect())->all(),
                'rujukan_internal'  => $rujukanInternal->get($n, collect())->all(),
                'rujukan_eksternal' => $rujukanEksternal->get($n),
            ];
        });
    }

    private static function isi($nilai): string
    {
        $nilai = trim((string) $nilai);

        return $nilai === '-' ? '' : $nilai;
    }

    private function soap(?object $p): ?array
    {
        if (!$p) {
            return null;
        }
        $isi = [
            'S' => self::isi($p->keluhan),
            'O' => self::isi($p->pemeriksaan),
            'A' => self::isi($p->penilaian),
            'P' => self::isi($p->rtl),
            'I' => self::isi($p->instruksi),
        ];

        return array_filter($isi) ? $isi : null;
    }

    private function asesmenIgd(?object $m): ?array
    {
        if (!$m) {
            return null;
        }

        $ttv = collect([
            'TD' => $m->td, 'N' => $m->nadi, 'RR' => $m->rr, 'S' => $m->suhu, 'SpO2' => $m->spo, 'GCS' => $m->gcs,
        ])->map(fn ($v) => self::isi($v))->filter()
            ->map(fn ($v, $k) => $k === 'SpO2' ? "SpO2 {$v}%" : "{$k} {$v}")->implode(' · ');

        return [
            'dokter'      => $m->nm_dokter,
            'waktu'       => $m->tanggal,
            'keluhan'     => self::isi($m->keluhan_utama),
            'pemeriksaan' => trim($ttv . ($ttv !== '' && self::isi($m->ket_fisik) !== '' ? '. ' : '') . self::isi($m->ket_fisik)),
            'diagnosis'   => self::isi($m->diagnosis),
            'tatalaksana' => self::isi($m->tata),
        ];
    }

    private function ranap(Collection $kamar, Collection $dpjp, Collection $cppt): array
    {
        $nyata = $kamar->filter(fn ($k) => $k->stts_pulang !== 'Pindah Kamar');
        $keluar = $kamar->last();
        $masihDirawat = !$keluar || $keluar->stts_pulang === '-';

        return [
            'masuk'         => $kamar->first()?->tgl_masuk,
            'keluar'        => $masihDirawat ? null : $keluar->tgl_keluar,
            'lama'          => $masihDirawat ? null : max(1, (int) $kamar->sum('lama')),
            'masih_dirawat' => $kamar->isNotEmpty() && $masihDirawat,
            'dx_awal'       => self::isi($kamar->first()?->diagnosa_awal),
            'dx_akhir'      => self::isi($kamar->reverse()->first(fn ($k) => self::isi($k->diagnosa_akhir) !== '')?->diagnosa_akhir),
            'pulang'        => $masihDirawat ? null : self::isi($nyata->last()?->stts_pulang),
            'dpjp'          => $dpjp->pluck('nm_dokter')->unique()->implode(', '),
            'cppt'          => $cppt->all(),
        ];
    }

    /** CPPT yang ditulis dokter dan berisi SOAP, terbaru dulu. Catatan perawat/bidan tidak diringkas. */
    private function cpptDokter(array $no): Collection
    {
        return DB::table('pemeriksaan_ranap as x')->join('dokter as d', 'd.kd_dokter', '=', 'x.nip')
            ->whereIn('x.no_rawat', $no)
            ->orderByDesc('x.tgl_perawatan')->orderByDesc('x.jam_rawat')
            ->get(['x.no_rawat', 'x.tgl_perawatan', 'x.jam_rawat', 'x.keluhan', 'x.pemeriksaan', 'x.penilaian', 'x.rtl', 'd.nm_dokter'])
            ->map(fn ($c) => [
                'no_rawat' => $c->no_rawat,
                'waktu'    => "{$c->tgl_perawatan} {$c->jam_rawat}",
                'dokter'   => $c->nm_dokter,
                'S' => self::isi($c->keluhan), 'O' => self::isi($c->pemeriksaan),
                'A' => self::isi($c->penilaian), 'P' => self::isi($c->rtl),
            ])
            ->filter(fn ($c) => $c['S'] . $c['O'] . $c['A'] . $c['P'] !== '')
            ->groupBy('no_rawat');
    }

    private function lab(array $no): Collection
    {
        return DB::table('detail_periksa_lab as d')
            ->join('template_laboratorium as t', function ($j) {
                $j->on('t.id_template', '=', 'd.id_template')->on('t.kd_jenis_prw', '=', 'd.kd_jenis_prw');
            })
            ->join('jns_perawatan_lab as j', 'j.kd_jenis_prw', '=', 'd.kd_jenis_prw')
            ->whereIn('d.no_rawat', $no)
            ->orderBy('d.tgl_periksa')->orderBy('d.jam')->orderBy('t.urut')
            ->get(['d.no_rawat', 'd.tgl_periksa', 'j.nm_perawatan', 't.Pemeriksaan', 'd.nilai', 't.satuan', 'd.nilai_rujukan'])
            ->groupBy('no_rawat')
            ->map(function (Collection $baris) {
                $teks = fn ($r) => ResumeFormat::barisLab((string) $r->Pemeriksaan, (string) $r->nilai, (string) $r->satuan, (string) $r->nilai_rujukan);
                $luar = $baris->filter(fn ($r) => ResumeFormat::flagLab((string) $r->nilai, (string) $r->nilai_rujukan) !== '');

                return [
                    'jumlah'      => $baris->count(),
                    'luar'        => $luar->map($teks)->values()->all(),
                    'per_tanggal' => $baris->groupBy('tgl_periksa')
                        ->map(fn ($hari) => $hari->groupBy(fn ($r) => trim($r->nm_perawatan))->map(fn ($p) => $p->map($teks)->all())->all())
                        ->all(),
                ];
            });
    }

    private function radiologi(array $no): Collection
    {
        $nama = DB::table('periksa_radiologi as p')
            ->join('jns_perawatan_radiologi as j', 'j.kd_jenis_prw', '=', 'p.kd_jenis_prw')
            ->whereIn('p.no_rawat', $no)
            ->get(['p.no_rawat', 'p.tgl_periksa', 'p.jam', 'j.nm_perawatan'])
            ->groupBy(fn ($p) => "{$p->no_rawat}|{$p->tgl_periksa}|{$p->jam}");

        return DB::table('hasil_radiologi')->whereIn('no_rawat', $no)
            ->orderBy('tgl_periksa')->orderBy('jam')->get()
            ->filter(fn ($h) => self::isi($h->hasil) !== '')
            ->map(fn ($h) => [
                'no_rawat'    => $h->no_rawat,
                'tanggal'     => $h->tgl_periksa,
                'pemeriksaan' => $nama->get("{$h->no_rawat}|{$h->tgl_periksa}|{$h->jam}", collect())
                    ->pluck('nm_perawatan')->map(fn ($v) => trim($v))->unique()->implode(', ') ?: 'Radiologi',
                'hasil'       => self::isi($h->hasil),
            ])
            ->groupBy('no_rawat');
    }

    /**
     * Obat yang diberikan apotek (untuk tampilan kartu dan PDF) serta daftar obat non-racikan yang
     * siap disalin ke form Resep (beserta aturan pakai, stok gudang apotek, dan status aktif barang).
     *
     * @return array{obat: Collection, obat_salin: Collection}
     */
    private function obatDanSalin(array $no): array
    {
        $resepBaris = DB::table('resep_obat as r')
            ->join('resep_dokter as rd', 'rd.no_resep', '=', 'r.no_resep')
            ->join('databarang as b', 'b.kode_brng', '=', 'rd.kode_brng')
            ->whereIn('r.no_rawat', $no)
            ->orderBy('r.tgl_peresepan')->orderBy('r.jam_peresepan')->orderBy('b.nama_brng')
            ->get(['r.no_rawat', 'rd.kode_brng', 'b.nama_brng', 'b.kode_sat', 'b.status', 'rd.jml', 'rd.aturan_pakai'])
            ->reject(fn ($r) => preg_match(ResumeRanapReferensi::BUKAN_OBAT, (string) $r->nama_brng));

        $aturanResep = [];
        foreach ($resepBaris as $r) {
            $aturan = self::isi($r->aturan_pakai);
            if ($aturan !== '') {
                $aturanResep[$r->no_rawat][$r->kode_brng] = $aturan;
            }
        }

        $pemberian = DB::table('detail_pemberian_obat as o')
            ->join('databarang as b', 'b.kode_brng', '=', 'o.kode_brng')
            ->leftJoin('aturan_pakai as a', function ($j) {
                $j->on('a.tgl_perawatan', '=', 'o.tgl_perawatan')
                    ->on('a.jam', '=', 'o.jam')
                    ->on('a.no_rawat', '=', 'o.no_rawat')
                    ->on('a.kode_brng', '=', 'o.kode_brng');
            })
            ->whereIn('o.no_rawat', $no)
            ->orderBy('o.tgl_perawatan')->orderBy('o.jam')->orderBy('b.nama_brng')
            ->select(['o.no_rawat', 'o.kode_brng', 'b.nama_brng', 'b.kode_sat', 'b.status', 'o.jml', 'a.aturan'])
            // EXISTS, bukan join: satu obat bisa ada di beberapa racikan pada jam yang sama, dan join
            // akan menggandakan baris pemberian sehingga jumlahnya ikut terhitung dua kali.
            ->selectRaw('EXISTS (SELECT 1 FROM detail_obat_racikan dr WHERE dr.tgl_perawatan = o.tgl_perawatan AND dr.jam = o.jam AND dr.no_rawat = o.no_rawat AND dr.kode_brng = o.kode_brng) as racikan')
            ->get();

        $adaPemberian = $pemberian->pluck('no_rawat')->unique()->flip();
        $pemberianObat = $pemberian->reject(fn ($o) => preg_match(ResumeRanapReferensi::BUKAN_OBAT, (string) $o->nama_brng));

        $obat = $pemberianObat->groupBy('no_rawat')->map(function (Collection $baris, string $noRawat) use ($aturanResep) {
            return $baris->groupBy('kode_brng')->map(function (Collection $grup, string $kode) use ($noRawat, $aturanResep) {
                $awal = $grup->first();
                $aturan = $grup->map(fn ($x) => self::isi($x->aturan))->filter()->last()
                    ?? ($aturanResep[$noRawat][$kode] ?? '');

                return [
                    'no_rawat' => $noRawat,
                    'nama'     => trim((string) $awal->nama_brng),
                    'jumlah'   => self::angka((float) $grup->sum('jml')),
                    'satuan'   => trim((string) $awal->kode_sat),
                    'aturan'   => $aturan,
                ];
            })->values();
        });

        $salinMentah = collect();

        foreach ($pemberianObat->reject(fn ($o) => (bool) $o->racikan)->groupBy('no_rawat') as $noRawat => $baris) {
            $salinMentah->put($noRawat, $baris->groupBy('kode_brng')->map(function (Collection $grup, string $kode) use ($noRawat, $aturanResep) {
                $awal = $grup->first();
                $aturan = $grup->map(fn ($x) => self::isi($x->aturan))->filter()->last()
                    ?? ($aturanResep[$noRawat][$kode] ?? '');

                return [
                    'kode_brng' => $kode,
                    'nama'      => trim((string) $awal->nama_brng),
                    'jumlah'    => round((float) $grup->sum('jml'), 2),
                    'satuan'    => trim((string) $awal->kode_sat),
                    'aturan'    => $aturan,
                    'status'    => (string) $awal->status,
                ];
            })->values());
        }

        foreach ($resepBaris->groupBy('no_rawat') as $noRawat => $baris) {
            if ($adaPemberian->has($noRawat)) {
                continue;
            }
            $salinMentah->put($noRawat, $baris->groupBy('kode_brng')->map(function (Collection $grup, string $kode) {
                $awal = $grup->first();
                $aturan = $grup->map(fn ($x) => self::isi($x->aturan_pakai))->filter()->last() ?? '';

                return [
                    'kode_brng' => $kode,
                    'nama'      => trim((string) $awal->nama_brng),
                    'jumlah'    => round((float) $grup->sum('jml'), 2),
                    'satuan'    => trim((string) $awal->kode_sat),
                    'aturan'    => $aturan,
                    'status'    => (string) $awal->status,
                ];
            })->values());
        }

        $semuaKode = $salinMentah->flatten(1)->pluck('kode_brng')->unique()->values()->all();
        $stokMap = $semuaKode
            ? DB::table('gudangbarang')
                ->whereIn('kode_brng', $semuaKode)
                ->where('kd_bangsal', (string) config('rme.obat.kd_bangsal_stok'))
                ->pluck('stok', 'kode_brng')
            : collect();

        $obatSalin = $salinMentah->map(function (Collection $daftar) use ($stokMap) {
            return $daftar->map(function (array $item) use ($stokMap) {
                $stok = (float) ($stokMap[$item['kode_brng']] ?? 0);
                $aktif = $item['status'] === '1';
                $bisaDisalin = $aktif && $stok > 0;
                $alasanMati = !$aktif ? 'tidak aktif' : ($stok <= 0 ? 'stok habis' : '');

                return [
                    'kode_brng'    => $item['kode_brng'],
                    'nama'         => $item['nama'],
                    'jumlah'       => $item['jumlah'],
                    'jumlah_teks'  => self::angka($item['jumlah']),
                    'satuan'       => $item['satuan'],
                    'aturan'       => $item['aturan'],
                    'stok'         => $stok,
                    'aktif'        => $aktif,
                    'bisa_disalin' => $bisaDisalin,
                    'alasan_mati'  => $alasanMati,
                ];
            })->values();
        });

        return ['obat' => $obat, 'obat_salin' => $obatSalin];
    }

    private static function angka(float $nilai): string
    {
        return rtrim(rtrim(number_format($nilai, 2, ',', '.'), '0'), ',');
    }

    /** @return array{internal: Collection, eksternal: Collection} */
    private function rujukan(array $no): array
    {
        $internal = collect();
        $eksternal = collect();

        try {
            $internal = DB::table('rme_rujukan_internal as ri')
                ->join('poliklinik as p', 'p.kd_poli', '=', 'ri.kd_poli_tujuan')
                ->whereIn('ri.no_rawat', $no)
                ->orderBy('ri.id')
                ->get(['ri.no_rawat', 'p.nm_poli', 'ri.diagnosa', 'ri.deskripsi'])
                ->map(fn ($r) => [
                    'no_rawat'  => $r->no_rawat,
                    'poli'      => trim((string) $r->nm_poli),
                    'diagnosa'  => self::isi($r->diagnosa),
                    'deskripsi' => self::isi($r->deskripsi),
                ])
                ->groupBy('no_rawat');
        } catch (\Throwable) {
        }

        try {
            $eksternal = DB::table('rme_rujukan_eksternal')
                ->whereIn('no_rawat', $no)
                ->get(['no_rawat', 'tanggal_rujukan', 'nama_rs', 'poli_tujuan', 'dokter_tujuan', 'deskripsi'])
                ->keyBy('no_rawat')
                ->map(fn ($r) => [
                    'tanggal'   => self::tanggal($r->tanggal_rujukan),
                    'nama_rs'   => self::isi($r->nama_rs),
                    'poli'      => self::isi($r->poli_tujuan),
                    'dokter'    => self::isi($r->dokter_tujuan),
                    'deskripsi' => self::isi($r->deskripsi),
                ]);
        } catch (\Throwable) {
        }

        return ['internal' => $internal, 'eksternal' => $eksternal];
    }

    public static function tanggal(?string $tgl, string $format = 'd/m/Y'): string
    {
        return $tgl && !str_starts_with($tgl, '0000') ? Carbon::parse($tgl)->format($format) : '';
    }
}
