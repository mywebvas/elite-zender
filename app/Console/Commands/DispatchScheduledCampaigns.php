<?php

namespace App\Console\Commands;

use App\Billing\PlanGate;
use App\Jobs\DispatchCampaignJob;
use App\Models\Campaign;
use App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class DispatchScheduledCampaigns extends Command
{
    protected $signature = 'elitesender:dispatch-scheduled-campaigns';

    protected $description = 'Dispatch scheduled campaigns whose send time has arrived';

    public function handle(PlanGate $planGate): int
    {
        $dueCampaigns = Campaign::withoutGlobalScopes()
            ->where('status', Campaign::STATUS_DRAFT)
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->whereNotNull('list_id')
            ->get();

        $dispatched = 0;

        foreach ($dueCampaigns as $campaign) {
            $tenant = Tenant::find($campaign->tenant_id);

            if ($tenant === null || ! $planGate->canSend($tenant) || blank($tenant->setting('postal_address'))) {
                Log::warning('DispatchScheduledCampaigns: skipped due to plan, tenant, or missing postal address restriction', [
                    'campaign_id' => $campaign->id,
                    'tenant_id' => $campaign->tenant_id,
                ]);

                continue;
            }

            // Atomically transition to queued to prevent duplicate pickup
            $updated = Campaign::withoutGlobalScopes()
                ->whereKey($campaign->getKey())
                ->where('status', Campaign::STATUS_DRAFT)
                ->update(['status' => Campaign::STATUS_QUEUED]);

            if ($updated > 0) {
                DispatchCampaignJob::dispatch($campaign);
                $dispatched++;
            }
        }

        $this->components->info("Dispatched {$dispatched} scheduled campaign(s).");

        return self::SUCCESS;
    }
}
