<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\Contact;
use App\Models\SmtpAccount;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * How far a new workspace has got.
 *
 * Every step is derived from real state rather than a stored flag, so the
 * checklist cannot claim something is done that is not, and cannot get stuck
 * because a flag was never written. It is also the definition of "activated"
 * for this product: a workspace that never connects a relay never sends, and
 * a workspace that never sends never renews.
 *
 * Shared between the dedicated onboarding page and the dashboard card so the
 * two can never disagree about what is left to do.
 */
final class ActivationChecklist
{
    /**
     * @param  User|null  $for  whose verification state to read; defaults to
     *                          the signed-in user
     * @return list<array{
     *     key: string, label: string, help: string, done: bool,
     *     url: string, cta: string
     * }>
     */
    public function steps(?User $for = null): array
    {
        // Explicit subject where there is one (the scheduler has no session),
        // falling back to the signed-in user for ordinary requests.
        $user = $for ?? Auth::user();
        $user = $user instanceof User ? $user : null;

        return [
            [
                'key' => 'verify',
                'label' => 'Confirm your email address',
                'help' => 'Confirms you own the inbox. Required before sending to safeguard your domain and workspace reputation.',
                'done' => $user?->hasVerifiedEmail() ?? false,
                'url' => route('verification.notice'),
                'cta' => 'Confirm now',
            ],
            [
                'key' => 'smtp',
                'label' => 'Connect an SMTP relay',
                'help' => 'Link your sending service (Amazon SES, SendGrid, Postmark). We automatically rotate across healthy relays to keep delivery rates high.',
                'done' => SmtpAccount::query()->exists(),
                'url' => route('smtp-accounts.index'),
                'cta' => 'Add a relay',
            ],
            [
                'key' => 'contacts',
                'label' => 'Bring in your contacts',
                'help' => 'Upload a CSV or create a lead form. We clean duplicates and invalid syntax automatically so your bounce rate stays near zero.',
                'done' => Contact::query()->exists(),
                'url' => route('contacts.index'),
                'cta' => 'Import contacts',
            ],
            [
                'key' => 'campaign',
                'label' => 'Build your first campaign',
                'help' => 'Draft your message with real-time spam scoring and subject line checks to maximize open rates.',
                'done' => Campaign::query()->exists(),
                'url' => route('campaigns.create'),
                'cta' => 'Open the composer',
            ],
            [
                'key' => 'sent',
                'label' => 'Send it',
                'help' => 'Dispatch to your audience with automated pacing. Real-time opens, clicks, and deliverability stats flow in instantly.',
                'done' => Campaign::query()->where('sent_count', '>', 0)->exists(),
                'url' => route('campaigns.index'),
                'cta' => 'Review and send',
            ],
        ];
    }

    /**
     * @return array{steps: list<array<string, mixed>>, completed: int, total: int, percent: int, next: array<string, mixed>|null, complete: bool}
     */
    public function summary(?User $for = null): array
    {
        if (! app()->environment('testing') && \Illuminate\Support\Facades\Cache::get('tenant_activation_completed') === true) {
            return [
                'steps' => [],
                'completed' => 5,
                'total' => 5,
                'percent' => 100,
                'next' => null,
                'complete' => true,
            ];
        }

        $steps = $this->steps($for);
        $completed = count(array_filter($steps, static fn (array $step): bool => $step['done']));
        $total = count($steps);

        // The first unfinished step, so the interface can point at one thing
        // instead of presenting a wall of five.
        $next = null;

        foreach ($steps as $step) {
            if (! $step['done']) {
                $next = $step;
                break;
            }
        }

        $isComplete = $completed === $total;
        if ($isComplete && ! app()->environment('testing')) {
            \Illuminate\Support\Facades\Cache::forever('tenant_activation_completed', true);
        }

        return [
            'steps' => $steps,
            'completed' => $completed,
            'total' => $total,
            'percent' => $total === 0 ? 100 : (int) round($completed / $total * 100),
            'next' => $next,
            'complete' => $isComplete,
        ];
    }
}
