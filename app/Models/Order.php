<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    protected $fillable = [
        'code',
        'customer',
        'item_id',
        'quantity',
        'unit_price',
        'shipped_qty',
        'status',
        'due_date',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'shipped_qty' => 'integer',
        'due_date' => 'date',
    ];

    protected $appends = ['amount'];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /**
     * Total order value: quantity * unit_price.
     */
    protected function amount(): Attribute
    {
        return Attribute::make(
            get: fn () => round((float) $this->quantity * (float) $this->unit_price, 2),
        );
    }

    public function remainingQty(): int
    {
        return max(0, $this->quantity - $this->shipped_qty);
    }

    /**
     * This order's own unshipped quantity, while it is still open.
     * Shipped orders reserve nothing.
     */
    public function reservedQty(): int
    {
        return in_array($this->status, ['pending', 'partially_shipped'], true)
            ? $this->remainingQty()
            : 0;
    }
}
