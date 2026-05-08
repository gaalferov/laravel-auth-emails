<?php

return [
    'default' => env('MAIL_MAILER', 'mailtrap-sdk'),

    'mailers' => [
        'mailtrap-sdk' => [
            'transport' => 'mailtrap-sdk',
        ],
    ],

    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'hello@example.com'),
        'name' => env('MAIL_FROM_NAME', 'Auth Emails'),
    ],
];
