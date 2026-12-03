<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Satu versi isi berkas PDF final yang pernah dicetak; token = kode di bawah QR. */
class RmeDokumen extends Model
{
    protected $table = 'rme_dokumen';
    protected $primaryKey = 'token';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'ditandai_pada' => 'datetime',
            'dicetak_pada'  => 'datetime',
        ];
    }
}
