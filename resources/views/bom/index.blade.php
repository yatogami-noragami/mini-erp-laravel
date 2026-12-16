@extends('layouts.app')

@section('title', 'BOM')
@section('heading', 'BOM')
@section('heading_zh', '料表')

@section('content')
<p class="muted">A bill of materials (BOM) lists the parts needed to build one unit of a finished item.</p>

@if ($boms->isEmpty())
    <p class="empty-note">No bills of materials yet.</p>
@else
    <div class="panel">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Finished Item</th>
                        <th class="num">Unit Cost</th>
                        <th class="num">Parts</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($boms as $bom)
                        <tr>
                            <td><strong>{{ $bom->item->name ?? $bom->item }}</strong></td>
                            <td class="num">${{ number_format($bom->unit_cost, 2) }}</td>
                            <td class="num">{{ $bom->items->count() }}</td>
                            <td><a href="{{ route('bom.show', $bom) }}" class="btn btn-secondary btn-sm">View BOM</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
