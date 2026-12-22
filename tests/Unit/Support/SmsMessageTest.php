<?php

use App\Models\Company;
use App\Notifications\Messages\SmsMessage;

test('the parts billed for an SMS depend on its length and characters', function (string $body, int $parts) {
    expect((new SmsMessage(new Company, 'test', $body))->parts())->toBe($parts);
})->with([
    'one full SMS' => [str_repeat('é', 160), 1],
    'one character too many' => [str_repeat('a', 161), 2],
    'a circumflex accent shortens the SMS' => [str_repeat('ê', 71), 2],
    'the euro sign takes two places' => [str_repeat('€', 81), 2],
    'an emoji takes two places' => [str_repeat('👍', 36), 2],
    'quotes and dashes are made plain' => ['« Fuite » – '.str_repeat('a', 140), 1],
]);
