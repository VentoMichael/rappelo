<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

/**
 * Proves that a worker handles the queue, for the launch checklist.
 */
class RecordQueueHeartbeat implements ShouldQueue
{
    use Queueable;

    public const CACHE_KEY = 'rappelo-heartbeat:queue';

    public function handle(): void
    {
        Cache::forever(self::CACHE_KEY, now()->getTimestamp());
    }
}
