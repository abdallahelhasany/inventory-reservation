@extends('layouts.app')
@section('title', 'Event log')
@section('content')
<div class="page-head">
    <div>
        <h1>Event log</h1>
        <div class="meta">Every reserve, release, commit, expire and stock adjustment, newest first. Times are UTC.</div>
    </div>
</div>

<div class="card flush">
    <form class="filters" method="get" action="{{ route('events.index') }}">
        <div class="field">
            <label for="type">Event</label>
            <select id="type" name="type">
                <option value="">All</option>
                @foreach ($types as $type)<option value="{{ $type }}" @selected(($filters['type'] ?? '') === $type)>{{ ucfirst($type) }}</option>@endforeach
            </select>
            @error('type')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="sku">SKU starts with</label>
            <input id="sku" name="sku" value="{{ $filters['sku'] ?? '' }}">
        </div>
        <div class="field">
            <label for="location">Location</label>
            <select id="location" name="location">
                <option value="">All</option>
                @foreach ($locations as $location)<option value="{{ $location->code }}" @selected(($filters['location'] ?? '') === $location->code)>{{ $location->name }}</option>@endforeach
            </select>
        </div>
        <button class="btn" type="submit">Filter</button>
        <a class="btn quiet" href="{{ route('events.index') }}">Reset</a>
    </form>
    <div class="table-wrap">
    <table>
        <thead><tr><th>When</th><th>Event</th><th>SKU</th><th>Location</th><th class="right">Units</th><th class="right">On hand after</th><th class="right">Reserved after</th><th>By</th><th>Note</th></tr></thead>
        <tbody>
        @forelse ($events as $event)
            <tr>
                <td class="num meta">{{ $event->created_at->format('Y-m-d H:i:s') }}</td>
                <td><span @class(['badge', 'brand' => $event->type === 'reserve', 'ok' => $event->type === 'commit', 'warn' => $event->type === 'expire'])>{{ ucfirst($event->type) }}</span></td>
                <td>{{ $event->stockLevel->product->sku }}</td>
                <td>{{ $event->stockLevel->location->code }}</td>
                <td class="right num">{{ $event->quantity > 0 && $event->type === 'adjust' ? '+' : '' }}{{ $event->quantity }}</td>
                <td class="right num">{{ $event->on_hand_after }}</td>
                <td class="right num">{{ $event->reserved_after }}</td>
                <td>{{ $event->user?->name ?? 'System' }}</td>
                <td class="meta">{{ $event->note }}</td>
            </tr>
        @empty
            <tr><td colspan="9"><div class="empty">No events match.</div></td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    @if ($events->hasPages())<div class="pager">{{ $events->links() }}</div>@endif
</div>
@endsection
