<?php

namespace Database\Factories;

use App\Models\Refugee;
use App\Models\Shelter;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Refugee>
 */
class RefugeeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'shelter_id' => Shelter::factory(),
            'head_name' => fake()->name(),
            'members' => 1,
            'checked_in_at' => now(),
        ];
    }
}
