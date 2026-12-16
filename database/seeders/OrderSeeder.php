<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\Order;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $orders = [
            // code, customer, item sku, quantity, unit_price, shipped_qty, status, due_date
            ['SO-2081', 'Taipei Electronics', 'MK-001', 500, 172.00, 500, 'shipped', '2026-12-16'],
            ['SO-2080', 'Hsinchu Precision', 'FPC-002', 200, 271.00, 0, 'pending', '2026-12-22'],
            ['SO-2079', 'Taichung Medical', 'MED-003', 800, 150.00, 800, 'shipped', '2026-12-15'],
        ];

        foreach ($orders as [$code, $customer, $sku, $quantity, $unitPrice, $shippedQty, $status, $dueDate]) {
            $item = Item::where('sku', $sku)->firstOrFail();

            Order::updateOrCreate(
                ['code' => $code],
                [
                    'customer' => $customer,
                    'item_id' => $item->id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'shipped_qty' => $shippedQty,
                    'status' => $status,
                    'due_date' => $dueDate,
                ]
            );
        }

        // Seeded orders total: 500*172 + 200*271 + 800*150 = 86,000 + 54,200 + 120,000 = 260,200.
    }
}
