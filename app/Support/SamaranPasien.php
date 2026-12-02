<?php

namespace App\Support;

/**
 * Identitas pasien untuk halaman verifikasi publik (UU PDP): cukup untuk dicocokkan dengan kertas
 * di tangan pemeriksa, tidak cukup untuk mengenali pasien dari foto QR.
 */
final class SamaranPasien
{
    /** "IR ASKAN NOOR, TN" menjadi "I*** A*** N***, TN"; sebutan Khanza setelah koma tetap. */
    public static function nama(string $nama): string
    {
        [$depan, $sebutan] = array_pad(explode(',', $nama, 2), 2, '');
        $kata = preg_split('/\s+/', trim($depan), -1, PREG_SPLIT_NO_EMPTY);
        if (!$kata) {
            return '-';
        }

        $samaran = implode(' ', array_map(fn (string $k) => mb_strtoupper(mb_substr($k, 0, 1)) . '***', $kata));
        $sebutan = trim($sebutan);

        return $sebutan === '' ? $samaran : $samaran . ', ' . $sebutan;
    }

    public static function noRm(string $rm): string
    {
        return '****' . substr(trim($rm), -2);
    }
}
