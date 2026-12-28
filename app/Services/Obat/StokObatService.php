<?php

namespace App\Services\Obat;

use App\Support\NamaObat;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class StokObatService
{
    private function bangsal(): string
    {
        return (string) config('rme.obat.kd_bangsal_stok');
    }

    /**
     * Hasil pencarian barang untuk pilihan obat/BHP, lengkap dengan stok gudang apotek.
     * Yang cocok persis di atas, lalu yang ejaannya mirip; kolom cocok berisi kata pencarian untuk hasil mirip.
     * Barang habis tetap dikembalikan (tidak bisa dipilih) dan diurutkan paling akhir.
     */
    public function cari(string $kata, int $batas = 20): array
    {
        $kata = trim($kata);
        $hasil = $this->barangAktif()
            ->where(fn ($q) => $q->where('b.nama_brng', 'like', "%{$kata}%")->orWhere('b.kode_brng', 'like', "%{$kata}%"))
            ->limit($batas)
            ->get()
            ->map(fn ($b) => $this->opsi($b, ''));

        $sisa = $batas - $hasil->count();
        if ($sisa > 0) {
            $kode = array_diff($this->kodeMirip($kata, $hasil->isEmpty()), $hasil->pluck('id')->all());
            if ($kode) {
                $hasil = $hasil->concat($this->barangAktif()->whereIn('b.kode_brng', $kode)->limit($sisa)->get()->map(fn ($b) => $this->opsi($b, $kata)));
            }
        }

        return $hasil->sortBy('urut')->values()->all();
    }

    /**
     * Semua barang aktif untuk pembaca resep ketik bebas, yang mencocokkan nama di browser.
     *
     * @return list<array{kode: string, nama: string, sat: string, stok: float}>
     */
    public function katalog(): array
    {
        return $this->barangAktif()->get()->map(fn ($b) => [
            'kode' => (string) $b->kode_brng,
            'nama' => (string) $b->nama_brng,
            'sat'  => (string) $b->kode_sat,
            'stok' => (float) $b->stok,
        ])->all();
    }

    private function barangAktif(): Builder
    {
        return DB::table('databarang as b')
            ->leftJoin('gudangbarang as g', function ($j) {
                $j->on('g.kode_brng', '=', 'b.kode_brng')->where('g.kd_bangsal', '=', $this->bangsal());
            })
            ->where('b.status', '1')
            ->orderByRaw('COALESCE(g.stok, 0) <= 0')
            ->orderBy('b.nama_brng')
            ->select(['b.kode_brng', 'b.nama_brng', 'b.kode_sat', 'b.stokminimal', DB::raw('COALESCE(g.stok, 0) AS stok')]);
    }

    private function opsi(object $b, string $cocok): array
    {
        $stok = (float) $b->stok;
        $tingkat = $this->tingkat($stok, (float) $b->stokminimal);

        return [
            'id'       => $b->kode_brng,
            'text'     => $b->nama_brng,
            'stok'     => $stok,
            'satuan'   => (string) $b->kode_sat,
            'tingkat'  => $tingkat,
            'label'    => $this->label($tingkat, $stok, (string) $b->kode_sat),
            'disabled' => $tingkat === 'habis',
            'urut'     => $tingkat === 'habis' ? 1 : 0,
            'cocok'    => $cocok,
        ];
    }

    /**
     * Kode barang yang semua kata pencariannya cocok menurut bunyi. Salah ketik satu dua huruf
     * hanya ditoleransi ($longgar) bila belum ada hasil lain, supaya daftar tidak penuh nama yang tidak dimaksud.
     *
     * @return list<string>
     */
    private function kodeMirip(string $kata, bool $longgar): array
    {
        $kunci = array_values(array_filter(array_map(NamaObat::kunci(...), preg_split('/\s+/', $kata)), fn ($k) => $k !== ''));
        if (!$kunci || max(array_map('strlen', $kunci)) < 4) {
            return [];
        }

        $nama = $this->kunciNama();
        $memuat = function (string $namaObat, array $semua): bool {
            foreach ($semua as $k) {
                if (!str_contains($namaObat, $k)) {
                    return false;
                }
            }

            return true;
        };

        $kode = array_keys(array_filter($nama, fn ($n) => $memuat($n[0], $kunci)));
        $panjang = strlen($kunci[0]);
        if (!$kode && $longgar && $panjang >= 5) {
            $batas = $panjang >= 8 ? 2 : 1;
            $lain = array_slice($kunci, 1);
            $kode = array_keys(array_filter($nama, fn ($n) => levenshtein($kunci[0], $n[1]) <= $batas && $memuat($n[0], $lain)));
        }

        return array_map('strval', $kode);
    }

    /** @return array<string, array{0: string, 1: string}> kode barang ke kunci nama lengkap dan kunci kata pertamanya */
    private function kunciNama(): array
    {
        return Cache::remember('obat.kunci-nama', now()->addMinutes(10), fn () => DB::table('databarang')
            ->where('status', '1')
            ->pluck('nama_brng', 'kode_brng')
            ->map(fn ($n) => [NamaObat::kunci((string) $n), NamaObat::kunci(preg_split('/\s+/', trim((string) $n))[0])])
            ->all());
    }

    public function stok(string $kodeBrng): float
    {
        return (float) DB::table('gudangbarang')
            ->where('kode_brng', $kodeBrng)->where('kd_bangsal', $this->bangsal())->value('stok');
    }

    public function tingkat(float $stok, float $stokMinimal): string
    {
        if ($stok <= 0) {
            return 'habis';
        }

        return $stokMinimal > 0 && $stok <= $stokMinimal ? 'tipis' : 'aman';
    }

    private function label(string $tingkat, float $stok, string $satuan): string
    {
        $angka = trim(rtrim(rtrim(number_format($stok, 2, ',', '.'), '0'), ','));

        return match ($tingkat) {
            'habis' => 'habis',
            'tipis' => trim("sisa {$angka} {$satuan}") . ', hampir habis',
            default => trim("stok {$angka} {$satuan}"),
        };
    }
}
