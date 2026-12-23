<?php

namespace Database\Factories;

use App\Models\HealthCheck;
use App\Models\Refugee;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HealthCheck>
 */
class HealthCheckFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'refugee_id' => Refugee::factory(),
            'nakes_id' => User::factory()->state(['role' => 'nakes']),
            'complaint' => fake()->sentence(),
            'temperature' => 38.5,
            'blood_pressure' => '110/70',
            'pulse' => 105,
            'triage' => 'merah',
            'checked_at' => now(),
        ];
    }
}
