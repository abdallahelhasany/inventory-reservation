<?php

namespace App\Inventory;

use App\Inventory\Exceptions\InsufficientStock;
use App\Models\InventoryEvent;
use App\Models\Reservation;
use App\Models\StockLevel;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReserveStock
{
    use RecordsEvents;

    public function __construct(private readonly ExpireReservations $expire)
    {
    }

    /**
     * Take `$quantity` units off the available pool for `$ttlSeconds`.
     *
     * The check and the increment are one conditional UPDATE, so two buyers racing for the
     * last unit cannot both pass: the database serialises the writes and the loser matches
     * zero rows.
     *
     * @throws InsufficientStock
     */
    public function handle(StockLevel $level, int $quantity, ?User $user = null, ?string $holder = null, ?int $ttlSeconds = null): Reservation
    {
        $ttl = $ttlSeconds ?? (int) config('inventory.default_ttl_seconds');

        // Holds that already lapsed must not block a new buyer, even if the sweep has not run yet.
        // Done in its own transaction so a refusal below does not undo the release.
        $this->expire->forStockLevel($level->id);

        return DB::transaction(function () use ($level, $quantity, $user, $holder, $ttl) {
            $claimed = DB::table('stock_levels')
                ->where('id', $level->id)
                ->whereRaw('on_hand - reserved >= ?', [$quantity])
                ->update([
                    'reserved' => DB::raw('reserved + '.$quantity),
                    'updated_at' => now(),
                ]);

            if ($claimed === 0) {
                $fresh = StockLevel::query()->findOrFail($level->id);

                throw new InsufficientStock($fresh->available, $quantity);
            }

            $reservation = Reservation::create([
                'uuid' => (string) Str::uuid(),
                'stock_level_id' => $level->id,
                'user_id' => $user?->id,
                'holder' => $holder ?: ($user?->name ?? 'Guest'),
                'quantity' => $quantity,
                'ttl_seconds' => $ttl,
                'status' => Reservation::ACTIVE,
                'expires_at' => now()->addSeconds($ttl),
            ]);

            $this->record(InventoryEvent::RESERVE, $level->id, $quantity, $reservation->id, $user?->id, "Held for {$ttl}s");

            return $reservation;
        });
    }
}
