<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RmeRujukanEksternal extends Model
{
    protected $table = 'rme_rujukan_eksternal';

    public const CREATED_AT = 'dibuat_pada';
    public const UPDATED_AT = 'diubah_pada';

    protected $fillable = [
        'no_rawat',
        'tanggal_rujukan',
        'nama_rs',
        'poli_tujuan',
        'dokter_tujuan',
        'kd_dokter',
        'diagnosa',
        'deskripsi',
        'terapi',
        'penunjang',
    ];

    protected $casts = [
        'tanggal_rujukan' => 'date:Y-m-d',
        'dibuat_pada'     => 'datetime',
        'diubah_pada'     => 'datetime',
    ];

    public function dokter(): BelongsTo
    {
        return $this->belongsTo(Dokter::class, 'kd_dokter', 'kd_dokter');
    }
}
