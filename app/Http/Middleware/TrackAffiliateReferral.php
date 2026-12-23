<?php

namespace App\Http\Middleware;

use App\Platform\Settings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackAffiliateReferral
{
    /**
     * Handle an incoming request and capture referral/affiliate tracking codes.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $ref = $request->query('ref') ?? $request->query('via');

        if (is_string($ref) && $ref !== '' && strlen($ref) <= 64) {
            $days = (int) Settings::value('affiliate.cookie_days', 60);
            $response->headers->setCookie(cookie('es_ref', trim($ref), $days * 24 * 60));
        }

        return $response;
    }
}
