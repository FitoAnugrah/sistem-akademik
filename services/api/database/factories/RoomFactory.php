<?php

namespace Database\Factories;

use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Room>
 */
class RoomFactory extends Factory
{
    protected $model = Room::class;

    public function definition(): array
    {
        return [
            'code' => 'R-' . fake()->unique()->numerify('###'),
            'name' => 'Ruang ' . fake()->numerify('###'),
            'building' => 'Gedung ' . fake()->randomElement(['A', 'B', 'C', 'D']),
            'capacity' => fake()->numberBetween(30, 60),
        ];
    }
}
