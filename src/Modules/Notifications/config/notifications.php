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
];
