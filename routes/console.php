<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('pemesanan:sapu')->everyMinute()->withoutOverlapping();
Schedule::command('rentra:backup')->dailyAt('02:00')->withoutOverlapping();
Schedule::command('queue:prune-failed', ['--hours' => 336])->daily()->withoutOverlapping();
