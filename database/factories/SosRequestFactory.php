<?php

namespace Database\Factories;

use App\Models\SosRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SosRequest>
 */
class SosRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'requester_id' => User::factory()->state(['role' => 'warga']),
            'help_type' => SosRequest::HELP_EVACUATION,
            'people_count' => fake()->numberBetween(1, 8),
            'has_vulnerable' => false,
            'lat' => -6.99,
            'lng' => 107.62,
            'phone_number' => '0812'.fake()->numerify('########'),
            'note' => fake()->sentence(10),
            'status' => SosRequest::STATUS_NEW,
        ];
    }

    public function vulnerable(): static
    {
        return $this->state(fn () => ['has_vulnerable' => true]);
    }

    public function handled(): static
    {
        return $this->state(fn () => ['status' => SosRequest::STATUS_HANDLED]);
    }

    public function completed(): static
    {
        return $this->state(fn () => ['status' => SosRequest::STATUS_COMPLETED]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status' => SosRequest::STATUS_CANCELLED,
            'cancel_reason' => 'Sudah dievakuasi oleh tetangga.',
        ]);
    }
}
