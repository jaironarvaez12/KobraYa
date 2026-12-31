<?php

return [
    'display_timezone' => env('SAAS_DISPLAY_TIMEZONE', 'America/Caracas'),
    'default_trial_days' => (int) env('SAAS_DEFAULT_TRIAL_DAYS', 15),
    'expiry_warning_days' => [7, 3, 1],
    'support_email' => env('SAAS_SUPPORT_EMAIL'),
    'support_phone' => env('SAAS_SUPPORT_PHONE'),
];
