<?php

namespace App\Policies;

use App\Models\StockLevel;
use App\Models\User;

class StockLevelPolicy
{
    public function adjust(User $user, StockLevel $level): bool
    {
        return $user->is_admin;
    }
}
