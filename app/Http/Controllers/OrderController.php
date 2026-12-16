<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Order;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(): View
    {
        return view('orders.index', [
            'orders' => Order::latest()->paginate(25),
        ]);
    }

    public function create(): View
    {
        // Product is a free-text name on the order; the item list is
        // offered so the form can suggest the finished products we stock.
        return view('orders.create', [
            'items' => Item::orderBy('name')->get(),
            'nextCode' => $this->nextOrderCode(),
        ]);
    }

    /**
     * Creating an order reserves stock: the order's unshipped quantity
     * counts against the product item's available quantity (see
     * Item::reservedQty() in part A), so stock is only reduced on ship.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer' => ['required', 'string', 'max:255'],
            'item_id' => ['required', 'exists:items,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'unit_price' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'due_date' => ['required', 'date'],
        ]);

        try {
            $order = Order::create([
                'code' => $this->nextOrderCode(),
                'customer' => $validated['customer'],
                'item_id' => $validated['item_id'],
                'quantity' => $validated['quantity'],
                'unit_price' => $validated['unit_price'],
                'due_date' => $validated['due_date'],
                'shipped_qty' => 0,
                'status' => 'pending',
            ]);
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Could not create the order: '.$e->getMessage());
        }

        return redirect()->route('orders.index')
            ->with('success', "Order {$order->code} created — {$order->quantity} units reserved.");
    }

    public function ship(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'qty' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);

        if (! in_array($order->status, ['pending', 'partially_shipped'], true)) {
            return back()->with('error', "Order {$order->code} cannot be shipped — it is {$order->status}.");
        }

        if ($validated['qty'] > $order->remainingQty()) {
            return back()->withInput()->with('error', "Cannot ship {$validated['qty']} units — only {$order->remainingQty()} remain on order {$order->code}.");
        }

        try {
            StockService::shipOrder($order, $validated['qty']);
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', "Could not ship order {$order->code}: ".$e->getMessage());
        }

        return back()->with('success', "Shipped {$validated['qty']} units for order {$order->code}.");
    }

    /**
     * Next sequential code (SO-2082 after SO-2081, and so on). Starts at
     * SO-2001 when no orders exist yet.
     */
    protected function nextOrderCode(): string
    {
        $max = Order::pluck('code')
            ->map(fn (string $code) => (int) preg_replace('/\D/', '', $code))
            ->max();

        return 'SO-'.($max ? $max + 1 : 2001);
    }
}
