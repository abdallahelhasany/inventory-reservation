<?php

namespace App\Http\Controllers;

use App\Http\Requests\EventFilterRequest;
use App\Models\InventoryEvent;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(EventFilterRequest $request): View
    {
        $filters = $request->validated();

        $events = InventoryEvent::query()
            ->with(['stockLevel.product', 'stockLevel.location', 'reservation', 'user'])
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filters['sku'] ?? null, fn ($q, $sku) => $q->whereHas('stockLevel.product', fn ($p) => $p->where('sku', 'like', $sku.'%')))
            ->when($filters['location'] ?? null, fn ($q, $code) => $q->whereHas('stockLevel.location', fn ($l) => $l->where('code', $code)))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('events.index', [
            'events' => $events,
            'filters' => $filters,
            'types' => InventoryEvent::TYPES,
            'locations' => \App\Models\Location::query()->orderBy('name')->get(),
        ]);
    }
}
