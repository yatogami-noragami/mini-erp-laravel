<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\WorkOrder;
use Illuminate\Database\Seeder;

class WorkOrderSeeder extends Seeder
{
    public function run(): void
    {
        $workOrders = [
            // code, item sku, quantity, status, good_qty, defective_qty, issued_qty, due_date
            ['WO-1042', 'MK-001', 500, 'in_progress', 390, 10, 400, '2026-12-18'],
            ['WO-1041', 'FPC-002', 300, 'pending', 0, 0, 0, '2026-12-20'],
            ['WO-1040', 'MED-003', 1000, 'completed', 990, 10, 1000, '2026-12-15'],
        ];

        foreach ($workOrders as [$code, $sku, $quantity, $status, $goodQty, $defectiveQty, $issuedQty, $dueDate]) {
            $item = Item::where('sku', $sku)->firstOrFail();

            WorkOrder::updateOrCreate(
                ['code' => $code],
                [
                    'item_id' => $item->id,
                    'quantity' => $quantity,
                    'status' => $status,
                    'good_qty' => $goodQty,
                    'defective_qty' => $defectiveQty,
                    'issued_qty' => $issuedQty,
                    'due_date' => $dueDate,
                ]
            );
        }
    }
}
