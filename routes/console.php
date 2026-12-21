<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('appointments:send-reminders')->hourly()->between('8:00', '20:00')->withoutOverlapping();
Schedule::command('companies:suspend-overdue')->dailyAt('03:00');
Schedule::command('companies:reset-sms-usage')->monthlyOn(1, '00:05');
Schedule::command('rappelo:purge-expired-data')->dailyAt('04:00');
