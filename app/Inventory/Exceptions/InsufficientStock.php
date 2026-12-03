<?php

namespace App\Inventory\Exceptions;

use RuntimeException;

class InsufficientStock extends RuntimeException
{
    public function __construct(public readonly int $available, public readonly int $requested)
    {
        parent::__construct($available > 0
            ? "Only {$available} left"
            : 'Sold out: no units left to reserve');
    }
}
