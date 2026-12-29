<?php

return [
    /*
     * An email address gets messages only after its owner confirms it. An address that nobody confirmed is deleted
     * after the given days. The same address gets at most one confirmation email in the given minutes.
     */
    'confirmation' => [
        'expires_days' => (int) env('NOTIFICATIONS_CONFIRMATION_DAYS', 7),
        'resend_minutes' => (int) env('NOTIFICATIONS_CONFIRMATION_RESEND_MINUTES', 10),
    ],

    /*
     * The push services of the browsers: Chrome, Edge, Firefox and Safari. A browser with another address is refused.
     */
    'push_hosts' => [
        'fcm.googleapis.com',
        'jmt17.google.com',
        '*.push.services.mozilla.com',
        '*.notify.windows.com',
        '*.push.apple.com',
    ],

    /*
     * How many messages each channel may send in a minute and in 24 hours. The mail provider sets the email limits.
     * Null is no limit. Confirmation emails and test emails do not count here.
     */
    'limits' => [
        'email' => [
            'per_minute' => (int) env('NOTIFICATIONS_EMAIL_PER_MINUTE', 20),
            'per_day' => (int) env('NOTIFICATIONS_EMAIL_PER_DAY', 300),
        ],
        'push' => [
            'per_minute' => null,
            'per_day' => null,
        ],
    ],
];
