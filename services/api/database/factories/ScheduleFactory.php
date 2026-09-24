<?php

namespace Database\Factories;

use App\Models\CourseClass;
use App\Models\Room;
use App\Models\Schedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Schedule>
 */
class ScheduleFactory extends Factory
{
    protected $model = Schedule::class;

    public function definition(): array
    {
        return [
            'course_class_id' => CourseClass::factory(),
            'room_id' => Room::factory(),
            'day_of_week' => fake()->numberBetween(1, 6),
            'starts_at' => '08:00',
            'ends_at' => '10:00',
        ];
    }
}
