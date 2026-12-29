<?php

use App\Jobs\RecordQueueHeartbeat;
use App\Support\LaunchChecklist;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Schedule::command('appointments:send-reminders')->hourly()->between('8:00', '20:00')->withoutOverlapping();
Schedule::command('companies:suspend-overdue')->dailyAt('03:00');
Schedule::command('companies:reset-sms-usage')->dailyAt('00:05');
Schedule::command('rappelo:purge-expired-data')->dailyAt('04:00');
Schedule::command('companies:send-trial-reminders')->dailyAt('09:00');
Schedule::command('billing:sync --days=35')->dailyAt('02:00')->withoutOverlapping();
Schedule::command('rappelo:backup')->dailyAt('01:30');
// Numbers that finished their rest, and artisans reactivated without a number.
Schedule::command('rappelo:assign-numbers')->hourly()->withoutOverlapping();

Schedule::call(fn (): bool => Cache::forever(LaunchChecklist::SCHEDULER_HEARTBEAT, now()->getTimestamp()))->name('heartbeat')->everyMinute();
Schedule::job(new RecordQueueHeartbeat)->everyFiveMinutes();
