<?php

namespace App\Policies;

use App\Models\User;

class InventoryEventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_admin;
    }
}
