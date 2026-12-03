<?php

namespace App\Support;

use Endroid\QrCode\Color\Color;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use GdImage;
use RuntimeException;

/**
 * QR berlogo RS untuk PDF. Salinan cara QrCodeService::generate di aplikasi TTE supaya QR berkas RME
 * dan QR surat TTE tampil sama. ECC High: logo di tengah menutup sebagian modul tanpa membuat QR gagal dibaca.
 */
final class GambarQr
{
    private const LEBAR_LOGO = 70;
    private const PADDING_LOGO = 12;
    private const RADIUS_KOTAK = 12;

    public static function pngDataUri(string $isi): string
    {
        return 'data:image/png;base64,' . base64_encode(self::png($isi));
    }

    private static function png(string $isi): string
    {
        $hasil = (new PngWriter())->write(new QrCode(
            data: $isi,
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            backgroundColor: new Color(255, 255, 255),
        ));

        $gambar = imagecreatefromstring($hasil->getString());
        $sumberLogo = imagecreatefromstring((string) file_get_contents(public_path('img/qr-logo.png')));
        if ($gambar === false || $sumberLogo === false) {
            throw new RuntimeException('Gagal membuat gambar QR berlogo.');
        }

        $lebarAsli = imagesx($sumberLogo);
        $tinggiAsli = imagesy($sumberLogo);
        $tinggiLogo = (int) round(self::LEBAR_LOGO * $tinggiAsli / $lebarAsli);

        $logo = self::kanvasTransparan(self::LEBAR_LOGO, $tinggiLogo);
        imagecopyresampled($logo, $sumberLogo, 0, 0, 0, 0, self::LEBAR_LOGO, $tinggiLogo, $lebarAsli, $tinggiAsli);
        imagedestroy($sumberLogo);

        $lebarKotak = self::LEBAR_LOGO + self::PADDING_LOGO * 2;
        $tinggiKotak = $tinggiLogo + self::PADDING_LOGO * 2;
        $x = intdiv(imagesx($gambar) - $lebarKotak, 2);
        $y = intdiv(imagesy($gambar) - $tinggiKotak, 2);

        $kotak = self::kotakBulat($lebarKotak, $tinggiKotak, self::RADIUS_KOTAK);
        imagealphablending($gambar, true);
        imagesavealpha($gambar, true);
        imagecopy($gambar, $kotak, $x, $y, 0, 0, $lebarKotak, $tinggiKotak);
        imagecopy($gambar, $logo, $x + self::PADDING_LOGO, $y + self::PADDING_LOGO, 0, 0, self::LEBAR_LOGO, $tinggiLogo);
        imagedestroy($kotak);
        imagedestroy($logo);

        ob_start();
        imagepng($gambar);
        imagedestroy($gambar);

        return (string) ob_get_clean();
    }

    /** Kotak putih bersudut bulat; digambar 4x lalu diperkecil supaya sudutnya halus. */
    private static function kotakBulat(int $lebar, int $tinggi, int $radius, int $skala = 4): GdImage
    {
        $radius = min($radius, intdiv($lebar, 2), intdiv($tinggi, 2));
        [$lb, $tb, $rb] = [$lebar * $skala, $tinggi * $skala, $radius * $skala];

        $besar = self::kanvasTransparan($lb, $tb);
        $putih = imagecolorallocatealpha($besar, 255, 255, 255, 0);
        imagefilledrectangle($besar, $rb, 0, $lb - $rb - 1, $tb - 1, $putih);
        imagefilledrectangle($besar, 0, $rb, $lb - 1, $tb - $rb - 1, $putih);
        foreach ([[$rb, $rb], [$lb - $rb - 1, $rb], [$rb, $tb - $rb - 1], [$lb - $rb - 1, $tb - $rb - 1]] as [$cx, $cy]) {
            imagefilledellipse($besar, $cx, $cy, $rb * 2, $rb * 2, $putih);
        }

        $kecil = self::kanvasTransparan($lebar, $tinggi);
        imagecopyresampled($kecil, $besar, 0, 0, 0, 0, $lebar, $tinggi, $lb, $tb);
        imagedestroy($besar);

        return $kecil;
    }

    private static function kanvasTransparan(int $lebar, int $tinggi): GdImage
    {
        $kanvas = imagecreatetruecolor($lebar, $tinggi);
        imagealphablending($kanvas, false);
        imagesavealpha($kanvas, true);
        imagefill($kanvas, 0, 0, imagecolorallocatealpha($kanvas, 0, 0, 0, 127));

        return $kanvas;
    }
}
