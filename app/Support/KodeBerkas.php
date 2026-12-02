<?php

namespace App\Support;

/**
 * Kode berkas di bawah QR (token rme_dokumen). Abjad Crockford base32 tanpa I, L, O, U supaya
 * kode yang diketik ulang dari kertas tidak tertukar; huruf mirip angka dibaca sebagai angkanya.
 */
final class KodeBerkas
{
    public const ABJAD = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';
    public const PANJANG = 12;

    public static function baru(): string
    {
        $kode = '';
        for ($i = 0; $i < self::PANJANG; $i++) {
            $kode .= self::ABJAD[random_int(0, strlen(self::ABJAD) - 1)];
        }

        return $kode;
    }

    /** Kode bersih 12 karakter, atau null bila bukan kode berkas. */
    public static function normalkan(string $mentah): ?string
    {
        $kode = strtr(strtoupper(preg_replace('/[\s-]+/', '', $mentah)), ['I' => '1', 'L' => '1', 'O' => '0']);

        return preg_match('/^[' . self::ABJAD . ']{' . self::PANJANG . '}$/', $kode) ? $kode : null;
    }

    public static function tampil(string $token): string
    {
        return implode('-', str_split($token, 4));
    }
}
