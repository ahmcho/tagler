<?php

return [
    'admin_role_name' => env('ADMIN_ROLE_NAME', 'Admin'),
    'admin_email' => env('ADMIN_EMAIL'),
    'admin_password' => env('ADMIN_PASSWORD'),
    'bio_max_length' => (int) env('BIO_MAX_LENGTH', 500),
];
