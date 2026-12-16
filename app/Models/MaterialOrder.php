<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaterialOrder extends Model
{
    protected $fillable = [
        'code',
        'item_id',
        'supplier',
        'quantity',
        'received_qty',
        'expected_date',
        'status',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'received_qty' => 'integer',
        'expected_date' => 'date',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function remainingQty(): int
    {
        return max(0, $this->quantity - $this->received_qty);
    }
}
