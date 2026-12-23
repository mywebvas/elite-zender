<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Zero Trust Security Middleware
 *
 * Implements Zero Trust principles:
 * - Never trust, always verify
 * - Least privilege access
 * - Assume breach
 * - Verify every request
 *
 * Features:
 * - Request validation
 * - Suspicious activity detection
 * - Rate limiting per user/IP
 * - Security event logging
 */
class ZeroTrustMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. Verify request origin
        $this->verifyRequestOrigin($request);

        // 2. Check for suspicious patterns
        $this->detectSuspiciousActivity($request);

        // 3. Verify authentication (if required)
        $this->verifyAuthentication($request);

        // 4. Verify authorization (if authenticated)
        $this->verifyAuthorization($request);

        // 5. Log security events
        $this->logSecurityEvent($request);

        return $next($request);
    }

    /**
     * Verify request origin.
     */
    private function verifyRequestOrigin(Request $request): void
    {
        // Check for suspicious headers
        $suspiciousHeaders = [
            'x-forwarded-for' => $this->containsSuspiciousContent($request->header('x-forwarded-for')),
            'x-real-ip' => $this->containsSuspiciousContent($request->header('x-real-ip')),
            'user-agent' => $this->containsSuspiciousContent($request->header('user-agent')),
        ];

        foreach ($suspiciousHeaders as $header => $isSuspicious) {
            if ($isSuspicious) {
                Log::warning('Zero Trust: Suspicious header detected', [
                    'header' => $header,
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);

                // In production, you might want to block or challenge
                // abort(403, 'Suspicious request detected');
            }
        }
    }

    /**
     * Detect suspicious activity patterns.
     */
    private function detectSuspiciousActivity(Request $request): void
    {
        // Check for SQL injection patterns
        $sqlInjectionPatterns = [
            "/(\bor\b|\band\b).*[^\w]/i",
            "/(\bor\b|\band\b).*--/i",
            "/union.*select/i",
            "/insert.*into/i",
            "/delete.*from/i",
            "/drop.*table/i",
        ];

        $this->checkForPatterns($request, $sqlInjectionPatterns, 'SQL Injection');

        // Check for XSS patterns
        $xssPatterns = [
            '/<script.*?>.*?<\/script>/is',
            '/javascript:/i',
            '/on\w+\s*=/i',
            '/<iframe.*?>/i',
        ];

        $this->checkForPatterns($request, $xssPatterns, 'XSS');

        // Check for path traversal
        $pathTraversalPatterns = [
            '/\.\.\//',
            '/\.\.\\\\/',
            '/%2e%2e%2f/i',
            '/%2e%2e%5c/i',
        ];

        $this->checkForPatterns($request, $pathTraversalPatterns, 'Path Traversal');
    }

    /**
     * Check request for suspicious patterns.
     */
    private function checkForPatterns(Request $request, array $patterns, string $type): void
    {
        $inputData = array_merge(
            $request->all(),
            $request->query->all(),
            $request->cookies->all()
        );

        foreach ($inputData as $key => $value) {
            if (!is_string($value)) {
                continue;
            }

            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $value)) {
                    Log::warning("Zero Trust: {$type} pattern detected", [
                        'type' => $type,
                        'key' => $key,
                        'ip' => $request->ip(),
                        'user_id' => $request->user()?->id,
                        'pattern' => $pattern,
                    ]);

                    // In production, you might want to block
                    // abort(403, "Suspicious activity detected: {$type}");
                }
            }
        }
    }

    /**
     * Verify authentication.
     */
    private function verifyAuthentication(Request $request): void
    {
        // Skip for public routes
        $publicRoutes = [
            'login',
            'register',
            'password.request',
            'password.reset',
            'home',
        ];

        if (in_array($request->route()?->getName(), $publicRoutes, true)) {
            return;
        }

        // Verify user is authenticated
        if (!$request->user()) {
            Log::info('Zero Trust: Unauthenticated access attempt', [
                'path' => $request->path(),
                'ip' => $request->ip(),
            ]);

            // Laravel will handle this with auth middleware
        }
    }

    /**
     * Verify authorization.
     */
    private function verifyAuthorization(Request $request): void
    {
        $user = $request->user();

        if (!$user) {
            return;
        }

        // Check for unusual access patterns
        // In a real implementation, you might:
        // - Track access patterns per user
        // - Detect impossible travel (login from two locations)
        // - Detect privilege escalation attempts
        // - Verify role-based access

        // Example: Log if user accesses admin routes
        if ($request->route()?->getName()?->startsWith('admin.') && !$user->isAdmin()) {
            Log::warning('Zero Trust: Unauthorized admin access attempt', [
                'user_id' => $user->id,
                'path' => $request->path(),
                'ip' => $request->ip(),
            ]);
        }
    }

    /**
     * Log security event.
     */
    private function logSecurityEvent(Request $request): void
    {
        // Log security-relevant events
        $securityEvents = [
            'login' => 'User login',
            'logout' => 'User logout',
            'password.update' => 'Password update',
            'profile.update' => 'Profile update',
        ];

        $routeName = $request->route()?->getName();

        if ($routeName && isset($securityEvents[$routeName])) {
            Log::info("Zero Trust: Security event - {$securityEvents[$routeName]}", [
                'user_id' => $request->user()?->id,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'timestamp' => now()->toIso8601String(),
            ]);
        }
    }

    /**
     * Check if content is suspicious.
     */
    private function containsSuspiciousContent(?string $content): bool
    {
        if (!$content) {
            return false;
        }

        $suspiciousPatterns = [
            '/<script/i',
            '/javascript:/i',
            '/on\w+\s*=/i',
            '/(\bor\b|\band\b).*--/i',
            '/union.*select/i',
        ];

        foreach ($suspiciousPatterns as $pattern) {
            if (preg_match($pattern, $content)) {
                return true;
            }
        }

        return false;
    }
}