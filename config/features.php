<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Feature Flags
    |--------------------------------------------------------------------------
    |
    | Feature flags for gradual rollout of new features. Enable features
    | per environment or globally via environment variables.
    |
    */

    // Email optimization for better inbox placement
    // Enables the email optimization system for all campaigns
    // Set EMAIL_OPTIMIZATION_ENABLED=false in .env to disable
    'email_optimization' => env('EMAIL_OPTIMIZATION_ENABLED', true),

    // Adaptive relay selection (Phase 2.1)
    // Automatically chooses best relay based on provider, capacity, performance
    // Set ADAPTIVE_RELAY_SELECTION=false in .env to disable
    'adaptive_relay_selection' => env('ADAPTIVE_RELAY_SELECTION', true),

    // Real-time reputation tracking (Phase 2.2)
    // Monitors sender reputation per relay, auto-pauses poor performers
    // Set REPUTATION_TRACKING=false in .env to disable
    'reputation_tracking' => env('REPUTATION_TRACKING', true),

    // TLS reporting (Phase 3.2)
    // Monitors TLS delivery failures and certificate issues
    // Set TLS_REPORTING=false in .env to disable
    'tls_reporting' => env('TLS_REPORTING', true),

    // AI deliverability copilot
    // Enables AI-powered campaign optimization
    'ai_deliverability' => env('AI_DELIVERABILITY_ENABLED', true),

    // Ambassador/referral system
    // Enables referral tracking and rewards
    'ambassador_system' => env('AMBASSADOR_SYSTEM_ENABLED', true),

    // Advanced billing features
    // Enables annual billing, in-flight downgrades, add-ons
    'advanced_billing' => env('ADVANCED_BILLING_ENABLED', true),
];