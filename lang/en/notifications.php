<?php

return [
    'messages' => [
        'created' => 'Draft saved. Check it, then send it.',
        'updated' => 'Message updated.',
        'deleted' => 'Message deleted.',
        'started' => 'The send starts within a minute.',
        'scheduled' => 'Message scheduled.',
        'unscheduled' => 'The message is a draft again.',
        'cancelled' => 'The send is cancelled.',
        'retried' => 'The failed messages go out again within a minute.',
        'duplicated' => 'This is a copy. Change it, then save.',
        'test_sent' => 'A test email is on its way to your address.',
        'subscriber_created' => 'Subscriber added. A confirmation email is on its way.',
        'subscriber_updated' => 'Subscriber updated.',
        'subscriber_deleted' => 'Subscriber deleted.',
    ],
    'test_subject' => '[Test] :title',
    'email' => [
        'open' => 'Open',
        'reason' => 'You get this email because you subscribed to :site.',
        'unsubscribe' => 'Unsubscribe',
    ],
    'errors' => [
        'push_service' => 'This browser is not supported.',
        'status' => 'The status of the message changed. Look at the message again.',
        'no_recipients' => 'No subscriber can get this message now.',
        'nothing_to_retry' => 'There is no failed message to send again.',
        'schedule_in_past' => 'Choose a time after now.',
        'no_browser' => 'The browser does not accept notifications any more.',
    ],
    'form' => [
        'title' => 'Get our news',
        'email' => 'Email',
        'submit' => 'Subscribe',
        'check_email' => 'Look in your mailbox. If the address is not confirmed yet, we sent a link to confirm it.',
        'push_turn_on' => 'Get notifications in this browser',
        'push_turn_off' => 'Stop notifications in this browser',
        'push_is_on' => 'Notifications are on in this browser.',
        'push_is_off' => 'Notifications are off in this browser.',
        'push_denied' => 'The browser blocks notifications for this site. Permit them in the browser settings.',
        'error' => 'Something went wrong. Try again later.',
        'too_many' => 'Too many tries. Wait a minute.',
    ],
    'confirm_email' => [
        'subject' => 'Confirm your subscription to :site',
        'title' => 'Confirm your subscription',
        'text' => 'Somebody asked to send the messages of :site to this email address. Confirm it to start.',
        'button' => 'Confirm',
        'ignore' => 'If it was not you, ignore this email. We delete the address after :days days.',
    ],
    'public' => [
        'check_email' => [
            'title' => 'Look in your mailbox',
            'text' => 'Look in your mailbox. If the address is not confirmed yet, we sent a link to confirm it.',
        ],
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
