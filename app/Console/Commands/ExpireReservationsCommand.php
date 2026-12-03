<?php

namespace App\Console\Commands;

use App\Inventory\ExpireReservations;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('inventory:expire')]
#[Description('Release every reservation whose hold window has ended')]
class ExpireReservationsCommand extends Command
{
    public function handle(ExpireReservations $expire): int
    {
        $count = $expire->handle();

        $this->info($count === 1 ? '1 reservation expired.' : "{$count} reservations expired.");

        return self::SUCCESS;
    }
}
