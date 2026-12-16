<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MiniErpFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function admin(): User
    {
        return User::where('email', 'admin@brightline.example')->firstOrFail();
    }

    public function test_seed_counts_and_order_total(): void
    {
        $this->assertSame(14, Item::count());
        $this->assertSame(3, WorkOrder::count());
        $this->assertSame(3, Order::count());
        $this->assertSame(260200.0, Order::all()->sum(fn ($o) => $o->amount));
        $this->assertSame(0, Item::where('sku', 'BOX-04')->count());
    }

    public function test_every_bom_part_is_tracked(): void
    {
        foreach (\App\Models\BomItem::all() as $line) {
            $this->assertNotNull($line->partItem, "BOM line {$line->id} has no tracked item");
        }
    }

    public function test_wo1041_shortage_is_tape_short_160(): void
    {
        // WO-1041 (FPC x300) needs Tape 300. Tape stock 240, minus 100
        // allocated to in-progress WO-1042's remaining 100 units = 140.
        $wo = WorkOrder::where('code', 'WO-1041')->firstOrFail();
        $shortages = StockService::shortagesFor($wo, $wo->quantity, 0);
        $this->assertCount(1, $shortages);
        $this->assertSame('ACC-TAPE', $shortages[0]['item']->sku);
        $this->assertSame(300, $shortages[0]['need']);
        $this->assertSame(140, $shortages[0]['available']);
        $this->assertSame(160, $shortages[0]['short']);
    }

    public function test_complete_wo1042_deducts_remaining_100_units_only(): void
    {
        $wo = WorkOrder::where('code', 'WO-1042')->firstOrFail();
        StockService::completeWorkOrder($wo, 490, 10);

        $this->assertSame(1690, Item::where('sku', 'MK-001')->first()->stock_qty); // 1200 + 490 good
        $this->assertSame(550, Item::where('sku', 'PNL-001')->first()->stock_qty); // 650 - 100
        $this->assertSame(750, Item::where('sku', 'FPC-002')->first()->stock_qty); // 850 - 100
        $this->assertSame(7300, Item::where('sku', 'RUB-001')->first()->stock_qty); // 8500 - 1200
        $this->assertSame(140, Item::where('sku', 'ACC-TAPE')->first()->stock_qty); // 240 - 100
        $this->assertSame(160, Item::where('sku', 'BOX-03')->first()->stock_qty); // 260 - 100
        $this->assertSame('completed', $wo->fresh()->status);
        $this->assertSame(6, \App\Models\StockMovement::count()); // 5 parts out + 1 finished in
    }

    public function test_complete_blocked_when_materials_short(): void
    {
        $wo = WorkOrder::where('code', 'WO-1041')->firstOrFail();
        $this->expectException(\InvalidArgumentException::class);
        StockService::completeWorkOrder($wo, 300, 0);
    }

    public function test_ship_partial_and_blocks_over_ship(): void
    {
        $order = Order::where('code', 'SO-2080')->firstOrFail();
        StockService::shipOrder($order, 50);
        $this->assertSame('partially_shipped', $order->fresh()->status);
        $this->assertSame(150, $order->fresh()->remainingQty());
        $this->assertSame(800, Item::where('sku', 'FPC-002')->first()->stock_qty); // 850 - 50

        $this->expectException(\InvalidArgumentException::class);
        StockService::shipOrder($order->fresh(), 9999);
    }

    public function test_order_materials_does_not_raise_stock_until_received(): void
    {
        $tape = Item::where('sku', 'ACC-TAPE')->firstOrFail();
        $po = StockService::orderMaterials($tape, 160, 'BrightPack Supplies');
        $this->assertSame(240, $tape->fresh()->stock_qty);
        StockService::receiveMaterialOrder($po, 160);
        $this->assertSame(400, $tape->fresh()->stock_qty);
        $this->assertSame('received', $po->fresh()->status);
    }

    public function test_dashboard_and_screens_load(): void
    {
        $this->actingAs($this->admin());
        foreach (['/dashboard', '/inventory', '/work-orders', '/orders', '/bom', '/material-orders'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_demo_account_is_read_only(): void
    {
        $demo = User::where('email', 'demo@brightline.example')->firstOrFail();
        $this->actingAs($demo);
        $order = Order::where('code', 'SO-2080')->firstOrFail();
        $this->post(route('orders.ship', $order), ['qty' => 10])->assertRedirect();
        $this->assertSame(0, $order->fresh()->shipped_qty);
    }

    public function test_login_page_loads(): void
    {
        $this->get('/login')->assertOk();
    }
}
