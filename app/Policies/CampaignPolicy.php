<?php

namespace App\Policies;

use App\Models\Campaign;
use App\Models\User;

class CampaignPolicy extends TenantResourcePolicy
{
    public function pause(User $user, Campaign $campaign): bool
    {
        return $this->update($user, $campaign);
    }

    public function resume(User $user, Campaign $campaign): bool
    {
        return $this->update($user, $campaign);
    }
}
