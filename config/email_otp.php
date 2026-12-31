<?php

return [
    // Explicit enablement prevents accidental sends in local/testing or incomplete deployments.
    'enabled' => env('EMAIL_OTP_ENABLED', false),
    'queue' => env('EMAIL_OTP_QUEUE', 'default'),
];
