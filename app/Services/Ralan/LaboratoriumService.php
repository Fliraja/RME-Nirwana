<?php

namespace App\Services\Ralan;

use App\Models\PermintaanLab;
use App\Models\PermintaanPemeriksaanLab;
use App\Models\PermintaanDetailPermintaanLab;
use App\Models\TemplateLaboratorium;
use App\Support\KelompokTemplateLab;
use App\Support\NomorUrut;
use App\Support\PenjaminResolver;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LaboratoriumService
{
    /** @return array<int, array{id:string, text:string}> */
    public function cariPemeriksaan(string $search, ?string $noRawat): array
    {
        $kdPj = null;
        $statusLanjut = null;
        if ($noRawat) {
            $reg = DB::table('reg_periksa')->where('no_rawat', $noRawat)->first();
            if ($reg) {
                $kdPj = $reg->kd_pj;
                $statusLanjut = $reg->status_lanjut;
            }
        }

        $target = PenjaminResolver::labPrefix($statusLanjut, $kdPj);

        // Ketat: hanya kode RI/RJ sesuai rawat dan penjamin. Kode lama yang belum dinonaktifkan lab tidak tampil.
        $rows = DB::table('jns_perawatan_lab')
            ->where('status', '1')
            ->where('kd_jenis_prw', 'like', $target . '%')
            ->where(function ($q) use ($search) {
                $q->where('kd_jenis_prw', 'like', "%$search%")
                  ->orWhere('nm_perawatan', 'like', "%$search%");
            })
            ->orderBy('kd_jenis_prw')
            ->limit(30)
            ->get();

        $paket = $rows->map(fn ($p) => [
            'id'    => $p->kd_jenis_prw,
            'text'  => $p->kd_jenis_prw . ' - ' . $p->nm_perawatan,
            'jenis' => 'paket',
            'urut'  => 0,
        ])->all();

        return array_merge($paket, $this->cariButir($search, $target));
    }

    /**
     * Butir template yang namanya cocok, dari paket aktif dengan prefix yang sama. Memilih butir membuka paketnya
     * dengan hanya id di `centang` yang tercentang; judul kelompok ikut membawa anak-anaknya.
     */
    private function cariButir(string $search, string $target): array
    {
        if (trim($search) === '') {
            return [];
        }

        $cocok = DB::table('template_laboratorium as t')
            ->join('jns_perawatan_lab as j', 'j.kd_jenis_prw', '=', 't.kd_jenis_prw')
            ->where('j.status', '1')
            ->where('j.kd_jenis_prw', 'like', $target . '%')
            ->where('t.Pemeriksaan', 'like', "%$search%")
            ->orderBy('j.kd_jenis_prw')->orderBy('t.urut')->orderBy('t.id_template')
            ->limit(30)
            ->get(['j.kd_jenis_prw', 'j.nm_perawatan', 't.id_template']);
        if ($cocok->isEmpty()) {
            return [];
        }

        $semua = DB::table('template_laboratorium')
            ->whereIn('kd_jenis_prw', $cocok->pluck('kd_jenis_prw')->unique())
            ->get(['kd_jenis_prw', 'id_template', 'Pemeriksaan', 'biaya_item', 'urut'])
            ->groupBy('kd_jenis_prw');
        $kelompok = $semua->map(fn ($rows) => KelompokTemplateLab::susun($rows));
        $nama = $semua->map(fn ($rows) => $rows->mapWithKeys(fn ($r) => [(int) $r->id_template => trim($r->Pemeriksaan)]));

        return $cocok->values()->map(function ($c, $i) use ($kelompok, $nama) {
            $id = (int) $c->id_template;
            $k = $kelompok[$c->kd_jenis_prw][$id];
            $butir = $nama[$c->kd_jenis_prw][$id];
            $namaPaket = trim($c->nm_perawatan);

            $text = match (true) {
                $k['judul'] !== null => "$butir · $namaPaket › " . $nama[$c->kd_jenis_prw][$k['judul']],
                $k['anak'] !== []    => "$butir · $namaPaket (" . (count($k['anak']) + 1) . ' butir)',
                default              => "$butir · $namaPaket",
            };

            return [
                'id'      => 'butir:' . $c->kd_jenis_prw . ':' . $id,
                'text'    => $text,
                'jenis'   => 'butir',
                'urut'    => 1 + $i, // TomSelect mengurutkan per urut: butir tetap sesuai urutan template, di bawah paket.
                'kd'      => $c->kd_jenis_prw,
                'paket'   => $c->kd_jenis_prw . ' - ' . $c->nm_perawatan,
                'centang' => array_merge([$id], $k['anak']),
            ];
        })->all();
    }

    public function simpanPermintaan(array $data): array
    {
        return NomorUrut::denganRetry(function () use ($data) {
            $tgl = Carbon::now()->format('Y-m-d');
            $jam = Carbon::now()->format('H:i:s');
            $noOrder = $this->nextNoOrder($tgl);

            $reg = DB::table('reg_periksa')->where('no_rawat', $data['no_rawat'])->first();
            $statusLanjut = ($reg && strtolower($reg->status_lanjut) === 'ranap') ? 'ranap' : 'ralan';

            PermintaanLab::create([
                'noorder'            => $noOrder,
                'no_rawat'           => $data['no_rawat'],
                'tgl_permintaan'     => $tgl,
                'jam_permintaan'     => $jam,
                'tgl_sampel'         => '0000-00-00',
                'jam_sampel'         => '00:00:00',
                'tgl_hasil'          => '0000-00-00',
                'jam_hasil'          => '00:00:00',
                'dokter_perujuk'     => Auth::user()->decrypted_id,
                'status'             => $statusLanjut,
                'informasi_tambahan' => $data['informasi_tambahan'] ?? '-',
                'diagnosa_klinis'    => $data['diagnosa_klinis'] ?? '-',
            ]);

            foreach ($data['kd_jenis_prw'] as $kdJenis) {
                PermintaanPemeriksaanLab::create([
                    'noorder'      => $noOrder,
                    'kd_jenis_prw' => $kdJenis,
                    'stts_bayar'   => 'Belum',
                ]);

                foreach (($data['detail_lab'][$kdJenis] ?? []) as $idTemplate) {
                    PermintaanDetailPermintaanLab::create([
                        'noorder'      => $noOrder,
                        'kd_jenis_prw' => $kdJenis,
                        'id_template'  => $idTemplate,
                        'stts_bayar'   => 'Belum',
                    ]);
                }
            }

            return [
                'status'  => 'success-lab',
                'message' => 'Permintaan Lab berhasil dikirim dengan nomor: ' . $noOrder,
                'noorder' => $noOrder,
            ];
        });
    }

    public function templates(string $kdJenisPrw)
    {
        return TemplateLaboratorium::where('kd_jenis_prw', $kdJenisPrw)
            ->select('id_template', 'Pemeriksaan')
            ->get();
    }

    public function hapus(?string $noorder, ?string $kdJenis, ?string $idTemplate): array
    {
        return DB::transaction(function () use ($noorder, $kdJenis, $idTemplate) {
            $isProcessed = DB::table('permintaan_pemeriksaan_lab')
                ->where('noorder', $noorder)
                ->where('stts_bayar', 'Sudah')
                ->exists();

            // Ambil sampel hanya mengisi tgl_sampel; stts_bayar baru berubah saat hasil diinput.
            $sampelDiambil = DB::table('permintaan_lab')->where('noorder', $noorder)
                ->whereNotNull('tgl_sampel')->where('tgl_sampel', '<>', '0000-00-00')->exists();

            if ($isProcessed || $sampelDiambil) {
                return ['status' => 'error', 'message' => 'Sampel sudah diambil lab, permintaan tidak bisa dibatalkan.', 'code' => 403];
            }

            if ($noorder && $kdJenis && $idTemplate) {
                DB::table('permintaan_detail_permintaan_lab')
                    ->where(['noorder' => $noorder, 'kd_jenis_prw' => $kdJenis, 'id_template' => $idTemplate])
                    ->delete();
                $msg = 'Item detail berhasil dihapus.';
            } elseif ($noorder && $kdJenis) {
                DB::table('permintaan_detail_permintaan_lab')->where(['noorder' => $noorder, 'kd_jenis_prw' => $kdJenis])->delete();
                DB::table('permintaan_pemeriksaan_lab')->where(['noorder' => $noorder, 'kd_jenis_prw' => $kdJenis])->delete();
                $msg = 'Jenis pemeriksaan berhasil dihapus.';
            } else {
                DB::table('permintaan_detail_permintaan_lab')->where('noorder', $noorder)->delete();
                DB::table('permintaan_pemeriksaan_lab')->where('noorder', $noorder)->delete();
                DB::table('permintaan_lab')->where('noorder', $noorder)->delete();
                $msg = 'Seluruh order berhasil dibatalkan.';
            }

            if (DB::table('permintaan_pemeriksaan_lab')->where('noorder', $noorder)->count() === 0) {
                DB::table('permintaan_lab')->where('noorder', $noorder)->delete();
            }

            return ['status' => 'success', 'message' => $msg];
        });
    }

    /** Format: PL + Ymd + 4 digit, contoh PL202610140001. */
    private function nextNoOrder(string $date): string
    {
        $prefix = 'PL' . str_replace('-', '', $date);

        return $prefix . sprintf('%04d', NomorUrut::berikutnya('permintaan_lab', 'noorder', $prefix, 4));
    }
}
