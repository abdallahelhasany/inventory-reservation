<?php

namespace App\Inventory;

use App\Inventory\Exceptions\CannotAdjustBelowReserved;
use App\Models\InventoryEvent;
use App\Models\StockLevel;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AdjustStock
{
    use RecordsEvents;

    /**
     * Receive or write off units. On hand may never fall below what is currently held.
     *
     * @throws CannotAdjustBelowReserved
     */
    public function handle(StockLevel $level, int $delta, ?User $actor = null, ?string $note = null): StockLevel
    {
        return DB::transaction(function () use ($level, $delta, $actor, $note) {
            $changed = DB::table('stock_levels')
                ->where('id', $level->id)
                ->whereRaw('on_hand + ? >= reserved', [$delta])
                ->update([
                    'on_hand' => DB::raw('on_hand + ('.$delta.')'),
                    'updated_at' => now(),
                ]);

            if ($changed === 0) {
                throw new CannotAdjustBelowReserved(StockLevel::query()->findOrFail($level->id)->reserved);
            }

            $this->record(InventoryEvent::ADJUST, $level->id, $delta, null, $actor?->id, $note ?: 'Manual adjustment');

            return $level->refresh();
        });
    }
}
