<?php

namespace App\Services\Berkas;

use Carbon\Carbon;

/**
 * Satu jenis berkas PDF yang diberi QR. Dipakai saat cetak (membuat token) dan saat dipindai
 * (menghitung status), jadi keduanya selalu membaca keadaan dengan cara yang sama.
 */
interface SumberBerkas
{
    /** Kunci jenis di rme_dokumen, mis. "resume_ralan". */
    public function jenis(): string;

    public function nama(): string;

    /** Tindakan dokter yang membuat berkas final, mis. "Diverifikasi dokter". */
    public function labelTanda(): string;

    /** null = berkas tidak ada (belum pernah dibuat atau sudah dihapus). */
    public function keadaan(string $noRawat): ?KeadaanBerkas;

    /** @return array{mulai: ?Carbon, akhir: ?Carbon, unit: string} */
    public function pelayanan(string $noRawat): array;
}
