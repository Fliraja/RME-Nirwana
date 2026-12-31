<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RalanController;
use App\Http\Controllers\ResepController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RadiologiController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaboratoriumController;
use App\Http\Controllers\DiagnosaProsedurController;
use App\Http\Controllers\KfrRalanController;
use App\Http\Controllers\GambarMataController;
use App\Http\Controllers\RujukanController;
use App\Http\Controllers\ResumeRalanController;

use App\Http\Controllers\RanapController;
use App\Http\Controllers\IgdAsesmenController;
use App\Http\Controllers\IgdController;
use App\Http\Controllers\IgdOrderController;

Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::middleware(['multi.auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    //IGD Routes
    Route::middleware('dokter.igd')->prefix('igd')->name('igd.')->group(function () {
        Route::get('/', [IgdController::class, 'index'])->name('index');
        Route::post('/order/lab', [IgdOrderController::class, 'simpanLab'])->name('order.lab');
        Route::delete('/order/lab/{noorder}', [IgdOrderController::class, 'hapusLab'])->name('order.lab.hapus');
        Route::post('/order/radiologi', [IgdOrderController::class, 'simpanRadiologi'])->name('order.radiologi');
        Route::delete('/order/radiologi/{noorder}', [IgdOrderController::class, 'hapusRadiologi'])->name('order.radiologi.hapus');
        Route::post('/order/resep/obat', [IgdOrderController::class, 'simpanObat'])->name('order.resep.obat');
        Route::post('/order/resep/racikan', [IgdOrderController::class, 'simpanRacikan'])->name('order.resep.racikan');
        Route::delete('/order/resep/{no_resep}/obat/{kode_brng}', [IgdOrderController::class, 'hapusObat'])->name('order.resep.obat.hapus');
        Route::delete('/order/resep/{no_resep}/racikan/{no_racik}', [IgdOrderController::class, 'hapusRacikan'])->name('order.resep.racikan.hapus');
        Route::post('/asesmen', [IgdAsesmenController::class, 'simpan'])->name('asesmen.simpan');
        Route::get('/{no_rawat}/order', [IgdOrderController::class, 'fragmen'])->where('no_rawat', '[0-9A-Za-z-]+')->name('order');
        Route::get('/{no_rawat}/asesmen', [IgdAsesmenController::class, 'fragmen'])->where('no_rawat', '[0-9A-Za-z-]+')->name('asesmen');
        Route::get('/{no_rawat}/asesmen/pdf', [IgdAsesmenController::class, 'pdf'])->where('no_rawat', '[0-9A-Za-z-]+')->name('asesmen.pdf');
        Route::get('/{no_rawat}/asesmen/referensi',[IgdAsesmenController::class, 'referensi'])->where('no_rawat', '[0-9A-Za-z-]+')->name('asesmen.referensi');
        Route::get('/{no_rawat}', [IgdController::class, 'pasien'])->where('no_rawat', '[0-9A-Za-z-]+')->name('pasien');
        Route::get('/{no_rawat}/riwayat', [IgdController::class, 'riwayat'])->where('no_rawat', '[0-9A-Za-z-]+')->name('riwayat');
    });

    //Ranap Routes
    Route::match(['GET', 'POST'], '/ranap', [RanapController::class, 'index'])->name('ranap.index');
    Route::get('/ranap/riwayat/{no_rkm_medis}', [RanapController::class, 'getRiwayatPasien'])->name('ranap.riwayat');
    Route::get('/ranap/soap/{no_rawat}', [RanapController::class, 'getSoapPasien'])->name('ranap.get-soap');
    Route::post('/ranap/soap/simpan', [RanapController::class, 'storeSoap'])->name('ranap.soap.simpan');
    Route::post('/ranap/soap/hapus', [RanapController::class, 'destroySoap'])->name('ranap.soap.hapus');
    Route::get('/ranap/get-vital-pasien/{no_rawat}', [RanapController::class, 'getVitalPasien'])->name('ranap.get-vital');
    Route::post('/ranap/store-vital', [RanapController::class, 'storeVital'])->name('ranap.store-vital');
    Route::post('/ranap/vital/hapus', [RanapController::class, 'destroyVital'])->name('ranap.vital.hapus');
    Route::get('/ranap/get-resep-pasien/{no_rawat}', [RanapController::class, 'getResepPasien'])->name('ranap.get-resep');
    Route::post('/ranap/store-resep-obat', [RanapController::class, 'storeResepObat'])->name('ranap.store-resep-obat');
    Route::post('/ranap/store-resep-racikan', [RanapController::class, 'storeResepRacikan'])->name('ranap.store-resep-racikan');
    Route::delete('/ranap/delete-resep-obat/{no_resep}/{kode_brng}', [RanapController::class, 'destroyResepObat'])->name('ranap.delete-resep-obat');
    Route::delete('/ranap/delete-resep-racikan/{no_resep}/{no_racik}', [RanapController::class, 'destroyResepRacikan'])->name('ranap.delete-resep-racikan');
    Route::get('/ranap/get-lab-pasien/{no_rawat}', [RanapController::class, 'getLabPasien'])->name('ranap.get-lab');
    Route::post('/ranap/store-permintaan-lab', [RanapController::class, 'storePermintaanLab'])->name('ranap.store-lab');
    Route::delete('/ranap/delete-lab/{noorder}/{kd_jenis_prw?}/{id_template?}', [RanapController::class, 'destroyLab'])->name('ranap.delete-lab');
    Route::get('/ranap/get-radiologi-pasien/{no_rawat}', [RanapController::class, 'getRadiologiPasien'])->name('ranap.get-radiologi');
    Route::post('/ranap/store-permintaan-radiologi', [RanapController::class, 'storePermintaanRadiologi'])->name('ranap.store-radiologi');
    Route::delete('/ranap/delete-radiologi/{noorder}/{kd_jenis_prw?}', [RanapController::class, 'destroyRadiologi'])->name('ranap.delete-radiologi');
    Route::get('/ranap/get-resume-pasien/{no_rawat}', [RanapController::class, 'getResumePasien'])->name('ranap.get-resume');
    Route::post('/ranap/store-resume-pasien', [RanapController::class, 'storeResumePasien'])->name('ranap.store-resume');
    Route::get('/ranap/resume/referensi/{no_rawat}', [RanapController::class, 'referensiResume'])->name('ranap.resume.referensi');
    Route::get('/ranap/resume/pdf/{no_rawat}', [RanapController::class, 'pdfResume'])->name('ranap.resume-pdf');
    Route::get('/ranap/table/{tabel}/{no_rawat}', [RanapController::class, 'getTable'])
        ->whereIn('tabel', ['soap', 'ttv', 'resep', 'lab', 'radiologi'])
        ->name('ranap.table');

    //Ralan Routes
    Route::match(['GET', 'POST'], '/ralan', [RalanController::class, 'index'])->name('ralan.index');
    Route::post('/ralan/tandai-perawat', [RalanController::class, 'tandaiPerawat'])->name('ralan.tandai-perawat');

    //Riwayat
    Route::get('/ralan/riwayat/{no_rkm_medis}', [RalanController::class, 'getRiwayatPasien'])->name('ralan.riwayat');

    //Pemeriksaan
    Route::get('/ralan/soap/{no_rawat}', [RalanController::class, 'getSoapPasien'])->name('ralan.get-soap');
    Route::post('/ralan/soap/simpan', [RalanController::class, 'storeSOAP'])->name('ralan.soap.simpan');
    Route::get('/ralan/get-vital-pasien/{no_rawat}', [RalanController::class, 'getVitalPasien'])->name('ralan.get-vital');
    Route::get('/ralan/table/{tabel}/{no_rawat}', [RalanController::class, 'getTable'])
        ->whereIn('tabel', ['soap', 'vital'])
        ->name('ralan.table');
    Route::post('/ralan/store-vital', [RalanController::class, 'storeVital'])->name('ralan.store-vital');

    //Resume medis
    Route::get('/ralan/resume/{no_rawat}', [ResumeRalanController::class, 'show'])->name('ralan.resume');
    Route::post('/ralan/resume/verifikasi', [ResumeRalanController::class, 'verifikasi'])->name('ralan.resume.verifikasi');
    Route::get('/ralan/resume/pdf/{no_rawat}', [ResumeRalanController::class, 'pdf'])->name('ralan.resume.pdf');

    //Formulir Rehab Medik (KFR), poli P003
    Route::get('/ralan/kfr/pdf/asesmen/{no_rawat}', [KfrRalanController::class, 'asesmenPdf'])->name('ralan.kfr.pdf.asesmen');
    Route::get('/ralan/kfr/pdf/uji-fungsi/{no_rawat}', [KfrRalanController::class, 'ujiFungsiPdf'])->name('ralan.kfr.pdf.uji');

    //Gambar Mata (khusus dokter mata terdaftar di config rme.gambar_mata.dokter)
    Route::middleware('dokter.mata')->prefix('ralan/gambar-mata')->name('ralan.gambar-mata.')->group(function () {
        Route::post('/', [GambarMataController::class, 'store'])->name('store');
        Route::get('/{no_rawat}', [GambarMataController::class, 'show'])->name('show');
        Route::get('/{no_rawat}/file', [GambarMataController::class, 'file'])->name('file');
        Route::get('/{no_rawat}/pdf', [GambarMataController::class, 'pdf'])->name('pdf');
    });

    //Resep Obat
    Route::get('/ralan/get-resep-pasien/{no_rawat}', [ResepController::class, 'getResepPasien'])->name('ralan.get-resep');
    Route::get('/ralan/get-resep-table/{no_rawat}', [ResepController::class, 'getResepTable'])->name('ralan.get-resep-table');
    Route::post('/ralan/store-resep-obat', [ResepController::class, 'storeResepObat'])->middleware('kunci.ranap')->name('ralan.store-resep-obat');
    Route::delete('/ralan/delete-resep-obat/{no_resep}/{kode_brng}', [ResepController::class, 'deleteResepObat'])->middleware('kunci.ranap')->name('ralan.delete-resep-obat');
    Route::get('/ralan/search-obat', [ResepController::class, 'getObat'])->name('ralan.search-obat');
    Route::post('/ralan/store-resep-racikan', [ResepController::class, 'storeResepRacikan'])->middleware('kunci.ranap')->name('ralan.store-resep-racikan');
    Route::get('/ralan/katalog-obat', [ResepController::class, 'katalogObat'])->name('ralan.katalog-obat');
    Route::post('/ralan/store-resep-ketikan', [ResepController::class, 'storeResepKetikan'])->middleware('kunci.ranap')->name('ralan.store-resep-ketikan');
    Route::delete('/ralan/delete-resep-racikan/{no_resep}/{no_racik}', [ResepController::class, 'deleteResepRacikan'])->middleware('kunci.ranap')->name('ralan.delete-resep-racikan');

    //Laboratorium
    Route::get('/ralan/get-lab-pasien/{no_rawat}', [LaboratoriumController::class, 'getLabPasien'])->name('ralan.get-lab-pasien');
    Route::get('/ralan/get-lab-table/{no_rawat}', [LaboratoriumController::class, 'getLabTable'])->name('ralan.get-lab-table');
    Route::get('/ralan/search-pemeriksaan-lab', [LaboratoriumController::class, 'getPemeriksaan'])->name('ralan.search-lab');
    Route::get('/ralan/get-templates-lab/{kd_jenis_prw}', [LaboratoriumController::class, 'getTemplates'])->name('ralan.get-templates-lab');
    Route::post('/ralan/store-permintaan-lab', [LaboratoriumController::class, 'storePermintaanLab'])->middleware('kunci.ranap')->name('ralan.store-lab');
    Route::delete('/ralan/delete-lab/{noorder}/{kd_jenis_prw?}/{id_template?}', [LaboratoriumController::class, 'destroyLab'])->middleware('kunci.ranap')->name('ralan.delete-lab');

    //Radiologi
    Route::get('/ralan/get-radiologi-pasien/{no_rawat}', [RadiologiController::class, 'getRadiologiPasien'])->name('ralan.get-radiologi-pasien');
    Route::get('/ralan/get-radiologi-table/{no_rawat}', [RadiologiController::class, 'getRadiologiTable'])->name('ralan.get-radiologi-table');
    Route::get('/ralan/search-pemeriksaan-radiologi', [RadiologiController::class, 'getPemeriksaanRadiologi'])->name('ralan.search-radiologi');
    Route::post('/ralan/store-permintaan-radiologi', [RadiologiController::class, 'storePermintaanRadiologi'])->middleware('kunci.ranap')->name('ralan.store-radiologi');
    Route::delete('/ralan/delete-radiologi/{noorder}/{kd_jenis_prw?}', [RadiologiController::class, 'destroyRadiologi'])->middleware('kunci.ranap')->name('ralan.delete-radiologi');

    //Pencarian ICD (dipakai resume ranap)
    Route::get('/ralan/search-icd10', [DiagnosaProsedurController::class, 'searchIcd10'])->name('ralan.search-icd10');
    Route::get('/ralan/search-icd9', [DiagnosaProsedurController::class, 'searchIcd9'])->name('ralan.search-icd9');

    //Rujukan Internal & Eksternal (bersama Ralan dan Ranap)
    Route::prefix('rujukan')->name('rujukan.')->group(function () {
        Route::get('/{no_rawat}/panel', [RujukanController::class, 'panel'])->name('panel');
        Route::post('/internal', [RujukanController::class, 'storeInternal'])->name('internal.store');
        Route::delete('/internal/{id}', [RujukanController::class, 'destroyInternal'])->whereNumber('id')->name('internal.destroy');
        Route::get('/internal/{id}/pdf', [RujukanController::class, 'pdfInternal'])->whereNumber('id')->name('internal.pdf');
        Route::post('/eksternal', [RujukanController::class, 'storeEksternal'])->name('eksternal.store');
        Route::delete('/eksternal/{no_rawat}', [RujukanController::class, 'destroyEksternal'])->name('eksternal.destroy');
        Route::get('/eksternal/{no_rawat}/pdf', [RujukanController::class, 'pdfEksternal'])->name('eksternal.pdf');
    });

    //Report Routes
    Route::get('/report/soap', [ReportController::class, 'indexSoap'])->name('report.soap-index');
    Route::get('/report/soap-pdf', [ReportController::class, 'pdfSoap'])->name('report.soap-pdf');
    Route::get('/report/vitalsign', [ReportController::class, 'indexVitalSign'])->name('report.vitalsign-index');
    Route::get('/report/vitalsign-pdf', [ReportController::class, 'pdfVitalSign'])->name('report.vitalsign-pdf');
    Route::get('/report/lab', [ReportController::class, 'indexLab'])->name('report.lab-index');
    Route::get('/report/lab-pdf', [ReportController::class, 'pdfLab'])->name('report.lab-pdf');
    Route::get('/report/radiologi', [ReportController::class, 'indexRadiologi'])->name('report.radiologi-index');
    Route::get('/report/radiologi-pdf', [ReportController::class, 'pdfRadiologi'])->name('report.radiologi-pdf');
    Route::get('/report/resep', [ReportController::class, 'indexResep'])->name('report.resep-index');
    Route::get('/report/resep-pdf', [ReportController::class, 'pdfResep'])->name('report.resep-pdf');
    Route::get('/report/riwayat-pdf/{no_rkm_medis}', [ReportController::class, 'pdfRiwayat'])->name('report.riwayat-pdf');
});
