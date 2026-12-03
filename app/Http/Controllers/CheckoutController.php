<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReserveRequest;
use App\Inventory\ExpireReservations;
use App\Inventory\Exceptions\InsufficientStock;
use App\Inventory\ReserveStock;
use App\Models\Location;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\StockLevel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function create(Request $request, ExpireReservations $expire): View
    {
        $expire->handle();

        return view('checkout.create', [
            'products' => Product::query()->orderBy('sku')->get(),
            'locations' => Location::query()->orderBy('name')->get(),
            'levels' => StockLevel::query()->with(['product', 'location'])->get(),
            'ttlOptions' => config('inventory.ttl_options'),
            'defaultTtl' => config('inventory.default_ttl_seconds'),
            'holds' => Reservation::query()
                ->active()
                ->where('user_id', $request->user()->id)
                ->with('stockLevel.product', 'stockLevel.location')
                ->orderBy('expires_at')
                ->get(),
        ]);
    }

    public function store(ReserveRequest $request, ReserveStock $reserve): RedirectResponse
    {
        try {
            $reservation = $reserve->handle(
                $request->stockLevel(),
                (int) $request->integer('quantity'),
                $request->user(),
                $request->input('holder'),
                $request->filled('ttl_seconds') ? (int) $request->integer('ttl_seconds') : null,
            );
        } catch (InsufficientStock $e) {
            return back()->withErrors(['quantity' => $e->getMessage()])->withInput();
        }

        return redirect()->route('reservations.show', $reservation);
    }
}
