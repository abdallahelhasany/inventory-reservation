<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdjustStockRequest;
use App\Inventory\AdjustStock;
use App\Inventory\ExpireReservations;
use App\Inventory\Exceptions\CannotAdjustBelowReserved;
use App\Models\StockLevel;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StockController extends Controller
{
    public function index(ExpireReservations $expire): View
    {
        $expire->handle();

        $levels = StockLevel::query()
            ->with(['product', 'location'])
            ->join('products', 'products.id', '=', 'stock_levels.product_id')
            ->join('locations', 'locations.id', '=', 'stock_levels.location_id')
            ->orderBy('products.sku')
            ->orderBy('locations.name')
            ->select('stock_levels.*')
            ->get();

        return view('stock.index', [
            'levels' => $levels,
            'totals' => [
                'on_hand' => $levels->sum('on_hand'),
                'reserved' => $levels->sum('reserved'),
                'available' => $levels->sum(fn (StockLevel $l) => $l->available),
            ],
        ]);
    }

    public function adjust(AdjustStockRequest $request, StockLevel $stockLevel, AdjustStock $adjust): RedirectResponse
    {
        try {
            $adjust->handle($stockLevel, (int) $request->integer('delta'), $request->user(), $request->input('note'));
        } catch (CannotAdjustBelowReserved $e) {
            return back()->withErrors(['delta' => $e->getMessage()])->withInput();
        }

        return back()->with('status', 'Stock updated.');
    }
}
