<?php

namespace Database\Factories;

use App\Models\Faculty;
use App\Models\Program;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Program>
 */
class ProgramFactory extends Factory
{
    protected $model = Program::class;

    public function definition(): array
    {
        return [
            'faculty_id' => Faculty::factory(),
            'code' => 'PRG-' . fake()->unique()->lexify('???'),
            'name' => 'Program Studi ' . fake()->words(2, true),
            'degree' => 'S1',
            'max_credits_per_term' => 24,
        ];
    }
}
