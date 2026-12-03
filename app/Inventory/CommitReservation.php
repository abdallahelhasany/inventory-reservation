<?php

namespace App\Inventory;

use App\Inventory\Exceptions\ReservationNotActive;
use App\Models\InventoryEvent;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CommitReservation
{
    use RecordsEvents;

    public function __construct(private readonly ExpireReservations $expire)
    {
    }

    /**
     * Turn the hold into a real stock decrement (the order was placed).
     *
     * A hold that ran out of time cannot be committed, even if the sweep has not reached it yet:
     * the units may already be promised to someone else.
     *
     * @throws ReservationNotActive
     */
    public function handle(Reservation $reservation, ?User $actor = null): Reservation
    {
        if ($reservation->isLapsed()) {
            $this->expire->forReservation($reservation);

            throw new ReservationNotActive(Reservation::EXPIRED);
        }

        return DB::transaction(function () use ($reservation, $actor) {
            $flipped = DB::table('reservations')
                ->where('id', $reservation->id)
                ->where('status', Reservation::ACTIVE)
                ->where('expires_at', '>', now())
                ->update(['status' => Reservation::COMMITTED, 'resolved_at' => now(), 'updated_at' => now()]);

            if ($flipped === 0) {
                $current = Reservation::query()->findOrFail($reservation->id);
                $status = $current->isLapsed() ? Reservation::EXPIRED : $current->status;

                throw new ReservationNotActive($status);
            }

            DB::table('stock_levels')
                ->where('id', $reservation->stock_level_id)
                ->update([
                    'on_hand' => DB::raw('on_hand - '.$reservation->quantity),
                    'reserved' => DB::raw('reserved - '.$reservation->quantity),
                    'updated_at' => now(),
                ]);

            $this->record(InventoryEvent::COMMIT, $reservation->stock_level_id, $reservation->quantity, $reservation->id, $actor?->id, 'Order placed');

            return $reservation->refresh();
        });
    }
}
