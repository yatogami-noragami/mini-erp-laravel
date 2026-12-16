<?php

namespace Database\Seeders;

use App\Models\Item;
use Illuminate\Database\Seeder;

class ItemSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            // sku, name, location, stock_qty, min_stock, unit_cost, supplier
            ['MK-001', 'Membrane Keypad', 'A1', 1200, 500, 148.00, 'BrightLine'],
            ['FPC-002', 'FPC', 'A2', 850, 400, 48.00, 'BrightLine'],
            ['MED-003', 'Medical Electrode Pad', 'B1', 180, 300, 50.00, 'BrightLine'],
            ['PNL-001', 'Panel', 'C1', 650, 200, 62.00, 'BrightLine'],
            ['RUB-001', 'Conductive Rubber Key', 'C2', 8500, 1000, 1.50, 'BrightLine'],
            ['FILM-001', 'Polyimide Film', 'C3', 1000, 200, 18.00, 'BrightLine'],
            ['CU-001', 'Copper Foil', 'C4', 900, 200, 12.00, 'BrightLine'],
            ['HYD-001', 'Hydrogel Sheet', 'D1', 700, 200, 22.00, 'BrightLine'],
            ['SNP-001', 'Snap Connector', 'D2', 650, 200, 9.00, 'BrightLine'],
            ['BOX-01', 'Cardboard Box No.1', 'E1', 420, 200, 11.00, 'BrightPack'],
            ['BOX-02', 'Cardboard Box No.2', 'E2', 380, 200, 13.00, 'BrightPack'],
            ['BOX-03', 'Cardboard Box No.3', 'E3', 260, 200, 15.00, 'BrightPack'],
            ['ACC-TAPE', 'Tape', 'F1', 240, 100, 5.00, 'BrightPack'],
            ['ACC-AIR', 'Air-filled Bag', 'F2', 60, 100, 8.00, 'BrightPack'],
        ];

        foreach ($items as [$sku, $name, $location, $stockQty, $minStock, $unitCost, $supplier]) {
            Item::updateOrCreate(
                ['sku' => $sku],
                [
                    'name' => $name,
                    'location' => $location,
                    'stock_qty' => $stockQty,
                    'min_stock' => $minStock,
                    'unit_cost' => $unitCost,
                    'supplier' => $supplier,
                ]
            );
        }
    }
}
