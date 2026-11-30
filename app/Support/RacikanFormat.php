<?php

namespace App\Support;

/**
 * Teks racikan di daftar resep ralan, ranap, dan IGD.
 *
 * Bahan racikan menyimpan bagian satuan obat per bungkus (p1/p2), mg per bungkus (kandungan, kosong bila
 * kekuatan obat tidak diketahui), dan total satuan obat (jml). Resep lama dari IGD menyimpan teks dosis
 * ("1/3") di kandungan; yang bukan angka diabaikan karena p1/p2 sudah memuat dosis yang sama.
 */
final class RacikanFormat
{
    private const SATUAN = ['puyer' => 'bungkus', 'kapsul' => 'kapsul', 'sirup' => 'botol', 'salep' => 'pot'];

    /** Satuan jumlah racikan menurut nama metode racik. */
    public static function satuan(?string $nmRacik): string
    {
        return self::SATUAN[strtolower(trim((string) $nmRacik))] ?? 'racikan';
    }

    public static function bahan(object $d): string
    {
        $sat = trim((string) $d->kode_sat);
        $bagian = self::pecahan((float) $d->p1, (float) $d->p2) . ' ' . $sat;
        $kandungan = trim((string) $d->kandungan);
        $dosis = preg_match('/^\d+(\.\d+)?$/', $kandungan)
            ? self::angka((float) $kandungan) . " mg ({$bagian})"
            : $bagian;

        return trim((string) $d->nama_brng) . " {$dosis} · total " . self::angka((float) $d->jml) . " {$sat}";
    }

    /**
     * Bahan racikan yang sudah diberikan apotek: Khanza hanya menyimpan total (detail_pemberian_obat.jml),
     * jadi bagian per bungkus dihitung balik dari jumlah racikan (obat_racikan.jml_dr).
     */
    public static function bahanDiberikan(string $nama, float $jml, string $sat, int $jmlRacik): string
    {
        $nama = trim($nama);
        $sat = trim($sat);
        $total = 'total ' . self::angka($jml) . " {$sat}";
        if ($jmlRacik <= 0) {
            return "{$nama} {$total}";
        }

        return "{$nama} " . self::pecahanDesimal($jml / $jmlRacik) . " {$sat} · {$total}";
    }

    /** Desimal ke pecahan sederhana berpenyebut sampai 12 (sama dengan racikan.js), selain itu desimal. */
    public static function pecahanDesimal(float $x): string
    {
        for ($p2 = 1; $p2 <= 12; $p2++) {
            $p1 = $x * $p2;
            if (abs($p1 - round($p1)) < 1e-6 && round($p1) > 0) {
                return self::pecahan(round($p1), $p2);
            }
        }

        return self::angka($x);
    }

    /** "1/2" bila keduanya bilangan bulat, selain itu hasil bagi dengan koma ("0,5"). */
    public static function pecahan(float $p1, float $p2): string
    {
        // p2 kosong/0 bisa datang dari baris yang diisi lewat Khanza desktop.
        if ($p2 == 1 || $p2 <= 0) {
            return self::angka($p1);
        }
        if ($p1 == floor($p1) && $p2 == floor($p2)) {
            return (int) $p1 . '/' . (int) $p2;
        }

        return self::angka($p1 / $p2);
    }

    /** Angka dengan koma desimal, paling banyak dua angka di belakang koma, tanpa nol di ujung. */
    public static function angka(float $n): string
    {
        return rtrim(rtrim(number_format($n, 2, ',', '.'), '0'), ',');
    }
}
