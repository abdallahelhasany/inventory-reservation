<?php

namespace App\Inventory;

use App\Models\InventoryEvent;
use App\Models\Reservation;
use Illuminate\Support\Facades\DB;

class ExpireReservations
{
    use RecordsEvents;

    /** Expire every lapsed hold. Safe to run any number of times. Returns how many were released. */
    public function handle(): int
    {
        return $this->sweep(Reservation::query());
    }

    public function forStockLevel(int $stockLevelId): int
    {
        return $this->sweep(Reservation::query()->where('stock_level_id', $stockLevelId));
    }

    public function forReservation(Reservation $reservation): bool
    {
        return $this->expireOne($reservation->id) !== null;
    }

    private function sweep($query): int
    {
        $count = 0;

        $query->active()
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->pluck('id')
            ->each(function (int $id) use (&$count) {
                if ($this->expireOne($id) !== null) {
                    $count++;
                }
            });

        return $count;
    }

    /** Returns the expired reservation, or null if someone else already resolved it. */
    private function expireOne(int $id): ?Reservation
    {
        return DB::transaction(function () use ($id) {
            $flipped = DB::table('reservations')
                ->where('id', $id)
                ->where('status', Reservation::ACTIVE)
                ->where('expires_at', '<=', now())
                ->update(['status' => Reservation::EXPIRED, 'resolved_at' => now(), 'updated_at' => now()]);

            if ($flipped === 0) {
                return null;
            }

            $reservation = Reservation::query()->findOrFail($id);

            DB::table('stock_levels')
                ->where('id', $reservation->stock_level_id)
                ->update([
                    'reserved' => DB::raw('reserved - '.$reservation->quantity),
                    'updated_at' => now(),
                ]);

            $this->record(InventoryEvent::EXPIRE, $reservation->stock_level_id, $reservation->quantity, $reservation->id, $reservation->user_id, 'Hold window ended');

            return $reservation;
        });
    }
}
