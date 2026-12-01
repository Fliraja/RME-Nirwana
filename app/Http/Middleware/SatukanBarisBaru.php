<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\TransformsRequest;

/**
 * Browser mengirim baris baru textarea sebagai CRLF, sedangkan penghitung batas di form
 * menghitungnya 1 karakter. Disatukan jadi LF supaya validasi panjang server sama dengan
 * penghitung, dan kolom Khanza (varchar, koneksi non-strict) tidak memotong isian diam-diam.
 */
class SatukanBarisBaru extends TransformsRequest
{
    /** @var array<int,string> */
    protected array $kecuali = ['password', 'password_confirmation', 'current_password'];

    protected function transform($key, $value)
    {
        if (!is_string($value) || in_array($key, $this->kecuali, true)) {
            return $value;
        }

        return str_replace("\r\n", "\n", $value);
    }
}
