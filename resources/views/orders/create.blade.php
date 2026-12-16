@extends('layouts.app')

@section('title', 'New Order')
@section('heading', 'New Order')
@section('heading_zh', '訂單')

@section('content')
<div class="form-card">
    <p class="muted">Creating an order reserves finished stock. Stock only decreases when the order is shipped.</p>
    <form method="POST" action="{{ route('orders.store') }}">
        @csrf
        <div class="form-group">
            <label for="customer">Customer</label>
            <input type="text" id="customer" name="customer" value="{{ old('customer') }}" required>
        </div>
        <div class="form-group">
            <label for="item_id">Item</label>
            <select id="item_id" name="item_id" required>
                <option value="">Select an item…</option>
                @foreach ($items as $item)
                    <option value="{{ $item->id }}" {{ old('item_id') == $item->id ? 'selected' : '' }}>{{ $item->name }} ({{ $item->sku }}) — available {{ $item->availableQty() }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="quantity">Quantity</label>
                <input type="number" id="quantity" name="quantity" min="1" value="{{ old('quantity', 1) }}" required>
            </div>
            <div class="form-group">
                <label for="unit_price">Unit price ($)</label>
                <input type="number" id="unit_price" name="unit_price" min="0" step="0.01" value="{{ old('unit_price') }}" required>
            </div>
        </div>
        <div class="form-group">
            <label for="due_date">Due date</label>
            <input type="date" id="due_date" name="due_date" value="{{ old('due_date') }}" required>
        </div>
        <button type="submit" class="btn">Create Order</button>
        <a href="{{ route('orders.index') }}" class="btn btn-secondary">Cancel</a>
    </form>
</div>
@endsection
