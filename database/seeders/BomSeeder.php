<?php

namespace Database\Seeders;

use App\Models\Bom;
use App\Models\Item;
use Illuminate\Database\Seeder;

class BomSeeder extends Seeder
{
    public function run(): void
    {
        // [finished sku, bom unit_cost, [part sku => qty_per_unit]]
        $boms = [
            ['MK-001', 148.00, [
                'PNL-001' => 1,
                'FPC-002' => 1,
                'RUB-001' => 12,
                'ACC-TAPE' => 1,
                'BOX-03' => 1,
            ]],
            ['FPC-002', 48.00, [
                'FILM-001' => 1,
                'CU-001' => 1,
                'ACC-TAPE' => 1,
                'BOX-02' => 1,
            ]],
            ['MED-003', 50.00, [
                'HYD-001' => 1,
                'SNP-001' => 1,
                'ACC-AIR' => 1,
                'BOX-01' => 1,
            ]],
        ];

        foreach ($boms as [$finishedSku, $unitCost, $parts]) {
            $finished = Item::where('sku', $finishedSku)->firstOrFail();

            $bom = Bom::updateOrCreate(
                ['item_id' => $finished->id],
                ['unit_cost' => $unitCost]
            );

            foreach ($parts as $partSku => $qtyPerUnit) {
                $part = Item::where('sku', $partSku)->firstOrFail();

                $bom->bomItems()->updateOrCreate(
                    ['part_item_id' => $part->id],
                    ['qty_per_unit' => $qtyPerUnit]
                );
            }
        }
    }
}
