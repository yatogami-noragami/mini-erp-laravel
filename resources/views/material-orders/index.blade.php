@extends('layouts.app')

@section('title', 'Material Orders')
@section('heading', 'Material Orders')
@section('heading_zh', '採購單')

@section('content')
<div class="alert alert-info" role="alert">
    <strong>Stock rises only on Receive.</strong>
    <p>Placing a material order does not add stock. Stock increases only when a delivery is received below.</p>
</div>

@if ($materialOrders->isEmpty())
    <p class="empty-note">No material orders yet. Order materials from <a href="{{ route('inventory.index') }}">Inventory</a>.</p>
@else
    <div class="panel">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Item</th>
                        <th>Supplier</th>
                        <th class="num">Ordered</th>
                        <th class="num">Received</th>
                        <th>Status</th>
                        <th>Expected Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($materialOrders as $po)
                        <tr>
                            <td><strong>{{ $po->code }}</strong></td>
                            <td>{{ $po->item->name ?? $po->item }}</td>
                            <td>{{ $po->supplier }}</td>
                            <td class="num">{{ $po->quantity }}</td>
                            <td class="num">{{ $po->received_qty }}</td>
                            <td>
                                @if ($po->status === 'received')
                                    <span class="badge badge-done">Received</span>
                                @elseif ($po->status === 'partial')
                                    <span class="badge badge-partial">Partially received</span>
                                @elseif ($po->status === 'cancelled')
                                    <span class="badge badge-cancelled">Cancelled</span>
                                @else
                                    <span class="badge badge-pending">{{ ucfirst($po->status) }}</span>
                                @endif
                            </td>
                            <td>{{ $po->expected_date ? \Carbon\Carbon::parse($po->expected_date)->format('Y-m-d') : '—' }}</td>
                            <td>
                                @if (!in_array($po->status, ['received', 'cancelled']))
                                    <form method="POST" action="{{ route('material-orders.receive', $po) }}" class="inline-form">
                                        @csrf
                                        <label for="receive_qty_{{ $po->id }}" class="sr-only" style="position:absolute;left:-9999px;">Receive quantity for {{ $po->code }}</label>
                                        <input type="number" id="receive_qty_{{ $po->id }}" name="qty" min="1" max="{{ $po->quantity - $po->received_qty }}" value="{{ $po->quantity - $po->received_qty }}" required aria-label="Receive quantity (maximum {{ $po->quantity - $po->received_qty }})">
                                        <button type="submit" class="btn btn-success btn-sm">Receive</button>
                                    </form>
                                    <form method="POST" action="{{ route('material-orders.cancel', $po) }}" class="inline-form" onsubmit="return confirm('Cancel material order {{ $po->code }}?');">
                                        @csrf
                                        <button type="submit" class="btn btn-danger btn-sm">Cancel</button>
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
@endif
@endsection
