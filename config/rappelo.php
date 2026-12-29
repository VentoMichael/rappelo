<?php

return [

    /*
    |--------------------------------------------------------------------------
    | SMS
    |--------------------------------------------------------------------------
    |
    | "log" writes messages to the log and to message_logs without sending
    | anything: use it for the demo. "twilio" sends real SMS. For free tests with
    | real SMS: "android" (your own phone and plan) or "vonage" (trial credit).
    | sms_enabled is the global kill switch: false stops every SMS.
    |
    */

    'sms_driver' => env('RAPPELO_SMS_DRIVER', 'log'),

    'sms_enabled' => (bool) env('RAPPELO_SMS_ENABLED', true),

    /*
    | Sender used when an artisan has no Rappelo number of their own yet, and for
    | the codes that confirm a phone. Twilio refuses names in Belgium: put a
    | Belgian mobile number there (+32…).
    */
    'sms_from' => env('RAPPELO_SMS_FROM', 'Rappelo'),

    /*
    | Rappelo numbers wait in a stock and go to new artisans by themselves. The
    | admins get an e-mail when low_stock numbers or fewer are left. A number an
    | artisan gave back rests for rest_days before another artisan receives it.
    */
    'numbers' => [
        'low_stock' => 2,
        'rest_days' => 90,
    ],

    /*
    | Where `php artisan rappelo:test-delivery` sends its real test SMS and e-mail.
    | With APP_ENV=local, every real SMS and e-mail also goes there instead of to
    | the demo clients.
    */
    'test' => [
        'phone' => env('RAPPELO_TEST_PHONE'),
        'email' => env('RAPPELO_TEST_EMAIL'),
    ],

    /*
    | Tests an artisan can run per hour from "Tester Rappelo": with Twilio, each
    | one sends real SMS. Raise it on a development machine.
    */
    'tests_per_hour' => (int) env('RAPPELO_TESTS_PER_HOUR', 10),

    /*
    | Estimated cost of one SMS in euros, stored in message_logs.
    */
    'sms_cost' => (float) env('RAPPELO_SMS_COST', 0.08),

    /*
    | Spoken after the artisan's voice message (translated in lang/*.json).
    */
    'safety_message' => 'En cas de danger immédiat, appelez le 112. Pour une odeur de gaz, appelez le 0800 87 087 en Wallonie, le 0800 19 400 à Bruxelles ou le 0800 65 065 en Flandre.',

    /*
    | Trial length for new artisans, in days. When they subscribe during the trial,
    | Stripe starts billing only when it ends.
    */
    'trial_days' => (int) env('RAPPELO_TRIAL_DAYS', 30),

    'grace_days' => 7,

    /*
    |--------------------------------------------------------------------------
    | Peppol e-invoicing
    |--------------------------------------------------------------------------
    |
    | Belgian B2B invoices must go through Peppol. Each Stripe invoice is turned
    | into a UBL (Peppol BIS Billing 3.0) file and handed to an access point.
    | driver: "log" stores the UBL file in storage/app/private/peppol without
    | sending it (demo); "billit" sends it through Billit (https://www.billit.be).
    | seller: Rappelo's own company details, printed as the supplier.
    |
    */

    'peppol' => [
        'driver' => env('RAPPELO_PEPPOL_DRIVER', 'log'),

        'seller' => [
            'name' => env('RAPPELO_SELLER_NAME', 'Rappelo'),
            'vat_number' => env('RAPPELO_SELLER_VAT'),
            'address' => env('RAPPELO_SELLER_ADDRESS'),
            'postcode' => env('RAPPELO_SELLER_POSTCODE'),
            'city' => env('RAPPELO_SELLER_CITY'),
            'email' => env('RAPPELO_SELLER_EMAIL'),
            'iban' => env('RAPPELO_SELLER_IBAN'),
        ],

        'billit' => [
            'url' => env('BILLIT_URL', 'https://api.sandbox.billit.be'),
            'api_key' => env('BILLIT_API_KEY'),
            'party_id' => env('BILLIT_PARTY_ID'),
            'api_key_header' => env('BILLIT_API_KEY_HEADER', 'ApiKey'),
            'party_id_header' => env('BILLIT_PARTY_ID_HEADER', 'PartyID'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Billing
    |--------------------------------------------------------------------------
    |
    | product: the Stripe Product id. Its active monthly and yearly prices are
    | offered to artisans (free prices, such as a 0 € trial price, are ignored).
    | price: the preferred price, or the only one when no product is set.
    | tax_rate: the Stripe Tax Rate id for Belgian VAT (21 %), added to every invoice.
    | monthly_price: the monthly price excluding VAT, in euros, shown when
    | Stripe is not configured or does not answer.
    | Online payment stays hidden until the Stripe keys and a product or price are set.
    |
    */

    'billing' => [
        'product' => env('STRIPE_PRODUCT'),
        'price' => env('STRIPE_PRICE'),
        'tax_rate' => env('STRIPE_TAX_RATE'),
        'monthly_price' => (float) env('RAPPELO_MONTHLY_PRICE', 29.90),
        'sync_days' => 35,
    ],

    /*
    | A cancelled artisan's data is kept this many days, then deleted (invoices excepted).
    */
    'cancelled_retention_days' => 30,

    /*
    | A copy of the SQLite database every night, kept keep_days. Copy this folder
    | to another machine too: a backup on the same disk dies with it.
    */
    'backup' => [
        'disk' => env('RAPPELO_BACKUP_DISK', 'local'),
        'keep_days' => 14,
    ],

    /*
    | Legal pages (resources/views/legal). The company details come from
    | peppol.seller. host and mail_provider are named in the privacy policy.
    | Change updated_at whenever the texts change.
    */
    'legal' => [
        'updated_at' => '2026-12-22',
        'host' => env('RAPPELO_HOST'),
        'mail_provider' => env('RAPPELO_MAIL_PROVIDER'),
        'reviewed' => (bool) env('RAPPELO_LEGAL_REVIEWED', false),
    ],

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
