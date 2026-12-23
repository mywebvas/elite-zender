<?php

declare(strict_types=1);

/**
 * Monitoring Configuration
 *
 * Configures monitoring and observability:
 * - Metrics collection
 * - Health checks
 * - Logging
 * - Alerting
 *
 * Ready for: Prometheus, Datadog, New Relic, CloudWatch
 */

return [
    /*
    |--------------------------------------------------------------------------
    | Metrics Collection
    |--------------------------------------------------------------------------
    |
    | Configure metrics collection for monitoring systems.
    |
    */

    'metrics' => [
        // Enable metrics collection
        'enabled' => env('METRICS_ENABLED', true),

        // Metrics endpoint (for Prometheus scraping)
        'endpoint' => env('METRICS_ENDPOINT', '/metrics'),

        // Metrics to collect
        'collect' => [
            'requests' => true,
            'responses' => true,
            'database_queries' => true,
            'cache_hits' => true,
            'queue_jobs' => true,
            'errors' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Health Checks
    |--------------------------------------------------------------------------
    |
    | Configure health check settings.
    |
    */

    'health' => [
        // Health check endpoint
        'endpoint' => env('HEALTH_ENDPOINT', '/health'),

        // Cache health check results (seconds)
        'cache_ttl' => env('HEALTH_CACHE_TTL', 30),

        // Include detailed checks
        'detailed' => env('HEALTH_DETAILED', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Logging
    |--------------------------------------------------------------------------
    |
    | Configure logging for observability.
    |
    */

    'logging' => [
        // Log level (debug, info, notice, warning, error, critical)
        'level' => env('LOG_LEVEL', 'production' ? 'warning' : 'debug'),

        // Log to external service
        'external' => [
            'enabled' => env('LOG_EXTERNAL_ENABLED', false),
            'driver' => env('LOG_EXTERNAL_DRIVER', 'datadog'), // datadog, newrelic, cloudwatch
            'api_key' => env('LOG_EXTERNAL_API_KEY'),
        ],

        // Structured logging (JSON format)
        'structured' => env('LOG_STRUCTURED', true),

        // Include context in logs
        'context' => env('LOG_INCLUDE_CONTEXT', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Alerting
    |--------------------------------------------------------------------------
    |
    | Configure alerting for critical issues.
    |
    */

    'alerting' => [
        // Enable alerting
        'enabled' => env('ALERTING_ENABLED', false),

        // Alert thresholds
        'thresholds' => [
            'error_rate' => env('ALERT_ERROR_RATE', 0.05), // 5%
            'response_time' => env('ALERT_RESPONSE_TIME', 1000), // 1000ms
            'memory_usage' => env('ALERT_MEMORY_USAGE', 0.80), // 80%
            'disk_usage' => env('ALERT_DISK_USAGE', 0.80), // 80%
        ],

        // Alert channels
        'channels' => [
            'email' => env('ALERT_EMAIL', ''),
            'slack' => env('ALERT_SLACK_WEBHOOK', ''),
            'pagerduty' => env('ALERT_PAGERDUTY_KEY', ''),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | APM Integration
    |--------------------------------------------------------------------------
    |
    | Configure APM (Application Performance Monitoring) integration.
    |
    */

    'apm' => [
        // Enable APM
        'enabled' => env('APM_ENABLED', false),

        // APM provider (newrelic, datadog, appdynamics, skywalking)
        'provider' => env('APM_PROVIDER', 'datadog'),

        // APM license key
        'license_key' => env('APM_LICENSE_KEY'),

        // APM application name
        'app_name' => env('APM_APP_NAME', 'elitesender'),

        // APM environment
        'environment' => env('APM_ENVIRONMENT', app()->environment()),
    ],
];