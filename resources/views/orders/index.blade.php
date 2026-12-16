@extends('layouts.app')

@section('title', 'Orders')
@section('heading', 'Orders')
@section('heading_zh', '訂單')

@section('content')
<p><a href="{{ route('orders.create') }}" class="btn">+ New Order</a></p>

@if ($orders->isEmpty())
    <p class="empty-note">No orders yet. Create one to record a customer order.</p>
@else
    <div class="panel">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Customer</th>
                        <th>Item</th>
                        <th class="num">Qty</th>
                        <th class="num">Unit Price</th>
                        <th class="num">Amount</th>
                        <th class="num">Shipped</th>
                        <th class="num">Remaining</th>
                        <th>Status</th>
                        <th>Due Date</th>
                        <th>Ship</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($orders as $order)
                        <tr>
                            <td><strong>{{ $order->code }}</strong></td>
                            <td>{{ $order->customer }}</td>
                            <td>{{ $order->item->name ?? $order->item }}</td>
                            <td class="num">{{ $order->quantity }}</td>
                            <td class="num">${{ number_format($order->unit_price, 2) }}</td>
                            <td class="num">${{ number_format($order->amount, 2) }}</td>
                            <td class="num">{{ $order->shipped_qty }}</td>
                            <td class="num"><strong>{{ $order->remainingQty() }}</strong></td>
                            <td>
                                @if ($order->status === 'shipped')
                                    <span class="badge badge-shipped">Shipped</span>
                                @elseif ($order->status === 'partially_shipped')
                                    <span class="badge badge-partial">Partially shipped</span>
                                @else
                                    <span class="badge badge-pending">{{ ucfirst($order->status) }}</span>
                                @endif
                            </td>
                            <td>{{ $order->due_date ? \Carbon\Carbon::parse($order->due_date)->format('Y-m-d') : '—' }}</td>
                            <td>
                                @if (in_array($order->status, ['pending', 'partially_shipped']) && $order->remainingQty() > 0)
                                    <form method="POST" action="{{ route('orders.ship', $order) }}" class="inline-form">
                                        @csrf
                                        <label for="ship_qty_{{ $order->id }}" class="sr-only" style="position:absolute;left:-9999px;">Ship quantity for {{ $order->code }}</label>
                                        <input type="number" id="ship_qty_{{ $order->id }}" name="qty" min="1" max="{{ $order->remainingQty() }}" value="{{ $order->remainingQty() }}" required aria-label="Ship quantity (maximum {{ $order->remainingQty() }})">
                                        <button type="submit" class="btn btn-success btn-sm">Ship</button>
                                    </form>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <p class="muted">Shipping deducts finished stock. The ship quantity cannot exceed the remaining quantity.</p>
@endif
@endsection
