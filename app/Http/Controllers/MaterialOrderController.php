<?php

namespace App\Http\Controllers;

use App\Models\MaterialOrder;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MaterialOrderController extends Controller
{
    public function index(): View
    {
        return view('material-orders.index', [
            'materialOrders' => MaterialOrder::with('item')->latest()->paginate(25),
        ]);
    }

    /**
     * Receive against a material order. Stock rises here — never when
     * the order was placed. Partial receipt is allowed (qty < ordered).
     */
    public function receive(Request $request, MaterialOrder $materialOrder): RedirectResponse
    {
        $validated = $request->validate([
            'qty' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);

        if (in_array($materialOrder->status, ['received', 'cancelled'], true)) {
            return back()->with('error', "Material order {$materialOrder->code} cannot be received — it is {$materialOrder->status}.");
        }

        try {
            StockService::receiveMaterialOrder($materialOrder, $validated['qty']);
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', "Could not receive material order {$materialOrder->code}: ".$e->getMessage());
        }

        return back()->with('success', "Received {$validated['qty']} units for material order {$materialOrder->code}.");
    }

    public function cancel(MaterialOrder $materialOrder): RedirectResponse
    {
        if ($materialOrder->status === 'received') {
            return back()->with('error', "Material order {$materialOrder->code} cannot be cancelled — it has already been received.");
        }

        if ($materialOrder->status === 'cancelled') {
            return back()->with('error', "Material order {$materialOrder->code} is already cancelled.");
        }

        try {
            $materialOrder->update(['status' => 'cancelled']);
        } catch (\Throwable $e) {
            return back()->with('error', "Could not cancel material order {$materialOrder->code}: ".$e->getMessage());
        }

        return back()->with('success', "Material order {$materialOrder->code} cancelled.");
    }
}
