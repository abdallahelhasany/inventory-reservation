<?php

namespace App\Inventory\Exceptions;

use RuntimeException;

class CannotAdjustBelowReserved extends RuntimeException
{
    public function __construct(public readonly int $reserved)
    {
        parent::__construct("On hand cannot drop below the {$reserved} units currently held");
    }
}
