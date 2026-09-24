<?php

namespace Database\Factories;

use App\Models\AcademicPeriod;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\Lecturer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CourseClass>
 */
class CourseClassFactory extends Factory
{
    protected $model = CourseClass::class;

    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'academic_period_id' => AcademicPeriod::factory(),
            'lecturer_id' => Lecturer::factory(),
            'class_code' => fake()->randomElement(['A', 'B', 'C', 'D']) . '-' . fake()->unique()->numerify('##'),
            'capacity' => 35,
            'enrolled_count' => 0,
            'reserved_count' => 0,
            'status' => 'open',
        ];
    }
}
