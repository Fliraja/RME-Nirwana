<?php

namespace App\Http\Controllers;

use App\Models\Dokter;
use App\Models\RegPeriksa;
use Illuminate\Http\Request;
use App\Models\PemeriksaanRalan;
use Illuminate\Support\Facades\Auth;
use App\Http\Requests\Ralan\StoreSoapRequest;
use App\Http\Requests\Ralan\StoreVitalSignRequest;
use App\Services\Ralan\KfrService;
use App\Services\Ralan\ResumeRalanService;
use App\Services\Ralan\SoapService;
use App\Services\Ralan\VitalSignService;
use App\Services\Kunjungan\RiwayatKunjungan;
use App\Support\AntrolBpjsUpdater;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RalanController extends Controller
{

    public function index(Request $request)
    {
        $isAdmin = session('role') === 'admin';
        $kd_dokter = $isAdmin ? null : (Auth::user()->decrypted_id ?? null);
        
        $action = $request->query('action');
        $no_rawat = $request->query('no_rawat');
        $tanggal = $request->input('tanggal') ?? date('Y-m-d');

        $filter_dokter = $request->input('kd_dokter');

        $data = [
            'action' => $action,
            'nama_dokter' => $isAdmin ? session('nama_lengkap') : (Auth::user()->dokter_data->nm_dokter ?? 'Dokter'),
            'tanggal' => $tanggal,
            'selected_dokter' => $filter_dokter,
            'role' => session('role')
        ];

        if ($isAdmin) {
            $data['listDokter'] = Dokter::where('status', '1') 
                                    ->orderBy('nm_dokter', 'ASC')
                                    ->get();
        }

        if ($action == 'view' && $no_rawat) {
            $data['detailPasien'] = RegPeriksa::with(['pasien', 'penjab'])
                ->where('no_rawat', $no_rawat)
                ->first();

            if ($data['detailPasien']) {
                AntrolBpjsUpdater::tandaiPerawat($data['detailPasien']->no_rawat, $data['detailPasien']->kd_pj);

                $data['riwayat'] = app(RiwayatKunjungan::class)->halaman($data['detailPasien']->no_rkm_medis);
                $data['terkunciRanap'] = app(\App\Services\Kunjungan\RawatInap::class)->sudahRanap($data['detailPasien']->no_rawat);

                $data['riwayat']->appends($request->all());
            }
        } 
        else {
            $query = RegPeriksa::with(['pasien', 'poliklinik', 'penjab', 'resumeRalan'])
                ->where('tgl_registrasi', $tanggal)
                ->where('stts', '!=', 'Batal');

            if ($isAdmin) {
                if ($filter_dokter) {
                    $query->where('kd_dokter', $filter_dokter);
                }
            } else {
                $kd_dokter_auth = Auth::user()->decrypted_id;
                $query->where('kd_dokter', $kd_dokter_auth);
            }

            $data['daftarPasien'] = $query->orderBy('no_reg', 'ASC')->get();
        }

        return view('ralan.index', $data);
    }

    public function getRiwayatPasien($no_rkm_medis, RiwayatKunjungan $riwayat)
    {
        return view('riwayat.kunjungan', ['riwayat' => $riwayat->halaman($no_rkm_medis), 'noRkmMedis' => $no_rkm_medis]);
    }

    public function getSoapPasien($no_rawat, KfrService $kfrService, \App\Services\Ralan\GambarMataService $gambarMataService)
    {
        $no_rawat = str_replace('-', '/', $no_rawat);

        $pasien = RegPeriksa::with(['pemeriksaanRalan'])
            ->where('no_rawat', $no_rawat)
            ->first();

        if ($pasien) {
            $kfr = $pasien->kd_poli === KfrService::POLI ? $kfrService->isianAwal($no_rawat) : null;
            $bolehGambarMata = \App\Http\Middleware\DokterMata::boleh()
                && $pasien->kd_dokter === (string) session('decrypted_id');
            $adaGambarMata = $bolehGambarMata && $gambarMataService->cari($no_rawat) !== null;

            return view('ralan.soap', compact('pasien', 'kfr', 'bolehGambarMata', 'adaGambarMata'));
        }

        return "<div class='alert alert-danger'>Data pendaftaran tidak ditemukan.</div>";
    }

    public function storeSOAP(StoreSoapRequest $request, SoapService $service, ResumeRalanService $resume, KfrService $kfr)
    {
        if ($tolak = $this->bukanPemeriksa($request->no_rawat, 'SOAP')) {
            return $tolak;
        }

        // Formulir KFR hanya untuk kunjungan poli rehab medik; isian kfr dari poli lain diabaikan.
        $denganKfr = $request->has('kfr') && $kfr->isKfr($request->no_rawat);

        try {
            DB::transaction(function () use ($request, $service, $kfr, $denganKfr) {
                $service->simpan($request->all());
                if ($denganKfr) {
                    $kfr->simpan($request->no_rawat, (array) $request->input('kfr'), Auth::user()->decrypted_id);
                }
            });
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Gagal menyimpan SOAP: ' . $e->getMessage()], 500);
        }

        $respon = [
            'status'  => 'success-soap',
            'message' => $denganKfr ? 'SOAP dan formulir KFR disimpan.' : 'Data SOAP berhasil disimpan',
            'resume'  => $this->susunResume($resume, $request->no_rawat),
        ];
        if ($denganKfr) {
            $respon['kfr'] = ['disimpanPada' => Carbon::parse($kfr->isianAwal($request->no_rawat)['disimpanPada'])->format('d/m H.i')];
        }

        return response()->json($respon);
    }

    public function getVitalPasien($no_rawat)
    {
        $no_rawat = str_replace('-', '/', $no_rawat); 

        $pasien = RegPeriksa::with(['pemeriksaanRalan'])
            ->where('no_rawat', $no_rawat)
            ->first();

        if ($pasien) {
            return view('ralan.vital-sign', compact('pasien'));
        }

        return "<div class='alert alert-danger'>Data vital sign tidak ditemukan.</div>";
    }

    /**
     * Fragmen tabel saja, untuk reload setelah simpan/hapus tanpa memuat ulang
     * form tab (Tom Select & isian form tetap).
     */
    public function getTable(string $tabel, string $no_rawat)
    {
        $no_rawat = str_replace('-', '/', $no_rawat);

        // SOAP & TTV berbagi satu baris pemeriksaan_ralan per kunjungan.
        $pasien = RegPeriksa::with(['pemeriksaanRalan'])->where('no_rawat', $no_rawat)->firstOrFail();

        return view("ralan.partials.{$tabel}_table", compact('pasien'));
    }

    public function storeVital(StoreVitalSignRequest $request, VitalSignService $service, ResumeRalanService $resume)
    {
        if ($tolak = $this->bukanPemeriksa($request->no_rawat, 'Vital sign')) {
            return $tolak;
        }

        try {
            $service->simpan($request->all());
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Gagal menyimpan Vital Sign: ' . $e->getMessage()], 500);
        }

        return response()->json([
            'status'  => 'success-vital',
            'message' => 'Data Vital Sign berhasil disimpan',
            'resume'  => $this->susunResume($resume, $request->no_rawat),
        ]);
    }

    /**
     * pemeriksaan_ralan satu baris per kunjungan dan nip-nya ikut ditimpa, jadi hanya dokter
     * pendaftar yang menulis (prod Okt 2026: 3.388 baris, semuanya oleh dokter pendaftar).
     */
    private function bukanPemeriksa(string $noRawat, string $bagian)
    {
        $reg = RegPeriksa::with('dokter')->where('no_rawat', $noRawat)->first();
        if (!$reg) {
            return response()->json(['status' => 'error', 'message' => 'Kunjungan tidak ditemukan.'], 404);
        }
        if ($reg->kd_dokter !== Auth::user()->decrypted_id) {
            $nama = $reg->dokter->nm_dokter ?? $reg->kd_dokter;
            return response()->json(['status' => 'error', 'message' => "{$bagian} kunjungan ini hanya bisa ditulis dokter pemeriksanya ({$nama})."], 403);
        }

        return null;
    }

    /** SOAP/TTV tidak boleh gagal karena resume. */
    private function susunResume(ResumeRalanService $resume, string $noRawat): string
    {
        try {
            return $resume->susunOtomatis($noRawat);
        } catch (\Throwable $e) {
            Log::warning('Resume ralan gagal disusun', ['no_rawat' => $noRawat, 'error' => $e->getMessage()]);
            return 'gagal';
        }
    }

    public function tandaiPerawat(Request $request)
    {
        $no_rawat = $request->input('no_rawat');
        $kd_pj = $request->input('kd_pj');

        if ($no_rawat) {
            if (!$kd_pj) {
                $kd_pj = RegPeriksa::where('no_rawat', $no_rawat)->value('kd_pj');
            }
            AntrolBpjsUpdater::tandaiPerawat($no_rawat, $kd_pj);
        }

        return response()->json(['status' => 'ok']);
    }
}