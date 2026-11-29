<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('pemesanan:sapu')->everyMinute()->withoutOverlapping();
Schedule::command('rentra:backup')->dailyAt('02:00')->withoutOverlapping();
