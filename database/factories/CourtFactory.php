<?php

namespace Database\Factories;

use App\Models\Court;
use App\Models\Venue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Court>
 */
class CourtFactory extends Factory
{
    protected $model = Court::class;

    public function definition(): array
    {
        return [
            'venue_id' => Venue::factory(),
            // unique() keeps the (venue_id, name) unique constraint happy when many courts are generated
            'name' => 'Court '.fake()->unique()->numberBetween(1, 1000000),
        ];
    }
}
