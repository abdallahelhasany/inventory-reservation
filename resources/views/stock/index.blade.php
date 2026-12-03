@extends('layouts.app')
@section('title', 'Stock')
@section('content')
<div class="page-head">
    <div>
        <h1>Stock</h1>
        <div class="meta">Available is on hand minus active holds. Holds that ran out are released as this page loads.</div>
    </div>
    <a class="btn" href="{{ route('checkout.create') }}">Start a checkout</a>
</div>

<div class="grid cols-3">
    <div class="card stat"><div class="label">On hand</div><div class="value">{{ number_format($totals['on_hand']) }}</div></div>
    <div class="card stat"><div class="label">Reserved</div><div class="value">{{ number_format($totals['reserved']) }}</div></div>
    <div class="card stat"><div class="label">Available</div><div class="value">{{ number_format($totals['available']) }}</div></div>
</div>

<div class="card flush">
    <div class="table-wrap">
    <table>
        <thead>
        <tr>
            <th>SKU</th><th>Item</th><th>Location</th>
            <th class="right">On hand</th><th class="right">Reserved</th><th class="right">Available</th>
            <th>Split</th>
            @can('adjust', $levels->first() ?? new App\Models\StockLevel)<th>Adjust</th>@endcan
        </tr>
        </thead>
        <tbody>
        @forelse ($levels as $level)
            <tr>
                <td>
                    @can('view', $level->product)
                        <a href="{{ route('products.show', $level->product) }}">{{ $level->product->sku }}</a>
                    @else
                        {{ $level->product->sku }}
                    @endcan
                </td>
                <td>{{ $level->product->name }}</td>
                <td>{{ $level->location->name }}</td>
                <td class="right num">{{ $level->on_hand }}</td>
                <td class="right num">{{ $level->reserved }}</td>
                <td class="right num">
                    <span @class(['badge', 'danger' => $level->available === 0, 'warn' => $level->available > 0 && $level->available <= 3, 'ok' => $level->available > 3])>{{ $level->available }}</span>
                </td>
                <td>
                    @php $total = max(1, $level->on_hand); @endphp
                    <div class="bar stack" title="{{ $level->reserved }} of {{ $level->on_hand }} held">
                        <i style="width:{{ round($level->available / $total * 100) }}%"></i><i style="width:{{ round(min($level->reserved, $level->on_hand) / $total * 100) }}%"></i>
                    </div>
                </td>
                @can('adjust', $level)
                    <td>
                        <form class="inline-form" method="post" action="{{ route('stock.adjust', $level) }}">
                            @csrf
                            <input name="delta" type="number" placeholder="+/-" aria-label="Change on hand for {{ $level->product->sku }}">
                            <button class="btn secondary small" type="submit">Apply</button>
                        </form>
                    </td>
                @endcan
            </tr>
        @empty
            <tr><td colspan="8"><div class="empty">No stock yet.</div></td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
@if ($errors->has('delta'))<div class="alert danger">{{ $errors->first('delta') }}</div>@endif
<div class="legend"><span><i class="dot"></i>Available</span><span><i class="dot sky"></i>Held</span></div>
@endsection
