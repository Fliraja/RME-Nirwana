{{--
    QR pengganti tanda tangan basah dokter (spec QR verifikasi berkas 6.6). Dua bagian karena letaknya terpisah:
    'gambar' di tempat ruang tanda tangan, 'teks' di bawah nama dokter (dan SIP bila ada).
    $qr = ['gambar' => data URI PNG, 'kode' => 'XXXX-XXXX-XXXX'] dari BerkasQr::untukCetak.
--}}
@if($bagian === 'gambar')
    <div style="height: 2.4cm; margin: 2px 0 1px;"><img src="{{ $qr['gambar'] }}" style="width: 2.3cm; height: 2.3cm;"></div>
@else
    <div style="font-size: 6.5pt; font-weight: normal; line-height: 1.25; margin-top: 2px;">Dokumen terdaftar di RME RSU Nirwana<br>tte.rsunirwana.id/v/{{ $qr['kode'] }}</div>
@endif
