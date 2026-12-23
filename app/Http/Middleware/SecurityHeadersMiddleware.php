<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Security Headers Middleware
 *
 * Adds comprehensive security headers to all responses:
 * - Content Security Policy (CSP)
 * - X-Content-Type-Options
 * - X-Frame-Options
 * - X-XSS-Protection
 * - Referrer-Policy
 * - Permissions-Policy
 * - Strict-Transport-Security (HSTS)
 */
class SecurityHeadersMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Content Security Policy
        $response->headers->set('Content-Security-Policy', $this->getCsp());

        // X-Content-Type-Options: Prevent MIME sniffing
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // X-Frame-Options: Prevent clickjacking
        $response->headers->set('X-Frame-Options', 'DENY');

        // X-XSS-Protection: Legacy XSS protection (for older browsers)
        $response->headers->set('X-XSS-Protection', '1; mode=block');

        // Referrer-Policy: Control referrer information
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Permissions-Policy: Control browser features
        $response->headers->set('Permissions-Policy', $this->getPermissionsPolicy());

        // Strict-Transport-Security: Force HTTPS (only if HTTPS)
        if ($request->secure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');
        }

        return $response;
    }

    /**
     * Get Content Security Policy.
     *
     * CSP controls which resources can be loaded.
     * This is a strict policy that should be tested and refined.
     */
    private function getCsp(): string
    {
        $csp = [
            // Default policy
            "default-src 'self'",

            // Scripts: Allow self and inline scripts (for Alpine.js, etc.)
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net",

            // Styles: Allow self and inline styles (for Tailwind, etc.)
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",

            // Fonts: Allow self and Google Fonts
            "font-src 'self' https://fonts.gstatic.com data:",

            // Images: Allow self, data URIs, and HTTPS
            "img-src 'self' data: https:",

            // AJAX/fetch: Allow self
            "connect-src 'self'",

            // Media: Allow self
            "media-src 'self'",

            // Frames: Deny all
            "frame-src 'none'",

            // Objects: Deny all
            "object-src 'none'",

            // Base URI: Allow self
            "base-uri 'self'",

            // Form action: Allow self
            "form-action 'self'",

            // Frame ancestors: Deny all (prevent clickjacking)
            "frame-ancestors 'none'",

            // Upgrade insecure requests
            "upgrade-insecure-requests",
        ];

        return implode('; ', $csp);
    }

    /**
     * Get Permissions Policy.
     *
     * Controls which browser features and APIs can be used.
     */
    private function getPermissionsPolicy(): string
    {
        $policy = [
            // Geolocation: Disabled
            'geolocation=()',

            // Microphone: Disabled
            'microphone=()',

            // Camera: Disabled
            'camera=()',

            // Payment: Disabled
            'payment=()',

            // USB: Disabled
            'usb=()',

            // Magnetometer: Disabled
            'magnetometer=()',

            // Accelerometer: Disabled
            'accelerometer=()',

            // Gyroscope: Disabled
            'gyroscope=()',
        ];

        return implode(', ', $policy);
    }
}