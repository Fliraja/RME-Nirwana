<?php

namespace App\Support;

/**
 * Kelompok judul dan anak di template satu paket lab. Template tidak menyimpan hubungan itu, jadi ditebak dari biaya:
 * baris berbiaya adalah judul (DARAH LENGKAP 87.000), baris berbiaya 0 sesudahnya adalah anaknya (Leukosit, Hemoglobin)
 * sampai judul berikutnya.
 */
final class KelompokTemplateLab
{
    /**
     * Butir berbiaya 0 yang sebenarnya pemeriksaan sendiri, tidak boleh ikut tercentang saat judul di atasnya dipilih
     * (CKMB → Ferritin, T3 → FT3, ANTI-HAV → PTH, Jaringan Kecil → Jaringan Sedang/Besar). Hapus setelah lab mengisi biayanya.
     */
    public const BERDIRI_SENDIRI = ['ferritin', 'ft3', 'pth', 'jaringan sedang', 'jaringan besar'];

    /**
     * @param iterable<object{id_template:int, Pemeriksaan:string, biaya_item:float|int, urut:?int}> $rows template satu paket
     * @return array<int, array{judul: ?int, anak: list<int>}> per id_template: judul membawa daftar anak, anak membawa id judulnya
     */
    public static function susun(iterable $rows): array
    {
        $urut = collect($rows)->sortBy([
            fn ($a, $b) => ($a->urut ?? -1) <=> ($b->urut ?? -1),
            fn ($a, $b) => (int) $a->id_template <=> (int) $b->id_template,
        ]);

        $hasil = [];
        $judul = null;
        foreach ($urut as $r) {
            $id = (int) $r->id_template;
            $hasil[$id] = ['judul' => null, 'anak' => []];

            if (in_array(strtolower(trim($r->Pemeriksaan)), self::BERDIRI_SENDIRI, true)) {
                $judul = null;
            } elseif ((float) $r->biaya_item > 0) {
                $judul = $id;
            } elseif ($judul !== null) {
                $hasil[$id]['judul'] = $judul;
                $hasil[$judul]['anak'][] = $id;
            }
        }

        return $hasil;
    }
}
