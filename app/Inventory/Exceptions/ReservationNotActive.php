<?php

namespace App\Inventory\Exceptions;

use RuntimeException;

class ReservationNotActive extends RuntimeException
{
    public function __construct(public readonly string $status)
    {
        parent::__construct(match ($status) {
            'expired' => 'This hold has expired and its units went back to stock',
            'released' => 'This hold was already released',
            'committed' => 'This hold was already committed to an order',
            default => 'This hold is no longer active',
        });
    }
}
