<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Order;
use App\Models\StockMovement;
use App\Models\WorkOrder;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        // Open work orders: still pending or in progress.
        $openWorkOrders = WorkOrder::whereIn('status', ['pending', 'in_progress'])->count();

        // Low stock: on-hand quantity below the item's own alert threshold.
        $lowStockItems = Item::whereColumn('stock_qty', '<', 'min_stock')
            ->orderBy('stock_qty')
            ->take(10)
            ->get();

        // Orders awaiting shipment: not yet fully shipped.
        $awaitingShipment = Order::whereIn('status', ['pending', 'partially_shipped'])
            ->with('item')
            ->get();

        // On-time %: work orders completed on or before their due date.
        // Computed from live data — never hardcoded.
        $completedOrders = WorkOrder::where('status', 'completed')->get();
        $completedCount = $completedOrders->count();
        $onTimeCount = $completedOrders->filter(function (WorkOrder $wo) {
            return $wo->due_date
                && $wo->updated_at
                && $wo->updated_at->toDateString() <= \Carbon\Carbon::parse($wo->due_date)->toDateString();
        })->count();
        $onTimePct = $completedCount > 0
            ? (int) round($onTimeCount / $completedCount * 100)
            : 0;

        return view('dashboard.index', [
            'openWorkOrders' => $openWorkOrders,
            'lowStockItems' => $lowStockItems,
            'awaitingShipment' => $awaitingShipment,
            'onTimePct' => $onTimePct,
            'recentWorkOrders' => WorkOrder::with('item')->latest()->take(5)->get(),
            'recentOrders' => Order::latest()->take(5)->get(),
            'recentMovements' => StockMovement::with('item')->latest()->take(10)->get(),
        ]);
    }
}
