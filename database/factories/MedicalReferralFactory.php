<?php

namespace Database\Factories;

use App\Models\HealthCheck;
use App\Models\MedicalReferral;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MedicalReferral>
 */
class MedicalReferralFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'health_check_id' => HealthCheck::factory(),
            'created_by' => fn (array $attributes): int => HealthCheck::findOrFail($attributes['health_check_id'])->nakes_id,
            'facility_name' => 'RS '.fake()->city(),
            'reason' => fake()->sentence(),
            'patient_condition' => fake()->sentence(),
            'transport_needed' => true,
            'status' => MedicalReferral::STATUS_DIAJUKAN,
        ];
    }
}
