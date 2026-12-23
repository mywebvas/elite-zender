<?php

namespace Database\Factories;

use App\Models\EnterpriseInquiry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EnterpriseInquiry>
 */
class EnterpriseInquiryFactory extends Factory
{
    /** @var class-string<EnterpriseInquiry> */
    protected $model = EnterpriseInquiry::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'company' => fake()->company(),
            'phone' => fake()->phoneNumber(),
            'estimated_volume' => fake()->randomElement(['500k-2m', '2m-10m', '10m-50m', '50m+']),
            'primary_need' => fake()->randomElement(['relay_architecture', 'deliverability_sla', 'byok_custom_ai']),
            'message' => fake()->sentence(),
            'status' => EnterpriseInquiry::STATUS_PENDING,
            'ip_address' => fake()->ipv4(),
        ];
    }
}
