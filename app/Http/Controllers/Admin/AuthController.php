<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Platform\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function show(): View|RedirectResponse
    {
        return auth('admin')->check()
            ? redirect()->route('admin.dashboard')
            : view('admin.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email:rfc'],
            'password' => ['required', 'string'],
        ]);

        // Dual-bucket rate limiting: per IP and per targeted admin account
        // to prevent distributed brute force across rotating proxy pools.
        $ipKey = 'admin-login:'.$request->ip();
        $accountKey = 'admin-login-account:'.\Illuminate\Support\Str::transliterate(\Illuminate\Support\Str::lower($credentials['email']));

        if (RateLimiter::tooManyAttempts($ipKey, 5) || RateLimiter::tooManyAttempts($accountKey, 10)) {
            $seconds = max(RateLimiter::availableIn($ipKey), RateLimiter::availableIn($accountKey));
            throw ValidationException::withMessages([
                'email' => 'Too many attempts. Try again in '.$seconds.' seconds.',
            ]);
        }

        /** @var \Illuminate\Contracts\Auth\StatefulGuard $guard */
        $guard = Auth::guard('admin');

        // The is_active constraint is part of the credential query, so a
        // deactivated operator is never even password-checked.
        if (! $guard->attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            RateLimiter::hit($ipKey, 900);
            RateLimiter::hit($accountKey, 900);

            // Failed attempts stay in the application log only: writing an
            // attacker-supplied email into an audit table on every guess is a
            // free way to fill the disk.
            Log::warning('Failed admin login', ['email' => $credentials['email'], 'ip' => $request->ip()]);

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        RateLimiter::clear($ipKey);
        RateLimiter::clear($accountKey);
        $request->session()->regenerate();

        /** @var \App\Models\Admin|null $admin */
        $admin = $guard->user();
        $admin?->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->save();

        app(ActivityLogger::class)->record(
            action: 'admin.sign_in',
            description: 'Signed in to the operator console',
            subject: $admin,
        );

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        /** @var \Illuminate\Contracts\Auth\StatefulGuard $guard */
        $guard = Auth::guard('admin');
        $guard->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
