<?php

namespace Database\Factories;

use App\Models\CourseClass;
use App\Models\Krs;
use App\Models\KrsItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\KrsItem>
 */
class KrsItemFactory extends Factory
{
    protected $model = KrsItem::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'krs_id' => Krs::factory(),
            'course_class_id' => CourseClass::factory(),
            'credits_snapshot' => 3,
        ];
    }
}
