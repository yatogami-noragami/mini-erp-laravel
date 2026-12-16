<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\MaterialOrder;
use Illuminate\Database\Seeder;

class MaterialOrderSeeder extends Seeder
{
    public function run(): void
    {
        $item = Item::where('sku', 'ACC-TAPE')->firstOrFail();

        MaterialOrder::updateOrCreate(
            ['code' => 'PO-5001'],
            [
                'item_id' => $item->id,
                'supplier' => 'BrightPack Supplies',
                'quantity' => 420,
                'received_qty' => 0,
                'expected_date' => '2026-12-18',
                'status' => 'ordered',
            ]
        );
    }
}
