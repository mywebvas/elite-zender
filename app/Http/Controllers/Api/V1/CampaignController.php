<?php

namespace App\Http\Controllers\Api\V1;

use App\Billing\PlanGate;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCampaignRequest;
use App\Http\Requests\UpdateCampaignRequest;
use App\Http\Resources\CampaignResource;
use App\Jobs\DispatchCampaignJob;
use App\Models\Campaign;
use App\Models\CampaignEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CampaignController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Campaign::class);

        return CampaignResource::collection(
            Campaign::query()
                ->withCount([
                    'events as opens_count' => fn ($q) => $q->where('type', 'open'),
                    'events as clicks_count' => fn ($q) => $q->where('type', 'click'),
                ])
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
                ->latest()
                ->paginate(min((int) $request->integer('per_page', 25), 100)),
        );
    }

    public function show(string $id): CampaignResource
    {
        $campaign = Campaign::withCount([
            'events as opens_count' => fn ($q) => $q->where('type', 'open'),
            'events as clicks_count' => fn ($q) => $q->where('type', 'click'),
        ])->findOrFail($id);

        $this->authorize('view', $campaign);

        return new CampaignResource($campaign);
    }

    public function store(StoreCampaignRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $campaign = Campaign::create([
            'name' => $validated['name'],
            'subject' => $validated['subject'],
            'preheader' => $validated['preheader'] ?? null,
            'body_html' => $validated['body_html'] ?? null,
            'editor_html' => $validated['editor_html'] ?? null,
            'body_text' => $validated['body_text'] ?? null,
            'reply_to' => $validated['reply_to'] ?? null,
            'list_id' => $validated['list_id'],
            'scheduled_at' => $validated['scheduled_at'] ?? null,
            'status' => Campaign::STATUS_DRAFT,
        ]);

        if (! empty($validated['smtp_account_ids'])) {
            $campaign->smtpAccounts()->sync($validated['smtp_account_ids']);
        }

        return (new CampaignResource($campaign))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateCampaignRequest $request, string $id): JsonResponse
    {
        $campaign = Campaign::findOrFail($id);
        $this->authorize('update', $campaign);

        if ($campaign->status !== Campaign::STATUS_DRAFT) {
            abort(422, 'Only draft campaigns can be modified.');
        }

        $validated = $request->validated();
        $campaign->update(array_filter([
            'name' => $validated['name'] ?? null,
            'subject' => $validated['subject'] ?? null,
            'preheader' => $validated['preheader'] ?? null,
            'body_html' => $validated['body_html'] ?? null,
            'editor_html' => $validated['editor_html'] ?? null,
            'body_text' => $validated['body_text'] ?? null,
            'reply_to' => $validated['reply_to'] ?? null,
            'list_id' => $validated['list_id'] ?? null,
            'scheduled_at' => $validated['scheduled_at'] ?? null,
        ], fn ($val) => $val !== null));

        if (array_key_exists('smtp_account_ids', $validated)) {
            $campaign->smtpAccounts()->sync($validated['smtp_account_ids'] ?? []);
        }

        return (new CampaignResource($campaign->fresh()))
            ->response();
    }

    public function destroy(string $id): JsonResponse
    {
        $campaign = Campaign::findOrFail($id);
        $this->authorize('delete', $campaign);

        if ($campaign->status === Campaign::STATUS_SENDING) {
            abort(422, 'Cannot delete a campaign that is currently sending.');
        }

        $campaign->delete();

        return response()->json(['message' => 'Campaign deleted successfully.']);
    }

    public function dispatch(string $id, PlanGate $planGate): JsonResponse
    {
        $campaign = Campaign::findOrFail($id);
        $this->authorize('update', $campaign);

        $tenant = \App\Tenancy\TenantContext::tenant();
        if ($tenant !== null && ($blocked = $planGate->sendBlockReason($tenant)) !== null) {
            abort(422, $blocked);
        }

        if ($tenant !== null && blank($tenant->setting('postal_address'))) {
            abort(422, 'Please configure your physical postal address in Settings > Workspace before sending to comply with CAN-SPAM regulations.');
        }

        if ($campaign->status !== Campaign::STATUS_DRAFT) {
            abort(422, 'Only draft campaigns can be sent.');
        }

        if (! $campaign->list_id) {
            abort(422, 'Please assign a contact list before sending.');
        }

        DispatchCampaignJob::dispatch($campaign);

        return response()->json(['message' => 'Campaign has been queued for sending.'], 202);
    }

    public function pause(string $id): JsonResponse
    {
        $campaign = Campaign::findOrFail($id);
        $this->authorize('pause', $campaign);

        if (! in_array($campaign->status, [Campaign::STATUS_SENDING, Campaign::STATUS_QUEUED], true)) {
            abort(422, 'Only queued or sending campaigns can be paused.');
        }

        $campaign->update(['status' => Campaign::STATUS_PAUSED]);

        return response()->json(['message' => 'Campaign sending paused.']);
    }

    public function resume(string $id, PlanGate $planGate): JsonResponse
    {
        $campaign = Campaign::findOrFail($id);
        $this->authorize('resume', $campaign);

        $tenant = \App\Tenancy\TenantContext::tenant();
        if ($tenant !== null && ($blocked = $planGate->sendBlockReason($tenant)) !== null) {
            abort(422, $blocked);
        }

        if ($tenant !== null && blank($tenant->setting('postal_address'))) {
            abort(422, 'Please configure your physical postal address in Settings > Workspace before sending to comply with CAN-SPAM regulations.');
        }

        if ($campaign->status !== Campaign::STATUS_PAUSED) {
            abort(422, 'Only paused campaigns can be resumed.');
        }

        $campaign->update(['status' => Campaign::STATUS_QUEUED]);
        DispatchCampaignJob::dispatch($campaign);

        return response()->json(['message' => 'Campaign sending resumed.']);
    }

    public function stats(string $id): JsonResponse
    {
        $campaign = Campaign::findOrFail($id);
        $this->authorize('view', $campaign);

        $counts = CampaignEvent::withoutGlobalScopes()
            ->where('campaign_id', $campaign->id)
            ->where('tenant_id', $campaign->tenant_id)
            ->selectRaw('type, count(*) as aggregate')
            ->groupBy('type')
            ->pluck('aggregate', 'type');

        $sent = $campaign->sent_count;
        $opens = (int) ($counts[CampaignEvent::TYPE_OPEN] ?? 0);
        $clicks = (int) ($counts[CampaignEvent::TYPE_CLICK] ?? 0);
        $bounces = (int) ($counts[CampaignEvent::TYPE_BOUNCE] ?? 0);

        return response()->json([
            'data' => [
                'campaign_id' => $campaign->id,
                'status' => $campaign->status,
                'recipients' => $campaign->recipients_count,
                'sent' => $sent,
                'failed' => $campaign->failed_count,
                'skipped' => $campaign->skipped_count,
                'opens' => $opens,
                'clicks' => $clicks,
                'bounces' => $bounces,
                'open_rate' => $sent > 0 ? round(($opens / $sent) * 100, 2) : 0.0,
                'click_rate' => $sent > 0 ? round(($clicks / $sent) * 100, 2) : 0.0,
            ],
        ]);
    }
}
