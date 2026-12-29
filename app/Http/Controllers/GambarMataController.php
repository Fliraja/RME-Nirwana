<?php

namespace App\Http\Controllers;

use App\Http\Requests\Ralan\StoreGambarMataRequest;
use App\Services\Ralan\GambarMataService;
use App\Support\TanggalLahir;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class GambarMataController extends Controller
{
    public function __construct(private GambarMataService $service) {}

    public function show(string $no_rawat): JsonResponse
    {
        $noRawat = str_replace('-', '/', $no_rawat);
        $reg = $this->dataKunjungan($noRawat);
        abort_unless($reg, 404);

        $baris = $this->service->cari($noRawat);
        $safe = str_replace('/', '-', $noRawat);
        $versi = $baris ? (strtotime((string) $baris->tanggal_waktu) ?: time()) : null;

        return response()->json([
            'ada'         => $baris !== null,
            'no_rawat'    => $noRawat,
            'keterangan'  => $baris ? (string) ($baris->keterangan ?? '') : '',
            'template'    => $baris ? ((int) $baris->template === 1) : false,
            'pasien'      => [
                'nama'      => (string) $reg->nm_pasien,
                'no_rm'     => (string) $reg->no_rkm_medis,
                'tgl_lahir' => TanggalLahir::format($reg->tgl_lahir) ?: '-',
            ],
            'url_coretan' => $baris ? route('ralan.gambar-mata.file', ['no_rawat' => $safe, 'mode' => 'coretan', 'v' => $versi]) : null,
            'url_gabung'  => $baris ? route('ralan.gambar-mata.file', ['no_rawat' => $safe, 'mode' => 'gabung', 'v' => $versi]) : null,
            'url_pdf'     => $baris ? route('ralan.gambar-mata.pdf', ['no_rawat' => $safe]) : null,
        ]);
    }

    public function file(Request $request, string $no_rawat): Response
    {
        $noRawat = str_replace('-', '/', $no_rawat);
        $baris = $this->service->cari($noRawat);
        abort_unless($baris, 404);

        $mode = $request->query('mode', 'gabung');
        $bytes = $mode === 'coretan'
            ? $this->service->bacaCoretan($baris)
            : $this->service->gabung($baris);

        abort_if($bytes === null, 404);

        return response($bytes, 200, [
            'Content-Type'  => 'image/png',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function store(StoreGambarMataRequest $request): JsonResponse
    {
        $noRawat = (string) $request->input('no_rawat');
        $kdDokter = (string) session('decrypted_id');

        $pemeriksa = DB::table('reg_periksa')->where('no_rawat', $noRawat)->value('kd_dokter');
        if ($pemeriksa !== $kdDokter) {
            return response()->json([
                'message' => 'Gambar mata kunjungan ini hanya bisa disimpan dokter pemeriksanya.',
            ], 403);
        }

        $baris = $this->service->simpan(
            $noRawat,
            $request->file('gambar'),
            (string) ($request->input('keterangan') ?? ''),
            $request->boolean('template'),
            $kdDokter
        );

        $safe = str_replace('/', '-', $noRawat);
        $versi = strtotime((string) $baris->tanggal_waktu) ?: time();

        return response()->json([
            'status'      => 'ok',
            'message'     => 'Gambar mata berhasil disimpan.',
            'ada'         => true,
            'url_coretan' => route('ralan.gambar-mata.file', ['no_rawat' => $safe, 'mode' => 'coretan', 'v' => $versi]),
            'url_gabung'  => route('ralan.gambar-mata.file', ['no_rawat' => $safe, 'mode' => 'gabung', 'v' => $versi]),
            'url_pdf'     => route('ralan.gambar-mata.pdf', ['no_rawat' => $safe]),
        ]);
    }

    public function pdf(string $no_rawat): Response
    {
        $noRawat = str_replace('-', '/', $no_rawat);
        $baris = $this->service->cari($noRawat);
        $reg = $this->dataKunjungan($noRawat);
        abort_unless($baris && $reg, 404);

        $bytes = $this->service->gabung($baris);
        abort_if($bytes === null, 404);

        $dokterGambar = DB::table('dokter')->where('kd_dokter', $baris->kd_dokter)->value('nm_dokter');

        $pdf = Pdf::loadView('ralan.pdf.gambar_mata_pdf', [
            'namaPasien'   => (string) $reg->nm_pasien,
            'noRm'         => (string) $reg->no_rkm_medis,
            'tglLahir'     => TanggalLahir::format($reg->tgl_lahir) ?: '-',
            'noRawat'      => $noRawat,
            'tglPelayanan' => TanggalLahir::format($reg->tgl_registrasi) ?: '-',
            'namaDokter'   => (string) ($dokterGambar ?: $reg->nm_dokter ?: '-'),
            'gambarUri'    => 'data:image/png;base64,' . base64_encode($bytes),
            'keterangan'   => trim((string) ($baris->keterangan ?? '')) !== '' ? trim((string) $baris->keterangan) : '-',
            'tglCetak'     => Carbon::now()->format('d/m/Y H.i'),
        ])->setPaper('a4', 'portrait');

        $namaFile = 'Gambar_Mata_' . str_replace('/', '_', $noRawat) . '.pdf';

        return $pdf->stream($namaFile);
    }

    private function dataKunjungan(string $noRawat): ?object
    {
        return DB::table('reg_periksa as r')
            ->join('pasien as p', 'p.no_rkm_medis', '=', 'r.no_rkm_medis')
            ->leftJoin('dokter as d', 'd.kd_dokter', '=', 'r.kd_dokter')
            ->where('r.no_rawat', $noRawat)
            ->first([
                'r.no_rawat',
                'r.tgl_registrasi',
                'r.kd_dokter',
                'r.no_rkm_medis',
                'p.nm_pasien',
                'p.tgl_lahir',
                'd.nm_dokter',
            ]);
    }
}
