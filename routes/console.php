<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('marketplace:tick')->everyMinute()->withoutOverlapping();
Schedule::command('marketplace:reconcile')->dailyAt('03:00');
