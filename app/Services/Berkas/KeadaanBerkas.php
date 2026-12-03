<?php

namespace App\Services\Berkas;

use Carbon\Carbon;

/** Keadaan satu berkas PDF saat ini: sudah final (ditandai dokter) atau belum, dan sidik isinya. */
final class KeadaanBerkas
{
    public function __construct(
        public readonly bool $final,
        public readonly string $sidik,
        public readonly ?string $kdDokter,
        public readonly ?Carbon $ditandaiPada,
    ) {}

    /** @param array<int|string, mixed> $nilai */
    public static function sidikDari(array $nilai): string
    {
        return sha1(implode("\x1f", array_map(fn ($v) => (string) $v, $nilai)));
    }
}
