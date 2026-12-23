<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceTokenAbility
{
    /**
     * Ensure the personal access token has the required ability when authenticated via Sanctum bearer token.
     */
    public function handle(Request $request, Closure $next, string $ability): Response
    {
        $user = $request->user();

        if ($user instanceof \App\Models\User && $user->currentAccessToken() !== null) {
            if (! $user->tokenCan($ability)) {
                return response()->json([
                    'error' => [
                        'code' => 'FORBIDDEN_TOKEN_ABILITY',
                        'message' => "This API token is missing the required '{$ability}' ability.",
                    ],
                ], 403);
            }
        }

        return $next($request);
    }
}
