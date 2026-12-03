<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReserveRequest;
use App\Inventory\CommitReservation;
use App\Inventory\Exceptions\InsufficientStock;
use App\Inventory\Exceptions\ReservationNotActive;
use App\Inventory\ReleaseReservation;
use App\Inventory\ReserveStock;
use App\Models\Reservation;
use App\Models\StockLevel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReservationApiController extends Controller
{
    public function stock(): JsonResponse
    {
        $levels = StockLevel::query()->with(['product', 'location'])->get()->map(fn (StockLevel $l) => [
            'sku' => $l->product->sku,
            'location' => $l->location->code,
            'on_hand' => $l->on_hand,
            'reserved' => $l->reserved,
            'available' => $l->available,
        ]);

        return response()->json(['data' => $levels]);
    }

    public function store(ReserveRequest $request, ReserveStock $reserve): JsonResponse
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
            return response()->json([
                'message' => $e->getMessage(),
                'available' => $e->available,
                'requested' => $e->requested,
            ], 409);
        }

        return response()->json(['data' => $this->present($reservation)], 201);
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $reservation = $this->find($request, $uuid);

        return response()->json(['data' => $this->present($reservation)]);
    }

    public function commit(Request $request, string $uuid, CommitReservation $commit): JsonResponse
    {
        $reservation = $this->find($request, $uuid);

        try {
            $commit->handle($reservation, $request->user());
        } catch (ReservationNotActive $e) {
            return response()->json(['message' => $e->getMessage(), 'status' => $e->status], 409);
        }

        return response()->json(['data' => $this->present($reservation->refresh())]);
    }

    public function release(Request $request, string $uuid, ReleaseReservation $release): JsonResponse
    {
        $reservation = $this->find($request, $uuid);

        try {
            $release->handle($reservation, $request->user());
        } catch (ReservationNotActive $e) {
            return response()->json(['message' => $e->getMessage(), 'status' => $e->status], 409);
        }

        return response()->json(['data' => $this->present($reservation->refresh())]);
    }

    private function find(Request $request, string $uuid): Reservation
    {
        $reservation = Reservation::query()->where('uuid', $uuid)->firstOrFail();

        abort_unless($request->user()->can('view', $reservation), 403, 'This reservation belongs to someone else.');

        return $reservation;
    }

    private function present(Reservation $reservation): array
    {
        $reservation->loadMissing('stockLevel.product', 'stockLevel.location');

        return [
            'uuid' => $reservation->uuid,
            'sku' => $reservation->stockLevel->product->sku,
            'location' => $reservation->stockLevel->location->code,
            'quantity' => $reservation->quantity,
            'status' => $reservation->status,
            'expires_at' => $reservation->expires_at->toIso8601String(),
            'remaining_seconds' => $reservation->remainingSeconds(),
        ];
    }
}
