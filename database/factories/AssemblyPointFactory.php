<?php

namespace Database\Factories;

use App\Models\AssemblyPoint;
use App\Models\DisasterEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssemblyPoint>
 */
class AssemblyPointFactory extends Factory
{
    public function definition(): array
    {
        return [
            'disaster_event_id' => DisasterEvent::factory(),
            'shelter_id' => null,
            'coordinator_id' => null,
            'name' => 'Titik Kumpul '.fake()->streetName(),
            'place_type' => fake()->randomElement(array_keys(AssemblyPoint::PLACE_TYPES)),
            'lat' => fake()->latitude(-7.1, -6.8),
            'lng' => fake()->longitude(107.5, 107.8),
            'capacity' => fake()->numberBetween(50, 500),
            'status' => 'aktif',
            'access_note' => null,
        ];
    }

    public function unsafe(): static
    {
        return $this->state(fn () => ['status' => 'tidak_aman']);
    }
}
