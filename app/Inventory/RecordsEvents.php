<?php

namespace App\Inventory;

use App\Models\InventoryEvent;
use App\Models\StockLevel;

trait RecordsEvents
{
    /** Writes the event with the counters as they are right now, inside the caller's transaction. */
    protected function record(string $type, int $stockLevelId, int $quantity, ?int $reservationId = null, ?int $userId = null, ?string $note = null): InventoryEvent
    {
        $level = StockLevel::query()->findOrFail($stockLevelId);

        return InventoryEvent::create([
            'stock_level_id' => $stockLevelId,
            'reservation_id' => $reservationId,
            'user_id' => $userId,
            'type' => $type,
            'quantity' => $quantity,
            'on_hand_after' => $level->on_hand,
            'reserved_after' => $level->reserved,
            'note' => $note,
        ]);
    }
}
