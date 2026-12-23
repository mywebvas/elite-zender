<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Performance Optimization Settings
    |--------------------------------------------------------------------------
    |
    | Configuration for high-performance optimizations including caching,
    | queue processing, and query monitoring.
    |
    */

    'cache' => [
        // Use Redis for cache (10-50x faster than database)
        'driver' => env('CACHE_DRIVER', 'redis'),

        // Cache TTL defaults (in seconds)
        'ttl' => [
            'short' => 300,      // 5 minutes
            'medium' => 3600,    // 1 hour
            'long' => 86400,     // 24 hours
        ],
    ],

    'queue' => [
        // Use Redis for queue (10x faster than database)
        'driver' => env('QUEUE_DRIVER', 'redis'),

        // Queue processing settings
        'retry_after' => 90,
        'block_for' => null,
        'max_jobs' => 1000,
        'max_time' => 3600,
    ],

    'session' => [
        // Use Redis for session storage
        'driver' => env('SESSION_DRIVER', 'redis'),
        'lifetime' => 120,
        'encrypt' => false,
    ],

    'database' => [
        // Query monitoring
        'slow_query_threshold' => env('SLOW_QUERY_THRESHOLD', 1000), // milliseconds

        // Connection pooling (for high concurrency)
        'pool' => [
            'enabled' => env('DB_POOL_ENABLED', true),
            'min' => env('DB_POOL_MIN', 5),
            'max' => env('DB_POOL_MAX', 100),
        ],
    ],

    'campaign_sending' => [
        // Chunk size for processing large contact lists
        'chunk_size' => env('CAMPAIGN_CHUNK_SIZE', 1000),

        // Memory limit per chunk (in MB)
        'memory_limit' => env('CAMPAIGN_MEMORY_LIMIT', 256),

        // Job release interval (send this many before releasing)
        'release_interval' => env('CAMPAIGN_RELEASE_INTERVAL', 5000),

        // Maximum concurrent sends per tenant
        'max_concurrent' => env('CAMPAIGN_MAX_CONCURRENT', 10),
    ],

    'optimization' => [
        // Enable email optimization (Phase 2-3 features)
        'email_optimization' => env('EMAIL_OPTIMIZATION_ENABLED', true),
        'adaptive_relay_selection' => env('ADAPTIVE_RELAY_SELECTION', true),
        'reputation_tracking' => env('REPUTATION_TRACKING', true),
        'tls_reporting' => env('TLS_REPORTING', true),
    ],
];