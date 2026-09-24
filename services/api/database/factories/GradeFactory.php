<?php

namespace Database\Factories;

use App\Models\CourseClass;
use App\Models\Grade;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Grade>
 */
class GradeFactory extends Factory
{
    protected $model = Grade::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'course_class_id' => CourseClass::factory(),
            'numeric_value' => 86.50,
            'letter_value' => 'A',
            'grade_point' => 4.00,
            'status' => Grade::STATUS_DRAFT,
            'published_at' => null,
            'published_by' => null,
        ];
    }

    public function published(?User $publisher = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Grade::STATUS_PUBLISHED,
            'published_at' => now(),
            'published_by' => $publisher?->id ?? User::factory(),
        ]);
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Grade::STATUS_DRAFT,
            'published_at' => null,
            'published_by' => null,
        ]);
    }
}
