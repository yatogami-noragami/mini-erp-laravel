<?php

namespace App\Services;

use App\Models\BomItem;
use App\Models\Item;
use App\Models\MaterialOrder;
use App\Models\Order;
use App\Models\StockMovement;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class StockService
{
    /**
     * Ledger convention: stock_movements.qty is signed to match direction
     * (in = positive, out = negative).
     */

    /**
     * BOM parts that cannot be covered for the not-yet-issued units of
     * a work order: (good + defective - issued_qty) units.
     *
     * Availability is the part's availableQty() (on-hand stock minus
     * quantities reserved by open sales orders for that part).
     *
     * Returns only the parts that are short, each as
     * ['item' => Item, 'need' => int, 'available' => int, 'short' => int].
     * Returns an empty array when nothing is short (including when the
     * work order has no BOM or all units are already issued).
     */
    public static function shortagesFor(WorkOrder $wo, int $good, int $defective): array
    {
        $units = $good + $defective - $wo->issued_qty;

        if ($units <= 0) {
            return [];
        }

        $bom = $wo->item->bom;

        if ($bom === null) {
            return [];
        }

        $shortages = [];

        foreach ($bom->bomItems()->with('partItem')->get() as $bomItem) {
            /** @var BomItem $bomItem */
            $part = $bomItem->partItem;
            $need = (int) round((float) $bomItem->qty_per_unit * $units);
            // Materials earmarked for other STARTED work orders are not
            // free: subtract what their remaining units still need of
            // this part. Pending work orders allocate nothing yet.
            $allocated = 0;
            foreach (WorkOrder::where('status', 'in_progress')
                ->where('id', '!=', $wo->id)
                ->with('item.bom.bomItems')
                ->get() as $other) {
                $remaining = $other->quantity - $other->issued_qty;
                if ($remaining <= 0 || $other->item->bom === null) {
                    continue;
                }
                foreach ($other->item->bom->bomItems as $otherLine) {
                    if ((int) $otherLine->part_item_id === (int) $part->id) {
                        $allocated += (int) round((float) $otherLine->qty_per_unit * $remaining);
                    }
                }
            }
            $available = $part->availableQty() - $allocated;
            $short = $need - $available;

            if ($short > 0) {
                $shortages[] = [
                    'item' => $part,
                    'need' => $need,
                    'available' => $available,
                    'short' => $short,
                ];
            }
        }

        return $shortages;
    }

    /**
     * Move a pending work order to in_progress. No stock changes:
     * materials are deducted when the order is completed.
     *
     * @throws InvalidArgumentException when the work order is not pending.
     */
    public static function startWorkOrder(WorkOrder $wo): WorkOrder
    {
        if ($wo->status !== 'pending') {
            throw new InvalidArgumentException(
                "Work order {$wo->code} cannot be started because its status is '{$wo->status}'; only a pending work order can be started."
            );
        }

        return DB::transaction(function () use ($wo) {
            $wo->status = 'in_progress';
            $wo->save();

            return $wo->fresh();
        });
    }

    /**
     * Complete a work order.
     *
     * - good + defective must equal the ordered quantity.
     * - Every BOM part must cover (good + defective - issued_qty) units;
     *   otherwise an InvalidArgumentException lists the shortages.
     * - BOM parts are deducted for the not-yet-issued units only.
     * - Good units are added to the finished item's stock; defective
     *   units consume materials but add no finished stock.
     * - issued_qty becomes good + defective and status becomes completed.
     * - One stock movement is written for every stock change.
     *
     * @throws InvalidArgumentException on bad counts or material shortage.
     */
    public static function completeWorkOrder(WorkOrder $wo, int $good, int $defective): WorkOrder
    {
        if ($wo->status === 'completed') {
            throw new InvalidArgumentException(
                "Work order {$wo->code} is already completed."
            );
        }

        if ($good < 0 || $defective < 0) {
            throw new InvalidArgumentException(
                "Work order {$wo->code}: good and defective quantities cannot be negative (good={$good}, defective={$defective})."
            );
        }

        if ($good + $defective !== $wo->quantity) {
            throw new InvalidArgumentException(
                "Work order {$wo->code}: good ({$good}) + defective ({$defective}) must equal the ordered quantity ({$wo->quantity})."
            );
        }

        if ($good + $defective < $wo->issued_qty) {
            throw new InvalidArgumentException(
                "Work order {$wo->code}: good + defective ({$good}+{$defective}) is less than the already-issued quantity ({$wo->issued_qty})."
            );
        }

        $shortages = self::shortagesFor($wo, $good, $defective);

        if ($shortages !== []) {
            $parts = array_map(
                fn (array $s) => "{$s['item']->sku} (need {$s['need']}, available {$s['available']}, short {$s['short']})",
                $shortages
            );

            throw new InvalidArgumentException(
                "Work order {$wo->code} cannot be completed: insufficient materials: " . implode('; ', $parts) . '.'
            );
        }

        return DB::transaction(function () use ($wo, $good, $defective) {
            $units = $good + $defective - $wo->issued_qty;
            $bom = $wo->item->bom;

            if ($bom !== null && $units > 0) {
                foreach ($bom->bomItems()->with('partItem')->get() as $bomItem) {
                    $part = $bomItem->partItem;
                    $need = (int) round((float) $bomItem->qty_per_unit * $units);

                    if ($need <= 0) {
                        continue;
                    }

                    $lockedPart = Item::where('id', $part->id)->lockForUpdate()->firstOrFail();

                    if ($lockedPart->stock_qty < $need) {
                        throw new InvalidArgumentException(
                            "Work order {$wo->code}: insufficient stock for {$lockedPart->sku} (need {$need}, on hand {$lockedPart->stock_qty})."
                        );
                    }

                    $lockedPart->decrement('stock_qty', $need);

                    self::recordMovement(
                        $lockedPart,
                        -$need,
                        'out',
                        'issue',
                        'work_order',
                        $wo->code,
                        "Issued {$need} x {$lockedPart->sku} for {$wo->code}"
                    );
                }
            }

            if ($good > 0) {
                $finished = Item::where('id', $wo->item_id)->lockForUpdate()->firstOrFail();
                $finished->increment('stock_qty', $good);

                self::recordMovement(
                    $finished,
                    $good,
                    'in',
                    'complete',
                    'work_order',
                    $wo->code,
                    "Completed {$good} good units for {$wo->code}"
                );
            }

            $wo->good_qty = $good;
            $wo->defective_qty = $defective;
            $wo->issued_qty = $good + $defective;
            $wo->status = 'completed';
            $wo->save();

            return $wo->fresh();
        });
    }

    /**
     * Ship part or all of a sales order.
     *
     * Validates qty against the order's remaining quantity and against
     * the stock available for shipping. Availability here is on-hand
     * stock minus quantities reserved by *other* open orders: this
     * order's own remaining quantity is reserved by itself, so it must
     * not block its own shipment (a fully-reserved item must still ship).
     *
     * @throws InvalidArgumentException on over-shipment or insufficient stock.
     */
    public static function shipOrder(Order $order, int $qty): Order
    {
        if ($qty <= 0) {
            throw new InvalidArgumentException(
                "Order {$order->code}: ship quantity must be positive (got {$qty})."
            );
        }

        if ($order->status === 'shipped') {
            throw new InvalidArgumentException(
                "Order {$order->code} is already fully shipped."
            );
        }

        $remaining = $order->remainingQty();

        if ($qty > $remaining) {
            throw new InvalidArgumentException(
                "Order {$order->code}: cannot ship {$qty} units; only {$remaining} remain unshipped."
            );
        }

        $item = $order->item;
        $availableForShipping = $item->stock_qty - ($item->reservedQty() - $order->reservedQty());

        if ($qty > $availableForShipping) {
            throw new InvalidArgumentException(
                "Order {$order->code}: cannot ship {$qty} units of {$item->sku}; only {$availableForShipping} available for shipping (on hand {$item->stock_qty})."
            );
        }

        return DB::transaction(function () use ($order, $qty) {
            $lockedItem = Item::where('id', $order->item_id)->lockForUpdate()->firstOrFail();

            if ($lockedItem->stock_qty < $qty) {
                throw new InvalidArgumentException(
                    "Order {$order->code}: cannot ship {$qty} units of {$lockedItem->sku}; only {$lockedItem->stock_qty} on hand."
                );
            }

            $lockedItem->decrement('stock_qty', $qty);

            self::recordMovement(
                $lockedItem,
                -$qty,
                'out',
                'ship',
                'order',
                $order->code,
                "Shipped {$qty} x {$lockedItem->sku} for {$order->code}"
            );

            $order->shipped_qty += $qty;
            $order->status = $order->shipped_qty >= $order->quantity
                ? 'shipped'
                : 'partially_shipped';
            $order->save();

            return $order->fresh();
        });
    }

    /**
     * Receive a material order (purchase order) into stock.
     *
     * When $qty is null, the full remaining quantity is received.
     * A partial receipt keeps the order 'ordered'; a full receipt
     * marks it 'received'. Every receipt adds stock and writes a
     * stock movement.
     *
     * @throws InvalidArgumentException on bad quantity or wrong status.
     */
    public static function receiveMaterialOrder(MaterialOrder $po, ?int $qty = null): MaterialOrder
    {
        if ($po->status !== 'ordered') {
            throw new InvalidArgumentException(
                "Material order {$po->code} cannot be received because its status is '{$po->status}'; only an ordered material order can be received."
            );
        }

        $qty ??= $po->remainingQty();

        if ($qty <= 0) {
            throw new InvalidArgumentException(
                "Material order {$po->code}: receive quantity must be positive (got {$qty})."
            );
        }

        if ($qty > $po->remainingQty()) {
            throw new InvalidArgumentException(
                "Material order {$po->code}: cannot receive {$qty} units; only {$po->remainingQty()} remain to be received."
            );
        }

        return DB::transaction(function () use ($po, $qty) {
            $lockedItem = Item::where('id', $po->item_id)->lockForUpdate()->firstOrFail();
            $lockedItem->increment('stock_qty', $qty);

            self::recordMovement(
                $lockedItem,
                $qty,
                'in',
                'receive',
                'material_order',
                $po->code,
                "Received {$qty} x {$lockedItem->sku} for {$po->code}"
            );

            $po->received_qty += $qty;
            $po->status = $po->received_qty >= $po->quantity ? 'received' : 'ordered';
            $po->save();

            return $po->fresh();
        });
    }

    /**
     * Create a material order (purchase order) for an item.
     * Creates the order only — stock is unchanged until it is received
     * via receiveMaterialOrder().
     *
     * @throws InvalidArgumentException when the quantity is not positive.
     */
    public static function orderMaterials(
        Item $item,
        int $qty,
        ?string $supplier = null,
        ?string $expectedDate = null,
        ?string $code = null
    ): MaterialOrder {
        if ($qty <= 0) {
            throw new InvalidArgumentException(
                "Cannot order materials for {$item->sku}: quantity must be positive (got {$qty})."
            );
        }

        return DB::transaction(function () use ($item, $qty, $supplier, $expectedDate, $code) {
            return MaterialOrder::create([
                'code' => $code ?? self::nextMaterialOrderCode(),
                'item_id' => $item->id,
                'supplier' => $supplier ?? $item->supplier,
                'quantity' => $qty,
                'received_qty' => 0,
                'expected_date' => $expectedDate,
                'status' => 'ordered',
            ]);
        });
    }

    /**
     * Next PO code after the highest existing PO-<number> code
     * (seeded PO-5001, so the first generated code is PO-5002).
     */
    protected static function nextMaterialOrderCode(): string
    {
        $max = MaterialOrder::where('code', 'like', 'PO-%')
            ->pluck('code')
            ->map(fn (string $code) => (int) substr($code, 3))
            ->max();

        return 'PO-' . (($max !== null && $max >= 5001 ? $max : 5001) + 1);
    }

    protected static function recordMovement(
        Item $item,
        int $qty,
        string $direction,
        string $reason,
        ?string $refType,
        ?string $refCode,
        ?string $note = null
    ): StockMovement {
        return StockMovement::create([
            'item_id' => $item->id,
            'qty' => $qty,
            'direction' => $direction,
            'reason' => $reason,
            'ref_type' => $refType,
            'ref_code' => $refCode,
            'note' => $note,
        ]);
    }
}
