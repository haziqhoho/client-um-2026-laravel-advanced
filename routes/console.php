<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('reports:usage')->dailyAt('06:00');
Schedule::command('bookings:send-reminders')->hourly();
Schedule::command('bookings:release-no-shows')->everyFiveMinutes();
