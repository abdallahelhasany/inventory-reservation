@extends('layouts.app')
@section('title', 'Your hold')
@section('content')
@php
    $badge = ['active' => 'brand', 'committed' => 'ok', 'released' => '', 'expired' => 'warn'][$reservation->status] ?? '';
@endphp
<div class="page-head">
    <div>
        <h1>Your hold</h1>
        <div class="meta">{{ $reservation->quantity }} x {{ $reservation->stockLevel->product->name }} ({{ $reservation->stockLevel->product->sku }}) at {{ $reservation->stockLevel->location->name }}</div>
    </div>
    <a class="btn secondary" href="{{ route('checkout.create') }}">Back to checkout</a>
</div>

@if ($errors->has('reservation'))<div class="alert danger">{{ $errors->first('reservation') }}</div>@endif

<div class="card"
     id="hold"
     data-status-url="{{ route('reservations.status', $reservation) }}"
     data-remaining="{{ $reservation->remainingSeconds() }}"
     data-status="{{ $reservation->status }}">
    <div class="meta">Status <span id="status-badge" class="badge {{ $badge }}">{{ ucfirst($reservation->status) }}</span></div>
    <div id="countdown" class="countdown num">{{ gmdate('i:s', $reservation->remainingSeconds()) }}</div>
    <p id="explain" class="meta">
        @if ($reservation->isActive())
            The units are held for you until the timer runs out. After that they go back on sale.
        @elseif ($reservation->status === 'expired')
            The hold ran out and the units went back to stock.
        @elseif ($reservation->status === 'committed')
            Order placed. The units were taken off the shelf.
        @else
            You released this hold and the units went back to stock.
        @endif
    </p>
    <div class="meta">Available now for this SKU at this location: <strong id="available" class="num">{{ $reservation->stockLevel->available }}</strong></div>

    <div class="actions" id="actions" @if (! $reservation->isActive()) hidden @endif>
        <form method="post" action="{{ route('reservations.commit', $reservation) }}">@csrf<button class="btn" type="submit">Place order</button></form>
        <form method="post" action="{{ route('reservations.release', $reservation) }}">@csrf<button class="btn secondary" type="submit">Abandon cart</button></form>
    </div>
</div>

<script>
(function () {
    var card = document.getElementById('hold');
    var countdown = document.getElementById('countdown');
    var badge = document.getElementById('status-badge');
    var explain = document.getElementById('explain');
    var actions = document.getElementById('actions');
    var available = document.getElementById('available');
    var remaining = parseInt(card.dataset.remaining, 10);
    var status = card.dataset.status;
    var url = card.dataset.statusUrl;

    function fmt(s) { return String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0'); }

    function render() {
        countdown.textContent = fmt(Math.max(0, remaining));
        if (status === 'expired') { countdown.classList.add('ended'); badge.textContent = 'Expired'; badge.className = 'badge warn'; explain.textContent = 'The hold ran out and the units went back to stock.'; actions.hidden = true; }
        if (status === 'committed') { countdown.classList.add('done'); }
    }

    function poll() {
        fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                status = d.status; remaining = d.remaining_seconds; available.textContent = d.available;
                render();
                if (status !== 'active') { clearInterval(ticker); clearInterval(poller); }
            });
    }

    render();
    if (status !== 'active') { return; }
    var ticker = setInterval(function () {
        remaining -= 1;
        if (remaining <= 0) { remaining = 0; render(); poll(); }
        else { render(); }
    }, 1000);
    var poller = setInterval(poll, 5000);
})();
</script>
@endsection
