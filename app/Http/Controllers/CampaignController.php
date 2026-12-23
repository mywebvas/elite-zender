<?php

namespace App\Http\Controllers;

use App\Billing\PlanGate;
use App\Http\Requests\StoreCampaignRequest;
use App\Http\Requests\UpdateCampaignRequest;
use App\Jobs\DispatchCampaignJob;
use App\Models\Campaign;
use App\Models\Contact;
use App\Models\ContactList;
use App\Models\SmtpAccount;
use App\Models\Tenant;
use App\Services\EmailHtmlRenderer;
use App\Services\OpenRouterService;
use App\Services\SpamScoreAnalyzer;
use App\Services\SpinSyntaxService;
use App\Support\EmailTemplates;
use App\Support\MergeTags;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Throwable;

class CampaignController extends Controller
{
    public function __construct(
        private readonly EmailHtmlRenderer $renderer,
    ) {}

    /** List all campaigns with preloaded counts — paginated for performance. */
    public function index(): View
    {
        $this->authorize('viewAny', Campaign::class);

        $campaigns = Campaign::with('list')
            ->withCount([
                'events as opens_count' => fn ($q) => $q->where('type', 'open'),
                'events as clicks_count' => fn ($q) => $q->where('type', 'click'),
            ])
            ->latest()
            ->paginate(25);

        return view('campaigns.index', compact('campaigns'));
    }

    /** Campaign builder — passes real lists and SMTP accounts. */
    public function create(): View
    {
        $this->authorize('create', Campaign::class);

        $tenant = TenantContext::tenant();
        $planGate = app(PlanGate::class);

        return view('campaigns.builder', array_merge([
            'lists' => $this->lists(),
            'smtpAccounts' => $this->activeSmtpAccounts(),
            'mergeTags' => MergeTags::available(),
            'templates' => EmailTemplates::all(),
            'templateCategories' => EmailTemplates::categories(),
        ], $this->buildAiViewContext($tenant, null, $planGate)));
    }

    /** Save new campaign draft. */
    public function store(StoreCampaignRequest $request): RedirectResponse
    {
        $this->authorize('create', Campaign::class);

        $data = $this->prepareContent($request->validated());
        $smtpIds = $data['smtp_account_ids'] ?? [];
        unset($data['smtp_account_ids']);
        $data['status'] = Campaign::STATUS_DRAFT;

        $campaign = Campaign::create($data);

        $campaign->smtpAccounts()->sync($smtpIds);

        return redirect()->route('campaigns.index')->with('success', 'Campaign saved successfully.');
    }

    /** Campaign detail view with full analytics. */
    public function show(string $id): View
    {
        $campaign = Campaign::with(['list', 'smtpAccounts'])
            ->withCount([
                'events as opens_count' => fn ($q) => $q->where('type', 'open'),
                'events as human_opens_count' => fn ($q) => $q->where('type', 'open')->where('is_machine_open', false),
                'events as machine_opens_count' => fn ($q) => $q->where('type', 'open')->where('is_machine_open', true),
                'events as clicks_count' => fn ($q) => $q->where('type', 'click'),
            ])
            ->findOrFail($id);

        $this->authorize('view', $campaign);

        // Deliveries, not audience size: `stats_cache` was never written by
        // anything, so this silently reported the contact list's row count.
        $sentCount = (int) $campaign->sent_count;

        $tenant = TenantContext::tenant();
        $list = $campaign->list;
        $recipientCount = $list ? $list->contacts()->where('contacts.status', Contact::STATUS_ACTIVE)->count() : 0;
        $suppressedCount = $list ? $list->contacts()->where('contacts.status', '!=', Contact::STATUS_ACTIVE)->count() : 0;
        $activeRelaysCount = $campaign->smtpAccounts->count() > 0
            ? $campaign->smtpAccounts->count()
            : ($tenant ? $tenant->smtpAccounts()->where('status', SmtpAccount::STATUS_ACTIVE)->count() : 0);
        $hasPostalAddress = filled($tenant?->setting('postal_address'));

        $analyzer = app(SpamScoreAnalyzer::class);
        $spamAnalysis = $analyzer->analyze((string) $campaign->subject, (string) ($campaign->body_html ?? $campaign->body_text ?? ''));

        $recentEvents = $campaign->events()
            ->with('contact:id,email')
            ->latest()
            ->limit(20)
            ->get();

        return view('campaigns.show', compact(
            'campaign',
            'sentCount',
            'recipientCount',
            'suppressedCount',
            'activeRelaysCount',
            'hasPostalAddress',
            'spamAnalysis',
            'recentEvents',
        ));
    }

    /** Edit a draft campaign. */
    public function edit(string $id): View|RedirectResponse
    {
        $campaign = Campaign::with('smtpAccounts')->findOrFail($id);

        $this->authorize('update', $campaign);

        if (! $campaign->isEditable()) {
            return redirect()->route('campaigns.show', $id)
                ->withErrors('Only draft campaigns can be edited.');
        }

        $tenant = TenantContext::tenant();
        $planGate = app(PlanGate::class);

        return view('campaigns.builder', array_merge([
            'campaign' => $campaign,
            'lists' => $this->lists(),
            'smtpAccounts' => $this->activeSmtpAccounts(),
            'mergeTags' => MergeTags::available(),
            'templates' => EmailTemplates::all(),
            'templateCategories' => EmailTemplates::categories(),
        ], $this->buildAiViewContext($tenant, $campaign->id, $planGate)));
    }

    /** Update a draft campaign. */
    public function update(UpdateCampaignRequest $request, string $id): RedirectResponse
    {
        $campaign = Campaign::findOrFail($id);

        $this->authorize('update', $campaign);

        if (! $campaign->isEditable()) {
            return redirect()->back()->withErrors('Only draft campaigns can be updated.');
        }

        $validated = $this->prepareContent($request->validated());
        $smtpIds = $validated['smtp_account_ids'] ?? [];
        unset($validated['smtp_account_ids']);

        $campaign->update($validated);
        $campaign->smtpAccounts()->sync($smtpIds);

        return redirect()->route('campaigns.show', $id)->with('success', 'Campaign updated.');
    }

    /**
     * 1-click smart retargeting: clone the campaign and mark it to skip anyone
     * who already opened the original. The exclusion is honoured at send time
     * by DispatchCampaignJob, so the operator can still tweak copy first.
     */
    public function retarget(string $id): RedirectResponse
    {
        $campaign = Campaign::findOrFail($id);

        $this->authorize('create', Campaign::class);

        $newCampaign = $campaign->replicate(['stats_cache']);
        $newCampaign->name = '[Retarget] '.$campaign->name;
        $newCampaign->status = Campaign::STATUS_DRAFT;
        $newCampaign->scheduled_at = null;
        $newCampaign->settings = array_merge($campaign->settings ?? [], [
            'exclude_openers_of' => $campaign->id,
        ]);
        $newCampaign->save();

        $newCampaign->smtpAccounts()->sync($campaign->smtpAccounts->pluck('id')->all());

        return redirect()->route('campaigns.edit', $newCampaign->id)
            ->with('success', 'Retarget draft created — contacts who opened the original campaign will be skipped automatically.');
    }

    /** Queue a draft campaign for sending. */
    public function dispatch(string $id, PlanGate $planGate): RedirectResponse
    {
        $campaign = Campaign::findOrFail($id);

        $this->authorize('update', $campaign);

        $tenant = TenantContext::tenant();

        if ($tenant !== null && ($blocked = $planGate->sendBlockReason($tenant)) !== null) {
            return back()->withErrors($blocked);
        }

        if ($tenant !== null && blank($tenant->setting('postal_address'))) {
            return redirect()->route('settings.index')
                ->withErrors('Please configure your physical postal address in Settings > Workspace before sending to comply with CAN-SPAM regulations.');
        }

        if ($campaign->status !== Campaign::STATUS_DRAFT) {
            return redirect()->back()->withErrors('Only draft campaigns can be sent.');
        }

        if (! $campaign->list_id) {
            return redirect()->back()->withErrors('Please assign a contact list before sending.');
        }

        DispatchCampaignJob::dispatch($campaign);

        return redirect()->back()->with('success', 'Campaign has been queued for sending.');
    }

    /** Pause an active sending campaign. */
    public function pause(string $id): RedirectResponse
    {
        $campaign = Campaign::findOrFail($id);

        $this->authorize('pause', $campaign);

        if (! in_array($campaign->status, [Campaign::STATUS_SENDING, Campaign::STATUS_QUEUED], true)) {
            return redirect()->back()->withErrors('Only queued or sending campaigns can be paused.');
        }

        $campaign->update(['status' => Campaign::STATUS_PAUSED]);

        return redirect()->back()->with('success', 'Campaign sending has been paused.');
    }

    /** Resume a paused campaign. */
    public function resume(string $id, PlanGate $planGate): RedirectResponse
    {
        $campaign = Campaign::findOrFail($id);

        $this->authorize('resume', $campaign);

        $tenant = TenantContext::tenant();

        if ($tenant !== null && ($blocked = $planGate->sendBlockReason($tenant)) !== null) {
            return back()->withErrors($blocked);
        }

        if ($tenant !== null && blank($tenant->setting('postal_address'))) {
            return redirect()->route('settings.index')
                ->withErrors('Please configure your physical postal address in Settings > Workspace before sending to comply with CAN-SPAM regulations.');
        }

        if ($campaign->status !== Campaign::STATUS_PAUSED) {
            return redirect()->back()->withErrors('Only paused campaigns can be resumed.');
        }

        if (! $campaign->list_id) {
            return redirect()->back()->withErrors('Please assign a contact list before resuming.');
        }

        $campaign->update(['status' => Campaign::STATUS_QUEUED]);

        DispatchCampaignJob::dispatch($campaign);

        return redirect()->back()->with('success', 'Campaign has been resumed.');
    }

    /** Soft-delete a campaign. */
    public function destroy(string $id): RedirectResponse
    {
        $campaign = Campaign::findOrFail($id);

        $this->authorize('delete', $campaign);

        if ($campaign->status === Campaign::STATUS_SENDING) {
            return redirect()->back()->withErrors('Cannot delete a campaign that is currently sending.');
        }

        $campaign->delete();

        return redirect()->route('campaigns.index')->with('success', 'Campaign removed.');
    }

    /**
     * Live preview of the rendered email, used by the composer.
     *
     * Rendering happens server-side so what the operator sees is produced by
     * the exact same pipeline that will send the message — a preview built in
     * JavaScript is a different renderer, and therefore a lie.
     */
    public function preview(Request $request, SpamScoreAnalyzer $spamAnalyzer): JsonResponse
    {
        $this->authorize('create', Campaign::class);

        $validated = $request->validate([
            'editor_html' => ['nullable', 'string', 'max:1000000'],
            'subject' => ['nullable', 'string', 'max:200'],
            'preheader' => ['nullable', 'string', 'max:255'],
            'attachments' => ['nullable', 'array'],
        ]);

        $spintax = app(SpinSyntaxService::class);
        $sample = MergeTags::sampleData(Contact::mailable()->first());
        $renderedHtml = $this->renderer->renderFragment($validated['editor_html'] ?? '');

        return response()->json([
            'data' => [
                'subject' => $spintax->compile($validated['subject'] ?? '', $sample),
                'preheader' => $spintax->compile($validated['preheader'] ?? '', $sample),
                'html' => $spintax->compile($renderedHtml, $sample),
                'text' => $spintax->compile($this->renderer->toPlainText($renderedHtml), $sample),
                'spam_analysis' => $spamAnalyzer->analyze(
                    subject: (string) ($validated['subject'] ?? ''),
                    htmlBody: (string) ($validated['editor_html'] ?? ''),
                    preheader: (string) ($validated['preheader'] ?? ''),
                    attachments: (array) ($validated['attachments'] ?? []),
                ),
            ],
        ]);
    }

    /**
     * AI Deliverability Copilot — rewrites or optimizes campaign copy for highest deliverability.
     */
    public function aiOptimize(
        Request $request,
        PlanGate $planGate,
        OpenRouterService $openRouter,
        SpamScoreAnalyzer $spamAnalyzer,
    ): JsonResponse {
        $this->authorize('create', Campaign::class);

        $tenant = TenantContext::tenant();
        if ($tenant === null || ! $planGate->canUseAiDeliverability($tenant)) {
            return response()->json([
                'success' => false,
                'entitled' => false,
                'error' => 'AI Deliverability Copilot is available on Pro/Enterprise plans or via the Deliverability Add-on.',
                'upgrade_url' => route('billing.index'),
                'addon' => [
                    'price_usd' => (int) \App\Platform\Settings::value('ai.addon.price_usd', 1900),
                    'price_ngn' => (int) \App\Platform\Settings::value('ai.addon.price_ngn', 1500000),
                ],
            ], 403);
        }

        $validated = $request->validate([
            'campaign_id' => ['nullable', 'string', 'max:50'],
            'mode' => ['required', 'string', 'in:deliverability_scrub,ab_variants,primary_tab_transformer'],
            'target' => ['nullable', 'string', 'in:all,subject,preheader,body'],
            'subject' => ['nullable', 'string', 'max:500'],
            'preheader' => ['nullable', 'string', 'max:500'],
            'editor_html' => ['nullable', 'string', 'max:1000000'],
            'instructions' => ['nullable', 'string', 'max:500'],
        ]);

        $campaignId = isset($validated['campaign_id']) && filled($validated['campaign_id'])
            ? (string) $validated['campaign_id']
            : null;

        $quotaError = $planGate->checkAiQuota($tenant, $campaignId);
        if ($quotaError !== null) {
            return response()->json([
                'success' => false,
                'quota_reached' => true,
                'error' => $quotaError,
                'quota' => [
                    'level' => $planGate->aiLevelFor($tenant),
                    'monthly_limit' => $planGate->aiMonthlyLimit($tenant),
                    'monthly_used' => $planGate->aiMonthlyUsed($tenant),
                    'campaign_limit' => $planGate->aiCampaignLimit($tenant),
                    'campaign_used' => $planGate->aiCampaignUsed($tenant, $campaignId),
                ],
                'upgrade_url' => route('billing.index'),
            ], 429);
        }

        $mode = (string) $validated['mode'];
        $target = (string) ($validated['target'] ?? 'all');
        $subject = (string) ($validated['subject'] ?? '');
        $preheader = (string) ($validated['preheader'] ?? '');
        $editorHtml = (string) ($validated['editor_html'] ?? '');
        $instructions = (string) ($validated['instructions'] ?? '');

        // Pre-optimization analysis
        $initialAnalysis = $spamAnalyzer->analyze(
            subject: $subject,
            htmlBody: $editorHtml,
            preheader: $preheader,
        );

        $result = $openRouter->optimize(
            subject: $subject,
            preheader: $preheader,
            htmlBody: $editorHtml,
            mode: $mode,
            target: $target,
            tenant: $tenant,
            customInstructions: $instructions,
        );

        if (! ($result['success'] ?? false)) {
            return response()->json([
                'success' => false,
                'error' => $result['error'] ?? 'Optimization failed. Please verify AI settings or API key.',
            ], 422);
        }

        // Post-optimization analysis
        $optimizedSubject = (string) ($result['subject'] ?? $subject);
        $optimizedPreheader = (string) ($result['preheader'] ?? $preheader);
        $optimizedHtml = (string) ($result['body_html'] ?? $editorHtml);

        $afterAnalysis = $spamAnalyzer->analyze(
            subject: $optimizedSubject,
            htmlBody: $optimizedHtml,
            preheader: $optimizedPreheader,
        );

        $planGate->recordAiOptimization($tenant, $campaignId);

        $monthlyLimit = $planGate->aiMonthlyLimit($tenant);
        $monthlyUsed = $planGate->aiMonthlyUsed($tenant);
        $campaignLimit = $planGate->aiCampaignLimit($tenant);
        $campaignUsed = $planGate->aiCampaignUsed($tenant, $campaignId);

        return response()->json([
            'success' => true,
            'mode' => $mode,
            'model_used' => $result['model_used'] ?? null,
            'quota' => [
                'level' => $planGate->aiLevelFor($tenant),
                'monthly_limit' => $monthlyLimit,
                'monthly_used' => $monthlyUsed,
                'monthly_remaining' => $monthlyLimit !== null ? max(0, $monthlyLimit - $monthlyUsed) : null,
                'campaign_limit' => $campaignLimit,
                'campaign_used' => $campaignUsed,
                'campaign_remaining' => $campaignLimit !== null ? max(0, $campaignLimit - $campaignUsed) : null,
                'has_byok' => $planGate->canUseByok($tenant) && filled($tenant->setting('ai.openrouter_api_key')),
            ],
            'original' => [
                'subject' => $subject,
                'preheader' => $preheader,
                'editor_html' => $editorHtml,
            ],
            'optimized' => [
                'subject' => $optimizedSubject,
                'preheader' => $optimizedPreheader,
                'editor_html' => $optimizedHtml,
                'clean_text' => $result['clean_text'] ?? null,
                'changes_made' => $result['changes_made'] ?? [],
                'reasoning' => $result['reasoning'] ?? '',
                'ab_variants' => $result['ab_variants'] ?? [],
            ],
            'scores' => [
                'before' => $initialAnalysis,
                'after' => $afterAnalysis,
            ],
        ]);
    }

    /**
     * Send one real message to the operator so they can check rendering in
     * their own client before committing to the whole list.
     */
    public function testSend(Request $request, string $id): RedirectResponse
    {
        $campaign = Campaign::with('smtpAccounts')->findOrFail($id);

        $this->authorize('update', $campaign);

        $validated = $request->validate([
            'test_email' => ['required', 'email:rfc', 'max:255'],
        ]);

        $relay = $campaign->smtpAccounts->first()
            ?? SmtpAccount::sendable()->first();

        if ($relay === null) {
            return back()->withErrors('Add an active SMTP relay before sending a test.');
        }

        $spintax = app(SpinSyntaxService::class);
        $sample = MergeTags::sampleData(Contact::mailable()->first());

        $html = $this->renderer->render(
            $spintax->compile((string) $campaign->editor_html, $sample),
            $spintax->compile((string) $campaign->preheader, $sample),
        );

        $mailerKey = $this->registerTestMailer($relay);

        try {
            Mail::mailer($mailerKey)->send(
                (new \App\Mail\CampaignEmail(
                    '[TEST] '.$spintax->compile($campaign->subject, $sample),
                    $html,
                    $this->renderer->toPlainText($html),
                ))->from($relay->from_email, $relay->from_name)
                    ->to($validated['test_email']),
            );
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors('Test send failed: '.$e->getMessage());
        } finally {
            $this->forgetTestMailer($mailerKey);
        }

        return back()->with('success', "Test email sent to {$validated['test_email']}.");
    }

    /**
     * Register a throwaway mailer for the relay.
     *
     * Always paired with {@see self::forgetTestMailer()} in a `finally`. The
     * previous version only had the first half despite its own docblock
     * claiming otherwise, so one test send left a customer's SMTP username and
     * password sitting in the shared config repository — which under Octane or
     * RoadRunner is inherited by every subsequent request on that worker.
     */
    private function registerTestMailer(SmtpAccount $relay): string
    {
        $key = 'smtp_test_'.$relay->getKey();

        config(["mail.mailers.{$key}" => [
            'transport' => 'smtp',
            'host' => $relay->host,
            'port' => $relay->port,
            'encryption' => $relay->encryption === 'none' ? null : $relay->encryption,
            'username' => $relay->username,
            'password' => $relay->password,
            'timeout' => 15,
        ]]);

        return $key;
    }

    private function forgetTestMailer(string $key): void
    {
        $mailers = config('mail.mailers', []);

        unset($mailers[$key]);

        config(['mail.mailers' => $mailers]);

        Mail::forgetMailers();
    }

    /**
     * Sanitise the editor output and derive everything that ships with it.
     *
     * `editor_html` is what the operator typed; `body_html` is the rendered,
     * inlined, table-wrapped document that actually reaches an inbox. Keeping
     * both means the campaign can be reopened for editing without trying to
     * parse the email scaffold back into editor state.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function prepareContent(array $data): array
    {
        $editorHtml = (string) ($data['editor_html'] ?? '');

        $data['editor_html'] = $editorHtml;
        $data['body_html'] = $this->renderer->render($editorHtml, $data['preheader'] ?? null);

        // A missing text/plain part is a well-known spam signal, so derive one
        // whenever the operator has not written their own.
        if (blank($data['body_text'] ?? null)) {
            $data['body_text'] = $this->renderer->toPlainText($this->renderer->renderFragment($editorHtml));
        }

        return $data;
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, ContactList> */
    private function lists(): \Illuminate\Database\Eloquent\Collection
    {
        return ContactList::orderBy('name')->get(['id', 'name']);
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, SmtpAccount> */
    private function activeSmtpAccounts(): \Illuminate\Database\Eloquent\Collection
    {
        return SmtpAccount::where('status', SmtpAccount::STATUS_ACTIVE)
            ->orderBy('name')
            ->get(['id', 'name', 'from_email']);
    }

    /** @return array<string, mixed> */
    private function buildAiViewContext(?Tenant $tenant, ?string $campaignId, PlanGate $planGate): array
    {
        $canUseAi = $tenant !== null && $planGate->canUseAiDeliverability($tenant);
        $canUseByok = $tenant !== null && $planGate->canUseByok($tenant);
        $hasCustomKey = $tenant !== null && filled($tenant->setting('ai.openrouter_api_key'));
        $level = $tenant !== null ? $planGate->aiLevelFor($tenant) : 'none';

        $monthlyLimit = $tenant !== null ? $planGate->aiMonthlyLimit($tenant) : null;
        $monthlyUsed = $tenant !== null ? $planGate->aiMonthlyUsed($tenant) : 0;
        $campaignLimit = $tenant !== null ? $planGate->aiCampaignLimit($tenant) : null;
        $campaignUsed = ($tenant !== null && $campaignId !== null) ? $planGate->aiCampaignUsed($tenant, $campaignId) : 0;

        return [
            'canUseAi' => $canUseAi,
            'canUseByok' => $canUseByok,
            'hasCustomKey' => $hasCustomKey,
            'aiLevel' => $level,
            'aiPricing' => [
                'usd' => (int) \App\Platform\Settings::value('ai.addon.price_usd', 1900),
                'ngn' => (int) \App\Platform\Settings::value('ai.addon.price_ngn', 1500000),
                'enabled' => (bool) \App\Platform\Settings::value('ai.addon.enabled', true),
            ],
            'byokPricing' => [
                'usd' => (int) \App\Platform\Settings::value('ai.byok_addon.price_usd', 900),
                'ngn' => (int) \App\Platform\Settings::value('ai.byok_addon.price_ngn', 750000),
                'enabled' => (bool) \App\Platform\Settings::value('ai.byok_addon.enabled', true),
            ],
            'aiQuota' => [
                'level' => $level,
                'monthly_limit' => $monthlyLimit,
                'monthly_used' => $monthlyUsed,
                'monthly_remaining' => $monthlyLimit !== null ? max(0, $monthlyLimit - $monthlyUsed) : null,
                'campaign_limit' => $campaignLimit,
                'campaign_used' => $campaignUsed,
                'campaign_remaining' => $campaignLimit !== null ? max(0, $campaignLimit - $campaignUsed) : null,
                'has_byok' => $canUseByok && $hasCustomKey,
            ],
        ];
    }
}
