<?php

namespace Database\Factories;

use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Course>
 */
class CourseFactory extends Factory
{
    protected $model = Course::class;

    public function definition(): array
    {
        return [
            'code' => 'CS-' . fake()->unique()->numerify('###'),
            'name' => fake()->words(3, true),
            'credits' => fake()->numberBetween(1, 4),
        ];
    }
}
