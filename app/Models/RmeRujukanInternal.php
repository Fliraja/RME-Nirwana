<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RmeRujukanInternal extends Model
{
    protected $table = 'rme_rujukan_internal';

    public const CREATED_AT = 'dibuat_pada';
    public const UPDATED_AT = 'diubah_pada';

    protected $fillable = [
        'no_rawat',
        'kd_poli_tujuan',
        'kd_dokter',
        'diagnosa',
        'deskripsi',
        'terapi',
        'penunjang',
    ];

    protected $casts = [
        'dibuat_pada' => 'datetime',
        'diubah_pada' => 'datetime',
    ];

    public function poliTujuan(): BelongsTo
    {
        return $this->belongsTo(Poliklinik::class, 'kd_poli_tujuan', 'kd_poli');
    }

    public function dokter(): BelongsTo
    {
        return $this->belongsTo(Dokter::class, 'kd_dokter', 'kd_dokter');
    }
}
