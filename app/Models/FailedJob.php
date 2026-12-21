<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Read-only view of Laravel's failed_jobs table, for the admin.
 *
 * @property int $id
 * @property string $uuid
 * @property string $connection
 * @property string $queue
 * @property string $payload
 * @property string $exception
 * @property Carbon $failed_at
 */
class FailedJob extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'failed_at' => 'datetime',
        ];
    }

    public function displayName(): string
    {
        $payload = json_decode($this->payload, true);

        return class_basename((string) ($payload['displayName'] ?? 'Job'));
    }

    public function shortException(): string
    {
        return Str::limit(Str::before($this->exception, "\n"), 160);
    }
}
