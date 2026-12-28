<?php

namespace App\Services\Resep;

use Illuminate\Support\Facades\DB;

/**
 * Pilihan obat yang pernah diklik dokter untuk tulisannya sendiri di kotak ketik bebas,
 * misalnya "amlodipin" tanpa dosis menjadi AMLODIPIN 5 MG. Tidak dibagi ke dokter lain.
 */
class PadananObat
{
    /** @return list<array{kunci: string, dosis: string, kode_brng: string}> */
    public function milik(string $kdDokter): array
    {
        return DB::table('rme_resep_padanan')
            ->where('kd_dokter', $kdDokter)
            ->orderBy('kunci')->orderBy('dosis')
            ->get(['kunci', 'dosis', 'kode_brng'])
            ->map(fn ($p) => ['kunci' => (string) $p->kunci, 'dosis' => (string) $p->dosis, 'kode_brng' => (string) $p->kode_brng])
            ->all();
    }

    /** @param list<array{kunci: string, dosis: string, kode_brng: string}> $padanan */
    public function ingat(string $kdDokter, array $padanan): void
    {
        if (!$padanan) {
            return;
        }

        DB::table('rme_resep_padanan')->upsert(
            array_map(fn ($p) => [
                'kd_dokter' => $kdDokter, 'kunci' => $p['kunci'], 'dosis' => $p['dosis'],
                'kode_brng' => $p['kode_brng'], 'diubah_pada' => now(),
            ], $padanan),
            ['kd_dokter', 'kunci', 'dosis'],
            ['kode_brng', 'diubah_pada'],
        );
    }
}
