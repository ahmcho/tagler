<?php

return [
    'messages' => [
        'subscriber_created' => 'Subscriber added. A confirmation email is on its way.',
        'subscriber_updated' => 'Subscriber updated.',
        'subscriber_deleted' => 'Subscriber deleted.',
    ],
    'confirm_email' => [
        'subject' => 'Confirm your subscription to :site',
        'title' => 'Confirm your subscription',
        'text' => 'Somebody asked to send the messages of :site to this email address. Confirm it to start.',
        'button' => 'Confirm',
        'ignore' => 'If it was not you, ignore this email. We delete the address after :days days.',
    ],
    'public' => [
        'confirm' => [
            'title' => 'Confirm your subscription',
            'text' => 'Press the button to get our messages by email.',
            'button' => 'Confirm',
        ],
        'confirmed' => [
            'title' => 'You are subscribed',
            'text' => 'Thank you. You will get our messages by email.',
        ],
        'unsubscribe' => [
            'title' => 'Unsubscribe',
            'text' => 'Press the button to stop all our messages, by email and in the browser.',
            'button' => 'Unsubscribe',
        ],
        'unsubscribed' => [
            'title' => 'You are unsubscribed',
            'text' => 'You will not get more messages from us.',
        ],
        'invalid' => [
            'title' => 'This link does not work',
            'text' => 'The link is too old or not complete. Subscribe again on the site to get a new one.',
        ],
    ],
];
