<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Item extends Model
{
    protected $fillable = [
        'sku',
        'name',
        'location',
        'stock_qty',
        'min_stock',
        'unit_cost',
        'supplier',
    ];

    protected $casts = [
        'stock_qty' => 'integer',
        'min_stock' => 'integer',
        'unit_cost' => 'decimal:2',
    ];

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class);
    }

    public function bom(): HasOne
    {
        return $this->hasOne(Bom::class);
    }

    /**
     * BOM lines of this item's own BOM (empty for parts with no BOM).
     */
    public function bomItems(): HasManyThrough
    {
        return $this->hasManyThrough(BomItem::class, Bom::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function materialOrders(): HasMany
    {
        return $this->hasMany(MaterialOrder::class);
    }

    /**
     * Quantity reserved by open sales orders for this item:
     * the unshipped remainder of every pending / partially_shipped order.
     */
    public function reservedQty(): int
    {
        return (int) $this->orders()
            ->whereIn('status', ['pending', 'partially_shipped'])
            ->sum(DB::raw('quantity - shipped_qty'));
    }

    /**
     * Stock not already promised to open sales orders.
     */
    public function availableQty(): int
    {
        return $this->stock_qty - $this->reservedQty();
    }

    /**
     * OK when stock is above the minimum, Low when at/below minimum
     * but still positive, Out when stock is zero or negative.
     */
    public function status(): string
    {
        if ($this->stock_qty <= 0) {
            return 'Out';
        }

        if ($this->stock_qty <= $this->min_stock) {
            return 'Low';
        }

        return 'OK';
    }
}
