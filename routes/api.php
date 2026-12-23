<?php

use App\Http\Controllers\Api\LeadCaptureController;
use App\Http\Controllers\Api\V1;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Base: /api/v1/  (see docs/05-API-CONTRACT.md)
| Auth: Sanctum cookie (SPA) + Bearer token (external clients)
| Tenancy: App\Http\Middleware\ResolveTenant is applied to the api group in
|          bootstrap/app.php, so every query below is tenant-scoped.
| Limits:  rate limiters registered in AppServiceProvider::boot()
|
*/

Route::prefix('v1')->group(function (): void {
    /*
     * Public — authenticated by an opaque per-form public key, not by a
     * tenant id in the request body.
     */
    Route::match(['post', 'options'], 'leads/capture', [LeadCaptureController::class, 'store'])
        ->middleware(['public-cors', 'throttle:30,1'])
        ->name('api.leads.capture');

    /*
     * Authenticated, tenant-scoped, plan-tiered rate limit.
     */
    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function (): void {
        Route::get('me', fn (Request $request) => response()->json([
            'data' => [
                'user' => [
                    'id' => $request->user()->getKey(),
                    'name' => $request->user()->name,
                    'email' => $request->user()->email,
                    'role' => $request->user()->role,
                ],
                'tenant' => [
                    'id' => $request->user()->tenant_id,
                    'name' => $request->user()->tenant?->name,
                ],
            ],
        ]))->name('api.me');

        // Lightweight connectivity probe for integrators.
        Route::get('ping', fn (Request $request) => response()->json([
            'data' => [
                'pong' => true,
                'user' => $request->user()?->getKey(),
                'tenant' => $request->user()?->tenant_id,
            ],
        ]))->name('api.ping');

        // Campaigns
        Route::middleware('token-ability:campaigns:write')->group(function (): void {
            Route::post('campaigns/{id}/dispatch', [V1\CampaignController::class, 'dispatch'])->name('api.campaigns.dispatch');
            Route::post('campaigns/{id}/pause', [V1\CampaignController::class, 'pause'])->name('api.campaigns.pause');
            Route::post('campaigns/{id}/resume', [V1\CampaignController::class, 'resume'])->name('api.campaigns.resume');
            Route::post('campaigns', [V1\CampaignController::class, 'store'])->name('api.campaigns.store');
            Route::put('campaigns/{campaign}', [V1\CampaignController::class, 'update'])->name('api.campaigns.update');
            Route::patch('campaigns/{campaign}', [V1\CampaignController::class, 'update']);
            Route::delete('campaigns/{campaign}', [V1\CampaignController::class, 'destroy'])->name('api.campaigns.destroy');
        });

        Route::middleware('token-ability:campaigns:read')->group(function (): void {
            Route::get('campaigns', [V1\CampaignController::class, 'index'])->name('api.campaigns.index');
            Route::get('campaigns/{campaign}', [V1\CampaignController::class, 'show'])->name('api.campaigns.show');
            Route::get('campaigns/{id}/stats', [V1\CampaignController::class, 'stats'])->name('api.campaigns.stats');
        });

        // Contacts & Suppressions
        Route::middleware('token-ability:contacts:write')->group(function (): void {
            Route::post('contacts/suppress', [V1\SuppressionController::class, 'store'])->name('api.contacts.suppress');
            Route::post('contacts', [V1\ContactController::class, 'store'])->name('api.contacts.store');
            Route::delete('contacts/{contact}', [V1\ContactController::class, 'destroy'])->name('api.contacts.destroy');
            Route::post('suppressions', [V1\SuppressionController::class, 'store'])->name('api.suppressions.store');
            Route::delete('suppressions/{suppression}', [V1\SuppressionController::class, 'destroy'])->name('api.suppressions.destroy');
        });

        Route::middleware('token-ability:contacts:read')->group(function (): void {
            Route::get('contacts', [V1\ContactController::class, 'index'])->name('api.contacts.index');
            Route::get('contacts/{contact}', [V1\ContactController::class, 'show'])->name('api.contacts.show');
            Route::get('suppressions', [V1\SuppressionController::class, 'index'])->name('api.suppressions.index');
        });

        // Lists
        Route::middleware('token-ability:lists:read')->group(function (): void {
            Route::get('lists', [V1\ContactListController::class, 'index'])->name('api.lists.index');
            Route::get('lists/{list}', [V1\ContactListController::class, 'show'])->name('api.lists.show');
        });

        // SMTP accounts
        Route::middleware('token-ability:smtp:read')->group(function (): void {
            Route::get('smtp-accounts', [V1\SmtpAccountController::class, 'index'])->name('api.smtp-accounts.index');
            Route::get('smtp-accounts/{smtp_account}', [V1\SmtpAccountController::class, 'show'])->name('api.smtp-accounts.show');
        });
    });
});
