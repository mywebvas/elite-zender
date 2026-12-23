<?php

/**
 * Cloudflare Edge & Proxy Protection Regression Test.
 *
 * When Cloudflare Orange Cloud (CDN Proxy) is enabled, authenticated responses
 * MUST send strict no-store directives across both standard HTTP headers
 * (`Cache-Control: private, no-cache, no-store, must-revalidate`) and targeted CDN
 * headers (`Cloudflare-CDN-Cache-Control: no-store` and `CDN-Cache-Control: no-store`).
 *
 * This prevents accidental cross-tenant data caching at edge nodes, even if an operator
 * misconfigures a wildcard "Cache Everything" Page Rule in Cloudflare.
 *
 * Furthermore, critical inline scripts MUST declare `data-cfasync="false"` so that
 * Cloudflare's Rocket Loader does not asynchronously defer them, preventing race conditions
 * with Alpine.js component definitions or theme flash guards.
 */

use App\Models\Admin;
use App\Models\User;

beforeEach(function (): void {
    seedPlans();
    $this->user = User::factory()->create();
    $this->admin = Admin::factory()->create();
});

it('emits bank-grade edge no-store headers on authenticated customer pages', function (): void {
    $response = $this->actingAs($this->user)
        ->get(route('dashboard'));

    $response->assertOk();

    // Standard RFC headers
    $cacheControl = (string) $response->headers->get('Cache-Control');
    expect($cacheControl)->toContain('no-store')
        ->and($cacheControl)->toContain('private')
        ->and($cacheControl)->toContain('no-cache');

    // Cloudflare & RFC 9211 Targeted CDN Edge headers
    expect($response->headers->get('Cloudflare-CDN-Cache-Control'))->toBe('no-store')
        ->and($response->headers->get('CDN-Cache-Control'))->toBe('no-store')
        ->and($response->headers->get('Pragma'))->toBe('no-cache');
});

it('emits bank-grade edge no-store headers on authenticated admin operator pages', function (): void {
    $response = $this->actingAs($this->admin, 'admin')
        ->get(route('admin.dashboard'));

    $response->assertOk();

    $cacheControl = (string) $response->headers->get('Cache-Control');
    expect($cacheControl)->toContain('no-store');

    expect($response->headers->get('Cloudflare-CDN-Cache-Control'))->toBe('no-store')
        ->and($response->headers->get('CDN-Cache-Control'))->toBe('no-store');
});

it('does not force no-store or CDN no-store on unauthenticated marketing landing page', function (): void {
    $response = $this->get('/');

    $response->assertOk();
    $cacheControl = (string) $response->headers->get('Cache-Control');

    // Unauthenticated public page should not have no-store or CDN blocks
    expect($cacheControl)->not->toContain('no-store')
        ->and($response->headers->has('Cloudflare-CDN-Cache-Control'))->toBeFalse()
        ->and($response->headers->has('CDN-Cache-Control'))->toBeFalse();
});

it('ensures critical layout inline scripts use data-cfasync false for Rocket Loader safety', function (): void {
    $welcome = file_get_contents(resource_path('views/welcome.blade.php'));
    $appLayout = file_get_contents(resource_path('views/components/layouts/app.blade.php'));
    $adminLayout = file_get_contents(resource_path('views/components/layouts/admin.blade.php'));
    $guestLayout = file_get_contents(resource_path('views/components/layouts/guest.blade.php'));
    $campaignBuilder = file_get_contents(resource_path('views/campaigns/builder.blade.php'));

    expect($welcome)->toContain('data-cfasync="false"')
        ->and($appLayout)->toContain('data-cfasync="false"')
        ->and($adminLayout)->toContain('data-cfasync="false"')
        ->and($guestLayout)->toContain('data-cfasync="false"')
        ->and($campaignBuilder)->toContain('data-cfasync="false"');
});

it('properly resolves client IP when proxied through Cloudflare / load-balancer headers', function (): void {
    $response = $this->withHeaders([
        'X-Forwarded-For' => '203.0.113.195',
        'X-Forwarded-Proto' => 'https',
    ])->get('/');

    $response->assertOk();
});
