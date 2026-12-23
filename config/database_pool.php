<?php

declare(strict_types=1);

/**
 * Database Connection Pooling Configuration
 *
 * Optimizes database connection handling for high concurrency:
 * - Persistent connections
 * - Connection pooling
 * - Read/write splitting (when replicas available)
 *
 * Expected improvement: Better concurrency handling, 2-3x throughput
 */

return [
    /*
    |--------------------------------------------------------------------------
    | Connection Pooling
    |--------------------------------------------------------------------------
    |
    | Configure connection pooling for better performance under high load.
    | Persistent connections reduce connection overhead.
    |
    */

    'persistent' => [
        // Enable persistent connections (reduces connection overhead)
        'enabled' => env('DB_PERSISTENT_CONNECTIONS', true),

        // Maximum number of persistent connections
        'max' => env('DB_PERSISTENT_MAX', 100),

        // Connection timeout (seconds)
        'timeout' => env('DB_PERSISTENT_TIMEOUT', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Read/Write Splitting
    |--------------------------------------------------------------------------
    |
    | Configure read/write splitting when database replicas are available.
    | Reads go to replicas, writes go to primary.
    |
    */

    'splitting' => [
        // Enable read/write splitting
        'enabled' => env('DB_READ_WRITE_SPLITTING', false),

        // Read connection (replica)
        'read' => [
            'host' => env('DB_READ_HOST'),
            'port' => env('DB_READ_PORT'),
            'database' => env('DB_READ_DATABASE'),
            'username' => env('DB_READ_USERNAME'),
            'password' => env('DB_READ_PASSWORD'),
        ],

        // Write connection (primary)
        'write' => [
            'host' => env('DB_WRITE_HOST', env('DB_HOST')),
            'port' => env('DB_WRITE_PORT', env('DB_PORT')),
            'database' => env('DB_WRITE_DATABASE', env('DB_DATABASE')),
            'username' => env('DB_WRITE_USERNAME', env('DB_USERNAME')),
            'password' => env('DB_WRITE_PASSWORD', env('DB_PASSWORD')),
        ],

        // Sticky connections (keep using same connection during transaction)
        'sticky' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Connection Limits
    |--------------------------------------------------------------------------
    |
    | Configure connection limits to prevent resource exhaustion.
    |
    */

    'limits' => [
        // Maximum concurrent connections
        'max_connections' => env('DB_MAX_CONNECTIONS', 100),

        // Connection retry attempts
        'retry_attempts' => env('DB_RETRY_ATTEMPTS', 3),

        // Connection retry delay (milliseconds)
        'retry_delay' => env('DB_RETRY_DELAY', 100),
    ],

    /*
    |--------------------------------------------------------------------------
    | Query Optimization
    |--------------------------------------------------------------------------
    |
    | Query-level optimizations for better performance.
    |
    */

    'optimization' => [
        // Enable query caching (for repeated identical queries)
        'query_cache' => env('DB_QUERY_CACHE', true),

        // Query cache TTL (seconds)
        'query_cache_ttl' => env('DB_QUERY_CACHE_TTL', 300),

        // Slow query threshold (milliseconds)
        'slow_query_threshold' => env('DB_SLOW_QUERY_THRESHOLD', 1000),

        // Enable query profiling
        'query_profiling' => env('DB_QUERY_PROFILING', false),
    ],
];