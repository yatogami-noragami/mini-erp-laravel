@extends('layouts.app')

@section('title', 'BOM — ' . ($bom->item->name ?? $bom->item))
@section('heading', 'BOM — ' . ($bom->item->name ?? $bom->item))
@section('heading_zh', '料表')

@section('content')
<p><a href="{{ route('bom.index') }}" class="btn btn-secondary btn-sm">&larr; Back to BOM List</a></p>

<div class="panel">
    <h3>{{ $bom->item->name ?? $bom->item }}</h3>
    <p>Unit cost: <strong>${{ number_format($bom->unit_cost, 2) }}</strong></p>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Part</th>
                    <th class="num">Qty per Unit</th>
                    <th class="num">Stock</th>
                    <th class="num">Available</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($bom->bomItems as $part)
                    @php
                        $partItem = $part->item;
                        $partStatus = $partItem->status();
                    @endphp
                    <tr class="{{ $partStatus === 'Low' || $partStatus === 'Out' ? 'row-low-stock' : '' }}">
                        <td><strong>{{ $partItem->name }}</strong> <span class="muted">({{ $partItem->sku }})</span></td>
                        <td class="num">{{ $part->qty_per_unit }}</td>
                        <td class="num">{{ $partItem->stock_qty }}</td>
                        <td class="num">{{ $partItem->availableQty() }}</td>
                        <td>
                            @if ($partStatus === 'Out')
                                <span class="badge badge-out">Out of stock</span>
                            @elseif ($partStatus === 'Low')
                                <span class="badge badge-low">Low stock</span>
                            @else
                                <span class="badge badge-ok">{{ $partStatus }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="panel">
    <h3>Build Calculator</h3>
    <p class="muted">Enter how many units to build. The calculator shows the parts required and whether enough stock is available.</p>
    <form method="GET" action="{{ route('bom.show', $bom) }}" class="inline-form">
        <label for="build_qty">Build quantity</label>
        <input type="number" id="build_qty" name="build_qty" min="1" value="{{ request('build_qty', 1) }}" required>
        <button type="submit" class="btn">Calculate</button>
    </form>

    @php $buildQty = (int) request('build_qty', 1); @endphp
    @if ($buildQty > 0)
        <h3>Required parts for {{ $buildQty }} unit(s)</h3>
        @php $hasShortage = false; @endphp
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Part</th>
                        <th class="num">Required</th>
                        <th class="num">Available</th>
                        <th class="num">Short</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($bom->bomItems as $part)
                        @php
                            $required = $part->qty_per_unit * $buildQty;
                            $available = $part->item->availableQty();
                            $short = max(0, $required - $available);
                            if ($short > 0) $hasShortage = true;
                        @endphp
                        <tr class="{{ $short > 0 ? 'row-low-stock' : '' }}">
                            <td><strong>{{ $part->item->name }}</strong></td>
                            <td class="num">{{ $required }}</td>
                            <td class="num">{{ $available }}</td>
                            <td class="num">{{ $short }}</td>
                            <td>
                                @if ($short > 0)
                                    <span class="badge badge-out">Short {{ $short }}</span>
                                @else
                                    <span class="badge badge-ok">Enough</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($hasShortage)
            <div class="alert alert-warning" role="alert">
                <strong>Not enough materials to build {{ $buildQty }} unit(s).</strong>
                <p>Order the missing parts from <a href="{{ route('inventory.index') }}">Inventory</a> and receive them before starting production.</p>
            </div>
        @else
            <div class="alert alert-success" role="alert">
                <strong>Enough materials.</strong>
                <p>All parts are available to build {{ $buildQty }} unit(s).</p>
            </div>
        @endif
    @endif
</div>
@endsection
