<?php

namespace App\Http\Controllers;

use App\Inventory\CommitReservation;
use App\Inventory\ExpireReservations;
use App\Inventory\Exceptions\ReservationNotActive;
use App\Inventory\ReleaseReservation;
use App\Models\Reservation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function show(Reservation $reservation, ExpireReservations $expire): View
    {
        $this->authorize('view', $reservation);

        $expire->forReservation($reservation);

        return view('reservations.show', ['reservation' => $reservation->refresh()->load('stockLevel.product', 'stockLevel.location')]);
    }

    /** Polled by the checkout page so the countdown flips to "expired" the moment the hold lapses. */
    public function status(Reservation $reservation, ExpireReservations $expire): JsonResponse
    {
        $this->authorize('view', $reservation);

        $expire->forReservation($reservation);
        $reservation->refresh()->load('stockLevel');

        return response()->json([
            'status' => $reservation->status,
            'remaining_seconds' => $reservation->remainingSeconds(),
            'available' => $reservation->stockLevel->available,
        ]);
    }

    public function commit(Request $request, Reservation $reservation, CommitReservation $commit): RedirectResponse
    {
        $this->authorize('commit', $reservation);

        try {
            $commit->handle($reservation, $request->user());
        } catch (ReservationNotActive $e) {
            return back()->withErrors(['reservation' => $e->getMessage()]);
        }

        return back()->with('status', 'Order placed. The units left stock.');
    }

    public function release(Request $request, Reservation $reservation, ReleaseReservation $release): RedirectResponse
    {
        $this->authorize('release', $reservation);

        try {
            $release->handle($reservation, $request->user());
        } catch (ReservationNotActive $e) {
            return back()->withErrors(['reservation' => $e->getMessage()]);
        }

        return back()->with('status', 'Hold released. The units are available again.');
    }
}
