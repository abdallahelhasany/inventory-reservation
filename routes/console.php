<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('inventory:expire')->everyMinute()->withoutOverlapping();
