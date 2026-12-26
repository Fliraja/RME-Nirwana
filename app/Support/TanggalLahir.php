<?php

namespace App\Support;

use Carbon\Carbon;
use Throwable;

/**
 * Format tanggal lahir pasien (mis. "26 Des 2026") untuk card detail Ralan, Ranap, dan IGD.
 * Memakai daftar singkatan bulan eksplisit agar konsisten tanpa bergantung pada locale sistem.
 */
class TanggalLahir
{
    private const BULAN = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    public static function format(?string $tgl): string
    {
        $tgl = trim((string) $tgl);
        if ($tgl === '' || str_starts_with($tgl, '0000')) {
            return '';
        }

        try {
            $waktu = Carbon::parse($tgl);
        } catch (Throwable) {
            return '';
        }

        return $waktu->day . ' ' . self::BULAN[$waktu->month] . ' ' . $waktu->year;
    }

    public static function sufiks(?string $tgl): string
    {
        $teks = self::format($tgl);

        return $teks !== '' ? ' · Lahir ' . $teks : '';
    }
}
