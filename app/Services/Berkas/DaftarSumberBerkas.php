<?php

namespace App\Services\Berkas;

use InvalidArgumentException;

class DaftarSumberBerkas
{
    /** @var array<string, SumberBerkas> */
    private array $sumber = [];

    /** @param iterable<SumberBerkas> $sumber */
    public function __construct(iterable $sumber)
    {
        foreach ($sumber as $s) {
            $this->sumber[$s->jenis()] = $s;
        }
    }

    public function untuk(string $jenis): SumberBerkas
    {
        return $this->sumber[$jenis] ?? throw new InvalidArgumentException("Jenis berkas tidak dikenal: {$jenis}");
    }
}
