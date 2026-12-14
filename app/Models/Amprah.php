<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Amprah extends Model
{
    use HasFactory;

    protected $fillable = [
        'judul',
        'kegiatan',
        'sub_kegiatan',
        'no_rekening_belanja',
        'acara',
        'bulan_label',
        'start_month',
        'end_month',
        'opd_id',
        'harga_satuan',
        'pajak_persen',
        'min_persen_kehadiran',
        'cutoff_date',
        'total_personnels',
        'grand_total_jumlah',
        'grand_total_pajak',
        'grand_total_bersih',
        'created_by_user_id',
    ];

    protected $casts = [
        'start_month' => 'date',
        'end_month' => 'date',
        'harga_satuan' => 'float',
        'pajak_persen' => 'float',
        'min_persen_kehadiran' => 'float',
        'cutoff_date' => 'date',
        'grand_total_jumlah' => 'float',
        'grand_total_pajak' => 'float',
        'grand_total_bersih' => 'float',
    ];

    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(AmprahItem::class);
    }

    /**
     * Return only items with a positive amount to be shown in detail view and Excel export.
     */
    public function printableItems(): Collection
    {
        $this->loadMissing('items');

        return $this->items
            ->filter(fn (AmprahItem $item) => (float) $item->jumlah > 0)
            ->values();
    }
}
