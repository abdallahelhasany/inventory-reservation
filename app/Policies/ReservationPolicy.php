<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;

class ReservationPolicy
{
    public function view(User $user, Reservation $reservation): bool
    {
        return $user->is_admin || $reservation->user_id === $user->id;
    }

    public function commit(User $user, Reservation $reservation): bool
    {
        return $this->view($user, $reservation);
    }

    public function release(User $user, Reservation $reservation): bool
    {
        return $this->view($user, $reservation);
    }
}
