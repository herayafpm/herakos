<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('bookings:expire')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('invoices:generate')->dailyAt('01:00')->withoutOverlapping();
Schedule::command('reminders:send')->dailyAt('08:00')->withoutOverlapping();
Schedule::command('fees:apply')->dailyAt('01:30')->withoutOverlapping();
Schedule::command('queue:work --stop-when-empty --tries=3')->everyMinute()->withoutOverlapping();
