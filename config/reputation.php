<?php

return [

    /*
    | Your API key, from https://emailreputationapi.com/api
    */
    'api_key' => env('EMAIL_REPUTATION_API_KEY'),

    'base_url' => env('EMAIL_REPUTATION_API_URL', 'https://emailreputationapi.com/api/v1'),

    /*
    | Seconds to wait for the API before giving up.
    */
    'timeout' => (int) env('EMAIL_REPUTATION_TIMEOUT', 5),

    /*
    | When the API can't be reached (or your quota is used up), let signups
    | through instead of failing validation. Recommended, so an outage never
    | blocks real customers. Failures are logged either way.
    */
    'fail_open' => (bool) env('EMAIL_REPUTATION_FAIL_OPEN', true),

    /*
    | Verdicts depend only on the domain, so results are cached per domain
    | to save checks. Seconds; 0 disables. null store = default cache store.
    */
    'cache_ttl' => (int) env('EMAIL_REPUTATION_CACHE_TTL', 3600),
    'cache_store' => env('EMAIL_REPUTATION_CACHE_STORE'),

];
