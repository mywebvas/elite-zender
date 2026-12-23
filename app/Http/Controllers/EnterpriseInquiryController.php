<?php

namespace App\Http\Controllers;

use App\Models\EnterpriseInquiry;
use App\Platform\Settings;
use App\Services\DisposableDomainDetector;
use App\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class EnterpriseInquiryController extends Controller
{
    public function store(Request $request, DisposableDomainDetector $disposableDetector): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:64'],
            'estimated_volume' => ['required', 'string', 'max:64'],
            'primary_need' => ['nullable', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:2000'],
            'website' => ['prohibited'], // honeypot
        ]);

        if ($disposableDetector->isDisposable($validated['email'])) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Please provide a permanent business or personal email address.',
                    'errors' => ['email' => ['Please provide a permanent business or personal email address.']],
                ], 422);
            }

            return back()->withInput()->withErrors(['email' => 'Please provide a permanent business email address.']);
        }

        $tenantId = TenantContext::id() ?? $request->user()?->tenant_id;

        $inquiry = EnterpriseInquiry::create([
            'tenant_id' => $tenantId,
            'name' => $validated['name'],
            'email' => mb_strtolower($validated['email']),
            'company' => $validated['company'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'estimated_volume' => $validated['estimated_volume'],
            'primary_need' => $validated['primary_need'] ?? null,
            'message' => $validated['message'] ?? null,
            'status' => EnterpriseInquiry::STATUS_PENDING,
            'ip_address' => $request->ip(),
        ]);

        Log::info('Enterprise inquiry submitted', [
            'id' => $inquiry->id,
            'email' => $inquiry->email,
            'volume' => $inquiry->estimated_volume,
        ]);

        // Attempt admin email notification without letting mailer errors block submission
        try {
            $adminEmail = (string) Settings::value('platform.support_email', config('mail.from.address'));
            if (filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
                $content = sprintf(
                    "New Enterprise Inquiry received:\n\nName: %s\nEmail: %s\nCompany: %s\nEstimated Volume: %s\nPrimary Need: %s\nMessage:\n%s\n\nSubmitted at: %s",
                    $inquiry->name,
                    $inquiry->email,
                    $inquiry->company ?: 'N/A',
                    $inquiry->estimated_volume,
                    $inquiry->primary_need ?: 'General Architecture',
                    $inquiry->message ?: 'None provided',
                    now()->toDateTimeString(),
                );

                app(\App\Services\SystemMailerService::class)->run(function ($mailer, $from) use ($adminEmail, $content, $inquiry): void {
                    $mailer->raw($content, function ($m) use ($adminEmail, $from, $inquiry): void {
                        $m->to($adminEmail)
                            ->from($from['address'], $from['name'])
                            ->subject("🌟 Enterprise Inquiry: {$inquiry->name} ({$inquiry->estimated_volume})");
                    });
                });
            }
        } catch (Throwable $e) {
            Log::warning('Failed to dispatch enterprise inquiry email notification', [
                'error' => $e->getMessage(),
                'inquiry' => $inquiry->id,
            ]);
        }

        $msg = 'Thank you! Your enterprise requirements have been submitted. Our solutions engineering team will reply within 2 business hours.';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
            ]);
        }

        return back()->with('success', $msg);
    }
}
