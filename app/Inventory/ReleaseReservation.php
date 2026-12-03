<?php

namespace App\Inventory;

use App\Inventory\Exceptions\ReservationNotActive;
use App\Models\InventoryEvent;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReleaseReservation
{
    use RecordsEvents;

    /**
     * Give the units back early, for example when the cart is abandoned.
     *
     * @throws ReservationNotActive
     */
    public function handle(Reservation $reservation, ?User $actor = null): Reservation
    {
        return DB::transaction(function () use ($reservation, $actor) {
            $flipped = DB::table('reservations')
                ->where('id', $reservation->id)
                ->where('status', Reservation::ACTIVE)
                ->update(['status' => Reservation::RELEASED, 'resolved_at' => now(), 'updated_at' => now()]);

            if ($flipped === 0) {
                throw new ReservationNotActive(Reservation::query()->findOrFail($reservation->id)->status);
            }

            DB::table('stock_levels')
                ->where('id', $reservation->stock_level_id)
                ->update([
                    'reserved' => DB::raw('reserved - '.$reservation->quantity),
                    'updated_at' => now(),
                ]);

            $this->record(InventoryEvent::RELEASE, $reservation->stock_level_id, $reservation->quantity, $reservation->id, $actor?->id, 'Released early');

            return $reservation->refresh();
        });
    }
}
