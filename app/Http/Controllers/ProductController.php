<?php

namespace App\Http\Controllers;

use App\Inventory\ExpireReservations;
use App\Models\Product;
use App\Models\Reservation;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function show(Product $product, ExpireReservations $expire): View
    {
        $this->authorize('view', $product);

        $expire->handle();

        $levels = $product->stockLevels()
            ->with(['location', 'reservations' => fn ($q) => $q->with('user')->orderBy('expires_at')])
            ->get()
            ->sortBy(fn ($level) => $level->location->name);

        return view('stock.timeline', [
            'product' => $product,
            'levels' => $levels,
            'active' => fn ($level) => $level->reservations->where('status', Reservation::ACTIVE),
            'history' => fn ($level) => $level->reservations
                ->where('status', '!=', Reservation::ACTIVE)
                ->sortByDesc('resolved_at')
                ->take(8),
        ]);
    }
}
