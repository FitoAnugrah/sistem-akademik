<?php

namespace Database\Factories;

use App\Models\AcademicPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AcademicPeriod>
 */
class AcademicPeriodFactory extends Factory
{
    protected $model = AcademicPeriod::class;

    public function definition(): array
    {
        $year = fake()->numberBetween(2025, 2035);
        $term = fake()->randomElement(['ganjil', 'genap']);
        $code = $year . ($term === 'ganjil' ? '1' : '2') . fake()->unique()->numerify('##');

        return [
            'code' => $code,
            'name' => "{$year}/" . ($year + 1) . ' ' . ucfirst($term),
            'year' => $year,
            'term' => $term,
            'starts_at' => "{$year}-09-01",
            'ends_at' => ($year + 1) . '-01-31',
            'status' => 'active',
        ];
    }
}
