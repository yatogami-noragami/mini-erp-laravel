<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BomItem extends Model
{
    protected $fillable = [
        'bom_id',
        'part_item_id',
        'qty_per_unit',
    ];

    protected $casts = [
        'qty_per_unit' => 'decimal:2',
    ];

    public function bom(): BelongsTo
    {
        return $this->belongsTo(Bom::class);
    }

    public function partItem(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'part_item_id');
    }

    /**
     * Alias for partItem(), for callers that think in terms of "item".
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'part_item_id');
    }
}
