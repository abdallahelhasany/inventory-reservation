<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['stock_level_id', 'reservation_id', 'user_id', 'type', 'quantity', 'on_hand_after', 'reserved_after', 'note'])]
class InventoryEvent extends Model
{
    public const RESERVE = 'reserve';
    public const RELEASE = 'release';
    public const COMMIT = 'commit';
    public const EXPIRE = 'expire';
    public const ADJUST = 'adjust';

    public const TYPES = [self::RESERVE, self::RELEASE, self::COMMIT, self::EXPIRE, self::ADJUST];

    public $timestamps = false;

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function stockLevel(): BelongsTo
    {
        return $this->belongsTo(StockLevel::class);
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
