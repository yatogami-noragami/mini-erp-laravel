<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $query = Item::query()->orderBy('name');

        if ($request->query('filter') === 'low') {
            $query->whereColumn('stock_qty', '<', 'min_stock');
        }

        return view('inventory.index', [
            'items' => $query->paginate(25)->withQueryString(),
            'lowStockCount' => Item::whereColumn('stock_qty', '<', 'min_stock')->count(),
            'filter' => $request->query('filter'),
        ]);
    }

    /**
     * Direct stock receive (no purchase order): add stock and write a
     * ledger entry in one transaction. Implemented inline here on purpose
     * so this controller does not depend on a StockService receive method
     * that part A may not provide.
     */
    public function receive(Request $request, Item $item): RedirectResponse
    {
        $validated = $request->validate([
            'qty' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);

        try {
            DB::transaction(function () use ($item, $validated) {
                $item->increment('stock_qty', $validated['qty']);

                StockMovement::create([
                    'item_id' => $item->id,
                    'qty' => $validated['qty'],
                    'direction' => 'in',
                    'reason' => 'receive',
                    'ref_type' => 'manual',
                    'ref_code' => $item->sku,
                    'note' => "Manual receive of {$validated['qty']} x {$item->sku}",
                ]);
            });
        } catch (\Throwable $e) {
            return back()->with('error', 'Could not receive stock: '.$e->getMessage());
        }

        return back()->with('success', "Received {$validated['qty']} units of {$item->name}. Stock is now {$item->fresh()->stock_qty}.");
    }

    /**
     * Order more of an item from a supplier (creates a MaterialOrder;
     * stock rises only when the order is received, never on ordering).
     */
    public function order(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'item_id' => ['required', 'exists:items,id'],
            'qty' => ['required', 'integer', 'min:1', 'max:100000'],
            'supplier' => ['nullable', 'string', 'max:255'],
        ]);

        $item = Item::findOrFail($validated['item_id']);

        try {
            StockService::orderMaterials($item, $validated['qty'], $validated['supplier'] ?? null);
        } catch (\Throwable $e) {
            return back()->with('error', 'Could not create the material order: '.$e->getMessage());
        }

        return redirect()->route('material-orders.index')
            ->with('success', "Ordered {$validated['qty']} units of {$item->name}.");
    }
}
