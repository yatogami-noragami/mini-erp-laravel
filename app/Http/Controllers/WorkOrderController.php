<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\WorkOrder;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkOrderController extends Controller
{
    public function index(): View
    {
        $workOrders = WorkOrder::with('item')->latest()->paginate(25);

        // Shortage check for every open work order, for the full remaining
        // quantity (good + defective not yet issued). Both Start and
        // Complete are disabled while any shortage exists.
        $shortages = [];
        foreach ($workOrders as $wo) {
            if (in_array($wo->status, ['pending', 'in_progress'], true)) {
                $shortages[$wo->id] = collect(StockService::shortagesFor($wo, $wo->quantity, 0))
                    ->map(fn (array $row) => [
                        'item' => $row['item']->name,
                        'need' => $row['need'],
                        'available' => $row['available'],
                        'short' => $row['short'],
                    ])->all();
            }
        }

        return view('work-orders.index', [
            'workOrders' => $workOrders,
            'shortages' => $shortages,
        ]);
    }

    public function create(): View
    {
        return view('work-orders.create', [
            'items' => Item::orderBy('name')->get(),
            'nextCode' => $this->nextWorkOrderCode(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'item_id' => ['required', 'exists:items,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'due_date' => ['required', 'date'],
        ]);

        try {
            $workOrder = WorkOrder::create([
                'code' => $this->nextWorkOrderCode(),
                'item_id' => $validated['item_id'],
                'quantity' => $validated['quantity'],
                'status' => 'pending',
                'good_qty' => 0,
                'defective_qty' => 0,
                'issued_qty' => 0,
                'due_date' => $validated['due_date'],
            ]);
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Could not create the work order: '.$e->getMessage());
        }

        return redirect()->route('work-orders.index')
            ->with('success', "Work order {$workOrder->code} created.");
    }

    public function start(WorkOrder $workOrder): RedirectResponse
    {
        if ($workOrder->status !== 'pending') {
            return back()->with('error', "Work order {$workOrder->code} cannot be started — it is {$workOrder->status}.");
        }

        try {
            StockService::startWorkOrder($workOrder);
        } catch (\Throwable $e) {
            // Surface the exact shortage so the screen can show what to
            // order: need / available / short per missing material.
            $shortages = [];
            try {
                $shortages = collect(StockService::shortagesFor($workOrder, $workOrder->quantity, 0))
                    ->map(fn (array $row) => [
                        'item' => $row['item']->name,
                        'need' => $row['need'],
                        'available' => $row['available'],
                        'short' => $row['short'],
                    ])->all();
            } catch (\Throwable) {
                // Shortage detail is best-effort; the error below still stands.
            }

            return back()
                ->with('error', "Could not start {$workOrder->code}: ".$e->getMessage())
                ->with('shortages', $shortages);
        }

        return back()->with('success', "Work order {$workOrder->code} started.");
    }

    public function complete(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $validated = $request->validate([
            'good_qty' => ['required', 'integer', 'min:0', 'max:100000'],
            'defective_qty' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);

        if ($workOrder->status !== 'in_progress') {
            return back()->with('error', "Work order {$workOrder->code} cannot be completed — it is {$workOrder->status}. Start it first.");
        }

        $total = $validated['good_qty'] + $validated['defective_qty'];
        if ($total < 1) {
            return back()->withInput()->with('error', 'Enter at least 1 good or defective unit to complete the work order.');
        }
        if ($total !== $workOrder->quantity) {
            return back()->withInput()->with('error', "Good ({$validated['good_qty']}) + defective ({$validated['defective_qty']}) must equal the ordered quantity ({$workOrder->quantity}) — the work order can only be completed in full.");
        }

        try {
            StockService::completeWorkOrder($workOrder, $validated['good_qty'], $validated['defective_qty']);
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', "Could not complete {$workOrder->code}: ".$e->getMessage());
        }

        return back()->with('success', "Work order {$workOrder->code} completed — {$validated['good_qty']} good, {$validated['defective_qty']} defective.");
    }

    /**
     * Next sequential code (WO-1043 after WO-1042, and so on). Starts at
     * WO-1001 when no work orders exist yet.
     */
    protected function nextWorkOrderCode(): string
    {
        $max = WorkOrder::pluck('code')
            ->map(fn (string $code) => (int) preg_replace('/\D/', '', $code))
            ->max();

        return 'WO-'.($max ? $max + 1 : 1001);
    }
}
