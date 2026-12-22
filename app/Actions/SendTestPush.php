<?php

namespace App\Actions;

use App\Models\User;
use App\Notifications\TestPushMessage;
use Minishlink\WebPush\MessageSentReport;
use NotificationChannels\WebPush\WebPushChannel;

/**
 * Sends a push notification straight away, without the queue, so the person
 * testing knows at once whether the push service accepted it.
 */
class SendTestPush
{
    public function __construct(private WebPushChannel $channel) {}

    /**
     * @return array{sent: int, errors: list<string>}
     */
    public function handle(User $user): array
    {
        $reports = collect($this->channel->send($user, new TestPushMessage));

        [$delivered, $refused] = $reports->partition(fn (MessageSentReport $report): bool => $report->isSuccess());

        return [
            'sent' => $delivered->count(),
            'errors' => array_values($refused->map(fn (MessageSentReport $report): string => $report->getReason())->all()),
        ];
    }
}
