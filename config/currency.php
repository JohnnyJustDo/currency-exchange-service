<?php

return [
    'api_key' => env('FREECURRENCY_API_KEY'),
    'base_url' => 'https://api.freecurrencyapi.com/v1',
    'base_currency' => 'USD',
    'timeout' => 10,
    'retry_times' => 3,
    'retry_delay_ms' => 500,
    'bcmath_scale' => 8,
];
