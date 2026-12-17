@extends('layouts.app')

@section('title', 'Inventory')
@section('heading', 'Inventory')
@section('heading_zh', '庫存')

@section('content')
<div class="panel">
    <h3>Order Materials</h3>
    <p class="muted">Ordering creates a material order. Stock only rises when the delivery is received.</p>
    <form method="POST" action="{{ route('inventory.order') }}" class="inline-form">
        @csrf
        <label for="order_item_id" class="sr-only" style="position:absolute;left:-9999px;">Item</label>
        <select id="order_item_id" name="item_id" required>
            <option value="">Select an item…</option>
            @foreach ($items as $item)
                <option value="{{ $item->id }}">{{ $item->name }} ({{ $item->sku }}) — stock {{ $item->stock_qty }}</option>
            @endforeach
        </select>
        <label for="order_quantity" class="sr-only" style="position:absolute;left:-9999px;">Quantity</label>
        <input type="number" id="order_quantity" name="qty" min="1" value="1" required aria-label="Quantity to order">
        <button type="submit" class="btn">Order Materials</button>
    </form>
</div>

<div class="panel">
    <h3>All Items</h3>
    @if ($items->isEmpty())
        <p class="empty-note">No inventory items yet.</p>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>SKU</th>
                        <th>Item</th>
                        <th>Location</th>
                        <th class="num">Stock</th>
                        <th>Stock Level</th>
                        <th class="num">Reserved</th>
                        <th class="num">Available</th>
                        <th class="num">Min. Stock</th>
                        <th class="num">Unit Cost</th>
                        <th>Status</th>
                        <th>Receive</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $item)
                        <tr class="{{ $item->status() === 'Low' || $item->status() === 'Out' ? 'row-low-stock' : '' }}">
                            <td>{{ $item->sku }}</td>
                            <td><strong>{{ $item->name }}</strong></td>
                            <td>{{ $item->location }}</td>
                            <td class="num"><strong>{{ $item->stock_qty }}</strong></td>
                            <td>
                                @php
                                    $levelTarget = max($item->min_stock * 2, 1);
                                    $levelPct = (int) min(100, round($item->stock_qty / $levelTarget * 100));
                                    $levelClass = $item->status() === 'Out' ? 'stock-bar-out' : ($item->status() === 'Low' ? 'stock-bar-low' : '');
                                @endphp
                                <div class="stock-bar" title="Stock {{ $item->stock_qty }} of {{ $levelTarget }} (2× minimum)">
                                    <div class="stock-bar-fill {{ $levelClass }}" style="width: {{ $levelPct }}%"></div>
                                </div>
                            </td>
                            <td class="num">{{ $item->reservedQty() }}</td>
                            <td class="num">{{ $item->availableQty() }}</td>
                            <td class="num">{{ $item->min_stock }}</td>
                            <td class="num">${{ number_format($item->unit_cost, 2) }}</td>
                            <td>
                                @if ($item->status() === 'Out')
                                    <span class="badge badge-out">Out of stock</span>
                                @elseif ($item->status() === 'Low')
                                    <span class="badge badge-low">Low stock</span>
                                @else
                                    <span class="badge badge-ok">{{ $item->status() }}</span>
                                @endif
                            </td>
                            <td>
                                <form method="POST" action="{{ route('inventory.receive', $item) }}" class="inline-form">
                                    @csrf
                                    <label for="receive_qty_{{ $item->id }}" class="sr-only" style="position:absolute;left:-9999px;">Receive quantity for {{ $item->name }}</label>
                                    <input type="number" id="receive_qty_{{ $item->id }}" name="qty" min="1" value="1" required aria-label="Receive quantity for {{ $item->name }}">
                                    <button type="submit" class="btn btn-success btn-sm">Receive</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    <p class="muted">Reserved = stock promised to open sales orders. Available = Stock minus Reserved. Use Receive to add stock that has arrived; use Order Materials above to place a new material order.</p>
</div>
@endsection
