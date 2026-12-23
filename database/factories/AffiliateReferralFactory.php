<?php

namespace Database\Factories;

use App\Models\AffiliateReferral;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AffiliateReferral>
 */
class AffiliateReferralFactory extends Factory
{
    /** @var class-string<AffiliateReferral> */
    protected $model = AffiliateReferral::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'referrer_tenant_id' => Tenant::factory(),
            'referred_tenant_id' => Tenant::factory(),
            'referral_code' => 'ES-'.strtoupper(fake()->bothify('??##??')),
            'status' => AffiliateReferral::STATUS_LEAD,
            'total_commission_usd' => 0,
            'total_commission_ngn' => 0,
        ];
    }
}
