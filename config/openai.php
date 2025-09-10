<?php

return [
    /*
    |--------------------------------------------------------------------------
    | OpenAI API Key
    |--------------------------------------------------------------------------
    |
    | This value is your OpenAI API key. You can get one from:
    | https://platform.openai.com/api-keys
    |
    */

    'api_key' => env('OPENAI_API_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Classification Settings
    |--------------------------------------------------------------------------
    |
    | These settings control the ticket classification behavior.
    |
    */

    'classify_enabled' => env('OPENAI_CLASSIFY_ENABLED', false),
    'classify_rate_per_minute' => env('OPENAI_CLASSIFY_RATE_PER_MINUTE', 10),
];
