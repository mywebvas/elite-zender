<?php

namespace Database\Factories;

use App\Models\AffiliateReward;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AffiliateReward>
 */
class AffiliateRewardFactory extends Factory
{
    /** @var class-string<AffiliateReward> */
    protected $model = AffiliateReward::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'type' => AffiliateReward::TYPE_BONUS_SENDS,
            'currency' => 'POINTS',
            'amount' => 500,
            'status' => AffiliateReward::STATUS_APPLIED,
            'reason' => 'Onboarding milestone: Relay DNS verified',
        ];
    }
}
