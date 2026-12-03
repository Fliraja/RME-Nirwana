<?php

namespace App\Services\Berkas;

use App\Models\RmeDokumen;
use App\Support\GambarQr;
use App\Support\KodeBerkas;
use App\Support\SamaranPasien;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Token QR per versi isi berkas final. Token dibuat saat PDF dicetak; statusnya tidak disimpan, tetapi
 * dihitung ulang saat dipindai dengan membandingkan keadaan berkas sekarang dengan sidik yang tercetak.
 */
class BerkasQr
{
    public function __construct(private DaftarSumberBerkas $daftar) {}

    /** @return array{gambar: string, kode: string}|null null bila saklar mati atau berkas belum final */
    public function untukCetak(string $jenis, string $noRawat, string $kdPengguna): ?array
    {
        if (!config('rme.qr.aktif')) {
            return null;
        }

        $keadaan = $this->daftar->untuk($jenis)->keadaan($noRawat);
        if (!$keadaan?->final) {
            return null;
        }

        $token = $this->tokenVersi($jenis, $noRawat, $keadaan->sidik);
        if ($token === null) {
            // Dua cetak bersamaan: insertOrIgnore yang kalah tidak menulis apa pun, baris pemenang dibaca ulang.
            RmeDokumen::query()->insertOrIgnore([
                'token'         => KodeBerkas::baru(),
                'jenis'         => $jenis,
                'no_rawat'      => $noRawat,
                'sidik'         => $keadaan->sidik,
                'kd_dokter'     => $keadaan->kdDokter,
                'ditandai_pada' => $keadaan->ditandaiPada,
                'dicetak_pada'  => now(),
                'dicetak_oleh'  => $kdPengguna,
            ]);
            $token = $this->tokenVersi($jenis, $noRawat, $keadaan->sidik);
        }

        return [
            'gambar' => GambarQr::pngDataUri(config('rme.qr.url_dasar') . $token),
            'kode'   => KodeBerkas::tampil($token),
        ];
    }

    /** null bila kode tidak sah atau tidak terdaftar; selain itu jawaban API (spec 6.5). */
    public function periksa(string $kodeMentah): ?array
    {
        $token = KodeBerkas::normalkan($kodeMentah);
        $dok = $token ? RmeDokumen::find($token) : null;
        if (!$dok) {
            return null;
        }

        $sumber = $this->daftar->untuk($dok->jenis);
        $keadaan = $sumber->keadaan($dok->no_rawat);
        // Isi sekarang sama persis dengan kertas ini: berlaku, walau ada versi lain yang dicetak kemudian
        // (isi A, diubah jadi B dan dicetak, lalu dikembalikan ke A: cetak ulang memakai token A lagi).
        $samaDenganSekarang = $keadaan?->final && $keadaan->sidik === $dok->sidik;
        $versiBaru = $samaDenganSekarang ? null : RmeDokumen::query()->where('jenis', $dok->jenis)->where('no_rawat', $dok->no_rawat)
            ->where('dicetak_pada', '>', $dok->dicetak_pada)->orderByDesc('dicetak_pada')->value('dicetak_pada');

        $status = match (true) {
            $samaDenganSekarang             => 'berlaku',
            $versiBaru !== null             => 'diganti',
            $keadaan === null               => 'dihapus',
            !$keadaan->final                => 'dibuka_kembali',
            $keadaan->sidik !== $dok->sidik => 'berubah',
            default                         => 'berlaku',
        };

        $pasien = DB::table('reg_periksa as r')->join('pasien as p', 'p.no_rkm_medis', '=', 'r.no_rkm_medis')
            ->where('r.no_rawat', $dok->no_rawat)->first(['p.nm_pasien', 'p.no_rkm_medis']);
        $pelayanan = $sumber->pelayanan($dok->no_rawat);

        return [
            'status'                  => $status,
            'jenis'                   => $sumber->nama(),
            'pasien'                  => $pasien ? SamaranPasien::nama($pasien->nm_pasien) : '-',
            'no_rm'                   => $pasien ? SamaranPasien::noRm($pasien->no_rkm_medis) : '****',
            'tgl_pelayanan'           => $pelayanan['mulai']?->toDateString(),
            'tgl_pelayanan_akhir'     => $pelayanan['akhir']?->toDateString(),
            'unit'                    => $pelayanan['unit'],
            'dokter'                  => $dok->kd_dokter ? (DB::table('dokter')->where('kd_dokter', $dok->kd_dokter)->value('nm_dokter') ?? '-') : '-',
            'label_tanda'             => $sumber->labelTanda(),
            'ditandai_pada'           => $this->waktu($dok->ditandai_pada),
            'dicetak_pada'            => $this->waktu($dok->dicetak_pada),
            'versi_baru_dicetak_pada' => $versiBaru ? $this->waktu(Carbon::parse($versiBaru)) : null,
            'kode'                    => KodeBerkas::tampil($dok->token),
        ];
    }

    private function tokenVersi(string $jenis, string $noRawat, string $sidik): ?string
    {
        return RmeDokumen::query()->where('jenis', $jenis)->where('no_rawat', $noRawat)->where('sidik', $sidik)->value('token');
    }

    private function waktu(?CarbonInterface $t): ?string
    {
        return $t?->toIso8601String();
    }
}
