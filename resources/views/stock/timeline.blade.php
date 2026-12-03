@extends('layouts.app')
@section('title', $product->sku)
@section('content')
<div class="page-head">
    <div>
        <h1>{{ $product->sku }}</h1>
        <div class="meta">{{ $product->name }}. Who holds what, and until when. Times are UTC.</div>
    </div>
    <a class="btn secondary" href="{{ route('stock.index') }}">Back to stock</a>
</div>

@foreach ($levels as $level)
    @php $holds = $active($level); $past = $history($level); @endphp
    <div class="card flush">
        <div class="card-head">
            <h2>{{ $level->location->name }}</h2>
            <div class="meta num">{{ $level->on_hand }} on hand, {{ $level->reserved }} reserved, <strong>{{ $level->available }} available</strong></div>
        </div>
        <div class="table-wrap">
        <table>
            <thead><tr><th>Holder</th><th class="right">Units</th><th>Placed</th><th>Holds until</th><th>Time left</th></tr></thead>
            <tbody>
            @forelse ($holds as $hold)
                <tr>
                    <td><a href="{{ route('reservations.show', $hold) }}">{{ $hold->holder }}</a></td>
                    <td class="right num">{{ $hold->quantity }}</td>
                    <td class="meta">{{ $hold->created_at->format('H:i:s') }}</td>
                    <td class="num">{{ $hold->expires_at->format('H:i:s') }}</td>
                    <td>
                        @php $pct = $hold->ttl_seconds ? round($hold->remainingSeconds() / $hold->ttl_seconds * 100) : 0; @endphp
                        <div class="bar" title="{{ $hold->remainingSeconds() }}s left"><i style="width:{{ $pct }}%"></i></div>
                        <div class="meta num">{{ gmdate('i:s', $hold->remainingSeconds()) }}</div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty">No active holds.</div></td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
        @if ($past->isNotEmpty())
            <div class="card-head"><h2>Recently resolved</h2></div>
            <div class="table-wrap">
            <table>
                <tbody>
                @foreach ($past as $hold)
                    <tr>
                        <td>{{ $hold->holder }}</td>
                        <td class="right num">{{ $hold->quantity }}</td>
                        <td><span @class(['badge', 'ok' => $hold->status === 'committed', 'warn' => $hold->status === 'expired', 'brand' => $hold->status === 'released'])>{{ ucfirst($hold->status) }}</span></td>
                        <td class="meta">{{ $hold->resolved_at?->format('H:i:s') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            </div>
        @endif
    </div>
@endforeach
@endsection
