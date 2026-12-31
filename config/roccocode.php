<?php

return [
    'website_url' => env('ROCCOCODE_WEBSITE_URL'),
    'country' => env('APP_COUNTRY', 'VE'),
    'currency' => env('APP_CURRENCY', 'VES'),
    'currency_symbol' => env('APP_CURRENCY_SYMBOL', 'Bs.'),
    'iva_general' => (float) env('APP_IVA_GENERAL', 16),
];
