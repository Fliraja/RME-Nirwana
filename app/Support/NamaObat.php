<?php

namespace App\Support;

/** Pencocokan nama obat yang ejaannya berbeda dari master (paracetamol dan PARASETAMOL). */
final class NamaObat
{
    /** Ejaan yang disederhanakan menurut bunyi. */
    public static function kunci(string $nama): string
    {
        $t = str_replace(['ph', 'x'], ['f', 'ks'], strtolower($nama));
        $t = preg_replace('/c(?=[eiy])/', 's', $t);
        $t = str_replace(['c', 'rh', 'th', 'y', 'z'], ['k', 'r', 't', 'i', 's'], $t);
        $t = preg_replace('/[^a-z0-9]/', '', $t);
        // Hanya huruf: "500" tidak boleh menjadi "50".
        $t = preg_replace('/([a-z])\1+/', '$1', $t);

        return preg_replace('/e$/', '', $t);
    }
}
