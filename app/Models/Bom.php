<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bom extends Model
{
    protected $fillable = [
        'item_id',
        'unit_cost',
    ];

    protected $casts = [
        'unit_cost' => 'decimal:2',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function bomItems(): HasMany
    {
        return $this->hasMany(BomItem::class);
    }

    /**
     * The part items in this BOM, with qty_per_unit on the pivot.
     */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'bom_items', 'bom_id', 'part_item_id')
            ->withPivot('qty_per_unit')
            ->withTimestamps();
    }
}
