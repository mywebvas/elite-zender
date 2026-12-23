<?php

declare(strict_types=1);

/**
 * Asset Optimization Configuration
 *
 * Optimizes asset loading for better performance:
 * - Minification
 * - CDN integration
 * - Caching headers
 * - Compression
 *
 * Expected improvement: 30-50% faster asset loading
 */

return [
    /*
    |--------------------------------------------------------------------------
    | CDN Configuration
    |--------------------------------------------------------------------------
    |
    | Configure CDN for asset delivery. When enabled, assets are served
    | from CDN instead of local server.
    |
    */

    'cdn' => [
        // Enable CDN for assets
        'enabled' => env('ASSET_CDN_ENABLED', false),

        // CDN base URL
        'url' => env('ASSET_CDN_URL'),

        // CDN provider (cloudfront, cloudflare, fastly, etc.)
        'provider' => env('ASSET_CDN_PROVIDER', 'cloudfront'),

        // CDN path prefix
        'path' => env('ASSET_CDN_PATH', '/assets'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Minification
    |--------------------------------------------------------------------------
    |
    | Configure asset minification for production.
    |
    */

    'minification' => [
        // Enable minification in production
        'enabled' => env('ASSET_MINIFICATION_ENABLED', true),

        // Minify CSS
        'css' => true,

        // Minify JavaScript
        'javascript' => true,

        // Minify HTML
        'html' => env('ASSET_MINIFY_HTML', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Caching Headers
    |--------------------------------------------------------------------------
    |
    | Configure caching headers for better browser caching.
    |
    */

    'caching' => [
        // Cache max age (seconds)
        'max_age' => env('ASSET_CACHE_MAX_AGE', 31536000), // 1 year

        // Cache public (CDN-friendly)
        'public' => env('ASSET_CACHE_PUBLIC', true),

        // Cache immutable (for versioned assets)
        'immutable' => env('ASSET_CACHE_IMMUTABLE', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Compression
    |--------------------------------------------------------------------------
    |
    | Configure asset compression.
    |
    */

    'compression' => [
        // Enable gzip compression
        'gzip' => env('ASSET_GZIP_ENABLED', true),

        // Enable brotli compression (better than gzip)
        'brotli' => env('ASSET_BROTLI_ENABLED', false),

        // Compression level (1-9, higher = better compression, slower)
        'level' => env('ASSET_COMPRESSION_LEVEL', 6),
    ],

    /*
    |--------------------------------------------------------------------------
    | Image Optimization
    |--------------------------------------------------------------------------
    |
    | Configure image optimization settings.
    |
    */

    'images' => [
        // Enable image optimization
        'enabled' => env('ASSET_IMAGE_OPTIMIZATION', true),

        // WebP conversion (modern format, smaller sizes)
        'webp' => env('ASSET_WEBP_ENABLED', true),

        // Lazy loading
        'lazy_load' => env('ASSET_LAZY_LOAD', true),

        // Responsive images (srcset)
        'responsive' => env('ASSET_RESPONSIVE_IMAGES', true),
    ],
];