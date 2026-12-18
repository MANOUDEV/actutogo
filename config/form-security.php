
<?php

return [
    'enabled' => env('FORM_SECURITY_ENABLED', true),

    'default_level' => env('FORM_SECURITY_DEFAULT_LEVEL', 'standard'),

    'token' => [
        'enabled' => env('FORM_SECURITY_TOKEN_ENABLED', true),
        'expiration_minutes' => env('FORM_SECURITY_TOKEN_EXPIRATION', 15),
        'one_time' => env('FORM_SECURITY_TOKEN_ONE_TIME', true),
    ],

    'timing' => [
        'enabled' => env('FORM_SECURITY_TIMING_ENABLED', true),
        'minimum_seconds' => env('FORM_SECURITY_MINIMUM_SECONDS', 2),
    ],

    'honeypot' => [
        'enabled' => env('FORM_SECURITY_HONEYPOT_ENABLED', true),
        'field' => env('FORM_SECURITY_HONEYPOT_FIELD', 'website'),
    ],

    'rate_limit' => [
        'enabled' => env('FORM_SECURITY_RATE_LIMIT_ENABLED', true),
        'max_attempts' => env('FORM_SECURITY_RATE_LIMIT_ATTEMPTS', 10),
        'decay_minutes' => env('FORM_SECURITY_RATE_LIMIT_DECAY', 1),
    ],

    'puzzle' => [
        'enabled' => env('FORM_SECURITY_PUZZLE_ENABLED', true),
        'attempts' => env('FORM_SECURITY_PUZZLE_ATTEMPTS', 3),
        'block_minutes' => env('FORM_SECURITY_PUZZLE_BLOCK_MINUTES', 10),
        'challenge_minutes' => env('FORM_SECURITY_PUZZLE_CHALLENGE_MINUTES', 3),
        'width' => env('FORM_SECURITY_PUZZLE_WIDTH', 320),
        'height' => env('FORM_SECURITY_PUZZLE_HEIGHT', 200),
        'tolerance' => env('FORM_SECURITY_PUZZLE_TOLERANCE', 5),
    ],

    'turnstile' => [
        'enabled' => env('FORM_SECURITY_TURNSTILE_ENABLED', true),
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
        'timeout' => env('FORM_SECURITY_TURNSTILE_TIMEOUT', 10),
        'test_mode' => env('FORM_SECURITY_TURNSTILE_TEST_MODE', false),
        'test_hostname' => env('FORM_SECURITY_TURNSTILE_TEST_HOSTNAME', 'example.com'),
    ],

    'logging' => [
        'enabled' => env('FORM_SECURITY_LOGGING_ENABLED', true),
        'retention_days' => env('FORM_SECURITY_LOG_RETENTION_DAYS', 30),
    ],

    'cache' => [
        'store' => env('FORM_SECURITY_CACHE_STORE', env('CACHE_STORE', 'database')),
    ],

    'levels' => [
        'standard' => [
            'token' => true,
            'honeypot' => true,
            'timing' => true,
            'rate_limit' => true,
            'puzzle' => true,
            'turnstile' => true,
        ],

        'reinforced' => [
            'token' => true,
            'honeypot' => true,
            'timing' => true,
            'rate_limit' => true,
            'puzzle' => true,
            'turnstile' => false,
        ],

        'high' => [
            'token' => true,
            'honeypot' => true,
            'timing' => true,
            'rate_limit' => true,
            'puzzle' => true,
            'turnstile' => true,
        ],

        'critical' => [
            'token' => true,
            'honeypot' => true,
            'timing' => true,
            'rate_limit' => true,
            'puzzle' => true,
            'turnstile' => true,
        ],
    ],

    'forms' => [
        'newsletter' => [
            'enabled' => true,
            'level' => 'standard',
        ],
    ],
];
