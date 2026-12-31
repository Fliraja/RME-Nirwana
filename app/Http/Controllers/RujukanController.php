<?php

namespace App\Http\Controllers;

use App\Http\Requests\Rujukan\StoreRujukanEksternalRequest;
use App\Http\Requests\Rujukan\StoreRujukanInternalRequest;
use App\Services\Rujukan\RujukanService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class RujukanController extends Controller
{
    public function __construct(private RujukanService $service) {}

    public function panel(\Illuminate\Http\Request $request, string $no_rawat)
    {
        $noRawat = str_replace('-', '/', $no_rawat);
        abort_unless(DB::table('reg_periksa')->where('no_rawat', $noRawat)->exists(), 404);

        $bagian = in_array($request->query('bagian'), ['internal', 'eksternal', 'semua'], true)
            ? $request->query('bagian')
            : 'semua';

        return view('partials.rujukan_panel', $this->service->dataPanel($noRawat, $this->kdDokterLogin()) + [
            'bagian' => $bagian,
        ]);
    }

    public function storeInternal(StoreRujukanInternalRequest $request): JsonResponse
    {
        $kdDokter = $this->kdDokterLogin();
        if (!$kdDokter) {
            return response()->json(['message' => RujukanService::PESAN_TIDAK_BERHAK], 403);
        }

        try {
            $data = $request->validated();
            $id = !empty($data['id']) ? (int) $data['id'] : null;
            $baris = $this->service->simpanInternal($data['no_rawat'], $id, $data, $kdDokter);

            return response()->json([
                'status'  => 'ok',
                'message' => $id ? 'Rujukan internal diperbarui.' : 'Rujukan internal disimpan.',
                'id'      => $baris->id,
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }
    }

    public function destroyInternal(int $id): JsonResponse
    {
        $kdDokter = $this->kdDokterLogin();
        if (!$kdDokter) {
            return response()->json(['message' => RujukanService::PESAN_TIDAK_BERHAK], 403);
        }

        try {
            $this->service->hapusInternal($id, $kdDokter);

            return response()->json([
                'status'  => 'ok',
                'message' => 'Rujukan internal dihapus.',
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }
    }

    public function pdfInternal(int $id)
    {
        $data = $this->service->dataPdfInternal($id);
        abort_unless($data, 404);

        $namaFile = 'Rujukan_Internal_' . str_replace('/', '_', $data['reg']->no_rawat) . '_' . $data['rujukan']->kd_poli_tujuan . '.pdf';

        return Pdf::loadView('pdf.rujukan_internal_pdf', $data)
            ->setPaper('a4', 'portrait')
            ->stream($namaFile);
    }

    public function storeEksternal(StoreRujukanEksternalRequest $request): JsonResponse
    {
        $kdDokter = $this->kdDokterLogin();
        if (!$kdDokter) {
            return response()->json(['message' => RujukanService::PESAN_TIDAK_BERHAK], 403);
        }

        try {
            $data = $request->validated();
            $baris = $this->service->simpanEksternal($data['no_rawat'], $data, $kdDokter);

            return response()->json([
                'status'  => 'ok',
                'message' => 'Rujukan eksternal disimpan.',
                'id'      => $baris->id,
                'nama_rs' => $baris->nama_rs,
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }
    }

    public function destroyEksternal(string $no_rawat): JsonResponse
    {
        $kdDokter = $this->kdDokterLogin();
        if (!$kdDokter) {
            return response()->json(['message' => RujukanService::PESAN_TIDAK_BERHAK], 403);
        }

        $noRawat = str_replace('-', '/', $no_rawat);

        try {
            $this->service->hapusEksternal($noRawat, $kdDokter);

            return response()->json([
                'status'  => 'ok',
                'message' => 'Rujukan eksternal dihapus.',
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }
    }

    public function pdfEksternal(string $no_rawat)
    {
        $noRawat = str_replace('-', '/', $no_rawat);
        $data = $this->service->dataPdfEksternal($noRawat);
        abort_unless($data, 404);

        $namaFile = 'Rujukan_Eksternal_' . str_replace('/', '_', $noRawat) . '.pdf';

        return Pdf::loadView('pdf.rujukan_eksternal_pdf', $data)
            ->setPaper('a4', 'portrait')
            ->stream($namaFile);
    }

    private function kdDokterLogin(): ?string
    {
        if (session('role') !== 'user') {
            return null;
        }

        $id = trim((string) session('decrypted_id'));

        return $id !== '' ? $id : null;
    }
}
