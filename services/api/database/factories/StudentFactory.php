<?php

namespace Database\Factories;

use App\Models\Program;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Student>
 */
class StudentFactory extends Factory
{
    protected $model = Student::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'program_id' => Program::factory(),
            'nim' => fake()->unique()->numerify('##########'),
            'full_name' => fake()->name(),
            'entry_year' => 2026,
            'current_semester' => 1,
            'academic_status' => Student::STATUS_ACTIVE,
        ];
    }
}
