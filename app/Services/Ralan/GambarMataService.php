<?php

namespace App\Services\Ralan;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Penyimpanan dan penggabungan gambar mata per kunjungan (tabel gambar_mata, disk local/private).
 * File lama tidak pernah dihapus saat edit karena merupakan bagian dari rekam medis.
 */
class GambarMataService
{
    public const LEBAR = 800;
    public const TINGGI = 500;
    private const POLA_PATH = '#^uploads/gambar_mata/mata_[A-Za-z0-9_]+\.png$#';

    public function cari(string $noRawat): ?object
    {
        return DB::table('gambar_mata')->where('no_rawat', $noRawat)->first();
    }

    public function simpan(string $noRawat, UploadedFile $png, string $keterangan, bool $template, string $kdDokter): object
    {
        $disk = Storage::disk('local');
        $path = $this->buatPath($noRawat, $disk);

        $isi = file_get_contents($png->getRealPath());
        $disk->put($path, $isi);

        try {
            DB::table('gambar_mata')->updateOrInsert(
                ['no_rawat' => $noRawat],
                [
                    'tanggal_waktu' => now()->format('Y-m-d H:i:s'),
                    'kd_dokter'     => $kdDokter,
                    'data_gambar'   => $path,
                    'keterangan'    => $keterangan,
                    'template'      => $template ? 1 : 0,
                ]
            );
        } catch (Throwable $e) {
            $disk->delete($path);
            throw $e;
        }

        return $this->cari($noRawat);
    }

    public function bacaCoretan(object $baris): ?string
    {
        $path = (string) ($baris->data_gambar ?? '');
        if (!preg_match(self::POLA_PATH, $path)) {
            return null;
        }

        $disk = Storage::disk('local');
        if (!$disk->exists($path)) {
            return null;
        }

        return $disk->get($path);
    }

    public function gabung(object $baris): ?string
    {
        $coretan = $this->bacaCoretan($baris);
        if ($coretan === null) {
            return null;
        }

        $kanvas = imagecreatetruecolor(self::LEBAR, self::TINGGI);
        $putih = imagecolorallocate($kanvas, 255, 255, 255);
        imagefilledrectangle($kanvas, 0, 0, self::LEBAR, self::TINGGI, $putih);
        imagealphablending($kanvas, true);

        if ((int) ($baris->template ?? 0) === 1) {
            $this->tempelTemplate($kanvas);
        }

        $imgCoretan = @imagecreatefromstring($coretan);
        if ($imgCoretan === false) {
            imagedestroy($kanvas);

            return null;
        }

        imagealphablending($imgCoretan, true);
        imagecopyresampled(
            $kanvas,
            $imgCoretan,
            0,
            0,
            0,
            0,
            self::LEBAR,
            self::TINGGI,
            imagesx($imgCoretan),
            imagesy($imgCoretan)
        );
        imagedestroy($imgCoretan);

        ob_start();
        imagepng($kanvas);
        $hasil = ob_get_clean();
        imagedestroy($kanvas);

        return is_string($hasil) ? $hasil : null;
    }

    private function buatPath(string $noRawat, $disk): string
    {
        $dasar = 'uploads/gambar_mata/mata_' . preg_replace('/[^A-Za-z0-9_]/', '_', $noRawat) . '_' . now()->format('YmdHis');
        $path = $dasar . '.png';
        $urut = 1;

        while ($disk->exists($path)) {
            $path = $dasar . '_' . $urut . '.png';
            $urut++;
        }

        return $path;
    }

    private function tempelTemplate($kanvas): void
    {
        $fileTemplate = public_path('img/eye_template.jpg');
        if (!is_file($fileTemplate)) {
            return;
        }

        $sumber = @imagecreatefromjpeg($fileTemplate);
        if ($sumber === false) {
            return;
        }

        $skala = imagecreatetruecolor(self::LEBAR, self::TINGGI);
        imagecopyresampled(
            $skala,
            $sumber,
            0,
            0,
            0,
            0,
            self::LEBAR,
            self::TINGGI,
            imagesx($sumber),
            imagesy($sumber)
        );
        imagecopymerge($kanvas, $skala, 0, 0, 0, 0, self::LEBAR, self::TINGGI, 30);

        imagedestroy($skala);
        imagedestroy($sumber);
    }
}
