<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class WorkOrder extends Model
{
    protected $fillable = [
        'code',
        'item_id',
        'quantity',
        'status',
        'good_qty',
        'defective_qty',
        'issued_qty',
        'due_date',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'good_qty' => 'integer',
        'defective_qty' => 'integer',
        'issued_qty' => 'integer',
        'due_date' => 'date',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /**
     * The BOM of the finished item this work order produces.
     */
    public function bom(): HasOneThrough
    {
        return $this->hasOneThrough(Bom::class, Item::class, 'id', 'item_id', 'item_id', 'id');
    }
}
