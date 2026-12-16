@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')
@section('heading_zh', '儀表板')

@section('content')
<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-label">Open Work Orders</div>
        <div class="kpi-value">{{ $openWorkOrders }}</div>
        <div class="kpi-note">Work orders not yet completed</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Low Stock Items</div>
        <div class="kpi-value">{{ $lowStockItems->count() }}</div>
        <div class="kpi-note">Items at or below minimum stock</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Awaiting Shipment</div>
        <div class="kpi-value">{{ $awaitingShipment->count() }}</div>
        <div class="kpi-note">Orders with stock still to ship</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">On-Time Completion</div>
        <div class="kpi-value">{{ number_format($onTimePct, 0) }}%</div>
        <div class="kpi-note">Work orders completed on time</div>
    </div>
</div>

<div class="panel">
    <h3>Low Stock</h3>
    @if ($lowStockItems->isEmpty())
        <p class="empty-note">No items are low on stock.</p>
    @else
        <ul class="list-plain">
            @foreach ($lowStockItems as $item)
                <li>
                    <span><strong>{{ $item->name }}</strong> <span class="muted">({{ $item->sku }})</span></span>
                    <span>Stock: <strong>{{ $item->stock_qty }}</strong> &middot; Minimum: {{ $item->min_stock }}</span>
                </li>
            @endforeach
        </ul>
        <p><a href="{{ route('inventory.index') }}" class="btn btn-secondary btn-sm">View Inventory</a></p>
    @endif
</div>

<div class="panel">
    <h3>Awaiting Shipment</h3>
    @if ($awaitingShipment->isEmpty())
        <p class="empty-note">No orders are waiting to be shipped.</p>
    @else
        <ul class="list-plain">
            @foreach ($awaitingShipment as $order)
                <li>
                    <span><strong>{{ $order->code }}</strong> — {{ $order->customer }} ({{ $order->item->name ?? $order->item }})</span>
                    <span>Remaining: <strong>{{ $order->remainingQty() }}</strong> of {{ $order->quantity }}</span>
                </li>
            @endforeach
        </ul>
        <p><a href="{{ route('orders.index') }}" class="btn btn-secondary btn-sm">View Orders</a></p>
    @endif
</div>

<div class="panel">
    <h3>Recent Work Orders</h3>
    @if ($recentWorkOrders->isEmpty())
        <p class="empty-note">No work orders yet.</p>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Item</th>
                        <th class="num">Quantity</th>
                        <th>Status</th>
                        <th>Due Date</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recentWorkOrders as $wo)
                        <tr>
                            <td><strong>{{ $wo->code }}</strong></td>
                            <td>{{ $wo->item->name ?? $wo->item }}</td>
                            <td class="num">{{ $wo->quantity }}</td>
                            <td>{{ ucfirst($wo->status) }}</td>
                            <td>{{ $wo->due_date ? \Carbon\Carbon::parse($wo->due_date)->format('Y-m-d') : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p><a href="{{ route('work-orders.index') }}" class="btn btn-secondary btn-sm">View Work Orders</a></p>
    @endif
</div>

<div class="panel">
    <h3>Recent Stock Movements</h3>
    @if ($recentMovements->isEmpty())
        <p class="empty-note">No stock movements recorded yet.</p>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Type</th>
                        <th class="num">Quantity</th>
                        <th>Reference</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recentMovements as $movement)
                        <tr>
                            <td>{{ $movement->item->name ?? $movement->item }}</td>
                            <td>{{ ucfirst($movement->reason) }} ({{ $movement->direction }})</td>
                            <td class="num">{{ $movement->qty > 0 ? '+' : '' }}{{ $movement->qty }}</td>
                            <td>{{ $movement->ref_code ?? '—' }}</td>
                            <td>{{ $movement->created_at ? $movement->created_at->format('Y-m-d H:i') : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
