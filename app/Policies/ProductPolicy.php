<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    /** The per-SKU timeline shows who holds what, so it is for admins. */
    public function view(User $user, Product $product): bool
    {
        return $user->is_admin;
    }
}
