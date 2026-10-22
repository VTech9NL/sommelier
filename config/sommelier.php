<?php

declare(strict_types=1);

return [
    'driver' => env('RECOMMENDER_DRIVER', 'null'),

    'queue' => [
        'connection' => env('SOMMELIER_QUEUE_CONNECTION'),
        'name' => env('SOMMELIER_QUEUE', 'default'),
    ],

    'auto_sync' => (bool) env('SOMMELIER_AUTO_SYNC', true),

    'gorse' => [
        'endpoint' => env('GORSE_ENDPOINT', 'http://127.0.0.1:8088'),
        'api_key' => env('GORSE_API_KEY'),
        'timeout' => (float) env('GORSE_TIMEOUT', 1.5),
        'sync_timeout' => (float) env('GORSE_SYNC_TIMEOUT', 10),
    ],

    'breaker' => [
        'failures' => 3,
        'window' => 60,
        'cooldown' => 30,
    ],

    'anonymous' => [
        'ttl_minutes' => 1440,
        'max_feedback' => 50,
    ],
];
