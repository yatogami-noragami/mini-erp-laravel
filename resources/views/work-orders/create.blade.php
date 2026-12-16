@extends('layouts.app')

@section('title', 'New Work Order')
@section('heading', 'New Work Order')
@section('heading_zh', '製令')

@section('content')
<div class="form-card">
    <form method="POST" action="{{ route('work-orders.store') }}">
        @csrf
        <div class="form-group">
            <label for="item_id">Item to produce</label>
            <select id="item_id" name="item_id" required>
                <option value="">Select an item…</option>
                @foreach ($items as $item)
                    <option value="{{ $item->id }}" {{ old('item_id') == $item->id ? 'selected' : '' }}>{{ $item->name }} ({{ $item->sku }})</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label for="quantity">Quantity</label>
            <input type="number" id="quantity" name="quantity" min="1" value="{{ old('quantity', 1) }}" required>
        </div>
        <div class="form-group">
            <label for="due_date">Due date</label>
            <input type="date" id="due_date" name="due_date" value="{{ old('due_date') }}" required>
        </div>
        <button type="submit" class="btn">Create Work Order</button>
        <a href="{{ route('work-orders.index') }}" class="btn btn-secondary">Cancel</a>
    </form>
</div>
@endsection
