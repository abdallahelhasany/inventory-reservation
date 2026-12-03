@extends('layouts.app')
@section('title', 'Checkout demo')
@section('content')
<div class="page-head">
    <div>
        <h1>Checkout demo</h1>
        <div class="meta">Starting a checkout holds the units for a short window. Pick a short one to watch it expire.</div>
    </div>
</div>

<div class="grid cols-2">
    <div class="card">
        <h2>Reserve units</h2>
        <form method="post" action="{{ route('checkout.store') }}">
            @csrf
            <div class="form-row">
                <div class="field">
                    <label for="sku">Item</label>
                    <select id="sku" name="sku">
                        @foreach ($products as $product)
                            <option value="{{ $product->sku }}" @selected(old('sku') === $product->sku)>{{ $product->sku }} - {{ $product->name }}</option>
                        @endforeach
                    </select>
                    @error('sku')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="location">Location</label>
                    <select id="location" name="location">
                        @foreach ($locations as $location)
                            <option value="{{ $location->code }}" @selected(old('location') === $location->code)>{{ $location->name }}</option>
                        @endforeach
                    </select>
                    @error('location')<div class="error">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="form-row">
                <div class="field">
                    <label for="quantity">Quantity</label>
                    <input id="quantity" name="quantity" type="number" min="1" value="{{ old('quantity', 1) }}">
                    @error('quantity')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="ttl_seconds">Hold for</label>
                    <select id="ttl_seconds" name="ttl_seconds">
                        @foreach ($ttlOptions as $seconds)
                            <option value="{{ $seconds }}" @selected((int) old('ttl_seconds', $defaultTtl) === $seconds)>{{ $seconds < 60 ? $seconds.' seconds' : ($seconds / 60).' minutes' }}</option>
                        @endforeach
                    </select>
                    @error('ttl_seconds')<div class="error">{{ $message }}</div>@enderror
                </div>
            </div>
            <button class="btn" type="submit">Reserve</button>
        </form>
    </div>

    <div class="card flush">
        <div class="card-head"><h2>Available right now</h2></div>
        <div class="table-wrap">
        <table>
            <thead><tr><th>SKU</th><th>Location</th><th class="right">Available</th></tr></thead>
            <tbody>
            @foreach ($levels->sortBy(fn ($l) => $l->product->sku.$l->location->name) as $level)
                <tr>
                    <td>{{ $level->product->sku }}</td>
                    <td>{{ $level->location->name }}</td>
                    <td class="right num">{{ $level->available }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
    </div>
</div>

<div class="card flush">
    <div class="card-head"><h2>Your active holds</h2></div>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Item</th><th>Location</th><th class="right">Units</th><th>Time left</th><th></th></tr></thead>
        <tbody>
        @forelse ($holds as $hold)
            <tr>
                <td>{{ $hold->stockLevel->product->sku }}</td>
                <td>{{ $hold->stockLevel->location->name }}</td>
                <td class="right num">{{ $hold->quantity }}</td>
                <td class="num">{{ gmdate('i:s', $hold->remainingSeconds()) }}</td>
                <td class="right"><a href="{{ route('reservations.show', $hold) }}">Open</a></td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="empty">You are not holding anything.</div></td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
@endsection
