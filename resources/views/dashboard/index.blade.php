@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')
@section('heading_zh', '儀表板')

@section('content')
<div class="kpi-grid">
    <div class="kpi-card kpi-blue">
        <div class="kpi-head">
            <span class="kpi-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M9 12h6"/><path d="M9 16h6"/></svg></span>
            <div class="kpi-label">Open Work Orders</div>
        </div>
        <div class="kpi-value">{{ $openWorkOrders }}</div>
        <div class="kpi-note">Work orders not yet completed</div>
    </div>
    <div class="kpi-card kpi-amber">
        <div class="kpi-head">
            <span class="kpi-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg></span>
            <div class="kpi-label">Low Stock Items</div>
        </div>
        <div class="kpi-value">{{ $lowStockItems->count() }}</div>
        <div class="kpi-note">Items at or below minimum stock</div>
    </div>
    <div class="kpi-card kpi-green">
        <div class="kpi-head">
            <span class="kpi-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 3h15v13H1z"/><path d="M16 8h4l3 3v5h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg></span>
            <div class="kpi-label">Awaiting Shipment</div>
        </div>
        <div class="kpi-value">{{ $awaitingShipment->count() }}</div>
        <div class="kpi-note">Orders with stock still to ship</div>
    </div>
    <div class="kpi-card kpi-teal">
        <div class="kpi-head">
            <span class="kpi-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg></span>
            <div class="kpi-label">On-Time Completion</div>
        </div>
        <div class="kpi-value">{{ number_format($onTimePct, 0) }}%</div>
        <div class="kpi-note">Work orders completed on time</div>
    </div>
</div>

<div class="panel">
    <h3>Weekly Production — Good Units by Due Day</h3>
    <div class="chart-bars">
        @foreach ($weeklyProduction as $day => $units)
            <div class="chart-col">
                <div class="chart-value">{{ number_format($units) }}</div>
                <div class="chart-bar {{ $units === 0 ? 'chart-bar-empty' : '' }}" style="height: {{ $units > 0 ? max(4, round($units / $weeklyMax * 120)) : 4 }}px" title="{{ $day }}: {{ number_format($units) }} good units"></div>
                <div class="chart-day">{{ $day }}</div>
            </div>
        @endforeach
    </div>
    <p class="chart-note">Good units from work orders, grouped by the weekday of their due date. Updates as work orders are completed.</p>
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
