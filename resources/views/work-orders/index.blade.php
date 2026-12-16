@extends('layouts.app')

@section('title', 'Work Orders')
@section('heading', 'Work Orders')
@section('heading_zh', '製令')

@section('content')
<p><a href="{{ route('work-orders.create') }}" class="btn">+ New Work Order</a></p>

@if ($workOrders->isEmpty())
    <p class="empty-note">No work orders yet. Create one to start production.</p>
@else
    <div class="panel">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Item</th>
                        <th class="num">Quantity</th>
                        <th>Progress (Good / Qty)</th>
                        <th>Issued</th>
                        <th>Defective</th>
                        <th>Status</th>
                        <th>Due Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($workOrders as $wo)
                        @php $woShortages = $shortages[$wo->id] ?? []; @endphp
                        <tr>
                            <td><strong>{{ $wo->code }}</strong></td>
                            <td>{{ $wo->item->name ?? $wo->item }}</td>
                            <td class="num">{{ $wo->quantity }}</td>
                            <td>
                                {{ $wo->good_qty }} / {{ $wo->quantity }}
                                @php $pct = $wo->quantity > 0 ? round($wo->good_qty / $wo->quantity * 100) : 0; @endphp
                                <div class="progress" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progress for {{ $wo->code }}">
                                    <div class="progress-bar" style="width: {{ $pct }}%;"></div>
                                </div>
                            </td>
                            <td class="num">{{ $wo->issued_qty }}</td>
                            <td class="num">{{ $wo->defective_qty }}</td>
                            <td>
                                @if ($wo->status === 'completed')
                                    <span class="badge badge-done">Completed</span>
                                @elseif ($wo->status === 'in_progress')
                                    <span class="badge badge-progress">In progress</span>
                                @else
                                    <span class="badge badge-pending">{{ ucfirst($wo->status) }}</span>
                                @endif
                            </td>
                            <td>{{ $wo->due_date ? \Carbon\Carbon::parse($wo->due_date)->format('Y-m-d') : '—' }}</td>
                            <td>
                                @if ($wo->status === 'pending')
                                    <form method="POST" action="{{ route('work-orders.start', $wo) }}" class="inline-form">
                                        @csrf
                                        <button type="submit" class="btn btn-sm" {{ !empty($woShortages) ? 'disabled' : '' }} @if(!empty($woShortages)) title="Cannot start: materials are short. Order the missing materials from Inventory first." @endif>Start</button>
                                    </form>
                                @elseif ($wo->status === 'in_progress')
                                    <form method="POST" action="{{ route('work-orders.complete', $wo) }}" class="inline-form">
                                        @csrf
                                        <label for="good_qty_{{ $wo->id }}" class="sr-only" style="position:absolute;left:-9999px;">Good quantity for {{ $wo->code }}</label>
                                        <input type="number" id="good_qty_{{ $wo->id }}" name="good_qty" min="0" max="{{ $wo->quantity }}" value="{{ $wo->quantity }}" required aria-label="Good quantity">
                                        <label for="defective_qty_{{ $wo->id }}" class="sr-only" style="position:absolute;left:-9999px;">Defective quantity for {{ $wo->code }}</label>
                                        <input type="number" id="defective_qty_{{ $wo->id }}" name="defective_qty" min="0" max="{{ $wo->quantity }}" value="0" required aria-label="Defective quantity">
                                        <button type="submit" class="btn btn-success btn-sm" {{ !empty($woShortages) ? 'disabled' : '' }} @if(!empty($woShortages)) title="Cannot complete: materials are short. Order the missing materials from Inventory first." @endif>Complete</button>
                                    </form>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                        </tr>
                        @if (!empty($woShortages))
                            <tr>
                                <td colspan="9">
                                    <div class="alert alert-warning" role="alert" style="margin-bottom:0;">
                                        <strong>Material shortage — cannot start or complete {{ $wo->code }} yet.</strong>
                                        <ul>
                                            @foreach ($woShortages as $shortage)
                                                <li>{{ $shortage['item'] }}: need {{ $shortage['need'] }}, available {{ $shortage['available'] }}, short {{ $shortage['short'] }}</li>
                                            @endforeach
                                        </ul>
                                        <p><a href="{{ route('inventory.index') }}">Order the missing materials from Inventory</a> — then receive them before starting.</p>
                                    </div>
                                </td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
