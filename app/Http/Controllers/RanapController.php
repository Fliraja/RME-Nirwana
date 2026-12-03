<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRacikanRequest;
use App\Models\Dokter;
use App\Models\MasterAturanPakai;
use App\Models\PermintaanLab;
use App\Models\PermintaanRadiologi;
use App\Models\RegPeriksa;
use App\Services\Berkas\BerkasQr;
use App\Services\Kunjungan\RiwayatKunjungan;
use App\Services\Ranap\RanapDashboardService;
use App\Services\Ranap\RanapPenunjangService;
use App\Services\Ranap\RanapSoapService;
use App\Services\Ranap\RanapVitalSignService;
use App\Services\Ranap\RanapResumeService;
use App\Services\Ranap\ResumeRanapReferensi;
use App\Services\Ranap\ResumeRanapService;
use App\Services\Ralan\LaboratoriumService;
use App\Services\Ralan\RadiologiService;
use App\Services\Resep\ResepService;
use App\Http\Requests\Ranap\StoreSoapRanapRequest;
use App\Http\Requests\Ranap\StoreVitalRanapRequest;
use App\Http\Requests\Ranap\StoreResumeRanapRequest;
use App\Http\Requests\Ralan\StorePermintaanLabRequest;
use App\Http\Requests\Ralan\StorePermintaanRadiologiRequest;
use App\Support\Alergi;
use App\Support\DokterIgd;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RanapController extends Controller
{
    public function __construct(
        private RanapDashboardService $dashboardService,
        private RanapSoapService $soapService,
        private RanapVitalSignService $vitalService,
        private RanapPenunjangService $penunjangService,
        private RanapResumeService $resumeService,
        private LaboratoriumService $labService,
        private RadiologiService $radiologiService,
        private ResepController $resepController,
        private ResepService $resepService,
    ) {}

    /**
     * Dashboard & Daftar Pasien Rawat Inap
     */
    public function index(Request $request)
    {
        $isAdmin = session('role') === 'admin';
        $kd_dokter = $isAdmin ? null : (Auth::user()->decrypted_id ?? null);

        $action = $request->query('action');
        $no_rawat = $request->query('no_rawat');

        if ($action === 'view' && $no_rawat) {
            return $this->detail($request, $no_rawat);
        }

        $tanggalKeluar = $request->input('tanggal_keluar') ?? date('Y-m-d');
        $search = $request->input('search');

        $dokterIgd = DokterIgd::adalah($kd_dokter);
        $stats = $this->dashboardService->getStatistik($kd_dokter, $dokterIgd);
        $pasienAktif = $this->dashboardService->getPasienAktif($kd_dokter, $search, $dokterIgd);
        $pasienPulang = $this->dashboardService->getPasienPulang($tanggalKeluar, $kd_dokter, $search, $dokterIgd);

        $data = [
            'stats'         => $stats,
            'pasienAktif'   => $pasienAktif,
            'pasienPulang'  => $pasienPulang,
            'tanggalKeluar' => $tanggalKeluar,
            'search'        => $search,
            'nama_dokter'   => $isAdmin ? session('nama_lengkap') : (Auth::user()->dokter_data->nm_dokter ?? 'Dokter'),
            'role'          => session('role'),
            'isAdmin'       => $isAdmin,
            'dokterIgd'     => $dokterIgd,
        ];

        return view('ranap.index', $data);
    }

    /**
     * Halaman Workspace Detail Pasien Rawat Inap
     */
    public function detail(Request $request, string $no_rawat)
    {
        $isAdmin = session('role') === 'admin';

        $detailPasien = RegPeriksa::with([
                'pasien',
                'penjab',
                'kamarInap' => function ($q) {
                    $q->orderBy('tgl_masuk', 'desc')->orderBy('jam_masuk', 'desc');
                },
                'kamarInap.kamar.bangsal',
                'dpjpRanap.dokter',
            ])
            ->where('no_rawat', $no_rawat)
            ->first();

        if (!$detailPasien) {
            return redirect()->route('ranap.index')->with('error', 'Data pasien rawat inap tidak ditemukan.');
        }

        $kamarAktif = $detailPasien->kamarInap->first();

        $riwayat = app(RiwayatKunjungan::class)->halaman($detailPasien->no_rkm_medis);
        $riwayat->appends($request->all());

        $data = [
            'detailPasien' => $detailPasien,
            'kamarAktif'   => $kamarAktif,
            'alergiPasien' => Alergi::terakhirRanap($no_rawat),
            'riwayat'      => $riwayat,
            'nama_dokter'  => $isAdmin ? session('nama_lengkap') : (Auth::user()->dokter_data->nm_dokter ?? 'Dokter'),
            'role'         => session('role'),
            'isAdmin'      => $isAdmin,
        ];

        return view('ranap.detail', $data);
    }

    // =========================================================================
    // MODULAR TABS AJAX LOADERS & HANDLERS
    // =========================================================================

    /**
     * Tab Riwayat Kunjungan
     */
    public function getRiwayatPasien($no_rkm_medis, ?string $noRawatAktif = null)
    {
        return view('riwayat.kunjungan', [
            'riwayat'      => app(RiwayatKunjungan::class)->halaman($no_rkm_medis),
            'noRawatAktif' => $noRawatAktif,
            'noRkmMedis'   => $no_rkm_medis,
        ]);
    }

    /**
     * Tab SOAP (Form + Timeline Histori)
     */
    public function getSoapPasien($no_rawat)
    {
        $no_rawat = str_replace('-', '/', $no_rawat);
        $pasien = RegPeriksa::where('no_rawat', $no_rawat)->first();
        $riwayatSoap = $this->soapService->getRiwayatSoap($no_rawat);
        $currentUserNip = Auth::user()->decrypted_id ?? '';

        return view('ranap.tabs.soap', compact('pasien', 'riwayatSoap', 'currentUserNip'));
    }

    public function storeSoap(StoreSoapRanapRequest $request)
    {
        $nip = Auth::user()->decrypted_id ?? 'DOKTER';
        $res = $this->soapService->simpan($request->validated(), $nip, session('role') === 'admin');
        $code = $res['code'] ?? 200;
        unset($res['code']);

        return response()->json($res, $code);
    }

    public function destroySoap(Request $request)
    {
        $nip = Auth::user()->decrypted_id ?? '';
        $isAdmin = session('role') === 'admin';
        $res = $this->soapService->hapus($request->no_rawat, $request->tgl, $request->jam, $nip, $isAdmin);

        return response()->json($res);
    }

    /**
     * Tab TTV & SBAR (Form + Tabel Observasi)
     */
    public function getVitalPasien($no_rawat)
    {
        $no_rawat = str_replace('-', '/', $no_rawat);
        $pasien = RegPeriksa::where('no_rawat', $no_rawat)->first();
        $riwayatTtv = $this->vitalService->getRiwayatTtv($no_rawat);
        $currentUserNip = Auth::user()->decrypted_id ?? '';

        return view('ranap.tabs.ttv', compact('pasien', 'riwayatTtv', 'currentUserNip'));
    }

    public function storeVital(StoreVitalRanapRequest $request)
    {
        $nip = Auth::user()->decrypted_id ?? 'DOKTER';
        $res = $this->vitalService->simpan($request->validated(), $nip, session('role') === 'admin');
        $code = $res['code'] ?? 200;
        unset($res['code']);

        return response()->json($res, $code);
    }

    public function destroyVital(Request $request)
    {
        $nip = Auth::user()->decrypted_id ?? '';
        $isAdmin = session('role') === 'admin';
        $res = $this->vitalService->hapus($request->no_rawat, $request->tgl, $request->jam, $nip, $isAdmin);

        return response()->json($res);
    }

    /**
     * Tab Resep Obat (Form Order + Antrean Hari Ini + Riwayat Pemberian Obat Bangsal)
     */
    public function getResepPasien($no_rawat)
    {
        $no_rawat = str_replace('-', '/', $no_rawat);

        $daftarResep = $this->resepService->resepKunjungan($no_rawat);

        $masterAturan = MasterAturanPakai::orderBy('aturan')->get();
        $masterMetode = DB::table('metode_racik')->get();
        $pasien = RegPeriksa::where('no_rawat', $no_rawat)->first();

        // Riwayat obat yang telah diberikan/disuntikkan di bangsal
        $riwayatPemberian = $this->penunjangService->getRiwayatPemberianObat($no_rawat);

        return view('ranap.tabs.resep', compact('daftarResep', 'pasien', 'masterAturan', 'masterMetode', 'riwayatPemberian'));
    }

    /**
     * Tab Laboratorium (Form Permintaan + Riwayat Order + Hasil Lab Terverifikasi)
     */
    public function getLabPasien($no_rawat)
    {
        $no_rawat = str_replace('-', '/', $no_rawat);

        $pasien = DB::table('reg_periksa')
            ->join('pasien', 'reg_periksa.no_rkm_medis', '=', 'pasien.no_rkm_medis')
            ->where('no_rawat', $no_rawat)
            ->first();

        $riwayatOrder = $this->orderKunjungan(PermintaanLab::class, $no_rawat);

        // Hasil tes laboratorium resmi
        $hasilLab = $this->penunjangService->getHasilLab($no_rawat);

        return view('ranap.tabs.lab', compact('pasien', 'riwayatOrder', 'hasilLab'));
    }

    /**
     * Tab Radiologi (Form Permintaan + Riwayat Order + Galeri Gambar & Ekspertise)
     */
    public function getRadiologiPasien($no_rawat)
    {
        $no_rawat = str_replace('-', '/', $no_rawat);

        $pasien = DB::table('reg_periksa')
            ->join('pasien', 'reg_periksa.no_rkm_medis', '=', 'pasien.no_rkm_medis')
            ->where('no_rawat', $no_rawat)
            ->first();

        $riwayatOrder = $this->orderKunjungan(PermintaanRadiologi::class, $no_rawat);

        // Gambar dan Hasil Ekspertise
        $hasilRadiologi = $this->penunjangService->getHasilRadiologi($no_rawat);

        return view('ranap.tabs.radiologi', compact('pasien', 'riwayatOrder', 'hasilRadiologi'));
    }

    /**
     * Tab Resume Pasien (Ringkasan Pulang Medis)
     */
    public function getResumePasien(string $no_rawat, ResumeRanapService $resumeRanap)
    {
        $no_rawat = str_replace('-', '/', $no_rawat);
        abort_unless(DB::table('reg_periksa')->where('no_rawat', $no_rawat)->exists(), 404);

        return view('ranap.tabs.resume', $resumeRanap->dataTab($no_rawat, Auth::user()->decrypted_id ?? null));
    }

    public function referensiResume(string $no_rawat, ResumeRanapReferensi $referensi)
    {
        $no_rawat = str_replace('-', '/', $no_rawat);

        return view('ranap.tabs.partials.resume_referensi', ['ref' => $referensi->untuk($no_rawat)]);
    }

    public function storeResumePasien(StoreResumeRanapRequest $request, ResumeRanapService $resumeRanap)
    {
        $selesai = $request->boolean('selesai');
        $meta = $resumeRanap->simpan(
            $request->no_rawat,
            $request->validated(),
            (string) (Auth::user()->decrypted_id ?? ''),
            $selesai
        );

        return response()->json([
            'status'        => 'success',
            'message'       => $selesai ? 'Resume disimpan dan ditandai selesai.' : 'Draf resume disimpan.',
            'status_resume' => $meta->status,
            'diubah_pada'   => $meta->diubah_pada->format('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Cetak Lembar Resmi Resume Medis Pasien Rawat Inap (PDF)
     */
    public function pdfResume(string $no_rawat, BerkasQr $berkasQr)
    {
        $no_rawat = str_replace('-', '/', $no_rawat);
        $data = $this->resumeService->getPdfData($no_rawat);

        if (!$data) {
            return back()->with('error', 'Resume medis untuk pasien ini belum dibuat / disimpan.');
        }
        $data['qr'] = $berkasQr->untukCetak('resume_ranap', $no_rawat, (string) session('decrypted_id'));

        // Subset font: kotak centang memakai DejaVu Sans; tanpa subset seluruh font (~400 KB) ikut tertanam.
        $pdf = Pdf::setOption(['enable_font_subsetting' => true])->loadView('ranap.pdf.resume_pdf', $data)
            ->setPaper('a4', 'portrait');

        return $pdf->stream('Resume_Medis_' . str_replace('/', '_', $no_rawat) . '.pdf');
    }

    // =========================================================================
    // DECOUPLED RANAP ACTION HANDLERS
    // =========================================================================

    public function storeResepObat(Request $request)
    {
        return $this->resepController->storeResepObat($request);
    }

    public function storeResepRacikan(StoreRacikanRequest $request)
    {
        return $this->resepController->storeResepRacikan($request);
    }

    public function destroyResepObat(string $no_resep, string $kode_brng)
    {
        return $this->resepController->deleteResepObat($no_resep, $kode_brng);
    }

    public function destroyResepRacikan(string $no_resep, string $no_racik)
    {
        return $this->resepController->deleteResepRacikan($no_resep, $no_racik);
    }

    public function storePermintaanLab(StorePermintaanLabRequest $request)
    {
        return response()->json($this->labService->simpanPermintaan($request->all()));
    }

    public function destroyLab(Request $request)
    {
        $res = $this->labService->hapus($request->noorder, $request->kd_jenis_prw, $request->id_template);
        $code = $res['code'] ?? 200;
        unset($res['code']);

        return response()->json($res, $code);
    }

    public function storePermintaanRadiologi(StorePermintaanRadiologiRequest $request)
    {
        $res = $this->radiologiService->simpanPermintaan($request->all());
        $code = $res['code'] ?? 200;
        unset($res['code']);

        return response()->json($res, $code);
    }

    public function destroyRadiologi(Request $request)
    {
        $res = $this->radiologiService->hapus($request->noorder, $request->kd_jenis_prw);
        $code = $res['code'] ?? 200;
        unset($res['code']);

        return response()->json($res, $code);
    }

    /**
     * Fragmen tabel riwayat saja, untuk reload setelah simpan/hapus tanpa
     * memuat ulang form tab (Tom Select & isian form tetap).
     */
    public function getTable(string $tabel, string $no_rawat)
    {
        $no_rawat = str_replace('-', '/', $no_rawat);
        $currentUserNip = Auth::user()->decrypted_id ?? '';

        return match ($tabel) {
            'soap'      => view('ranap.tabs.partials.soap_table', [
                'riwayatSoap' => $this->soapService->getRiwayatSoap($no_rawat), 'currentUserNip' => $currentUserNip,
            ]),
            'ttv'       => view('ranap.tabs.partials.ttv_table', [
                'riwayatTtv' => $this->vitalService->getRiwayatTtv($no_rawat), 'currentUserNip' => $currentUserNip,
            ]),
            'resep'     => view('ranap.tabs.partials.resep_table', ['daftarResep' => $this->resepService->resepKunjungan($no_rawat)]),
            'lab'       => view('ranap.tabs.partials.lab_table', ['riwayatOrder' => $this->orderKunjungan(PermintaanLab::class, $no_rawat)]),
            'radiologi' => view('ranap.tabs.partials.radiologi_table', ['riwayatOrder' => $this->orderKunjungan(PermintaanRadiologi::class, $no_rawat)]),
        };
    }

    /**
     * Semua permintaan kunjungan, terbaru di atas: rawat inap berhari-hari, jadi "hari ini" menyembunyikan
     * permintaan kemarin yang belum diproses.
     *
     * @param class-string<PermintaanLab|PermintaanRadiologi> $model
     */
    private function orderKunjungan(string $model, string $no_rawat)
    {
        return $model::with(['pemeriksaan.jenisPerawatan'])
            ->where('no_rawat', $no_rawat)
            ->orderByDesc('tgl_permintaan')->orderByDesc('jam_permintaan')
            ->get();
    }
}
