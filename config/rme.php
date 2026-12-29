<?php

return [
    'igd' => [
        'kd_poli' => 'IGDK',
        // Dokter IGD dikenali dari awalan kode dokter; kolom spesialis di tabel dokter tidak konsisten.
        'prefix_dokter' => 'DU.',
    ],

    'gambar_mata' => [
        'dokter' => array_values(array_filter(array_map('trim',
            explode(',', (string) env('RME_GAMBAR_MATA_DOKTER', 'sppm1'))))),
    ],

    'obat' => [
        // Satu-satunya gudang yang berisi stok nyata; pemberian obat dari IGD juga memotong stok ini.
        'kd_bangsal_stok' => 'APT',
    ],

    'qr' => [
        // Mati sampai halaman tte.rsunirwana.id/v hidup, supaya tidak ada kertas ber-QR yang mengarah ke halaman kosong.
        'aktif' => (bool) env('RME_QR_AKTIF', false),
        'url_dasar' => env('RME_QR_URL', 'https://tte.rsunirwana.id/v/'),
        // API verifikasi hanya menjawab server TTE; kunci kosong = semua permintaan ditolak.
        'verifikasi_ip' => array_values(array_filter(array_map('trim', explode(',', (string) env('RME_VERIFIKASI_IP', '192.168.10.19'))))),
        'verifikasi_kunci' => env('RME_VERIFIKASI_KUNCI'),
    ],
];
