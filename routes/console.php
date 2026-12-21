<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('appointments:send-reminders')->hourly()->between('8:00', '20:00')->withoutOverlapping();
Schedule::command('companies:suspend-overdue')->dailyAt('03:00');
Schedule::command('companies:reset-sms-usage')->monthlyOn(1, '00:05');
Schedule::command('rappelo:purge-expired-data')->dailyAt('04:00');
Schedule::command('companies:send-trial-reminders')->dailyAt('09:00');
Schedule::command('billing:sync --days=35')->dailyAt('02:00')->withoutOverlapping();
