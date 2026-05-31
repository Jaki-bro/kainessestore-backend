<?php

return [
    'secret_key'    => env('XENDIT_SECRET_KEY'),
    'webhook_token' => env('XENDIT_WEBHOOK_TOKEN'),
    'frontend_url'  => env('FRONTEND_URL', 'http://localhost:5173'),
    'verify_ssl'    => env('XENDIT_VERIFY_SSL', false),
];