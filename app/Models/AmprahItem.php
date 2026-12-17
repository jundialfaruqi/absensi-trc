<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AmprahItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'amprah_id',
        'personnel_id',
        'nama',
        'nik',
        'jabatan',
        'opd_nama',
        'bulan_count',
        'harga_satuan',
        'jumlah',
        'pajak_persen',
        'jumlah_pajak',
        'total',
        'detail_bulan',
    ];

    protected $casts = [
        'bulan_count' => 'integer',
        'harga_satuan' => 'float',
        'jumlah' => 'float',
        'pajak_persen' => 'float',
        'jumlah_pajak' => 'float',
        'total' => 'float',
        'detail_bulan' => 'array',
    ];

    public function amprah(): BelongsTo
    {
        return $this->belongsTo(Amprah::class);
    }

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }
}
