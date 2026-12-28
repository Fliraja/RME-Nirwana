<?php

namespace App\Services\Resep;

use App\Exceptions\ResepTerkunci;
use App\Services\Obat\StokObatService;
use App\Support\NomorUrut;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Resep dokter bersama untuk ralan, ranap, dan IGD.
 *
 * Resep disimpan seperti e-resep Khanza: tanggal validasi (tgl_perawatan/jam) dan
 * penyerahan kosong ('0000-00-00'/'00:00:00') sampai apotek memprosesnya. Saat validasi,
 * apotek mengisi tgl_perawatan/jam dan menulis pemberian obat dengan waktu yang sama.
 */
class ResepService
{
    private const KOSONG_TGL = '0000-00-00';
    private const KOSONG_JAM = '00:00:00';

    public function __construct(private StokObatService $stok, private PadananObat $padanan) {}

    /**
     * Obat dan racikan dari kotak ketik bebas: tersimpan semua atau tidak sama sekali.
     * Aturan pakainya tidak masuk master, supaya daftar pilihan tidak dipenuhi variasi ketikan.
     *
     * @param array $obat    seperti $items di tambahObat
     * @param array $racikan daftar $racikan seperti di tambahRacikan
     * @param list<array{kunci: string, dosis: string, kode_brng: string}> $padanan
     */
    public function simpanKetikan(string $noRawat, array $obat, array $racikan, array $padanan, string $kdDokter): array
    {
        $kode = array_column($obat, 'kode_obat');
        foreach ($racikan as $r) {
            $kode = array_merge($kode, array_column($r['detail'], 'kode_brng'));
        }
        $this->tolakGanda($kode, 'ditulis lebih dari sekali. Satu obat hanya bisa dicatat sekali dalam satu resep, termasuk sebagai bahan racikan.');

        return NomorUrut::denganRetry(function () use ($noRawat, $obat, $racikan, $padanan, $kdDokter, $kode) {
            // Dikunci sebelum pembacaan apa pun, supaya resep yang baru disimpan dokter lain ikut terlihat.
            DB::table('reg_periksa')->where('no_rawat', $noRawat)->lockForUpdate()->value('no_rawat');
            $this->pastikanAdaStok($kode);

            $noResep = $obat ? $this->tambahObat($noRawat, $obat, $kdDokter, false)['no_resep'] : null;
            foreach ($racikan as $r) {
                $noResep = $this->tambahRacikan($noRawat, $r, $kdDokter, false)['no_resep'];
            }
            $this->padanan->ingat($kdDokter, array_values(array_filter($padanan, fn ($p) => in_array($p['kode_brng'], $kode, true))));

            return ['no_resep' => $noResep];
        });
    }

    /** @param array<int, array{kode_obat: string, jumlah: int|float, aturan_pakai: string}> $items */
    public function tambahObat(string $noRawat, array $items, string $kdDokter, bool $simpanAturan = true): array
    {
        $kode = array_column($items, 'kode_obat');
        $this->tolakGanda($kode, 'ada lebih dari sekali di daftar. Gabungkan jumlahnya menjadi satu baris.');
        $this->pastikanAdaStok($kode);

        return NomorUrut::denganRetry(function () use ($noRawat, $items, $kdDokter, $kode, $simpanAturan) {
            $noResep = $this->resepTerbuka($noRawat, $kdDokter);
            $this->pastikanBelumAdaDiResep($noResep, $kode);

            foreach ($items as $item) {
                if ($simpanAturan) {
                    $this->simpanAturan($item['aturan_pakai']);
                }
                DB::table('resep_dokter')->insert([
                    'no_resep' => $noResep, 'kode_brng' => $item['kode_obat'],
                    'jml' => $item['jumlah'], 'aturan_pakai' => $item['aturan_pakai'],
                ]);
            }

            return ['no_resep' => $noResep];
        });
    }

    private const NO_RACIK_MAKS = 99;

    /**
     * Jumlah bahan dihitung di sini dari bagian per bungkus (p1/p2) x jumlah racikan; nilai jml dari klien diabaikan.
     *
     * @param array{nama_racik: string, kd_racik: string, jml_dr: int, aturan_pakai: string, keterangan?: string,
     *              detail: array<int, array{kode_brng: string, p1: float, p2: float, kandungan?: string}>} $racikan
     */
    public function tambahRacikan(string $noRawat, array $racikan, string $kdDokter, bool $simpanAturan = true): array
    {
        $kode = array_column($racikan['detail'], 'kode_brng');
        $this->tolakGanda($kode, 'ada lebih dari sekali di bahan racikan. Satukan dosisnya di satu baris.');
        $this->pastikanAdaStok($kode);

        return NomorUrut::denganRetry(function () use ($noRawat, $racikan, $kdDokter, $kode, $simpanAturan) {
            $noResep = $this->resepTerbuka($noRawat, $kdDokter);
            $this->pastikanBelumAdaDiResep($noResep, $kode);
            if ($simpanAturan) {
                $this->simpanAturan($racikan['aturan_pakai']);
            }

            // no_racik varchar(2): MAX() teks menganggap "9" > "10".
            $noRacik = (int) DB::table('resep_dokter_racikan')->where('no_resep', $noResep)->max(DB::raw('CAST(no_racik AS UNSIGNED)')) + 1;
            if ($noRacik > self::NO_RACIK_MAKS) {
                throw new ResepTerkunci('Resep ini sudah berisi 99 racikan.');
            }

            DB::table('resep_dokter_racikan')->insert([
                'no_resep'     => $noResep,
                'no_racik'     => $noRacik,
                'nama_racik'   => $racikan['nama_racik'],
                'kd_racik'     => $racikan['kd_racik'],
                'jml_dr'       => $racikan['jml_dr'],
                'aturan_pakai' => $racikan['aturan_pakai'],
                'keterangan'   => $racikan['keterangan'] ?? '-',
            ]);

            foreach ($racikan['detail'] as $d) {
                DB::table('resep_dokter_racikan_detail')->insert([
                    'no_resep'  => $noResep,
                    'no_racik'  => $noRacik,
                    'kode_brng' => $d['kode_brng'],
                    'p1'        => $d['p1'],
                    'p2'        => $d['p2'],
                    'kandungan' => (string) ($d['kandungan'] ?? ''),
                    'jml'       => round($d['p1'] / $d['p2'] * $racikan['jml_dr'], 2),
                ]);
            }

            return ['no_resep' => $noResep, 'no_racik' => $noRacik];
        });
    }

    /**
     * Resep terbuka dipakai bersama semua dokter selama pasien di IGD; obat yang sama dari dokter lain
     * tidak boleh menimpa jumlah dan aturan order sebelumnya (mis. "1 di IGD" tertimpa "10, 3x1").
     * Barang juga hanya boleh sekali di antara obat biasa dan semua bahan racikan, karena pemberian obat
     * Khanza (detail_pemberian_obat) hanya menampung satu baris per barang dalam satu validasi.
     */
    private function pastikanBelumAdaDiResep(string $noResep, array $kode): void
    {
        $bahan = DB::table('resep_dokter_racikan_detail as d')
            ->join('resep_dokter_racikan as r', fn ($j) => $j->on('r.no_resep', '=', 'd.no_resep')->on('r.no_racik', '=', 'd.no_racik'))
            ->join('databarang as b', 'b.kode_brng', '=', 'd.kode_brng')
            ->where('d.no_resep', $noResep)->whereIn('d.kode_brng', $kode)
            ->get(['b.nama_brng', 'r.nama_racik']);
        if ($bahan->isNotEmpty()) {
            $daftar = $bahan->map(fn ($b) => trim($b->nama_brng) . ' sudah ada di racikan ' . trim($b->nama_racik))->implode('; ');
            throw new ResepTerkunci("{$daftar}. Hapus racikan itu dulu bila perlu diubah.");
        }

        $ada = DB::table('resep_dokter as rd')
            ->join('databarang as b', 'b.kode_brng', '=', 'rd.kode_brng')
            ->where('rd.no_resep', $noResep)->whereIn('rd.kode_brng', $kode)
            ->get(['b.nama_brng', 'rd.jml', 'b.kode_sat', 'rd.aturan_pakai']);
        if ($ada->isEmpty()) {
            return;
        }

        $daftar = $ada->map(function ($r) {
            $jml = rtrim(rtrim(number_format((float) $r->jml, 2, ',', '.'), '0'), ',');
            return trim($r->nama_brng) . " ({$jml} {$r->kode_sat}" . (trim($r->aturan_pakai) !== '' ? ', ' . trim($r->aturan_pakai) : '') . ')';
        })->implode('; ');

        throw new ResepTerkunci("Sudah ada di resep yang menunggu apotek: {$daftar}. Hapus item itu dulu bila jumlah atau aturannya perlu diubah.");
    }

    public function hapusObat(string $noResep, string $kodeBrng): void
    {
        DB::transaction(function () use ($noResep, $kodeBrng) {
            $this->pastikanBelumDivalidasi($noResep);
            DB::table('resep_dokter')->where('no_resep', $noResep)->where('kode_brng', $kodeBrng)->delete();
            $this->hapusBilaKosong($noResep);
        });
    }

    public function hapusRacikan(string $noResep, int $noRacik): void
    {
        DB::transaction(function () use ($noResep, $noRacik) {
            $this->pastikanBelumDivalidasi($noResep);
            DB::table('resep_dokter_racikan_detail')->where('no_resep', $noResep)->where('no_racik', $noRacik)->delete();
            DB::table('resep_dokter_racikan')->where('no_resep', $noResep)->where('no_racik', $noRacik)->delete();
            $this->hapusBilaKosong($noResep);
        });
    }

    public function sudahDivalidasi(object $resepObat): bool
    {
        return !self::tanggalKosong($resepObat->tgl_perawatan ?? null);
    }

    public function status(object $resepObat): string
    {
        if (!$this->sudahDivalidasi($resepObat)) {
            return 'menunggu apotek';
        }

        return self::tanggalKosong($resepObat->tgl_penyerahan ?? null) ? 'diterima apotek' : 'diserahkan';
    }

    /** Semua resep kunjungan, terbaru dulu, dengan item, racikan, dan status. */
    public function resepKunjungan(string $noRawat): Collection
    {
        $resep = DB::table('resep_obat as r')
            ->leftJoin('dokter as d', 'd.kd_dokter', '=', 'r.kd_dokter')
            ->where('r.no_rawat', $noRawat)
            ->orderByDesc('r.tgl_peresepan')->orderByDesc('r.jam_peresepan')
            ->get(['r.*', 'd.nm_dokter']);
        if ($resep->isEmpty()) {
            return $resep;
        }

        $nomor = $resep->pluck('no_resep');
        $items = DB::table('resep_dokter as rd')
            ->join('databarang as b', 'b.kode_brng', '=', 'rd.kode_brng')
            ->whereIn('rd.no_resep', $nomor)
            ->orderBy('b.nama_brng')
            ->get(['rd.no_resep', 'rd.kode_brng', 'b.nama_brng', 'rd.jml', 'b.kode_sat', 'rd.aturan_pakai'])
            ->groupBy('no_resep');
        $detail = DB::table('resep_dokter_racikan_detail as rd')
            ->join('databarang as b', 'b.kode_brng', '=', 'rd.kode_brng')
            ->whereIn('rd.no_resep', $nomor)
            ->orderBy('b.nama_brng')
            ->get(['rd.no_resep', 'rd.no_racik', 'rd.kode_brng', 'b.nama_brng', 'b.kode_sat', 'rd.p1', 'rd.p2', 'rd.kandungan', 'rd.jml'])
            ->groupBy(fn ($x) => $x->no_resep . '#' . $x->no_racik);
        $racikan = DB::table('resep_dokter_racikan as rr')
            ->leftJoin('metode_racik as m', 'm.kd_racik', '=', 'rr.kd_racik')
            ->whereIn('rr.no_resep', $nomor)
            ->orderBy('rr.no_racik')
            ->get(['rr.*', 'm.nm_racik'])
            ->map(function ($r) use ($detail) {
                $r->detail = $detail->get($r->no_resep . '#' . $r->no_racik, collect())->values();

                return $r;
            })
            ->groupBy('no_resep');

        return $resep->map(function ($r) use ($items, $racikan) {
            $r->items = $items->get($r->no_resep, collect())->values();
            $r->racikan = $racikan->get($r->no_resep, collect())->values();
            $r->status_teks = $this->status($r);
            $r->divalidasi = $this->sudahDivalidasi($r);

            return $r;
        });
    }

    /**
     * Resep kunjungan yang belum divalidasi, atau resep baru bila tidak ada.
     * Khanza memasang UNIQUE (tgl_perawatan, jam, no_rawat), sehingga satu kunjungan hanya bisa
     * punya satu resep belum divalidasi; dokter lain menambah ke resep yang sama.
     * Kunjungan dikunci supaya dua simpan bersamaan tidak berebut membuat resep.
     */
    private function resepTerbuka(string $noRawat, string $kdDokter): string
    {
        $reg = DB::table('reg_periksa')->where('no_rawat', $noRawat)->lockForUpdate()->first(['status_lanjut']);
        $status = $reg && strtolower((string) $reg->status_lanjut) === 'ranap' ? 'ranap' : 'ralan';

        $ada = DB::table('resep_obat')
            ->where('no_rawat', $noRawat)
            ->where(fn ($q) => $q->where('tgl_perawatan', self::KOSONG_TGL)->orWhereNull('tgl_perawatan'))
            ->orderByDesc('tgl_peresepan')->orderByDesc('jam_peresepan')
            ->value('no_resep');
        if ($ada) {
            return $ada;
        }

        $sekarang = now();
        $prefix = $sekarang->format('Ymd');
        $noResep = $prefix . sprintf('%04d', NomorUrut::berikutnya('resep_obat', 'no_resep', $prefix, 4));

        DB::table('resep_obat')->insert([
            'no_resep'       => $noResep,
            'tgl_perawatan'  => self::KOSONG_TGL,
            'jam'            => self::KOSONG_JAM,
            'no_rawat'       => $noRawat,
            'kd_dokter'      => $kdDokter,
            'tgl_peresepan'  => $sekarang->toDateString(),
            'jam_peresepan'  => $sekarang->format('H:i:s'),
            'status'         => $status,
            'tgl_penyerahan' => self::KOSONG_TGL,
            'jam_penyerahan' => self::KOSONG_JAM,
        ]);

        return $noResep;
    }

    /** Barang yang sama dua kali dalam satu kiriman ditolak sebelum menyentuh kunci primer Khanza. */
    private function tolakGanda(array $kodeBarang, string $pesan): void
    {
        $ganda = array_unique(array_diff_assoc($kodeBarang, array_unique($kodeBarang)));
        if (!$ganda) {
            return;
        }

        $nama = DB::table('databarang')->whereIn('kode_brng', $ganda)->pluck('nama_brng')->map(fn ($n) => trim($n))->implode(', ');
        throw new ResepTerkunci("{$nama} {$pesan}");
    }

    private function pastikanAdaStok(array $kodeBarang): void
    {
        $habis = collect(array_unique($kodeBarang))->filter(fn ($k) => $this->stok->stok((string) $k) <= 0);
        if ($habis->isEmpty()) {
            return;
        }

        $nama = DB::table('databarang')->whereIn('kode_brng', $habis)->pluck('nama_brng')->map(fn ($n) => trim($n));
        throw new ResepTerkunci('Stok apotek habis: ' . $nama->implode(', ') . '. Pilih barang lain.');
    }

    private function pastikanBelumDivalidasi(string $noResep): void
    {
        $resep = DB::table('resep_obat')->where('no_resep', $noResep)->lockForUpdate()->first();
        if ($resep && $this->sudahDivalidasi($resep)) {
            throw new ResepTerkunci('Resep sudah divalidasi apotek dan tidak bisa diubah. Tambahkan item baru sebagai resep baru.');
        }
    }

    private function hapusBilaKosong(string $noResep): void
    {
        $sisa = DB::table('resep_dokter')->where('no_resep', $noResep)->exists()
            || DB::table('resep_dokter_racikan')->where('no_resep', $noResep)->exists();
        if (!$sisa) {
            DB::table('resep_obat')->where('no_resep', $noResep)->delete();
        }
    }

    /** Aturan pakai baru masuk ke master supaya bisa dipilih lagi. */
    private function simpanAturan(?string $aturan): void
    {
        $aturan = trim((string) $aturan);
        if ($aturan === '' || $aturan === '-' || mb_strlen($aturan) > 40) {
            return;
        }
        if (!DB::table('master_aturan_pakai')->where('aturan', $aturan)->exists()) {
            DB::table('master_aturan_pakai')->insert(['aturan' => $aturan]);
        }
    }

    private static function tanggalKosong(?string $tgl): bool
    {
        return $tgl === null || $tgl === '' || $tgl === self::KOSONG_TGL;
    }
}
