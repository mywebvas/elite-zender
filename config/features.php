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
    // Set EMAIL_OPTIMIZATION_ENABLED=true in .env to enable
    'email_optimization' => env('EMAIL_OPTIMIZATION_ENABLED', false),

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