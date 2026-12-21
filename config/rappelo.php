<?php

return [

    /*
    |--------------------------------------------------------------------------
    | SMS
    |--------------------------------------------------------------------------
    |
    | "log" writes messages to the log and to message_logs without sending
    | anything: use it for the demo. "twilio" sends real SMS.
    | sms_enabled is the global kill switch: false stops every SMS.
    |
    */

    'sms_driver' => env('RAPPELO_SMS_DRIVER', 'log'),

    'sms_enabled' => (bool) env('RAPPELO_SMS_ENABLED', true),

    /*
    | Sender used when an artisan has no Rappelo number of their own yet.
    */
    'sms_from' => env('RAPPELO_SMS_FROM', 'Rappelo'),

    /*
    | Estimated cost of one SMS in euros, stored in message_logs.
    */
    'sms_cost' => (float) env('RAPPELO_SMS_COST', 0.08),

    'voice' => env('RAPPELO_TTS_VOICE', 'Polly.Lea'),

    'safety_message' => 'En cas de danger immédiat, appelez le 112. Pour une odeur de gaz, appelez le 0800 87 087 en Wallonie, le 0800 19 400 à Bruxelles ou le 0800 65 065 en Flandre.',

    /*
    | Trial length for new artisans, in days.
    */
    'trial_days' => (int) env('RAPPELO_TRIAL_DAYS', 60),

    'grace_days' => 7,

    /*
    | Personal data (calls, leads, photos) is deleted after this many months.
    */
    'retention_months' => (int) env('RAPPELO_RETENTION_MONTHS', 12),

    /*
    | How long the passwordless links sent to artisans stay valid, in hours.
    */
    'magic_link_hours' => 24,

    /*
    | Urgent leads are notified again if the artisan has not opened them.
    */
    'urgent_reminder_minutes' => 10,

    'urgent_reminder_attempts' => 2,

];
