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
    |--------------------------------------------------------------------------
    | Billing
    |--------------------------------------------------------------------------
    |
    | price: the Stripe Price id of the monthly subscription.
    | tax_rate: the Stripe Tax Rate id for Belgian VAT (21 %), added to every invoice.
    | monthly_price: the price excluding VAT, in euros, shown to artisans and
    | used for the monthly recurring revenue in the admin.
    | Online payment stays hidden until the Stripe keys and price are set.
    |
    */

    'billing' => [
        'price' => env('STRIPE_PRICE'),
        'tax_rate' => env('STRIPE_TAX_RATE'),
        'monthly_price' => (float) env('RAPPELO_MONTHLY_PRICE', 29),
        'sync_days' => 35,
    ],

    /*
    | A cancelled artisan's data is kept this many days, then deleted (invoices excepted).
    */
    'cancelled_retention_days' => 30,

    /*
    | Cloudflare Turnstile protects the public form when both keys are set.
    */
    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret' => env('TURNSTILE_SECRET'),
    ],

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
