<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Stock') | Inventory Reservation</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="site-header">
    <div class="inner">
        <div class="brand"><strong>Abdallah Elhasany</strong><span>Inventory Reservation</span></div>
        @auth
            <nav class="nav">
                <a href="{{ route('stock.index') }}" @class(['active' => request()->routeIs('stock.*', 'products.*')])>Stock</a>
                <a href="{{ route('checkout.create') }}" @class(['active' => request()->routeIs('checkout.*', 'reservations.*')])>Checkout demo</a>
                @can('viewAny', App\Models\InventoryEvent::class)
                    <a href="{{ route('events.index') }}" @class(['active' => request()->routeIs('events.*')])>Event log</a>
                @endcan
            </nav>
            <div class="userbox">
                <span>{{ auth()->user()->name }}@if (auth()->user()->is_admin) (admin)@endif</span>
                <form method="post" action="{{ route('logout') }}">@csrf<button class="btn quiet small" type="submit">Sign out</button></form>
            </div>
        @endauth
    </div>
</header>
<main>
    @if (session('status'))<div class="alert ok">{{ session('status') }}</div>@endif
    @yield('content')
</main>
<footer class="site-footer">Abdallah Elhasany | عبدالله الحسني</footer>
</body>
</html>
